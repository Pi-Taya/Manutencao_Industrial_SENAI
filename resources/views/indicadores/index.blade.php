@extends('layouts.app')

@section('title', 'Indicadores Operacionais - PITAYA Control')

@section('content')
    <header class="page-header">
        <div>
            <p class="page-eyebrow">Análise de desempenho</p>
            <h1>Indicadores Operacionais</h1>
        </div>
    </header>

    <form action="{{ route('indicadores.index') }}" method="GET" class="card filter-card">
        <div class="form-grid indicator-filters">
            <div class="form-field">
                <label for="inicio">Período inicial</label>
                <input type="date" id="inicio" name="inicio" value="{{ $filtros['inicio'] }}" required>
            </div>
            <div class="form-field">
                <label for="fim">Período final</label>
                <input type="date" id="fim" name="fim" value="{{ $filtros['fim'] }}" required>
            </div>
            <div class="form-field">
                <label for="id_maquina">Máquina</label>
                <select id="id_maquina" name="id_maquina">
                    <option value="">Todas as máquinas</option>
                    @foreach ($maquinas as $maquina)
                        <option value="{{ $maquina->id_maquina }}" {{ (string) $filtros['id_maquina'] === (string) $maquina->id_maquina ? 'selected' : '' }}>
                            {{ $maquina->codigo_tag }} — {{ $maquina->nome_maquina }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-field">
                <label for="id_setor">Setor</label>
                <select id="id_setor" name="id_setor">
                    <option value="">Todos os setores</option>
                    @foreach ($setores as $setor)
                        <option value="{{ $setor->id_setor }}" {{ (string) $filtros['id_setor'] === (string) $setor->id_setor ? 'selected' : '' }}>
                            {{ $setor->nome_setor }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-field">
                <label for="tipo">Tipo de manutenção</label>
                <select id="tipo" name="tipo">
                    <option value="">Todos os tipos</option>
                    @foreach ($tiposManutencao as $tipo)
                        <option value="{{ $tipo }}" {{ $filtros['tipo'] === $tipo ? 'selected' : '' }}>{{ $tipo }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit">Aplicar filtros</button>
            <a class="btn-secondary" href="{{ route('indicadores.index') }}">Limpar filtros</a>
        </div>
    </form>

    <p class="indicator-period">Período analisado: <strong>{{ \Carbon\CarbonImmutable::parse($filtros['inicio'])->format('d/m/Y') }}</strong> a <strong>{{ \Carbon\CarbonImmutable::parse($filtros['fim'])->format('d/m/Y') }}</strong></p>

    <section class="indicator-grid" aria-label="Resumo dos indicadores">
        <article class="card indicator-card">
            <p class="indicator-label">MTBF</p>
            <strong class="indicator-value">
                {{ $indicadores['mtbf']['horas'] !== null ? number_format($indicadores['mtbf']['horas'], 2, ',', '.') . ' h' : 'Sem intervalo' }}
            </strong>
            <p>Média entre falhas corretivas por máquina</p>
            <small>{{ $indicadores['mtbf']['falhas_corretivas'] }} falha(s), {{ $indicadores['mtbf']['intervalos'] }} intervalo(s) calculado(s)</small>
        </article>

        <article class="card indicator-card">
            <p class="indicator-label">MTTR</p>
            <strong class="indicator-value">
                {{ $indicadores['mttr']['horas'] !== null ? number_format($indicadores['mttr']['horas'], 2, ',', '.') . ' h' : 'Sem dados' }}
            </strong>
            <p>Tempo médio entre início do atendimento e conclusão</p>
            <small>{{ $indicadores['mttr']['atendimentos_concluidos'] }} OS concluída(s) com horários registrados</small>
        </article>

        <article class="card indicator-card">
            <p class="indicator-label">Paradas de produção</p>
            <strong class="indicator-value">{{ $indicadores['paradas']['quantidade'] }}</strong>
            <p>OS que registraram parada no período</p>
            <small>
                {{ intdiv($indicadores['paradas']['minutos'], 60) }} h
                {{ $indicadores['paradas']['minutos'] % 60 }} min de parada registrados
            </small>
        </article>

        <article class="card indicator-card">
            <p class="indicator-label">Manutenções preventivas / preditivas</p>
            <strong class="indicator-value">
                {{ $indicadores['preventivas']['percentual_concluido'] !== null ? number_format($indicadores['preventivas']['percentual_concluido'], 1, ',', '.') . '%' : 'Sem vencimentos' }}
            </strong>
            <p>Agendamentos vencidos ou em execução concluídos</p>
            <small>
                {{ $indicadores['preventivas']['concluidas'] }} concluída(s) de {{ $indicadores['preventivas']['total'] }} agendamento(s);
                {{ $indicadores['preventivas']['em_andamento'] }} em andamento
            </small>
        </article>

        <article class="card indicator-card">
            <p class="indicator-label">Disponibilidade atual de máquinas</p>
            <strong class="indicator-value">
                {{ $indicadores['maquinas']['disponibilidade_percentual'] !== null ? number_format($indicadores['maquinas']['disponibilidade_percentual'], 1, ',', '.') . '%' : 'Sem máquinas ativas' }}
            </strong>
            <p>Máquinas cadastradas ativas com estado operacional “Ativa”</p>
            <small>{{ $indicadores['maquinas']['operacionais'] }} operacionais de {{ $indicadores['maquinas']['ativas'] }} cadastradas ativas</small>
        </article>

        <article class="card indicator-card">
            <p class="indicator-label">Ordens de Serviço</p>
            <strong class="indicator-value">{{ $indicadores['ordens']['total'] }}</strong>
            <p>OS abertas no período selecionado</p>
            <small>
                {{ $indicadores['ordens']['por_status']['Concluída'] ?? 0 }} concluída(s) ·
                {{ $indicadores['ordens']['por_status']['Em Andamento'] ?? 0 }} em andamento
            </small>
        </article>
    </section>

    <div class="indicator-breakdowns">
        <section class="card">
            <h2>Ordens por status</h2>
            @if ($indicadores['ordens']['por_status'] === [])
                <p class="empty-state">Nenhuma OS encontrada para os filtros aplicados.</p>
            @else
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th>Status</th><th>Quantidade</th></tr></thead>
                        <tbody>
                            @foreach ($indicadores['ordens']['por_status'] as $status => $quantidade)
                                <tr><td>{{ $status }}</td><td>{{ $quantidade }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="card">
            <h2>Ordens por prioridade</h2>
            @if ($indicadores['ordens']['por_prioridade'] === [])
                <p class="empty-state">Sem dados de prioridade para o período.</p>
            @else
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th>Prioridade</th><th>Quantidade</th></tr></thead>
                        <tbody>
                            @foreach ($indicadores['ordens']['por_prioridade'] as $prioridade => $quantidade)
                                <tr><td>{{ $prioridade }}</td><td>{{ $quantidade }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="card indicator-machine-card">
            <h2>Máquinas, falhas e paradas no período</h2>
            @if ($indicadores['maquinas']['por_maquina']->isEmpty())
                <p class="empty-state">Nenhuma máquina encontrada para os filtros aplicados.</p>
            @else
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr><th>Máquina</th><th>Setor</th><th>Estado atual</th><th>OS</th><th>Paradas</th><th>Tempo parado</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($indicadores['maquinas']['por_maquina'] as $linha)
                                <tr>
                                    <td>{{ $linha['maquina']->codigo_tag }} — {{ $linha['maquina']->nome_maquina }}</td>
                                    <td>{{ $linha['maquina']->setor?->nome_setor ?? 'Não informado' }}</td>
                                    <td>{{ $linha['maquina']->statusMaquina?->estado_da_maquina ?? 'Não informado' }}</td>
                                    <td>{{ $linha['ordens'] }}</td>
                                    <td>{{ $linha['paradas'] }}</td>
                                    <td>{{ intdiv((int) $linha['tempo_parada_minutos'], 60) }} h {{ (int) $linha['tempo_parada_minutos'] % 60 }} min</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    <p class="indicator-footnote">
        MTBF considera intervalos entre OS corretivas não canceladas da mesma máquina. MTTR considera OS concluídas com início de atendimento e fechamento registrados.
        A disponibilidade é um retrato do estado atual das máquinas, não um cálculo de uptime histórico.
    </p>
@endsection
