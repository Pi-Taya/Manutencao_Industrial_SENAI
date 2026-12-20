<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AgendaPreventiva;
use App\Models\Maquina;
use App\Models\OrdemServico;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

final class IndicadorService
{
    public const TIPOS_MANUTENCAO = ['Preventiva', 'Preditiva', 'Corretiva', 'Inspeção'];
    public const PERFIS_VER_INDICADORES = ['PCM', 'Gestor', 'Administrador'];

    public function perfilPodeVer(string $perfil): bool
    {
        return in_array($perfil, self::PERFIS_VER_INDICADORES, true);
    }

    public function calcular(
        CarbonImmutable $inicio,
        CarbonImmutable $fim,
        ?int $idMaquina = null,
        ?int $idSetor = null,
        ?string $tipo = null
    ): array {
        $filtros = compact('idMaquina', 'idSetor', 'tipo');
        $ordens = $this->consultaOrdens($inicio, $fim, $filtros)
            ->with(['maquina.setor', 'maquina.statusMaquina', 'tipoManutencao', 'prioridade'])
            ->orderBy('data_abertura')
            ->get();

        $falhas = $this->consultaOrdens($inicio, $fim, $filtros)
            ->whereHas('tipoManutencao', fn(Builder $consulta) => $consulta->where('nome_manutencao', 'Corretiva'))
            ->whereNotIn('status', ['Cancelada'])
            ->orderBy('id_maquina')
            ->orderBy('data_abertura')
            ->get(['id_ordem_servico', 'id_maquina', 'data_abertura']);
        $intervalosMtbf = [];
        foreach ($falhas->groupBy('id_maquina') as $falhasDaMaquina) {
            $datas = $falhasDaMaquina->pluck('data_abertura')->filter()->values();
            for ($indice = 1; $indice < $datas->count(); $indice++) {
                $anterior = CarbonImmutable::parse($datas[$indice - 1]);
                $atual = CarbonImmutable::parse($datas[$indice]);
                if ($atual->greaterThanOrEqualTo($anterior)) {
                    $intervalosMtbf[] = $anterior->diffInSeconds($atual) / 3600;
                }
            }
        }

        $ordensConcluidas = $this->consultaOrdens($inicio, $fim, $filtros, 'data_fechamento')
            ->where('status', 'Concluída')
            ->get(['data_inicio_atendimento', 'data_fechamento']);
        $temposReparo = $ordensConcluidas
            ->filter(fn(OrdemServico $ordem) => $ordem->data_inicio_atendimento
                && $ordem->data_fechamento
                && $ordem->data_fechamento->greaterThanOrEqualTo($ordem->data_inicio_atendimento))
            ->map(fn(OrdemServico $ordem) => $ordem->data_inicio_atendimento->diffInSeconds($ordem->data_fechamento) / 3600)
            ->filter(fn(float $horas) => $horas >= 0)
            ->values();

        $paradas = $ordens->filter(fn(OrdemServico $ordem) => $ordem->parou_producao);
        $agendamentos = AgendaPreventiva::query()
            ->whereBetween('data_agendamento', [$inicio->toDateString(), $fim->toDateString()])
            ->where('status_agendamento', '!=', 'Cancelado')
            ->when($idMaquina, fn(Builder $consulta) => $consulta->where('id_maquina', $idMaquina))
            ->when($idSetor, fn(Builder $consulta) => $consulta->whereHas(
                'maquina',
                fn(Builder $maquina) => $maquina->where('id_setor', $idSetor)
            ))
            ->when($tipo, fn(Builder $consulta) => $consulta->where('tipo', $tipo))
            ->get();

        $maquinas = Maquina::with(['setor', 'statusMaquina'])
            ->when($idMaquina, fn(Builder $consulta) => $consulta->where('id_maquina', $idMaquina))
            ->when($idSetor, fn(Builder $consulta) => $consulta->where('id_setor', $idSetor))
            ->orderBy('nome_maquina')
            ->get();
        $falhasPorMaquina = $ordens->groupBy('id_maquina');
        $maquinasComIndicadores = $maquinas->map(function (Maquina $maquina) use ($falhasPorMaquina) {
            $ordensDaMaquina = $falhasPorMaquina->get($maquina->id_maquina, collect());

            return [
                'maquina' => $maquina,
                'ordens' => $ordensDaMaquina->count(),
                'paradas' => $ordensDaMaquina->where('parou_producao', true)->count(),
                'tempo_parada_minutos' => $ordensDaMaquina->sum('tempo_parada_minutos'),
            ];
        });
        $maquinasAtivas = $maquinas->where('status', true);
        $maquinasOperacionais = $maquinasAtivas
            ->filter(fn(Maquina $maquina) => $maquina->statusMaquina?->estado_da_maquina === 'Ativa')
            ->count();
        $agendamentosVencidosOuExecutados = $agendamentos->filter(
            fn(AgendaPreventiva $agendamento) => $agendamento->data_agendamento->lessThanOrEqualTo(now()->startOfDay())
                || in_array($agendamento->status_agendamento, ['Em Andamento', 'Concluído'], true)
        );

        return [
            'mtbf' => [
                'horas' => $this->media($intervalosMtbf),
                'intervalos' => count($intervalosMtbf),
                'falhas_corretivas' => $falhas->count(),
            ],
            'mttr' => [
                'horas' => $this->media($temposReparo->all()),
                'atendimentos_concluidos' => $temposReparo->count(),
            ],
            'paradas' => [
                'quantidade' => $paradas->count(),
                'minutos' => (int) $paradas->sum('tempo_parada_minutos'),
            ],
            'ordens' => [
                'total' => $ordens->count(),
                'por_status' => $ordens->groupBy('status')->map->count()->all(),
                'por_prioridade' => $ordens->groupBy(fn(OrdemServico $ordem) => $ordem->prioridade?->nome_prioridade ?? 'Não informada')
                    ->map->count()->all(),
                'por_tipo' => $ordens->groupBy(fn(OrdemServico $ordem) => $ordem->tipoManutencao?->nome_manutencao ?? 'Não informado')
                    ->map->count()->all(),
            ],
            'preventivas' => [
                'total' => $agendamentos->count(),
                'concluidas' => $agendamentos->where('status_agendamento', 'Concluído')->count(),
                'em_andamento' => $agendamentos->where('status_agendamento', 'Em Andamento')->count(),
                'percentual_concluido' => $agendamentosVencidosOuExecutados->isEmpty()
                    ? null
                    : round($agendamentosVencidosOuExecutados->where('status_agendamento', 'Concluído')->count() / $agendamentosVencidosOuExecutados->count() * 100, 1),
            ],
            'maquinas' => [
                'total' => $maquinas->count(),
                'ativas' => $maquinasAtivas->count(),
                'operacionais' => $maquinasOperacionais,
                'disponibilidade_percentual' => $maquinasAtivas->isEmpty()
                    ? null
                    : round($maquinasOperacionais / $maquinasAtivas->count() * 100, 1),
                'por_maquina' => $maquinasComIndicadores,
            ],
        ];
    }

    private function consultaOrdens(
        CarbonImmutable $inicio,
        CarbonImmutable $fim,
        array $filtros,
        string $campoData = 'data_abertura'
    ): Builder {
        return OrdemServico::query()
            ->whereBetween($campoData, [$inicio->startOfDay(), $fim->endOfDay()])
            ->when($filtros['idMaquina'], fn(Builder $consulta, int $id) => $consulta->where('id_maquina', $id))
            ->when($filtros['idSetor'], fn(Builder $consulta, int $id) => $consulta->whereHas(
                'maquina',
                fn(Builder $maquina) => $maquina->where('id_setor', $id)
            ))
            ->when($filtros['tipo'], fn(Builder $consulta, string $nome) => $consulta->whereHas(
                'tipoManutencao',
                fn(Builder $tipo) => $tipo->where('nome_manutencao', $nome)
            ));
    }

    private function media(array $valores): ?float
    {
        return $valores === [] ? null : round(array_sum($valores) / count($valores), 2);
    }
}
