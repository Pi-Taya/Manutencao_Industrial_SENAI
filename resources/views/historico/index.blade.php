@extends('layouts.app')

@section('title', 'Histórico de máquinas - PITAYA Control')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/historico.css') }}">
@endpush

@section('content')
    <header class="page-header page-header--section">
        <div>
            <p class="page-eyebrow">Auditoria operacional</p>
            <h1>Histórico de Máquinas</h1>
            <p class="page-description">Consulte eventos de manutenção e mudanças de status registrados para cada máquina.</p>
        </div>
    </header>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="GET" action="{{ route('historico.index') }}" class="card history-filter-card">
        <h2 class="filter-heading">FILTROS DO HISTÓRICO</h2>
        <div class="form-grid">
            <div class="form-field">
                <label for="busca">Buscar máquina</label>
                <input type="search" id="busca" name="busca" value="{{ request('busca') }}" placeholder="TAG, nome ou ID">
            </div>
            <div class="form-field">
                <label for="id_maquina">Máquina</label>
                <select id="id_maquina" name="id_maquina">
                    <option value="">Todas as máquinas</option>
                    @foreach ($maquinas as $maquina)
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
                    @foreach ($setores as $setor)
                        <option value="{{ $setor->id_setor }}" {{ request('id_setor') == $setor->id_setor ? 'selected' : '' }}>
                            {{ $setor->nome_setor }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-field">
                <label for="tipo_evento">Tipo de evento/manutenção</label>
                <select id="tipo_evento" name="tipo_evento">
                    <option value="">Todos os eventos</option>
                    @foreach ($tiposEvento as $tipoEvento)
                        <option value="{{ $tipoEvento }}" {{ request('tipo_evento') === $tipoEvento ? 'selected' : '' }}>
                            {{ $tipoEvento }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="form-field">
                <label for="status">Status atual</label>
                <select id="status" name="status">
                    <option value="">Todos os status</option>
                    @foreach ($statusDisponiveis as $status)
                        <option value="{{ $status }}" {{ request('status') === $status ? 'selected' : '' }}>
                            {{ $status }}
                        </option>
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
            <a class="btn-secondary" href="{{ route('historico.index') }}">Limpar filtros</a>
        </div>
    </form>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Data / hora</th>
                    <th>Ordem de Serviço</th>
                    <th>Máquina</th>
                    <th>Status anterior</th>
                    <th>Status atual</th>
                    <th>Prioridade</th>
                    <th>Ação</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($registros as $item)
                    <tr>
                        <td>{{ $item->historico?->data_modificacao?->format('d/m/Y H:i:s') ?? 'Data indisponível' }}</td>
                        <td>
                            @if ($item->ordemServico)
                                <a class="table-link" href="{{ route('ordens.show', $item->id_ordem_servico) }}">
                                    OS #{{ $item->id_ordem_servico }}
                                </a>
                            @else
                                —
                            @endif
                        </td>
                        <td>
                            {{ $item->maquina?->nome_maquina ?? 'Máquina não identificada' }}
                            <br><small>{{ $item->maquina?->codigo_tag ?? 'TAG não informada' }}</small>
                        </td>
                        <td>{{ $item->historico?->status_anterior ?? '—' }}</td>
                        <td><span class="badge badge-warning">{{ $item->historico?->status_atual ?? '—' }}</span></td>
                        <td>{{ $item->ordemServico?->prioridade?->nome_prioridade ?? '—' }}</td>
                        <td>
                            <a class="table-link" href="{{ route('historico.show', ['registro' => $item->id_armazena] + request()->query()) }}">
                                Ver detalhes
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="empty-state" colspan="7">
                            Nenhum registro de histórico encontrado para os filtros informados.
                            <a class="table-link" href="{{ route('historico.index') }}">Limpar filtros</a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination-wrap">{{ $registros->links() }}</div>
@endsection
