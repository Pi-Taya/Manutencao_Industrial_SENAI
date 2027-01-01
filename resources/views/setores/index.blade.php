@extends('layouts.app')

@section('title', 'Setores - PITAYA Control')

@section('content')
    <header class="page-header">
        <h1>Setores Fabris</h1>
        <div class="page-actions"><a class="button" href="{{ route('setores.create') }}">Cadastrar novo setor</a></div>
    </header>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('warning'))<div class="alert alert-warning">{{ session('warning') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

    <form method="GET" action="{{ route('setores.index') }}" class="card filter-card">
        <h2 class="filter-heading">FILTROS DE SETORES</h2>
        <div class="form-grid">
            <div class="form-field">
                <label for="search">Busca por nome ou descrição</label>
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
        <div class="form-actions"><button type="submit">Filtrar</button><a class="button button-filter-clear" href="{{ route('setores.index') }}">Limpar</a></div>
    </form>

    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>ID</th><th>Nome do setor</th><th>Descrição</th><th>Status</th><th>Ações</th></tr></thead>
            <tbody>
                @forelse($setores as $setor)
                    <tr>
                        <td>{{ $setor->id_setor }}</td>
                        <td>{{ $setor->nome_setor }}</td>
                        <td>{{ $setor->descricao ?? 'Sem descrição' }}</td>
                        <td><span class="badge {{ $setor->status ? 'badge-success' : 'badge-danger' }}">{{ $setor->status ? 'Ativo' : 'Inativo' }}</span></td>
                        <td>
                            <a class="table-link" href="{{ route('setores.edit', $setor->id_setor) }}">Editar</a>
                            <form action="{{ route('setores.status', $setor->id_setor) }}" method="POST" class="inline-form"
                                data-confirm-title="{{ $setor->status ? 'Inativar setor' : 'Reativar setor' }}"
                                data-confirm-message="{{ $setor->status ? 'Confirma a inativação deste setor? Máquinas ativas vinculadas impedem a ação.' : 'Confirma a reativação deste setor?' }}"
                                data-confirm-tone="{{ $setor->status ? 'danger' : 'normal' }}"
                                data-confirm-accept="{{ $setor->status ? 'Inativar' : 'Reativar' }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="{{ $setor->status ? 0 : 1 }}">
                                <button type="submit" class="{{ $setor->status ? 'btn-danger' : 'btn-secondary' }}">{{ $setor->status ? 'Inativar' : 'Reativar' }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td class="empty-state" colspan="5">Nenhum setor cadastrado.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $setores->links() }}</div>
@endsection
