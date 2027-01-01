@extends('layouts.app')

@section('title', 'Tipos de manutenção - PITAYA Control')

@section('content')
    <header class="page-header">
        <h1>Tipos de Manutenção</h1>
        <div class="page-actions"><a class="button" href="{{ route('tipos-manutencao.create') }}">Novo tipo de manutenção</a></div>
    </header>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('warning'))<div class="alert alert-warning">{{ session('warning') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

    <form method="GET" action="{{ route('tipos-manutencao.index') }}" class="card filter-card">
        <h2 class="filter-heading">FILTROS DE MANUTENÇÃO</h2>
        <div class="form-grid">
            <div class="form-field">
                <label for="search">Busca por tipo ou descrição</label>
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
        <div class="form-actions"><button type="submit">Filtrar</button><a class="button button-filter-clear" href="{{ route('tipos-manutencao.index') }}">Limpar</a></div>
    </form>

    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>ID</th><th>Tipo de manutenção</th><th>Descrição</th><th>Status</th><th>Ações</th></tr></thead>
            <tbody>
                @forelse($tipos as $tipo)
                    <tr>
                        <td>{{ $tipo->id_tipo_manutencao }}</td>
                        <td>{{ $tipo->nome_manutencao }}</td>
                        <td>{{ $tipo->descricao ?? 'Sem descrição' }}</td>
                        <td><span class="badge {{ $tipo->status ? 'badge-success' : 'badge-danger' }}">{{ $tipo->status ? 'Ativo' : 'Inativo' }}</span></td>
                        <td>
                            <a class="table-link" href="{{ route('tipos-manutencao.edit', $tipo->id_tipo_manutencao) }}">Editar</a>
                            <form action="{{ route('tipos-manutencao.status', $tipo->id_tipo_manutencao) }}" method="POST" class="inline-form"
                                data-confirm-title="{{ $tipo->status ? 'Inativar tipo de manutenção' : 'Reativar tipo de manutenção' }}"
                                data-confirm-message="{{ $tipo->status ? 'Confirma a inativação deste tipo? Os registros e vínculos existentes serão preservados.' : 'Confirma a reativação deste tipo de manutenção?' }}"
                                data-confirm-tone="{{ $tipo->status ? 'danger' : 'normal' }}"
                                data-confirm-accept="{{ $tipo->status ? 'Inativar' : 'Reativar' }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="{{ $tipo->status ? 0 : 1 }}">
                                <button type="submit" class="{{ $tipo->status ? 'btn-danger' : 'btn-secondary' }}">{{ $tipo->status ? 'Inativar' : 'Reativar' }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td class="empty-state" colspan="5">Nenhum tipo de manutenção cadastrado.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $tipos->links() }}</div>
@endsection
