@extends('layouts.app')

@section('title', 'Fabricantes - PITAYA Control')

@section('content')
    <header class="page-header">
        <h1>Fabricantes de Equipamentos</h1>
        <div class="page-actions"><a class="button" href="{{ route('fabricantes.create') }}">Cadastrar novo fabricante</a></div>
    </header>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('warning'))<div class="alert alert-warning">{{ session('warning') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

    <form method="GET" action="{{ route('fabricantes.index') }}" class="card filter-card">
        <h2 class="filter-heading">FILTROS DE FABRICANTES</h2>
        <div class="form-grid">
            <div class="form-field">
                <label for="search">Busca por fabricante</label>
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
        <div class="form-actions"><button type="submit">Filtrar</button><a class="button button-filter-clear" href="{{ route('fabricantes.index') }}">Limpar</a></div>
    </form>

    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>ID</th><th>Nome</th><th>Telefone</th><th>E-mail</th><th>Status</th><th>Ações</th></tr></thead>
            <tbody>
                @forelse($fabricantes as $fabricante)
                    <tr>
                        <td>{{ $fabricante->id_fabricante }}</td>
                        <td>{{ $fabricante->nome_fabricante }}</td>
                        <td>{{ $fabricante->telefone ?? 'Não informado' }}</td>
                        <td>{{ $fabricante->email ?? 'Não informado' }}</td>
                        <td><span class="badge {{ $fabricante->status ? 'badge-success' : 'badge-danger' }}">{{ $fabricante->status ? 'Ativo' : 'Inativo' }}</span></td>
                        <td>
                            <a class="table-link" href="{{ route('fabricantes.edit', $fabricante->id_fabricante) }}">Editar</a>
                            <form action="{{ route('fabricantes.status', $fabricante->id_fabricante) }}" method="POST" class="inline-form"
                                data-confirm-title="{{ $fabricante->status ? 'Inativar fabricante' : 'Reativar fabricante' }}"
                                data-confirm-message="{{ $fabricante->status ? 'Confirma a inativação? Máquinas ativas vinculadas impedem a ação.' : 'Confirma a reativação deste fabricante?' }}"
                                data-confirm-tone="{{ $fabricante->status ? 'danger' : 'normal' }}"
                                data-confirm-accept="{{ $fabricante->status ? 'Inativar' : 'Reativar' }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="{{ $fabricante->status ? 0 : 1 }}">
                                <button type="submit" class="{{ $fabricante->status ? 'btn-danger' : 'btn-secondary' }}">{{ $fabricante->status ? 'Inativar' : 'Reativar' }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td class="empty-state" colspan="6">Nenhum fabricante cadastrado.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $fabricantes->links() }}</div>
@endsection
