<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Chamado;
use App\Models\Maquina;
use App\Models\OrdemServico;
use App\Models\Armazena;
use App\Models\HistoricoMaquina;
use App\Models\StatusPrioridade;
use App\Models\StatusMaquina;
use App\Models\TipoManutencao;
use App\Services\ChamadoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use InvalidArgumentException;

// Controller: recebe a requisição, chama o Service e devolve a tela. Sem regra de negócio aqui.
class ChamadoController extends Controller
{
    public function __construct(private readonly ChamadoService $service)
    {
    }

    // página inicial: botão "Abrir novo chamado +" e lista de chamados abertos
    public function index(Request $request): View
    {
        $perfil = $this->perfil($request);
        abort_unless($this->service->perfilPodeVerChamados($perfil), 403);

        $chamados = $this->service->filtrarPorPerfil(
            $this->comoArrays(Chamado::abertos()->with(['maquina', 'solicitante'])->get()),
            $perfil,
            $request->user()->id_usuario
        );

        return view('chamados.index', [
            'painel'     => $this->service->painelAlertas($chamados, now()), // sem limite: lista completa
            'permissoes' => $this->service->permissoesChamados($perfil),
        ]);
    }

    // página "acessar chamados concluídos"
    public function concluidos(Request $request): View
    {
        $perfil = $this->perfil($request);
        abort_unless($this->service->perfilPodeVerChamados($perfil), 403);

        $chamados = $this->service->filtrarPorPerfil(
            $this->comoArrays(Chamado::encerrados()->with(['maquina', 'solicitante'])->get()),
            $perfil,
            $request->user()->id_usuario
        );

        return view('chamados.concluidos', [
            'chamados'   => $this->service->listarChamadosConcluidos($chamados, now()),
            'permissoes' => $this->service->permissoesChamados($perfil),
        ]);
    }

    // formulário de novo chamado
    public function create(Request $request): View
    {
        abort_unless($this->service->perfilPodeAbrirChamado($this->perfil($request)), 403);

        return view('chamados.create', [
            'situacoes' => ChamadoService::SITUACOES_MAQUINA,
            'sintomas'  => ChamadoService::SINTOMAS,
            'maquinas'  => Maquina::where('status', 1)->orderBy('nome_maquina')
                ->get(['id_maquina', 'codigo_tag', 'nome_maquina']),
        ]);
    }

    // botão "Concluir chamado e enviar para a lista"
    public function store(Request $request): RedirectResponse
    {
        $perfil = $this->perfil($request);
        abort_unless($this->service->perfilPodeAbrirChamado($perfil), 403);

        $request->validate([
            'id_maquina' => ['required', 'integer', 'exists:maquinas,id_maquina'],
            'situacao_maquina' => ['required', 'in:parada,restrita,reserva'],
            'risco_seguranca' => ['required', 'boolean'],
            'risco_meio_ambiente' => ['required', 'boolean'],
            'sintoma' => ['required', 'in:ruido,aquecimento,vibracao,vazamento,eletrica,travamento'],
            'descricao' => ['required', 'string'],
        ]);
        if (!Maquina::whereKey($request->id_maquina)->where('status', true)->exists()) {
            return back()->withInput()->withErrors([
                'id_maquina' => 'Selecione uma máquina ativa.',
            ]);
        }

        $dados = $request->only([
            'id_maquina',
            'situacao_maquina',
            'risco_seguranca',
            'risco_meio_ambiente',
            'sintoma',
            'descricao',
        ]);
        $dados['id_operador'] = $request->user()->id_usuario; // vem do login, nunca do formulário

        try {
            $novo = $this->service->abrirChamado($dados, $perfil, now());
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['chamado' => $e->getMessage()]);
        }

        Chamado::create($novo);

        return redirect()->route('chamados.index')->with('success', 'Chamado enviado para a lista.');
    }

    // abre um chamado da lista (botão ENTRAR) e mostra a demanda
    public function show(Request $request, Chamado $chamado): View
    {
        $perfil = $this->perfil($request);
        abort_unless($this->service->perfilPodeVerChamados($perfil), 403);

        // operador só entra nos próprios chamados
        abort_if(
            $perfil === ChamadoService::PERFIL_OPERADOR
                && (string) $chamado->id_operador !== (string) $request->user()->id_usuario,
            403
        );

        $chamado->load('maquina.setor', 'solicitante');

        return view('chamados.show', [
            'chamado'    => $chamado,
            'numero'     => $this->service->numeroChamado($chamado->id_chamado, $chamado->data_abertura),
            'situacoes'  => ChamadoService::SITUACOES_MAQUINA,
            'sintomas'   => ChamadoService::SINTOMAS,
            'permissoes' => $this->service->permissoesChamados($perfil),
        ]);
    }

    // botão "Transformar em OS"
    public function converter(Request $request, Chamado $chamado): RedirectResponse
    {
        try {
            $idOrdemServico = DB::transaction(function () use ($request, $chamado) {
                $chamadoBloqueado = Chamado::whereKey($chamado->id_chamado)
                    ->lockForUpdate()
                    ->firstOrFail();
                $chamadoBloqueado->load(['maquina', 'solicitante']);

                $agora = now();
                $dadosChamado = $chamadoBloqueado->paraServico();
                $dadosConversao = $this->service->converterEmOrdemServico(
                    $dadosChamado,
                    $request->user()->id_usuario,
                    $this->perfil($request),
                    $agora
                );
                $historicoChamado = $this->service->historicoParaOrdemServico($dadosConversao);

                $maquina = Maquina::whereKey($historicoChamado['id_maquina'])
                    ->where('status', true)
                    ->first();
                if (!$maquina) {
                    throw new InvalidArgumentException('A máquina vinculada ao chamado está inativa.');
                }

                $tipoManutencao = TipoManutencao::where('nome_manutencao', 'Corretiva')
                    ->where('status', true)
                    ->first();
                if (!$tipoManutencao) {
                    throw new InvalidArgumentException('Cadastre um tipo de manutenção corretiva ativo antes de converter o chamado.');
                }

                $prioridade = StatusPrioridade::where('nome_prioridade', $historicoChamado['prioridade'])->firstOrFail();
                $ordemServico = OrdemServico::create([
                    'id_chamado' => $chamadoBloqueado->id_chamado,
                    'id_maquina' => $maquina->id_maquina,
                    'id_tipo_manutencao' => $tipoManutencao->id_tipo_manutencao,
                    'id_usuario' => $historicoChamado['id_solicitante'],
                    'id_status_prioridade' => $prioridade->id_status_prioridade,
                    'descricao_falha' => $historicoChamado['descricao_falha'],
                    'parou_producao' => $historicoChamado['situacao_maquina'] === 'parada',
                    'status' => 'Aberta',
                    'data_abertura' => $agora,
                    'data_previsao' => $historicoChamado['data_previsao'],
                    'observacoes_pcm' => sprintf(
                        'Convertida do chamado %s. Sintoma: %s. Risco à segurança: %s. Risco ao meio ambiente: %s.',
                        $historicoChamado['numero_chamado'],
                        $dadosChamado['sintoma'],
                        $historicoChamado['risco_seguranca'] ? 'Sim' : 'Não',
                        $historicoChamado['risco_meio_ambiente'] ? 'Sim' : 'Não'
                    ),
                ]);

                $registroHistorico = HistoricoMaquina::create([
                    'data_modificacao' => $agora,
                    'status_anterior' => 'Aberta',
                    'status_atual' => 'Aberta',
                    'observacao' => 'Ordem de Serviço criada a partir do chamado ' . $historicoChamado['numero_chamado'] . '.',
                ]);

                Armazena::create([
                    'id_ordem_servico' => $ordemServico->id_ordem_servico,
                    'id_historico' => $registroHistorico->id_historico,
                    'id_maquina' => $maquina->id_maquina,
                ]);

                if ($historicoChamado['situacao_maquina'] === 'parada') {
                    $statusEmManutencao = StatusMaquina::where('estado_da_maquina', 'Em Manutenção')->first();
                    if ($statusEmManutencao) {
                        $maquina->update(['id_status_maquina' => $statusEmManutencao->id_status_maquina]);
                    }
                }

                $chamadoBloqueado->update([
                    'status' => 'Convertido',
                    'id_pcm' => $request->user()->id_usuario,
                    'data_conversao' => $agora,
                    'id_ordem_servico' => $ordemServico->id_ordem_servico,
                ]);

                return $ordemServico->id_ordem_servico;
            });
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['chamado' => $e->getMessage()]);
        }

        return redirect()->route('ordens.show', $idOrdemServico)
            ->with('success', 'Chamado convertido em Ordem de Serviço com sucesso.');
    }

    // ---- auxiliares ----

    // perfil do usuário logado (relação `perfil` do Usuario, coluna tipo_perfil)
    private function perfil(Request $request): string
    {
        return (string) $request->user()->perfil->tipo_perfil;
    }

    // coleção de Chamado -> lista de arrays no formato do Service
    private function comoArrays($chamados): array
    {
        return $chamados->map(fn (Chamado $c) => $c->paraServico())->all();
    }
}