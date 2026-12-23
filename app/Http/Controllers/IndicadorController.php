<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AgendaPreventiva;
use App\Models\Maquina;
use App\Models\OrdemServico;
use App\Models\Setor;
use App\Services\IndicadorService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class IndicadorController extends Controller
{
    public function __construct(private readonly IndicadorService $indicadorService)
    {
    }

    public function index(Request $request): View
    {
        $perfil = Auth::user()->perfil->tipo_perfil ?? '';
        abort_unless($this->indicadorService->perfilPodeVer($perfil), 403);

        $filtros = $request->validate([
            'inicio' => ['nullable', 'date_format:Y-m-d'],
            'fim' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:inicio'],
            'id_maquina' => ['nullable', 'integer', 'exists:maquinas,id_maquina'],
            'id_setor' => ['nullable', 'integer', 'exists:setores,id_setor'],
            'tipo' => ['nullable', 'in:' . implode(',', IndicadorService::TIPOS_MANUTENCAO)],
        ], [
            'fim.after_or_equal' => 'A data final deve ser igual ou posterior à data inicial.',
            'tipo.in' => 'Selecione um tipo de manutenção válido.',
        ]);

        $inicio = CarbonImmutable::parse($filtros['inicio'] ?? now()->startOfMonth()->toDateString());
        $fim = CarbonImmutable::parse($filtros['fim'] ?? now()->toDateString());
        $agora = CarbonImmutable::now();
        $maquinasQuery = Maquina::with(['setor', 'statusMaquina'])
            ->when($filtros['id_maquina'] ?? null, fn($consulta, $id) => $consulta->where('id_maquina', $id))
            ->when($filtros['id_setor'] ?? null, fn($consulta, $id) => $consulta->where('id_setor', $id))
            ->orderBy('nome_maquina');
        $maquinasDados = $maquinasQuery->get()->map(fn(Maquina $maquina) => [
            'id_maquina' => $maquina->id_maquina,
            'codigo_tag' => $maquina->codigo_tag,
            'nome_maquina' => $maquina->nome_maquina,
            'id_setor' => $maquina->id_setor,
            'nome_setor' => $maquina->setor?->nome_setor,
            'estado_da_maquina' => $maquina->statusMaquina?->estado_da_maquina,
            'limite_inoperacao_horas' => $maquina->limite_inoperacao_horas,
            'status' => $maquina->status,
        ])->all();

        $consultaOrdens = OrdemServico::with(['tipoManutencao', 'prioridade'])
            ->whereIn('id_maquina', array_column($maquinasDados, 'id_maquina'));
        $ordensPeriodo = (clone $consultaOrdens)
            ->where(function ($consulta) use ($inicio, $fim) {
                $consulta->whereBetween('data_abertura', [$inicio->startOfDay(), $fim->endOfDay()])
                    ->orWhere(function ($fechamento) use ($inicio, $fim) {
                        $fechamento->where('status', 'Concluída')
                            ->whereBetween('data_fechamento', [$inicio->startOfDay(), $fim->endOfDay()]);
                    });
            })
            ->when($filtros['tipo'] ?? null, fn($consulta, $tipo) => $consulta->whereHas(
                'tipoManutencao',
                fn($tipoConsulta) => $tipoConsulta->where('nome_manutencao', $tipo)
            ))
            ->get();

        $inicioConsultaCorretivas = min(
            $inicio->startOfDay()->getTimestamp(),
            $agora->modify('-' . IndicadorService::JANELA_INOPERACAO_DIAS . ' days')->getTimestamp()
        );
        $inicioJanelaInoperacao = $agora->modify('-' . IndicadorService::JANELA_INOPERACAO_DIAS . ' days');
        $fimConsultaCorretivas = max($fim->endOfDay()->getTimestamp(), $agora->getTimestamp());
        $falhasCorretivas = (clone $consultaOrdens)
            ->where(function ($consulta) use ($inicioConsultaCorretivas, $fimConsultaCorretivas, $inicioJanelaInoperacao, $agora) {
                $consulta->whereBetween('data_abertura', [
                    CarbonImmutable::createFromTimestamp($inicioConsultaCorretivas),
                    CarbonImmutable::createFromTimestamp($fimConsultaCorretivas),
                ])->orWhere(function ($parada) use ($inicioJanelaInoperacao, $agora) {
                    $parada->where('parou_producao', true)
                        ->where('data_abertura', '<', $inicioJanelaInoperacao)
                        ->where(function ($fimParada) use ($inicioJanelaInoperacao, $agora) {
                            $fimParada->whereNull('data_fechamento')
                                ->orWhereBetween('data_fechamento', [$inicioJanelaInoperacao, $agora]);
                        });
                });
            })
            ->where('status', '!=', 'Cancelada')
            ->whereHas('tipoManutencao', fn($consulta) => $consulta->where('nome_manutencao', 'Corretiva'))
            ->get();

        $mapearOrdem = fn(OrdemServico $ordem) => [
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
        ];
        $ordensDados = $ordensPeriodo->map($mapearOrdem)->all();
        $falhasCorretivasDados = $falhasCorretivas->map($mapearOrdem)->all();
        $agendamentos = AgendaPreventiva::query()
            ->whereBetween('data_agendamento', [$inicio->toDateString(), $fim->toDateString()])
            ->where('status_agendamento', '!=', 'Cancelado')
            ->whereIn('id_maquina', array_column($maquinasDados, 'id_maquina'))
            ->when($filtros['tipo'] ?? null, fn($consulta, $tipo) => in_array($tipo, ['Preventiva', 'Preditiva'], true)
                ? $consulta->where('tipo', $tipo)
                : $consulta->whereRaw('1 = 0'))
            ->get(['id_maquina', 'tipo', 'data_agendamento', 'status_agendamento'])
            ->map(fn(AgendaPreventiva $agendamento) => [
                'id_maquina' => $agendamento->id_maquina,
                'tipo' => $agendamento->tipo,
                'data_agendamento' => $agendamento->data_agendamento,
                'status_agendamento' => $agendamento->status_agendamento,
            ])->all();

        $indicadores = $this->indicadorService->calcular(
            $maquinasDados,
            $ordensDados,
            $falhasCorretivasDados,
            $agendamentos,
            $inicio,
            $fim,
            $agora
        );

        return view('indicadores.index', [
            'indicadores' => $indicadores,
            'filtros' => [
                'inicio' => $inicio->toDateString(),
                'fim' => $fim->toDateString(),
                'id_maquina' => $filtros['id_maquina'] ?? '',
                'id_setor' => $filtros['id_setor'] ?? '',
                'tipo' => $filtros['tipo'] ?? '',
            ],
            'maquinas' => Maquina::orderBy('nome_maquina')->get(['id_maquina', 'codigo_tag', 'nome_maquina']),
            'setores' => Setor::orderBy('nome_setor')->get(['id_setor', 'nome_setor']),
            'tiposManutencao' => IndicadorService::TIPOS_MANUTENCAO,
        ]);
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
}
