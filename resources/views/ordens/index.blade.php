@extends('layouts.app')

@section('title', 'Ordens de Serviço - PITAYA Control')

@section('content')
    <header class="page-header">
        <h1>Painel de Ordens de Serviço</h1>
        <div class="page-actions">
            @if(in_array(auth()->user()->perfil->tipo_perfil ?? '', ['PCM', 'Gestor', 'Administrador']))
                <a class="button" href="{{ route('ordens.create') }}">Abrir OS a partir de Chamado</a>
            @endif
        </div>
    </header>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <form action="{{ route('ordens.index') }}" method="GET" class="card filter-card">
        <h2 class="filter-heading">FILTROS DE ORDENS DE SERVIÇO</h2>
        <div class="form-grid">
            <div class="form-field">
                <label for="status">Status</label>
                <select name="status" id="status">
                    <option value="">Todos</option>
                    @foreach(['Aberta', 'Aguardando Aprovação', 'Em Andamento', 'Aguardando Peça', 'Aguardando Validação', 'Concluída', 'Cancelada'] as $st)
                        <option value="{{ $st }}" {{ request('status') == $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-field">
                <label for="id_status_prioridade">Prioridade</label>
                <select name="id_status_prioridade" id="id_status_prioridade">
                    <option value="">Todas</option>
                    @foreach($prioridades as $prio)
                        <option value="{{ $prio->id_status_prioridade }}" {{ request('id_status_prioridade') == $prio->id_status_prioridade ? 'selected' : '' }}>{{ $prio->nome_prioridade }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit">Filtrar</button>
            <a class="button button-filter-clear" href="{{ route('ordens.index') }}">Limpar</a>
        </div>
    </form>

    <div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th># OS</th>
                <th>Máquina</th>
                <th>Tipo</th>
                <th>Prioridade</th>
                <th>Solicitante</th>
                <th>Técnicos Alocados</th>
                <th>Status</th>
                <th>Abertura</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
            @forelse($ordens as $os)
                <tr>
                    <td><strong>#{{ $os->id_ordem_servico }}</strong></td>
                    <td>{{ $os->maquina->nome_maquina ?? 'Não informado' }}</td>
                    <td>{{ $os->tipoManutencao->nome_manutencao ?? 'Não informado' }}</td>
                    <td><span class="badge {{ ($os->prioridade->nome_prioridade ?? '') === 'Crítica' ? 'badge-critical' : '' }}">{{ $os->prioridade->nome_prioridade ?? 'Padrão' }}</span></td>
                    <td>{{ $os->solicitante->nome_usuario ?? 'Não informado' }}</td>
                    <td>
                        @if($os->tecnicos->count() > 0)
                            {{ $os->tecnicos->pluck('nome_usuario')->join(', ') }}
                        @else
                            <em>Não alocado</em>
                        @endif
                    </td>
                    <td>
                        <span class="badge badge-warning">{{ $os->status }}</span>
                        @if($os->parou_producao)
                            <span class="badge badge-danger">Parada</span>
                        @endif
                    </td>
                    <td>{{ $os->data_abertura?->format('d/m/Y H:i') ?? 'Não informado' }}</td>
                    <td>
                        <a class="table-link" href="{{ route('ordens.show', $os->id_ordem_servico) }}">Ver detalhes / gerenciar</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td class="empty-state" colspan="9">
                        Nenhuma Ordem de Serviço encontrada.
                        <a class="table-link" href="{{ route('ordens.index') }}">Limpar filtros</a>
                        @if(in_array(auth()->user()->perfil->tipo_perfil ?? '', ['PCM', 'Gestor', 'Administrador']))
                            <a class="table-link" href="{{ route('ordens.create') }}">Abrir OS a partir de Chamado</a>
                        @endif
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
    </div>

    <div class="pagination-wrap">{{ $ordens->links() }}</div>
@endsection