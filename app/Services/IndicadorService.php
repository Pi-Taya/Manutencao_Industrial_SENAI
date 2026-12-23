<?php

declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;
use DateTimeInterface;

final class IndicadorService
{
    public const TIPOS_MANUTENCAO = ['Preventiva', 'Preditiva', 'Corretiva', 'Inspeção'];
    public const PERFIS_VER_INDICADORES = ['PCM', 'Gestor', 'Administrador'];
    public const LIMITE_INOPERACAO_PADRAO_HORAS = 40.0;
    public const JANELA_INOPERACAO_DIAS = 30;

    public function perfilPodeVer(string $perfil): bool
    {
        return in_array($perfil, self::PERFIS_VER_INDICADORES, true);
    }

    /**
     * Calcula indicadores exclusivamente a partir dos dados já consultados pelo Controller.
     *
     * Cada OS deve incluir tipo_manutencao, data_abertura, data_inicio_atendimento,
     * data_fechamento e tempo_parada_horas.
     */
    public function calcular(
        array $maquinas,
        array $ordens,
        array $falhasCorretivas,
        array $agendamentos,
        DateTimeInterface $inicio,
        DateTimeInterface $fim,
        DateTimeInterface $agora
    ): array {
        $inicioPeriodo = $this->data($inicio)->setTime(0, 0);
        $fimPeriodo = $this->data($fim)->setTime(23, 59, 59);
        $agora = $this->data($agora);
        $inicioJanelaInoperacao = $agora->modify('-' . self::JANELA_INOPERACAO_DIAS . ' days');

        $ordensPeriodo = array_values(array_filter($ordens, function (array $ordem) use ($inicioPeriodo, $fimPeriodo): bool {
            $abertura = $this->dataOpcional($ordem['data_abertura'] ?? null);

            return $abertura !== null && $abertura >= $inicioPeriodo && $abertura <= $fimPeriodo;
        }));

        $corretivas = array_values(array_filter(
            $falhasCorretivas,
            fn(array $ordem): bool => ($ordem['tipo_manutencao'] ?? null) === 'Corretiva'
                && ($ordem['status'] ?? null) !== 'Cancelada'
        ));

        $intervalosMtbf = [];
        $falhasPeriodoPorMaquina = [];
        foreach ($corretivas as $ordem) {
            $abertura = $this->dataOpcional($ordem['data_abertura'] ?? null);
            if ($abertura === null || $abertura < $inicioPeriodo || $abertura > $fimPeriodo) {
                continue;
            }

            $falhasPeriodoPorMaquina[(string) $ordem['id_maquina']][] = $abertura;
        }

        foreach ($falhasPeriodoPorMaquina as $falhas) {
            usort($falhas, fn(DateTimeImmutable $a, DateTimeImmutable $b): int => $a <=> $b);
            for ($indice = 1; $indice < count($falhas); $indice++) {
                $intervalosMtbf[] = ($falhas[$indice]->getTimestamp() - $falhas[$indice - 1]->getTimestamp()) / 3600;
            }
        }

        $ordensConcluidas = array_values(array_filter($ordens, function (array $ordem) use ($inicioPeriodo, $fimPeriodo): bool {
            if (($ordem['status'] ?? null) !== 'Concluída') {
                return false;
            }

            $fechamento = $this->dataOpcional($ordem['data_fechamento'] ?? null);

            return $fechamento !== null && $fechamento >= $inicioPeriodo && $fechamento <= $fimPeriodo;
        }));
        $temposReparo = [];
        foreach ($ordensConcluidas as $ordem) {
            $inicioAtendimento = $this->dataOpcional($ordem['data_inicio_atendimento'] ?? null);
            $fechamento = $this->dataOpcional($ordem['data_fechamento'] ?? null);
            if ($inicioAtendimento !== null && $fechamento !== null && $fechamento >= $inicioAtendimento) {
                $temposReparo[] = ($fechamento->getTimestamp() - $inicioAtendimento->getTimestamp()) / 3600;
            }
        }

        $ordensParadaPeriodo = array_values(array_filter($corretivas, function (array $ordem) use ($inicioPeriodo, $fimPeriodo): bool {
            return !empty($ordem['parou_producao'])
                && ($ordem['status'] ?? null) !== 'Cancelada'
                && $this->horasSobrepostas($ordem, $inicioPeriodo, $fimPeriodo) > 0;
        }));

        $ordensPorMaquina = [];
        foreach ($ordensPeriodo as $ordem) {
            $ordensPorMaquina[(string) $ordem['id_maquina']][] = $ordem;
        }

        $maquinasComIndicadores = [];
        foreach ($maquinas as $maquina) {
            $idMaquina = (string) $maquina['id_maquina'];
            $ordensDaMaquina = $ordensPorMaquina[$idMaquina] ?? [];
            $horasParadas30Dias = 0.0;
            $paradas30Dias = 0;
            foreach ($corretivas as $ordem) {
                if ((string) ($ordem['id_maquina'] ?? '') !== $idMaquina || empty($ordem['parou_producao'])) {
                    continue;
                }

                $horas = $this->horasSobrepostas($ordem, $inicioJanelaInoperacao, $agora);
                if ($horas > 0) {
                    $horasParadas30Dias += $horas;
                    $paradas30Dias++;
                }
            }

            $limite = isset($maquina['limite_inoperacao_horas']) && $maquina['limite_inoperacao_horas'] !== ''
                ? (float) $maquina['limite_inoperacao_horas']
                : self::LIMITE_INOPERACAO_PADRAO_HORAS;
            $falhasDaMaquina = $falhasPeriodoPorMaquina[$idMaquina] ?? [];
            usort($falhasDaMaquina, fn(DateTimeImmutable $a, DateTimeImmutable $b): int => $a <=> $b);
            $intervalosDaMaquina = [];
            for ($indice = 1; $indice < count($falhasDaMaquina); $indice++) {
                $intervalosDaMaquina[] = ($falhasDaMaquina[$indice]->getTimestamp() - $falhasDaMaquina[$indice - 1]->getTimestamp()) / 3600;
            }

            $maquinasComIndicadores[] = [
                'maquina' => $maquina,
                'ordens' => count($ordensDaMaquina),
                'paradas' => count(array_filter($ordensDaMaquina, fn(array $ordem): bool => !empty($ordem['parou_producao']))),
                'tempo_parada_minutos' => array_sum(array_map(
                    fn(array $ordem): float => (float) ($ordem['tempo_parada_horas'] ?? 0) * 60,
                    $ordensDaMaquina
                )),
                'horas_paradas_30_dias' => round($horasParadas30Dias, 2),
                'quantidade_paradas_30_dias' => $paradas30Dias,
                'limite_inoperacao_horas' => $limite,
                'classificacao_inoperacao' => $horasParadas30Dias > $limite
                    ? 'Acima do limite de inoperação permitido'
                    : 'Dentro do limite',
                'mtbf_horas' => $this->media($intervalosDaMaquina),
                'intervalos_mtbf' => $intervalosDaMaquina,
            ];
        }

        $agendamentosPeriodo = array_values(array_filter($agendamentos, function (array $agendamento) use ($inicioPeriodo, $fimPeriodo): bool {
            $data = $this->dataOpcional($agendamento['data_agendamento'] ?? null);

            return $data !== null
                && $data >= $inicioPeriodo
                && $data <= $fimPeriodo
                && ($agendamento['status_agendamento'] ?? null) !== 'Cancelado';
        }));
        $agendamentosVencidosOuExecutados = array_values(array_filter(
            $agendamentosPeriodo,
            fn(array $agendamento): bool => ($this->dataOpcional($agendamento['data_agendamento'] ?? null)?->setTime(0, 0) <= $agora->setTime(0, 0))
                || in_array($agendamento['status_agendamento'] ?? null, ['Em Andamento', 'Concluído'], true)
        ));

        $maquinasAtivas = array_values(array_filter($maquinas, fn(array $maquina): bool => (bool) ($maquina['status'] ?? false)));
        $maquinasOperacionais = count(array_filter(
            $maquinasAtivas,
            fn(array $maquina): bool => ($maquina['estado_da_maquina'] ?? null) === 'Ativa'
        ));
        $porStatus = $this->contarPor($ordensPeriodo, fn(array $ordem): string => $ordem['status'] ?? 'Não informado');
        $porPrioridade = $this->contarPor($ordensPeriodo, fn(array $ordem): string => $ordem['prioridade'] ?? 'Não informada');
        $porTipo = $this->contarPor($ordensPeriodo, fn(array $ordem): string => $ordem['tipo_manutencao'] ?? 'Não informado');
        $falhasCorretivasPeriodo = count(array_filter($corretivas, function (array $ordem) use ($inicioPeriodo, $fimPeriodo): bool {
            $abertura = $this->dataOpcional($ordem['data_abertura'] ?? null);

            return $abertura !== null && $abertura >= $inicioPeriodo && $abertura <= $fimPeriodo;
        }));
        $totalPreventivasConcluidas = count(array_filter(
            $agendamentosVencidosOuExecutados,
            fn(array $agendamento): bool => ($agendamento['status_agendamento'] ?? null) === 'Concluído'
        ));

        $mtbfGlobal = array_values(array_filter(array_map(
            fn(array $maquina): ?float => $maquina['mtbf_horas'],
            $maquinasComIndicadores
        ), fn(?float $horas): bool => $horas !== null));
        $horasParadasJanela = array_sum(array_map(
            fn(array $maquina): float => $maquina['horas_paradas_30_dias'],
            $maquinasComIndicadores
        ));

        $acimaDoLimite = array_values(array_filter(
            $maquinasComIndicadores,
            fn(array $maquina): bool => $maquina['classificacao_inoperacao'] === 'Acima do limite de inoperação permitido'
        ));

        return [
            'mtbf' => [
                'horas' => $this->media($mtbfGlobal),
                'intervalos' => count($intervalosMtbf),
                'falhas_corretivas' => $falhasCorretivasPeriodo,
            ],
            'mttr' => [
                'horas' => $this->media($temposReparo),
                'atendimentos_concluidos' => count($temposReparo),
            ],
            'paradas' => [
                'quantidade' => count($ordensParadaPeriodo),
                'minutos' => (int) round(array_sum(array_map(
                    fn(array $ordem): float => $this->horasSobrepostas($ordem, $inicioPeriodo, $fimPeriodo) * 60,
                    $ordensParadaPeriodo
                ))),
                'horas_ultimos_30_dias' => round($horasParadasJanela, 2),
                'janela_dias' => self::JANELA_INOPERACAO_DIAS,
            ],
            'ordens' => [
                'total' => count($ordensPeriodo),
                'por_status' => $porStatus,
                'por_prioridade' => $porPrioridade,
                'por_tipo' => $porTipo,
            ],
            'preventivas' => [
                'total' => count($agendamentosPeriodo),
                'concluidas' => $totalPreventivasConcluidas,
                'em_andamento' => count(array_filter(
                    $agendamentosPeriodo,
                    fn(array $agendamento): bool => ($agendamento['status_agendamento'] ?? null) === 'Em Andamento'
                )),
                'percentual_concluido' => $agendamentosVencidosOuExecutados === []
                    ? null
                    : round($totalPreventivasConcluidas / count($agendamentosVencidosOuExecutados) * 100, 1),
            ],
            'maquinas' => [
                'total' => count($maquinas),
                'ativas' => count($maquinasAtivas),
                'operacionais' => $maquinasOperacionais,
                'disponibilidade_percentual' => $maquinasAtivas === []
                    ? null
                    : round($maquinasOperacionais / count($maquinasAtivas) * 100, 1),
                'por_maquina' => $maquinasComIndicadores,
                'acima_limite' => $acimaDoLimite,
            ],
        ];
    }

    private function horasSobrepostas(array $ordem, DateTimeImmutable $inicioJanela, DateTimeImmutable $fimJanela): float
    {
        $inicioParada = $this->dataOpcional($ordem['data_abertura'] ?? null);
        if ($inicioParada === null) {
            return 0.0;
        }

        $fimParada = $this->dataOpcional($ordem['data_fechamento'] ?? null);
        if ($fimParada === null) {
            $duracaoHoras = (float) ($ordem['tempo_parada_horas'] ?? 0);
            if (($ordem['status'] ?? null) === 'Concluída' && $duracaoHoras > 0) {
                $fimParada = $inicioParada->modify('+' . (int) round($duracaoHoras * 3600) . ' seconds');
            } else {
                $fimParada = $fimJanela;
            }
        }
        if ($fimParada < $inicioParada) {
            return 0.0;
        }

        $inicioEfetivo = $inicioParada > $inicioJanela ? $inicioParada : $inicioJanela;
        $fimEfetivo = $fimParada < $fimJanela ? $fimParada : $fimJanela;

        if ($fimEfetivo <= $inicioEfetivo) {
            return 0.0;
        }

        return ($fimEfetivo->getTimestamp() - $inicioEfetivo->getTimestamp()) / 3600;
    }

    private function contarPor(array $itens, callable $chave): array
    {
        $contagens = [];
        foreach ($itens as $item) {
            $valor = $chave($item);
            $contagens[$valor] = ($contagens[$valor] ?? 0) + 1;
        }

        return $contagens;
    }

    private function media(array $valores): ?float
    {
        return $valores === [] ? null : round(array_sum($valores) / count($valores), 2);
    }

    private function data(DateTimeInterface $data): DateTimeImmutable
    {
        return DateTimeImmutable::createFromInterface($data);
    }

    private function dataOpcional(mixed $data): ?DateTimeImmutable
    {
        if ($data === null || $data === '') {
            return null;
        }
        if ($data instanceof DateTimeInterface) {
            return $this->data($data);
        }

        return new DateTimeImmutable((string) $data);
    }
}
