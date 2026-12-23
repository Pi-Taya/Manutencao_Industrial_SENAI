<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AgendaPreventiva;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

final class AgendaService
{
    public const PERFIS_CADASTRAR_AGENDA = ['PCM', 'Gestor', 'Administrador'];
    public const PERFIS_VER_AGENDA = ['PCM', 'Gestor', 'Administrador', 'Técnico'];
    public const TIPOS = ['Preventiva', 'Preditiva'];

    private const TRANSICOES = [
        'Agendado' => ['Em Andamento', 'Cancelado'],
        'Em Andamento' => ['Concluído', 'Cancelado'],
        'Concluído' => [],
        'Cancelado' => [],
    ];

    public function perfilPodeCadastrar(string $perfil): bool
    {
        return in_array($perfil, self::PERFIS_CADASTRAR_AGENDA, true);
    }

    public function perfilPodeVer(string $perfil): bool
    {
        return in_array($perfil, self::PERFIS_VER_AGENDA, true);
    }

    public function validarAgendamento(array $dados): array
    {
        $erros = [];

        foreach (['id_maquina', 'data_agendamento', 'hora_agendamento', 'id_tecnico_previsto'] as $campo) {
            if (!isset($dados[$campo]) || trim((string) $dados[$campo]) === '') {
                $erros[$campo] = 'Este campo é obrigatório.';
            }
        }

        if (!in_array($dados['tipo'] ?? null, self::TIPOS, true)) {
            $erros['tipo'] = 'Selecione Preventiva ou Preditiva.';
        }

        if ($erros !== []) {
            throw ValidationException::withMessages($erros);
        }

        return $dados;
    }

    public function diasComManutencao(int $ano, int $mes): array
    {
        $inicio = CarbonImmutable::create($ano, $mes, 1)->startOfMonth();
        $fim = $inicio->endOfMonth();

        return AgendaPreventiva::query()
            ->whereBetween('data_agendamento', [$inicio->toDateString(), $fim->toDateString()])
            ->where('status_agendamento', '!=', 'Cancelado')
            ->pluck('data_agendamento')
            ->map(fn($data) => CarbonImmutable::parse($data)->toDateString())
            ->countBy()
            ->all();
    }

    public function agendaDaData(string|\DateTimeInterface $data): Collection
    {
        $dataSelecionada = CarbonImmutable::parse($data)->toDateString();

        return AgendaPreventiva::with(['maquina.setor', 'tecnicoPrevisto', 'responsavel'])
            ->whereDate('data_agendamento', $dataSelecionada)
            ->orderBy('hora_agendamento')
            ->get();
    }

    public function statusAgendamento(): array
    {
        return array_keys(self::TRANSICOES);
    }

    public function proximosStatus(string $statusAtual): array
    {
        return self::TRANSICOES[$statusAtual] ?? [];
    }

    public function transitar(AgendaPreventiva $agendamento, string $novoStatus): AgendaPreventiva
    {
        if (!in_array($novoStatus, self::TRANSICOES[$agendamento->status_agendamento] ?? [], true)) {
            throw new InvalidArgumentException('A transição de status do agendamento não é permitida.');
        }

        $agendamento->update(['status_agendamento' => $novoStatus]);

        return $agendamento->refresh();
    }
}
