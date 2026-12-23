@extends('layouts.app')

@section('title', 'Detalhes do Histórico - PITAYA Control')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/historico.css') }}">
@endpush

@section('content')
    @php
        $historico = $registro->historico;
        $ordem = $registro->ordemServico;
        $maquina = $registro->maquina;
        $tipoEvento = str_starts_with($historico?->observacao ?? '', 'Troca de peça:')
            ? 'Troca de Peça'
            : ($ordem?->tipoManutencao?->nome_manutencao ?? 'Evento de OS');
    @endphp

    <header class="page-header page-header--section">
        <div>
            <p class="page-eyebrow">Auditoria operacional</p>
            <h1>Detalhes do Histórico</h1>
            <p class="page-description">{{ $tipoEvento }} · Registro #{{ $historico?->id_historico ?? $registro->id_armazena }}</p>
        </div>
        <a class="btn-secondary" href="{{ route('historico.index', request()->query()) }}">Voltar ao histórico</a>
    </header>

    <section class="history-timeline" aria-label="Detalhes do evento de manutenção">
        <article class="card history-event-card">
            <header class="history-event-header">
                <div>
                    <span class="badge history-event-type">{{ $tipoEvento }}</span>
                    <h2>{{ $maquina?->nome_maquina ?? 'Máquina não identificada' }}</h2>
                    <p class="text-muted">
                        TAG {{ $maquina?->codigo_tag ?? 'Não informada' }}
                        · Setor {{ $maquina?->setor?->nome_setor ?? 'Não informado' }}
                    </p>
                </div>
                <time datetime="{{ $historico?->data_modificacao?->toIso8601String() }}">
                    {{ $historico?->data_modificacao?->format('d/m/Y H:i:s') ?? 'Data indisponível' }}
                </time>
            </header>

            <div class="history-status-flow">
                <span>Status anterior: <strong>{{ $historico?->status_anterior ?? '—' }}</strong></span>
                <span class="history-arrow" aria-hidden="true">→</span>
                <span>Status atual: <strong>{{ $historico?->status_atual ?? '—' }}</strong></span>
            </div>

            @if ($historico?->observacao)
                <p class="history-event-note">{{ $historico->observacao }}</p>
            @endif
        </article>
    </section>

    @if ($ordem)
        <section class="card details-card">
            <h2>Ordem de Serviço #{{ $ordem->id_ordem_servico }}</h2>
            <dl class="details-list">
                <dt>Status da OS</dt>
                <dd>{{ $ordem->status }}</dd>
                <dt>Prioridade</dt>
                <dd>{{ $ordem->prioridade?->nome_prioridade ?? 'Não informada' }}</dd>
                <dt>Tipo de manutenção</dt>
                <dd>{{ $ordem->tipoManutencao?->nome_manutencao ?? 'Não informado' }}</dd>
                <dt>Solicitante</dt>
                <dd>{{ $ordem->solicitante?->nome_usuario ?? 'Não informado' }}</dd>
                <dt>Descrição da falha</dt>
                <dd>{{ $ordem->descricao_falha }}</dd>
            </dl>
            <a class="table-link" href="{{ route('ordens.show', $ordem->id_ordem_servico) }}">Abrir Ordem de Serviço</a>
        </section>

        <section class="card details-card">
            <h2>Técnicos alocados</h2>
            @if ($ordem->tecnicos->isNotEmpty())
                <ul class="detail-list">
                    @foreach ($ordem->tecnicos as $tecnico)
                        <li>{{ $tecnico->nome_usuario }} — {{ $tecnico->especialidade ?? 'Geral' }}</li>
                    @endforeach
                </ul>
            @else
                <p class="text-muted">Nenhum técnico alocado a esta OS.</p>
            @endif
        </section>

        <section class="card details-card">
            <h2>Peças registradas na OS</h2>
            @if ($ordem->pecas->isNotEmpty())
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr><th>Código</th><th>Peça</th><th>Quantidade utilizada</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($ordem->pecas as $peca)
                                <tr>
                                    <td>{{ $peca->codigo_item }}</td>
                                    <td>{{ $peca->nome_peca }}</td>
                                    <td>{{ $peca->pivot->quantidade_utilizada }} {{ $peca->unidade_medida }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-muted">Nenhuma peça vinculada à OS.</p>
            @endif
        </section>

        @if ($ordem->parecer)
            <section class="card details-card">
                <h2>Parecer Técnico</h2>
                <dl class="details-list">
                    <dt>Condição pós-reparo</dt>
                    <dd>{{ $ordem->parecer->condicao_pos_reparo }}</dd>
                    <dt>Laudo</dt>
                    <dd>{{ $ordem->parecer->descricao_laudo }}</dd>
                    <dt>Registrado em</dt>
                    <dd>{{ $ordem->parecer->data_registro?->format('d/m/Y H:i') ?? 'Não informado' }}</dd>
                </dl>
            </section>
        @endif
    @endif
@endsection
