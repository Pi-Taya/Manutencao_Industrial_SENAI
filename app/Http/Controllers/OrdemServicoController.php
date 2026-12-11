<?php

namespace App\Http\Controllers;

use App\Models\OrdemServico;
use App\Models\Maquina;
use App\Models\TipoManutencao;
use App\Models\StatusPrioridade;
use App\Models\StatusMaquina;
use App\Models\ParecerTecnico;
use App\Models\User;
use App\Models\Armazena;
use App\Models\HistoricoMaquina;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\Peca;//usado para pecas
use App\Models\StatusPeca;//usado para pecas
use App\Models\Utiliza;//usado para pecas


class OrdemServicoController extends Controller
{
    public function index(Request $request)
    {
        $consulta = OrdemServico::with(['maquina', 'solicitante', 'tipoManutencao', 'prioridade', 'tecnicos']);

        if ($request->filled('status')) {
            $consulta->where('status', $request->status);
        }

        if ($request->filled('id_status_prioridade')) {
            $consulta->where('id_status_prioridade', $request->id_status_prioridade);
        }

        $ordens = $consulta->orderBy('created_at', 'desc')->paginate(10)->withQueryString();
        $prioridades = StatusPrioridade::all();

        return view('ordens.index', compact('ordens', 'prioridades'));
    }

    public function create()
    {
        $maquinas = Maquina::where('status', true)->get();
        $tiposManutencao = TipoManutencao::where('status', true)->orderBy('nome_manutencao')->get();
        $prioridades = StatusPrioridade::all();

        return view('ordens.create', compact('maquinas', 'tiposManutencao', 'prioridades'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'id_maquina'           => 'required|exists:maquinas,id_maquina',
            'id_tipo_manutencao'   => 'required|exists:tipo_manutencaos,id_tipo_manutencao',
            'id_status_prioridade' => 'required|exists:status_prioridades,id_status_prioridade',
            'descricao_falha'      => 'required|string|max:255',
        ]);

        if (!Maquina::whereKey($request->id_maquina)->where('status', true)->exists()) {
            return back()->withErrors(['id_maquina' => 'Selecione uma máquina ativa.'])->withInput();
        }

        if (!TipoManutencao::whereKey($request->id_tipo_manutencao)->where('status', true)->exists()) {
            return back()->withErrors(['id_tipo_manutencao' => 'Selecione um tipo de manutenção ativo.'])->withInput();
        }

        $perfil = Auth::user()->perfil->tipo_perfil ?? '';
        $podePlanejar = in_array($perfil, ['Gestor', 'PCM'], true);

        $enviouDadosPlanejamento = $request->filled('id_chamado')
            || $request->filled('data_programada')
            || $request->filled('observacoes_pcm');

        if (!$podePlanejar && $enviouDadosPlanejamento) {
            abort(403, 'Somente Gestor ou PCM podem informar dados de planejamento.');
        }

        $prioridade = StatusPrioridade::findOrFail($request->id_status_prioridade);
        $horasSla = explode(':', $prioridade->tempo_limite_atendimento)[0] ?? 24;
        $agora = Carbon::now();
        $dataPrevisao = $agora->copy()->addHours((int)$horasSla);
        $parouProducao = $request->boolean('parou_producao');

        $os = DB::transaction(function () use ($request, $agora, $dataPrevisao, $parouProducao) {
            // 1. Criar a Ordem de Serviço
            $novaOs = OrdemServico::create([
                'id_maquina'           => $request->id_maquina,
                'id_tipo_manutencao'   => $request->id_tipo_manutencao,
                'id_usuario'           => Auth::id(),
                'id_status_prioridade' => $request->id_status_prioridade,
                'descricao_falha'      => $request->descricao_falha,
                'parou_producao'       => $parouProducao,
                'status'               => 'Aberta',
                'data_abertura'        => $agora,
                'data_previsao'        => $dataPrevisao,
            ]);

            // 2. Gravar o registro inicial na Auditoria (Histórico de Máquinas)
            $historico = HistoricoMaquina::create([
                'data_modificacao' => $agora,
                'status_anterior'  => 'Aberta',
                'status_atual'     => 'Aberta',
                'observacao'       => 'Abertura da OS: ' . $request->descricao_falha,
            ]);

            Armazena::create([
                'id_ordem_servico' => $novaOs->id_ordem_servico,
                'id_historico'     => $historico->id_historico,
                'id_maquina'       => $novaOs->id_maquina,
            ]);

            // 3. Regra de Negócio RN04: Atualiza a máquina para "Em Manutenção" se parou a produção
            if ($parouProducao) {
                $statusEmManutencao = StatusMaquina::where('estado_da_maquina', 'Em Manutenção')->first();
                if ($statusEmManutencao) {
                    Maquina::where('id_maquina', $request->id_maquina)
                        ->update(['id_status_maquina' => $statusEmManutencao->id_status_maquina]);
                }
            }

            return $novaOs;
        });

        return redirect()->route('ordens.index')
            ->with('success', "Ordem de Serviço #{$os->id_ordem_servico} criada com sucesso!");
    }

    public function show($id)
    {
        $ordem = OrdemServico::with([
            'maquina.setor',
            'solicitante',
            'tipoManutencao',
            'prioridade',
            'tecnicos.turno',
            'pecas',
            'parecer.perfil',
        ])->findOrFail($id);

        $tecnicosDisponiveis = User::whereHas('perfil', function ($consulta) {
            $consulta->where('tipo_perfil', 'Técnico');
        })->where('status', true)->get();

               // <-- Adicionado: busca peças ativas com saldo no almoxarifado
               $pecasDisponiveis = Peca::where('status', true)
               ->where('quantidade_estoque', '>', 0)
               ->orderBy('nome_peca')
               ->get();
   

        return view('ordens.show', compact('ordem', 'tecnicosDisponiveis', 'pecasDisponiveis'));
    }

    public function alocarTecnicos(Request $request, $id)
    {
        $request->validate([
            'tecnicos'   => 'nullable|array',
            'tecnicos.*' => 'exists:users,id_usuario',
        ]);

        $ordem = OrdemServico::with('prioridade')->findOrFail($id);

        // RN03: Histórico Imutável - OS concluída não permite alterar equipe técnica
        if (in_array($ordem->status, ['Concluída', 'Cancelada'], true)) {
            return redirect()->route('ordens.show', $ordem->id_ordem_servico)
                ->with('error', 'Não é possível alterar técnicos de uma OS concluída ou cancelada.');
        }

        $tecnicosSelecionados = $request->tecnicos ?? [];
        $tecnicosSelecionados = array_values(array_unique(array_map('intval', $tecnicosSelecionados)));
        if ($tecnicosSelecionados && User::whereIn('id_usuario', $tecnicosSelecionados)->where('status', true)->count() !== count($tecnicosSelecionados)) {
            return redirect()->route('ordens.show', $ordem->id_ordem_servico)
                ->with('error', 'Somente técnicos ativos podem ser alocados em uma OS.');
        }
        $prioridadeAtual = $ordem->prioridade->nome_prioridade ?? '';

        // RN10: Impede alocar técnico simultaneamente em duas OS abertas de prioridade Alta ou Crítica
        if (in_array($prioridadeAtual, ['Alta', 'Crítica']) && !empty($tecnicosSelecionados)) {
            $conflito = OrdemServico::where('id_ordem_servico', '!=', $ordem->id_ordem_servico)
                ->whereNotIn('status', ['Concluída', 'Cancelada'])
                ->whereHas('prioridade', function ($consulta) {
                    $consulta->whereIn('nome_prioridade', ['Alta', 'Crítica']);
                })
                ->whereHas('tecnicos', function ($consulta) use ($tecnicosSelecionados) {
                    $consulta->whereIn('users.id_usuario', $tecnicosSelecionados);
                })
                ->with(['tecnicos', 'prioridade'])
                ->first();

            if ($conflito) {
                $tecnicoConflitante = $conflito->tecnicos
                    ->whereIn('id_usuario', $tecnicosSelecionados)
                    ->first();

                return redirect()->route('ordens.show', $ordem->id_ordem_servico)
                    ->with('error', "Conflito de agenda (RN10): O técnico {$tecnicoConflitante->nome_usuario} já está alocado na OS #{$conflito->id_ordem_servico} (Prioridade {$conflito->prioridade->nome_prioridade}).");
            }
        }

        // Sincroniza a tabela pivô ordem_servico_tecnico
        $ordem->tecnicos()->sync($tecnicosSelecionados);

        return redirect()->route('ordens.show', $ordem->id_ordem_servico)
            ->with('success', 'Equipe técnica atualizada com sucesso!');
    }

    /**
     * Atualizar o status do atendimento e encerrar a OS (RF10, RN01, RN03, RN05, RN07)
     */
    public function atualizarStatus(Request $request, $id)
    {
        $request->validate([
            'status'     => 'required|in:Aberta,Aguardando Aprovação,Em Andamento,Aguardando Peça,Aguardando Validação,Concluída,Cancelada',
            'observacao' => 'nullable|string|max:500',
        ]);

        $ordem = OrdemServico::with('tecnicos')->findOrFail($id);
        $usuario = Auth::user();

        // RN03: Histórico Imutável - OS já concluída não pode ter o status alterado
        if (in_array($ordem->status, ['Concluída', 'Cancelada'], true)) {
            return redirect()->route('ordens.show', $ordem->id_ordem_servico)
                ->with('error', 'Esta OS está concluída ou cancelada e não pode mais ser alterada (Histórico Imutável).');
        }

        // RN05: Técnico só altera status de OS na qual esteja alocado
        if (($usuario->perfil->tipo_perfil ?? '') === 'Técnico' && !$ordem->tecnicos->contains('id_usuario', $usuario->id_usuario)) {
            return redirect()->route('ordens.show', $ordem->id_ordem_servico)
                ->with('error', 'Acesso negado: você só pode atualizar o status de Ordens de Serviço em que está alocado.');
        }

        $novoStatus = $request->status;

        if ($ordem->status === $novoStatus) {
            return redirect()->route('ordens.show', $ordem->id_ordem_servico)
                ->with('warning', 'A OS já está nesse status.');
        }

        // RN01: Exige parecer técnico cadastrado para concluir a OS
        if ($novoStatus === 'Concluída' && is_null($ordem->id_parecer)) {
            return redirect()->route('ordens.show', $ordem->id_ordem_servico)
                ->with('error', 'Não é possível concluir a OS sem antes registrar o Parecer Técnico.');
        }

        $agora = Carbon::now();
        DB::transaction(function () use ($ordem, $novoStatus, $agora, $request, $usuario) {
            $ordemBloqueada = OrdemServico::with('maquina')
                ->whereKey($ordem->id_ordem_servico)
                ->lockForUpdate()
                ->firstOrFail();
            $statusAnterior = $ordemBloqueada->status;
            $dadosAtualizacao = ['status' => $novoStatus];

            if ($novoStatus === 'Em Andamento' && is_null($ordemBloqueada->data_inicio_atendimento)) {
                $dadosAtualizacao['data_inicio_atendimento'] = $agora;
            }

            if ($novoStatus === 'Concluída') {
                $dadosAtualizacao['data_fechamento'] = $agora;
                $dadosAtualizacao['tempo_parada_minutos'] = $ordemBloqueada->data_abertura->diffInMinutes($agora);
            }

            $ordemBloqueada->update($dadosAtualizacao);

            if ($novoStatus === 'Concluída' && $ordemBloqueada->parou_producao) {
                $statusAtiva = StatusMaquina::where('estado_da_maquina', 'Ativa')->first();
                if ($statusAtiva && $ordemBloqueada->maquina) {
                    $ordemBloqueada->maquina->update(['id_status_maquina' => $statusAtiva->id_status_maquina]);
                }
            }

            $historico = HistoricoMaquina::create([
                'data_modificacao' => $agora,
                'status_anterior' => $statusAnterior,
                'status_atual' => $novoStatus,
                'observacao' => $request->input('observacao')
                    ?: "Status alterado de {$statusAnterior} para {$novoStatus} por {$usuario->nome_usuario}.",
            ]);

            Armazena::create([
                'id_ordem_servico' => $ordemBloqueada->id_ordem_servico,
                'id_historico' => $historico->id_historico,
                'id_maquina' => $ordemBloqueada->id_maquina,
            ]);
        });

        return redirect()->route('ordens.show', $ordem->id_ordem_servico)
            ->with('success', "Status da OS alterado para: {$novoStatus}");
    }

     /**
     * Vincular peça na OS e dar baixa automática no estoque UTILIZADO PARA PECAS//sabrina
     */
    public function adicionarPeca(Request $request, $id)
    {
        $request->validate([
            'id_peca' => 'required|exists:pecas,id_peca',
            'quantidade_utilizada' => 'required|integer|min:1',
        ]);

        $ordem = OrdemServico::findOrFail($id);

        $resultado = DB::transaction(function () use ($ordem, $request) {
            $ordemBloqueada = OrdemServico::whereKey($ordem->id_ordem_servico)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($ordemBloqueada->status, ['Concluída', 'Cancelada'], true)) {
                return 'A OS concluída ou cancelada não aceita alterações de peças.';
            }

            $peca = Peca::whereKey($request->id_peca)->lockForUpdate()->firstOrFail();
            if (!$peca->status) {
                return 'Não é possível usar uma peça inativa.';
            }

            if ($peca->quantidade_estoque < (int) $request->quantidade_utilizada) {
                return "Saldo insuficiente. Estoque atual de {$peca->nome_peca}: {$peca->quantidade_estoque} {$peca->unidade_medida}.";
            }

            $peca->decrement('quantidade_estoque', (int) $request->quantidade_utilizada);
            $peca->refresh();

            Utiliza::create([
                'id_ordem_servico' => $ordemBloqueada->id_ordem_servico,
                'id_peca' => $peca->id_peca,
                'quantidade_utilizada' => (int) $request->quantidade_utilizada,
            ]);

            $alerta = $peca->quantidade_estoque === 0 ? ' | ALERTA: RUPTURA' : '';
            StatusPeca::create([
                'id_peca' => $peca->id_peca,
                'descricao_status_peca' => mb_substr(
                    "Baixa OS #{$ordemBloqueada->id_ordem_servico}: -{$request->quantidade_utilizada} {$peca->unidade_medida} (Restam: {$peca->quantidade_estoque}){$alerta}",
                    0,
                    200
                ),
            ]);

            $historico = HistoricoMaquina::create([
                'data_modificacao' => Carbon::now(),
                'status_anterior' => $ordemBloqueada->status,
                'status_atual' => $ordemBloqueada->status,
                'observacao' => mb_substr(
                    "Troca de peça: {$request->quantidade_utilizada} {$peca->unidade_medida} de {$peca->nome_peca}. Saldo: {$peca->quantidade_estoque}.",
                    0,
                    255
                ),
            ]);
            Armazena::create([
                'id_ordem_servico' => $ordemBloqueada->id_ordem_servico,
                'id_historico' => $historico->id_historico,
                'id_maquina' => $ordemBloqueada->id_maquina,
            ]);

            return null;
        });

        if ($resultado !== null) {
            return redirect()->route('ordens.show', $ordem->id_ordem_servico)
                ->withErrors(['quantidade_utilizada' => $resultado]);
        }

        return redirect()->route('ordens.show', $ordem->id_ordem_servico)
            ->with('success', 'Peça adicionada à OS e estoque atualizado!');
    }

    /**
     * Remover peça da OS e estornar quantidade ao estoque
     */
    public function removerPeca($idUtiliza)
    {
        $resultado = DB::transaction(function () use ($idUtiliza) {
            $utiliza = Utiliza::whereKey($idUtiliza)->lockForUpdate()->firstOrFail();
            $ordem = OrdemServico::whereKey($utiliza->id_ordem_servico)->lockForUpdate()->firstOrFail();
            if (in_array($ordem->status, ['Concluída', 'Cancelada'], true)) {
                return ['id_ordem_servico' => $ordem->id_ordem_servico, 'erro' => 'O vínculo de peça em OS concluída ou cancelada é imutável.'];
            }

            $peca = Peca::whereKey($utiliza->id_peca)->lockForUpdate()->firstOrFail();
            $quantidade = $utiliza->quantidade_utilizada;
            $peca->increment('quantidade_estoque', $quantidade);
            $peca->refresh();

            StatusPeca::create([
                'id_peca' => $peca->id_peca,
                'descricao_status_peca' => mb_substr(
                    "Estorno OS #{$ordem->id_ordem_servico}: +{$quantidade} {$peca->unidade_medida} (Saldo: {$peca->quantidade_estoque})",
                    0,
                    200
                ),
            ]);

            $historico = HistoricoMaquina::create([
                'data_modificacao' => Carbon::now(),
                'status_anterior' => $ordem->status,
                'status_atual' => $ordem->status,
                'observacao' => mb_substr(
                    "Estorno de peça: {$quantidade} {$peca->unidade_medida} de {$peca->nome_peca}. Saldo: {$peca->quantidade_estoque}.",
                    0,
                    255
                ),
            ]);
            Armazena::create([
                'id_ordem_servico' => $ordem->id_ordem_servico,
                'id_historico' => $historico->id_historico,
                'id_maquina' => $ordem->id_maquina,
            ]);

            $utiliza->delete();

            return ['id_ordem_servico' => $ordem->id_ordem_servico, 'erro' => null];
        });

        if ($resultado['erro']) {
            return redirect()->route('ordens.show', $resultado['id_ordem_servico'])->with('error', $resultado['erro']);
        }

        return redirect()->route('ordens.show', $resultado['id_ordem_servico'])
            ->with('success', 'Peça removida da OS e devolvida ao estoque!');
    }
    //FIM DA UTILIZAÇAO PARA PEÇAS AQUI

    /**
     * Registrar ou atualizar o Parecer Técnico vinculado à OS (RF10, RN03, RN05)
     */
    public function registrarParecer(Request $request, $id)
    {
        $request->validate([
            'descricao_laudo'     => 'required|string',
            'condicao_pos_reparo' => 'required|in:Operacional / Aprovado,Operacional com Restrições / Parcial,Aguardando Peça,Condenado / Inoperante',
        ]);

        $ordem = OrdemServico::with('tecnicos')->findOrFail($id);
        $usuario = Auth::user();

        // RN03: Histórico Imutável - OS concluída não permite editar parecer
        if (in_array($ordem->status, ['Concluída', 'Cancelada'], true)) {
            return redirect()->route('ordens.show', $ordem->id_ordem_servico)
                ->with('error', 'Não é possível alterar o parecer técnico de uma OS concluída ou cancelada.');
        }

        // RN05: Técnico só registra parecer em OS na qual esteja alocado
        if (($usuario->perfil->tipo_perfil ?? '') === 'Técnico' && !$ordem->tecnicos->contains('id_usuario', $usuario->id_usuario)) {
            return redirect()->route('ordens.show', $ordem->id_ordem_servico)
                ->with('error', 'Acesso negado: você só pode registrar parecer técnico em Ordens de Serviço em que está alocado.');
        }

        if ($ordem->id_parecer) {
            $ordem->parecer->update([
                'id_perfil'           => $usuario->id_perfil,
                'data_registro'       => Carbon::now(),
                'descricao_laudo'     => $request->descricao_laudo,
                'condicao_pos_reparo' => $request->condicao_pos_reparo,
            ]);
        } else {
            $parecer = ParecerTecnico::create([
                'id_perfil'           => $usuario->id_perfil,
                'data_registro'       => Carbon::now(),
                'descricao_laudo'     => $request->descricao_laudo,
                'condicao_pos_reparo' => $request->condicao_pos_reparo,
            ]);

            $ordem->update(['id_parecer' => $parecer->id_parecer]);
        }

        return redirect()->route('ordens.show', $ordem->id_ordem_servico)
            ->with('success', 'Parecer técnico registrado com sucesso!');
    }

    /**
     * Bloqueio de exclusão para histórico imutável (RN03)
     */
    public function destroy($id)
    {
        $ordem = OrdemServico::findOrFail($id);

        if ($ordem->status === 'Concluída') {
            return redirect()->route('ordens.index')
                ->with('error', 'Registros de Ordens de Serviço concluídas são imutáveis e não podem ser excluídos.');
        }

        if ($ordem->status === 'Cancelada') {
            return redirect()->route('ordens.index')->with('warning', 'A OS já está cancelada.');
        }

        if (!$this->registrarCancelamento($ordem, Auth::user())) {
            return redirect()->route('ordens.index')
                ->with('error', 'A OS foi concluída ou cancelada por outra operação e não pode ser alterada.');
        }

        return redirect()->route('ordens.index')
            ->with('success', 'Ordem de Serviço cancelada e mantida no histórico de auditoria.');
    }

    private function registrarCancelamento(OrdemServico $ordem, User $usuario): bool
    {
        return DB::transaction(function () use ($ordem, $usuario) {
            $ordemBloqueada = OrdemServico::whereKey($ordem->id_ordem_servico)->lockForUpdate()->firstOrFail();
            if (in_array($ordemBloqueada->status, ['Concluída', 'Cancelada'], true)) {
                return false;
            }

            $statusAnterior = $ordemBloqueada->status;
            $ordemBloqueada->update(['status' => 'Cancelada']);

            $historico = HistoricoMaquina::create([
                'data_modificacao' => Carbon::now(),
                'status_anterior' => $statusAnterior,
                'status_atual' => 'Cancelada',
                'observacao' => "OS cancelada por {$usuario->nome_usuario}.",
            ]);

            Armazena::create([
                'id_ordem_servico' => $ordemBloqueada->id_ordem_servico,
                'id_historico' => $historico->id_historico,
                'id_maquina' => $ordemBloqueada->id_maquina,
            ]);

            return true;
        });
    }
}