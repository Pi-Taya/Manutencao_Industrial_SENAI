<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AgendaPreventiva;
use App\Models\Maquina;
use App\Models\User;
use App\Services\AgendaService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class AgendaController extends Controller
{
    public function __construct(private readonly AgendaService $agendaService)
    {
    }

    public function index(Request $request): View
    {
        $perfil = Auth::user()->perfil->tipo_perfil ?? '';
        abort_unless($this->agendaService->perfilPodeVer($perfil), 403);

        $dados = $request->validate([
            'data' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $dataSelecionada = CarbonImmutable::parse($dados['data'] ?? now()->toDateString());
        $mes = $dataSelecionada->startOfMonth();
        $deslocamentoInicial = $mes->dayOfWeekIso - 1;
        $diasNoMes = $mes->daysInMonth;
        $diasCalendario = array_merge(
            array_fill(0, $deslocamentoInicial, null),
            range(1, $diasNoMes)
        );
        $diasCalendario = array_pad($diasCalendario, (int) (ceil(count($diasCalendario) / 7) * 7), null);

        return view('agenda.index', [
            'dataSelecionada' => $dataSelecionada,
            'mes' => $mes,
            'diasCalendario' => $diasCalendario,
            'diasComManutencao' => $this->agendaService->diasComManutencao($mes->year, $mes->month),
            'agendamentos' => $this->agendaService->agendaDaData($dataSelecionada),
            'proximosStatus' => fn(string $status) => $this->agendaService->proximosStatus($status),
            'podeCadastrar' => $this->agendaService->perfilPodeCadastrar($perfil),
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless(
            $this->agendaService->perfilPodeCadastrar(Auth::user()->perfil->tipo_perfil ?? ''),
            403
        );

        $dados = $request->validate([
            'tipo' => ['nullable', 'in:Preventiva,Preditiva'],
            'id_maquina' => ['nullable', 'integer', 'exists:maquinas,id_maquina'],
        ]);
        $maquinas = Maquina::with('setor')->where('status', true)->orderBy('nome_maquina')->get();
        $tecnicosDisponiveis = User::where('status', true)
            ->whereHas('perfil', fn($consulta) => $consulta->where('tipo_perfil', 'Técnico'))
            ->orderBy('nome_usuario')
            ->get();

        return view('agenda.create', [
            'maquinas' => $maquinas,
            'tecnicosDisponiveis' => $tecnicosDisponiveis,
            'tipoSelecionado' => $dados['tipo'] ?? 'Preventiva',
            'maquinaSelecionada' => $dados['id_maquina'] ?? null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(
            $this->agendaService->perfilPodeCadastrar(Auth::user()->perfil->tipo_perfil ?? ''),
            403
        );

        $dados = $request->validate([
            'tipo' => ['required', 'in:Preventiva,Preditiva'],
            'id_maquina' => ['required', 'integer', 'exists:maquinas,id_maquina'],
            'data_agendamento' => ['required', 'date_format:Y-m-d'],
            'hora_agendamento' => ['required', 'date_format:H:i'],
            'id_tecnico_previsto' => ['required', 'integer', 'exists:users,id_usuario'],
        ], [
            'id_maquina.required' => 'Selecione uma máquina.',
            'data_agendamento.required' => 'Informe a data do agendamento.',
            'hora_agendamento.required' => 'Informe o horário do agendamento.',
            'id_tecnico_previsto.required' => 'Selecione o técnico previsto.',
        ]);
        $this->agendaService->validarAgendamento($dados);

        $maquinaAtiva = Maquina::whereKey($dados['id_maquina'])->where('status', true)->exists();
        if (!$maquinaAtiva) {
            throw ValidationException::withMessages([
                'id_maquina' => 'Selecione uma máquina ativa.',
            ]);
        }

        $tecnicoAtivo = User::whereKey($dados['id_tecnico_previsto'])
            ->where('status', true)
            ->whereHas('perfil', fn($consulta) => $consulta->where('tipo_perfil', 'Técnico'))
            ->exists();
        if (!$tecnicoAtivo) {
            throw ValidationException::withMessages([
                'id_tecnico_previsto' => 'Selecione um técnico ativo.',
            ]);
        }

        $agendamento = DB::transaction(fn() => AgendaPreventiva::create([
            ...$dados,
            'id_responsavel' => Auth::id(),
            'status_agendamento' => 'Agendado',
        ]));

        return redirect()->route('agenda.index', ['data' => $agendamento->data_agendamento->toDateString()])
            ->with('success', 'Agendamento criado com sucesso.');
    }

    public function atualizarStatus(Request $request, AgendaPreventiva $agendamento): RedirectResponse
    {
        abort_unless(
            $this->agendaService->perfilPodeVer(Auth::user()->perfil->tipo_perfil ?? ''),
            403
        );
        if ((Auth::user()->perfil->tipo_perfil ?? '') === 'Técnico'
            && (int) $agendamento->id_tecnico_previsto !== (int) Auth::id()) {
            abort(403, 'Técnicos podem atualizar somente os agendamentos previstos para eles.');
        }

        $dados = $request->validate([
            'status_agendamento' => ['required', 'in:' . implode(',', $this->agendaService->statusAgendamento())],
        ]);

        try {
            DB::transaction(fn() => $this->agendaService->transitar(
                $agendamento->newQuery()->whereKey($agendamento->getKey())->lockForUpdate()->firstOrFail(),
                $dados['status_agendamento']
            ));
        } catch (InvalidArgumentException $erro) {
            throw ValidationException::withMessages(['status_agendamento' => $erro->getMessage()]);
        }

        return back()->with('success', 'Status do agendamento atualizado.');
    }
}
