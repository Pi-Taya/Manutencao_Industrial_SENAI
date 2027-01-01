@extends('layouts.app')

@section('title', 'Modelos - PITAYA Control')

@section('content')
    <header class="page-header">
        <h1>Modelos de Equipamentos</h1>
        <div class="page-actions"><a class="button" href="{{ route('modelos.create') }}">Cadastrar novo modelo</a></div>
    </header>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('warning'))<div class="alert alert-warning">{{ session('warning') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

    <form method="GET" action="{{ route('modelos.index') }}" class="card filter-card">
        <h2 class="filter-heading">FILTROS DE MODELOS</h2>
        <div class="form-grid">
            <div class="form-field">
                <label for="search">Busca por modelo</label>
                <input type="search" id="search" name="search" value="{{ request('search') }}" placeholder="Digite para buscar">
            </div>
            <div class="form-field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">Todos</option>
                    <option value="ativo" {{ request('status') === 'ativo' ? 'selected' : '' }}>Ativos</option>
                    <option value="inativo" {{ request('status') === 'inativo' ? 'selected' : '' }}>Inativos</option>
                </select>
            </div>
        </div>
        <div class="form-actions"><button type="submit">Filtrar</button><a class="button button-filter-clear" href="{{ route('modelos.index') }}">Limpar</a></div>
    </form>

    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>ID</th><th>Nome do modelo</th><th>Fabricante</th><th>Especificações técnicas</th><th>Status</th><th>Ações</th></tr></thead>
            <tbody>
                @forelse($modelos as $modelo)
                    <tr>
                        <td>{{ $modelo->id_modelo }}</td>
                        <td>{{ $modelo->nome_modelo }}</td>
                        <td>{{ $modelo->fabricante->nome_fabricante ?? 'Não informado' }}</td>
                        <td>{{ $modelo->especificacoes_tecnicas ?? 'Sem especificações' }}</td>
                        <td><span class="badge {{ $modelo->status ? 'badge-success' : 'badge-danger' }}">{{ $modelo->status ? 'Ativo' : 'Inativo' }}</span></td>
                        <td>
                            <a class="table-link" href="{{ route('modelos.edit', $modelo->id_modelo) }}">Editar</a>
                            <form action="{{ route('modelos.status', $modelo->id_modelo) }}" method="POST" class="inline-form"
                                data-confirm-title="{{ $modelo->status ? 'Inativar modelo' : 'Reativar modelo' }}"
                                data-confirm-message="{{ $modelo->status ? 'Confirma a inativação? Máquinas ativas vinculadas impedem a ação.' : 'Confirma a reativação deste modelo?' }}"
                                data-confirm-tone="{{ $modelo->status ? 'danger' : 'normal' }}"
                                data-confirm-accept="{{ $modelo->status ? 'Inativar' : 'Reativar' }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="{{ $modelo->status ? 0 : 1 }}">
                                <button type="submit" class="{{ $modelo->status ? 'btn-danger' : 'btn-secondary' }}">{{ $modelo->status ? 'Inativar' : 'Reativar' }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td class="empty-state" colspan="6">Nenhum modelo cadastrado.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $modelos->links() }}</div>
@endsection
