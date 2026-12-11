@extends('layouts.app')

@section('title', 'Histórico de máquinas - PITAYA Control')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/historico.css') }}">
@endpush

@section('content')
    <header class="page-header page-header--section">
        <div>
            <p class="page-eyebrow">AUDITORIA OPERACIONAL</p>
            <h1>Histórico de Máquinas</h1>
            <p class="page-description">Linha do tempo de eventos e mudanças de status registradas nas Ordens de Serviço.</p>
        </div>
    </header>

    @if($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="GET" action="{{ route('historico.index') }}" class="card history-filter-card">
        <div class="form-grid">
            <div class="form-field">
                <label for="id_maquina">Máquina</label>
                <select id="id_maquina" name="id_maquina">
                    <option value="">Todas as máquinas</option>
                    @foreach($maquinas as $maquina)
                        <option value="{{ $maquina->id_maquina }}" {{ request('id_maquina') == $maquina->id_maquina ? 'selected' : '' }}>
                            {{ $maquina->codigo_tag }} — {{ $maquina->nome_maquina }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-field">
                <label for="id_setor">Setor</label>
                <select id="id_setor" name="id_setor">
                    <option value="">Todos os setores</option>
                    @foreach($setores as $setor)
                        <option value="{{ $setor->id_setor }}" {{ request('id_setor') == $setor->id_setor ? 'selected' : '' }}>{{ $setor->nome_setor }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-field">
                <label for="tipo_evento">Tipo de evento/manutenção</label>
                <select id="tipo_evento" name="tipo_evento">
                    <option value="">Todos os eventos</option>
                    @foreach($tiposEvento as $tipoEvento)
                        <option value="{{ $tipoEvento }}" {{ request('tipo_evento') === $tipoEvento ? 'selected' : '' }}>{{ $tipoEvento }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-field">
                <label for="data_inicial">Data inicial</label>
                <input type="date" id="data_inicial" name="data_inicial" value="{{ request('data_inicial') }}">
            </div>
            <div class="form-field">
                <label for="data_final">Data final</label>
                <input type="date" id="data_final" name="data_final" value="{{ request('data_final') }}">
            </div>
        </div>
        <div class="form-actions">
            <button type="submit">Filtrar histórico</button>
            <a class="button button-filter-clear" href="{{ route('historico.index') }}">Limpar filtros</a>
        </div>
    </form>

    <section class="history-timeline" aria-label="Eventos de manutenção">
        @forelse($registros as $item)
            @php
                $tipoEvento = str_starts_with($item->historico?->observacao ?? '', 'Troca de peça:')
                    ? 'Troca de Peça'
                    : ($item->ordemServico?->tipoManutencao?->nome_manutencao ?? 'Evento de OS');
            @endphp
            <article class="card history-event-card">
                <header class="history-event-header">
                    <div>
                        <span class="badge history-event-type">{{ $tipoEvento }}</span>
                        <h2>{{ $item->maquina?->nome_maquina ?? 'Máquina não identificada' }}</h2>
                        <p class="text-muted">
                            TAG {{ $item->maquina?->codigo_tag ?? 'Não informado' }}
                            @if($item->maquina?->setor)
                                · {{ $item->maquina->setor->nome_setor }}
                            @endif
                        </p>
                    </div>
                    <time datetime="{{ $item->historico?->data_modificacao?->toIso8601String() }}">
                        {{ $item->historico?->data_modificacao?->format('d/m/Y H:i') ?? 'Data indisponível' }}
                    </time>
                </header>

                <div class="history-status-flow">
                    <span class="badge">{{ $item->historico?->status_anterior ?? '—' }}</span>
                    <span class="history-arrow" aria-hidden="true">→</span>
                    <span class="badge badge-warning">{{ $item->historico?->status_atual ?? '—' }}</span>
                    <a class="table-link" href="{{ route('ordens.show', $item->id_ordem_servico) }}">OS #{{ $item->id_ordem_servico }}</a>
                </div>

                @if($item->historico?->observacao)
                    <p class="history-event-note">{{ $item->historico->observacao }}</p>
                @endif
            </article>
        @empty
            <div class="card history-empty">
                <h2>Nenhum evento encontrado</h2>
                <p>Altere os filtros ou aguarde novos registros de manutenção.</p>
            </div>
        @endforelse
    </section>

    <div class="pagination-wrap">{{ $registros->links() }}</div>
@endsection
