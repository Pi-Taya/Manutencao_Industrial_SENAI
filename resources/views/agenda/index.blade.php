@extends('layouts.app')

@section('title', 'Agenda de Manutenção - PITAYA Control')

@section('content')
    @php
        $hojeSelecionado = $dataSelecionada->isToday();
        $mesAnterior = $mes->subMonth()->toDateString();
        $proximoMes = $mes->addMonth()->toDateString();
    @endphp

    <header class="page-header">
        <div>
            <p class="page-eyebrow">Planejamento de manutenção</p>
            <h1>Agenda de Manutenção</h1>
        </div>
        @if ($podeCadastrar)
            <a class="button" href="{{ route('agenda.create') }}">+ Novo agendamento</a>
        @endif
    </header>

    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            @foreach ($errors->all() as $erro)
                <p>{{ $erro }}</p>
            @endforeach
        </div>
    @endif

    <section class="card agenda-calendar-card" aria-label="Calendário mensal de manutenção">
        <div class="agenda-calendar-header">
            <a class="btn-outline" href="{{ route('agenda.index', ['data' => $mesAnterior]) }}" aria-label="Mês anterior">‹</a>
            <h2>{{ $mes->locale('pt_BR')->translatedFormat('F Y') }}</h2>
            <a class="btn-outline" href="{{ route('agenda.index', ['data' => $proximoMes]) }}" aria-label="Próximo mês">›</a>
        </div>

        <div class="agenda-calendar-grid agenda-calendar-weekdays" aria-hidden="true">
            @foreach (['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'] as $diaSemana)
                <span>{{ $diaSemana }}</span>
            @endforeach
        </div>
        <div class="agenda-calendar-grid">
            @foreach ($diasCalendario as $dia)
                @if ($dia === null)
                    <span class="agenda-calendar-empty" aria-hidden="true"></span>
                @else
                    @php
                        $dataDoDia = $mes->setDay($dia);
                        $chaveData = $dataDoDia->toDateString();
                        $quantidade = $diasComManutencao[$chaveData] ?? 0;
                        $classesDia = ['agenda-calendar-day'];
                        if ($quantidade > 0) $classesDia[] = 'has-maintenance';
                        if ($chaveData === $dataSelecionada->toDateString()) $classesDia[] = 'is-selected';
                        if ($dataDoDia->isToday()) $classesDia[] = 'is-today';
                    @endphp
                    <a class="{{ implode(' ', $classesDia) }}"
                        href="{{ route('agenda.index', ['data' => $chaveData]) }}"
                        aria-label="{{ $dataDoDia->format('d/m/Y') }}{{ $quantidade ? ', ' . $quantidade . ' agendamento(s)' : '' }}"
                        @if ($chaveData === $dataSelecionada->toDateString()) aria-current="date" @endif>
                        <span>{{ $dia }}</span>
                        @if ($quantidade > 0)
                            <small>{{ $quantidade }} {{ $quantidade === 1 ? 'manutenção' : 'manutenções' }}</small>
                        @endif
                    </a>
                @endif
            @endforeach
        </div>
    </section>

    <section class="card agenda-day-card">
        <header class="agenda-day-header">
            <div>
                <p class="page-eyebrow">{{ $hojeSelecionado ? 'HOJE' : 'DATA SELECIONADA ' . $dataSelecionada->format('d/m/Y') }}</p>
                <h2>{{ $dataSelecionada->format('d/m/Y') }}</h2>
            </div>
            <span class="badge">{{ $agendamentos->count() }} {{ $agendamentos->count() === 1 ? 'agendamento' : 'agendamentos' }}</span>
        </header>

        @if ($agendamentos->isEmpty())
            <p class="empty-state">
                Nenhuma manutenção agendada para esta data.
                @if ($podeCadastrar)
                    <a class="table-link" href="{{ route('agenda.create') }}">Criar agendamento para esta data</a>
                @endif
            </p>
        @else
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Horário</th>
                            <th>Tipo</th>
                            <th>Máquina / Setor</th>
                            <th>Técnico previsto</th>
                            <th>Responsável pelo registro</th>
                            <th>Status</th>
                            <th>Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($agendamentos as $agendamento)
                            @php($proximos = $proximosStatus($agendamento->status_agendamento))
                            <tr>
                                <td>{{ substr($agendamento->hora_agendamento, 0, 5) }}</td>
                                <td>{{ $agendamento->tipo }}</td>
                                <td>
                                    {{ $agendamento->maquina?->codigo_tag }} — {{ $agendamento->maquina?->nome_maquina }}
                                    <br><small>{{ $agendamento->maquina?->setor?->nome_setor ?? 'Sem setor' }}</small>
                                </td>
                                <td>{{ $agendamento->tecnicoPrevisto?->nome_usuario ?? 'Não informado' }}</td>
                                <td>{{ $agendamento->responsavel?->nome_usuario ?? 'Não informado' }}</td>
                                <td><span class="badge {{ $agendamento->status_agendamento === 'Concluído' ? 'badge-success' : (in_array($agendamento->status_agendamento, ['Cancelado'], true) ? 'badge-danger' : 'badge-warning') }}">{{ $agendamento->status_agendamento }}</span></td>
                                <td>
                                    @if ($proximos !== [])
                                        <form action="{{ route('agenda.status', $agendamento) }}" method="POST" class="agenda-status-form"
                                            @if (in_array('Cancelado', $proximos, true))
                                                data-confirm-title="Cancelar agendamento"
                                                data-confirm-message="Deseja cancelar este agendamento?"
                                                data-confirm-tone="danger"
                                                data-confirm-accept="Cancelar agendamento"
                                            @endif>
                                            @csrf
                                            @method('PATCH')
                                            <select name="status_agendamento" aria-label="Próximo status do agendamento">
                                                @foreach ($proximos as $status)
                                                    <option value="{{ $status }}">{{ $status }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="btn-inline-action">Atualizar</button>
                                        </form>
                                    @else
                                        <span class="text-muted">Sem ações</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
