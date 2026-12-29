<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AgendaPreventiva;
use App\Models\Chamado;
use App\Models\Fabricante;
use App\Models\Maquina;
use App\Models\OrdemServico;
use App\Models\Peca;
use App\Services\IndicadorService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RelatorioController extends Controller
{
    private const TIPOS_RELATORIO = [
        'ordens_servico' => 'Ordens de Serviço / Manutenção',
        'chamados' => 'Chamados registrados',
        'maquinas_indicadores' => 'Máquinas e Indicadores',
        'pecas' => 'Peças / Estoque atual',
    ];

    private const STATUS_DISPONIVEIS = [
        'Aberta',
        'Aguardando Aprovação',
        'Em Andamento',
        'Aguardando Peça',
        'Aguardando Validação',
        'Concluída',
        'Cancelada',
        'Aberto',
        'Convertido',
        'Ativo',
        'Inativo',
        'Ativa',
        'Em Manutenção',
        'Inativa',
        'Disponível',
        'Estoque baixo',
        'Indisponível',
    ];

    public function __construct(private readonly IndicadorService $indicadorService)
    {
    }

    public function index(Request $request): View
    {
        $opcoesEquipamento = $this->opcoesEquipamento();
        $filtros = $request->filled('tipo_relatorio')
            ? $this->validarFiltros($request, $opcoesEquipamento)
            : null;
        $relatorio = $filtros === null ? null : $this->montarRelatorio($filtros);

        return view('relatorios.index', [
            'tiposRelatorio' => self::TIPOS_RELATORIO,
            'statusDisponiveis' => self::STATUS_DISPONIVEIS,
            'fabricantes' => Fabricante::query()->where('status', true)->orderBy('nome_fabricante')->get(),
            'maquinas' => Maquina::query()->with('fabricante')->where('status', true)->orderBy('nome_maquina')->get(),
            'filtros' => $filtros,
            'relatorio' => $relatorio,
        ]);
    }

    public function exportar(Request $request): View|StreamedResponse
    {
        $opcoesEquipamento = $this->opcoesEquipamento();
        $filtros = $this->validarFiltros($request, $opcoesEquipamento, true);
        $relatorio = $this->montarRelatorio($filtros);

        if ($filtros['formato'] === 'pdf') {
            return view('relatorios.pdf', [
                'titulo' => self::TIPOS_RELATORIO[$filtros['tipo_relatorio']],
                'relatorio' => $relatorio,
                'filtros' => $filtros,
            ]);
        }

        $nomeArquivo = 'relatorio-' . $filtros['tipo_relatorio'] . '-' . $filtros['data_inicial'] . '.csv';

        return response()->streamDownload(function () use ($relatorio, $filtros): void {
            $saida = fopen('php://output', 'wb');
            if ($saida === false) {
                throw new \RuntimeException('Não foi possível iniciar a exportação do relatório.');
            }

            fwrite($saida, "\xEF\xBB\xBF");
            fputcsv($saida, $this->cabecalhosCsv($filtros['tipo_relatorio']), ';', '"', '');
            foreach ($relatorio['linhas'] as $linha) {
                fputcsv($saida, $this->linhaCsv($filtros['tipo_relatorio'], $linha, $relatorio, $filtros), ';', '"', '');
            }
            fclose($saida);
        }, $nomeArquivo, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function validarFiltros(Request $request, array $opcoesEquipamento, bool $exigirFormato = false): array
    {
        $regrasFormato = $exigirFormato
            ? ['required', Rule::in(['csv', 'pdf'])]
            : ['nullable', Rule::in(['tela', 'csv', 'pdf'])];

        return $request->validate([
            'tipo_relatorio' => ['required', Rule::in(array_keys(self::TIPOS_RELATORIO))],
            'formato' => $regrasFormato,
            'data_inicial' => ['required', 'date_format:Y-m-d'],
            'data_final' => ['required', 'date_format:Y-m-d', 'after_or_equal:data_inicial'],
            'fabricante_equipamento' => ['nullable', Rule::in(array_keys($opcoesEquipamento))],
            'status' => ['nullable', Rule::in(self::STATUS_DISPONIVEIS)],
        ], [
            'tipo_relatorio.required' => 'Selecione o tipo de relatório.',
            'tipo_relatorio.in' => 'Selecione um tipo de relatório válido.',
            'formato.required' => 'Selecione o formato de exportação.',
            'formato.in' => 'Selecione um formato de exportação válido.',
            'data_inicial.required' => 'Informe a data inicial.',
            'data_final.required' => 'Informe a data final.',
            'data_final.after_or_equal' => 'A data final deve ser igual ou posterior à data inicial.',
            'fabricante_equipamento.in' => 'Selecione um fabricante ou equipamento válido.',
            'status.in' => 'Selecione um status válido.',
        ]) + ['formato' => $request->input('formato', 'tela')];
    }

    private function opcoesEquipamento(): array
    {
        $fabricantes = Fabricante::query()->where('status', true)->orderBy('nome_fabricante')->get();
        $maquinas = Maquina::query()->with('fabricante')->where('status', true)->orderBy('nome_maquina')->get();
        $opcoes = [];

        foreach ($fabricantes as $fabricante) {
            $opcoes['fabricante:' . $fabricante->id_fabricante] = 'Fabricante: ' . $fabricante->nome_fabricante;
        }
        foreach ($maquinas as $maquina) {
            $opcoes['maquina:' . $maquina->id_maquina] = 'Equipamento: ' . $maquina->codigo_tag . ' — ' . $maquina->nome_maquina;
        }

        return $opcoes;
    }

    private function montarRelatorio(array $filtros): array
    {
        return match ($filtros['tipo_relatorio']) {
            'ordens_servico' => $this->relatorioOrdens($filtros),
            'chamados' => $this->relatorioChamados($filtros),
            'maquinas_indicadores' => $this->relatorioMaquinas($filtros),
            'pecas' => $this->relatorioPecas($filtros),
        };
    }

    private function relatorioOrdens(array $filtros): array
    {
        $consulta = OrdemServico::query()->with(['maquina.fabricante', 'tipoManutencao'])
            ->whereBetween('data_abertura', [$filtros['data_inicial'], $filtros['data_final'] . ' 23:59:59']);
        $this->aplicarFiltroMaquinaFabricante($consulta, $filtros['fabricante_equipamento'] ?? null);
        if (!empty($filtros['status'])) {
            $consulta->where('status', $filtros['status']);
        }

        $linhas = $consulta->orderByDesc('data_abertura')->get()->map(fn (OrdemServico $ordem): array => [
            'id' => $ordem->id_ordem_servico,
            'data' => $ordem->data_abertura,
            'equipamento_fabricante' => $this->descricaoMaquina($ordem->maquina),
            'tipo_manutencao' => $ordem->tipoManutencao?->nome_manutencao ?? 'Não informado',
            'status' => $ordem->status,
            'url' => route('ordens.show', $ordem->id_ordem_servico),
        ])->all();

        return ['linhas' => $linhas, 'mttr_horas' => null];
    }

    private function relatorioChamados(array $filtros): array
    {
        $consulta = Chamado::query()->with(['maquina.fabricante'])
            ->whereBetween('data_abertura', [$filtros['data_inicial'], $filtros['data_final'] . ' 23:59:59']);
        $this->aplicarFiltroMaquinaFabricante($consulta, $filtros['fabricante_equipamento'] ?? null);
        if (!empty($filtros['status'])) {
            $consulta->where('status', $filtros['status']);
        }

        $linhas = $consulta->orderByDesc('data_abertura')->get()->map(fn (Chamado $chamado): array => [
            'id' => $chamado->id_chamado,
            'data' => $chamado->data_abertura,
            'equipamento_fabricante' => $this->descricaoMaquina($chamado->maquina),
            'tipo_manutencao' => 'Chamado — ' . $chamado->prioridade,
            'status' => $chamado->status,
            'url' => route('chamados.show', $chamado),
        ])->all();

        return ['linhas' => $linhas, 'mttr_horas' => null];
    }

    private function relatorioMaquinas(array $filtros): array
    {
        $inicio = CarbonImmutable::createFromFormat('Y-m-d', $filtros['data_inicial'])->startOfDay();
        $fim = CarbonImmutable::createFromFormat('Y-m-d', $filtros['data_final'])->endOfDay();
        $agora = CarbonImmutable::now();
        $maquinasQuery = Maquina::query()->with(['fabricante', 'setor', 'statusMaquina']);
        $this->aplicarFiltroMaquinaFabricante($maquinasQuery, $filtros['fabricante_equipamento'] ?? null);
        if (!empty($filtros['status'])) {
            $this->aplicarStatusMaquina($maquinasQuery, $filtros['status']);
        }

        $maquinas = $maquinasQuery->orderBy('nome_maquina')->get();
        $maquinasDados = $maquinas->map(fn (Maquina $maquina): array => [
            'id_maquina' => $maquina->id_maquina,
            'codigo_tag' => $maquina->codigo_tag,
            'nome_maquina' => $maquina->nome_maquina,
            'id_setor' => $maquina->id_setor,
            'nome_setor' => $maquina->setor?->nome_setor,
            'estado_da_maquina' => $maquina->statusMaquina?->estado_da_maquina,
            'limite_inoperacao_horas' => $maquina->limite_inoperacao_horas,
            'status' => $maquina->status,
        ])->all();

        $inicioJanela = $agora->subDays(IndicadorService::JANELA_INOPERACAO_DIAS);
        $inicioConsulta = CarbonImmutable::createFromTimestamp(min($inicio->timestamp, $inicioJanela->timestamp));
        $fimConsulta = CarbonImmutable::createFromTimestamp(max($fim->timestamp, $agora->timestamp));
        $ordens = OrdemServico::query()->with(['tipoManutencao', 'prioridade'])
            ->whereIn('id_maquina', array_column($maquinasDados, 'id_maquina'))
            ->where('status', '!=', 'Cancelada')
            ->where(function (Builder $consulta) use ($inicioConsulta, $fimConsulta, $inicioJanela, $agora, $inicio, $fim): void {
                $consulta->whereBetween('data_abertura', [$inicioConsulta, $fimConsulta])
                    ->orWhereBetween('data_fechamento', [$inicio, $fim])
                    ->orWhere(function (Builder $parada) use ($inicioJanela, $agora): void {
                        $parada->where('parou_producao', true)
                            ->where('data_abertura', '<', $inicioJanela)
                            ->where(function (Builder $fimParada) use ($inicioJanela, $agora): void {
                                $fimParada->whereNull('data_fechamento')
                                    ->orWhereBetween('data_fechamento', [$inicioJanela, $agora]);
                            });
                    });
            })->get();

        $dadosOrdens = $ordens->map(fn (OrdemServico $ordem): array => [
            'id_ordem_servico' => $ordem->id_ordem_servico,
            'id_maquina' => $ordem->id_maquina,
            'tipo_manutencao' => $ordem->tipoManutencao?->nome_manutencao,
            'prioridade' => $ordem->prioridade?->nome_prioridade,
            'status' => $ordem->status,
            'data_abertura' => $ordem->data_abertura,
            'data_inicio_atendimento' => $ordem->data_inicio_atendimento,
            'data_fechamento' => $ordem->data_fechamento,
            'parou_producao' => $ordem->parou_producao,
            'tempo_parada_horas' => $this->tempoParadaEmHoras($ordem->tempo_parada_minutos),
        ])->all();

        $agendamentos = AgendaPreventiva::query()
            ->whereBetween('data_agendamento', [$inicio->toDateString(), $fim->toDateString()])
            ->where('status_agendamento', '!=', 'Cancelado')
            ->whereIn('id_maquina', array_column($maquinasDados, 'id_maquina'))
            ->get(['id_maquina', 'tipo', 'data_agendamento', 'status_agendamento'])
            ->map(fn (AgendaPreventiva $agendamento): array => [
                'id_maquina' => $agendamento->id_maquina,
                'tipo' => $agendamento->tipo,
                'data_agendamento' => $agendamento->data_agendamento,
                'status_agendamento' => $agendamento->status_agendamento,
            ])->all();

        $indicadores = $this->indicadorService->calcular(
            $maquinasDados,
            $dadosOrdens,
            $dadosOrdens,
            $agendamentos,
            $inicio,
            $fim,
            $agora
        );
        $linhas = collect($indicadores['maquinas']['por_maquina'])->map(function (array $resultado) use ($maquinas, $indicadores): array {
            $maquina = $maquinas->firstWhere('id_maquina', $resultado['maquina']['id_maquina']);

            return [
                'id' => $resultado['maquina']['id_maquina'],
                'data' => null,
                'equipamento_fabricante' => $this->descricaoMaquina($maquina),
                'tipo_manutencao' => 'Indicadores operacionais',
                'status' => $resultado['maquina']['estado_da_maquina'] ?? ($maquina?->status ? 'Ativo' : 'Inativo'),
                'url' => route('maquinas.show', $resultado['maquina']['id_maquina']),
                'horas_paradas_30_dias' => $resultado['horas_paradas_30_dias'],
                'limite_inoperacao_horas' => $resultado['limite_inoperacao_horas'],
                'mtbf_horas' => $resultado['mtbf_horas'],
                'mttr_horas' => $indicadores['mttr']['horas'],
                'classificacao_inoperacao' => $resultado['classificacao_inoperacao'],
            ];
        })->all();

        return ['linhas' => $linhas, 'mttr_horas' => $indicadores['mttr']['horas']];
    }

    private function relatorioPecas(array $filtros): array
    {
        if (!empty($filtros['fabricante_equipamento'])) {
            throw ValidationException::withMessages([
                'fabricante_equipamento' => 'O filtro de fabricante ou equipamento não se aplica ao relatório de peças.',
            ]);
        }

        $consulta = Peca::query()->whereBetween('created_at', [
            $filtros['data_inicial'],
            $filtros['data_final'] . ' 23:59:59',
        ]);
        if (!empty($filtros['status'])) {
            match ($filtros['status']) {
                'Ativo' => $consulta->where('status', true),
                'Inativo' => $consulta->where('status', false),
                'Disponível' => $consulta->whereColumn('quantidade_estoque', '>', 'ponto_pedido'),
                'Estoque baixo' => $consulta->where('quantidade_estoque', '>', 0)->whereColumn('quantidade_estoque', '<=', 'ponto_pedido'),
                'Indisponível' => $consulta->where('quantidade_estoque', 0),
                default => $consulta->whereRaw('1 = 0'),
            };
        }

        $linhas = $consulta->orderBy('nome_peca')->get()->map(fn (Peca $peca): array => [
            'id' => $peca->id_peca,
            'data' => $peca->created_at,
            'equipamento_fabricante' => $peca->codigo_item . ' — ' . $peca->nome_peca,
            'tipo_manutencao' => $peca->quantidade_estoque . ' ' . $peca->unidade_medida . ' em estoque',
            'status' => !$peca->status ? 'Inativo' : ($peca->quantidade_estoque === 0
                ? 'Indisponível'
                : ($peca->quantidade_estoque <= $peca->ponto_pedido ? 'Estoque baixo' : 'Disponível')),
            'url' => route('pecas.edit', $peca->id_peca),
        ])->all();

        return ['linhas' => $linhas, 'mttr_horas' => null];
    }

    private function aplicarFiltroMaquinaFabricante(Builder $consulta, ?string $filtro): void
    {
        if ($filtro === null || $filtro === '') {
            return;
        }

        [$tipo, $id] = explode(':', $filtro, 2);
        $consulta->whereHas('maquina', function (Builder $maquina) use ($tipo, $id): void {
            if ($tipo === 'fabricante') {
                $maquina->where('id_fabricante', $id);
            } else {
                $maquina->where('id_maquina', $id);
            }
        });
    }

    private function aplicarStatusMaquina(Builder $consulta, string $status): void
    {
        if (in_array($status, ['Ativo', 'Inativo'], true)) {
            $consulta->where('status', $status === 'Ativo');

            return;
        }

        $consulta->whereHas('statusMaquina', fn (Builder $estado) => $estado->where('estado_da_maquina', $status));
    }

    private function descricaoMaquina(?Maquina $maquina): string
    {
        if ($maquina === null) {
            return 'Equipamento não informado';
        }

        return $maquina->codigo_tag . ' — ' . $maquina->nome_maquina
            . ' / ' . ($maquina->fabricante?->nome_fabricante ?? 'Fabricante não informado');
    }

    private function tempoParadaEmHoras(int|string|null $tempo): float
    {
        if ($tempo === null || $tempo === '') {
            return 0.0;
        }
        if (is_numeric($tempo)) {
            return (float) $tempo / 60;
        }
        if (preg_match('/^(\d+):([0-5]\d):([0-5]\d)$/', $tempo, $partes) === 1) {
            return (int) $partes[1] + ((int) $partes[2] / 60) + ((int) $partes[3] / 3600);
        }

        throw new \UnexpectedValueException('Formato inválido no tempo de parada da Ordem de Serviço.');
    }

    private function cabecalhosCsv(string $tipo): array
    {
        $cabecalhos = ['ID', 'Data', 'Equipamento / Fabricante', 'Tipo de Manutenção', 'Status'];
        if ($tipo === 'maquinas_indicadores') {
            return [...$cabecalhos, 'Horas paradas (30 dias)', 'Limite de inoperação (h)', 'MTBF (h)', 'MTTR (h)'];
        }
        if ($tipo === 'pecas') {
            $cabecalhos[2] = 'Código / Peça';
            $cabecalhos[3] = 'Estoque atual';
        }

        return $cabecalhos;
    }

    private function linhaCsv(string $tipo, array $linha, array $relatorio, array $filtros): array
    {
        $valores = [
            $linha['id'],
            $tipo === 'maquinas_indicadores'
                ? CarbonImmutable::parse($filtros['data_inicial'])->format('d/m/Y')
                    . ' a ' . CarbonImmutable::parse($filtros['data_final'])->format('d/m/Y')
                : ($linha['data']?->format('d/m/Y H:i') ?? 'Não informado'),
            $linha['equipamento_fabricante'],
            $linha['tipo_manutencao'],
            $linha['status'],
        ];
        if ($tipo === 'maquinas_indicadores') {
            return [
                ...$valores,
                number_format($linha['horas_paradas_30_dias'], 2, ',', '.'),
                number_format($linha['limite_inoperacao_horas'], 2, ',', '.'),
                $linha['mtbf_horas'] === null ? 'Sem intervalo' : number_format($linha['mtbf_horas'], 2, ',', '.'),
                $linha['mttr_horas'] === null ? 'Sem dados' : number_format($linha['mttr_horas'], 2, ',', '.'),
            ];
        }

        return $valores;
    }
}
