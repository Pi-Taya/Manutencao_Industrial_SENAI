@extends('layouts.app')

@section('title', 'Máquinas - PITAYA Control')

@section('content')
    <header class="page-header">
        <h1>Máquinas Cadastradas</h1>
        <div class="page-actions">
        @if(in_array(auth()->user()->perfil->tipo_perfil ?? '', ['Gestor', 'Administrador']))
            <a class="button" href="{{ route('maquinas.create') }}">+ Cadastrar Nova Máquina</a>
        @endif
        <a class="btn-secondary" href="{{ route('painel') }}">Voltar ao painel geral</a>
        </div>
    </header>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('warning'))<div class="alert alert-warning">{{ session('warning') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

    <form method="GET" action="{{ route('maquinas.index') }}" class="card filter-card">
        <h2 class="filter-heading">PARÂMETROS DA CONSULTA</h2>
        <div class="form-grid">
            <div class="form-field">
                <label for="search">Busca por TAG ou máquina</label>
                <input type="search" id="search" name="search" value="{{ request('search') }}" placeholder="Ex.: PRENSA-07 ou prensa hidráulica">
            </div>
            <div class="form-field">
                <label for="status">Status no sistema</label>
                <select id="status" name="status">
                    <option value="">Todos</option>
                    <option value="ativo" {{ request('status') === 'ativo' ? 'selected' : '' }}>Ativas</option>
                    <option value="inativo" {{ request('status') === 'inativo' ? 'selected' : '' }}>Inativas</option>
                </select>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit">Filtrar</button>
            <a class="button button-filter-clear" href="{{ route('maquinas.index') }}">Limpar</a>
        </div>
    </form>

    <div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>Código (TAG)</th>
                <th>Nome</th>
                <th>Modelo</th>
                <th>Setor</th>
                <th>Fabricante</th>
                <th>Data de Aquisição</th>
                <th>Situação no Sistema</th>
                <th>Status</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
            @forelse($maquinas as $maquina)
                <tr>
                    <td>{{ $maquina->codigo_tag }}</td>
                    <td>{{ $maquina->nome_maquina }}</td>
                    <td>{{ $maquina->modelo->nome_modelo ?? 'Não informado' }}</td>
                    <td>{{ $maquina->setor->nome_setor ?? 'Não informado' }}</td>
                    <td>{{ $maquina->fabricante->nome_fabricante ?? 'Não informado' }}</td>
                    <td>{{ $maquina->data_aquisicao?->format('d/m/Y') ?? 'Não informado' }}</td>
                    <td><span class="badge {{ $maquina->status ? 'badge-success' : 'badge-danger' }}">{{ $maquina->status ? 'Ativa' : 'Inativa' }}</span></td>
                    <td><span class="badge">{{ $maquina->statusMaquina->estado_da_maquina ?? 'Não informado' }}</span></td>
                    <td>
                        <a class="table-link" href="{{ route('maquinas.show', $maquina->id_maquina) }}">Visualizar</a>

                        @if(in_array(auth()->user()->perfil->tipo_perfil ?? '', ['Gestor', 'Administrador']))
                            <a class="table-link" href="{{ route('maquinas.edit', $maquina->id_maquina) }}">Editar</a>
                            <form action="{{ route('maquinas.status', $maquina->id_maquina) }}" method="POST" class="inline-form"
                                data-confirm-title="{{ $maquina->status ? 'Inativar máquina' : 'Reativar máquina' }}"
                                data-confirm-message="{{ $maquina->status ? 'Confirma a inativação da máquina? O histórico existente será mantido.' : 'Confirma a reativação da máquina?' }}"
                                data-confirm-tone="{{ $maquina->status ? 'danger' : 'normal' }}"
                                data-confirm-accept="{{ $maquina->status ? 'Inativar' : 'Reativar' }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="{{ $maquina->status ? 0 : 1 }}">
                                <button type="submit" class="{{ $maquina->status ? 'btn-danger' : 'btn-secondary' }}">{{ $maquina->status ? 'Inativar' : 'Reativar' }}</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td class="empty-state" colspan="9">
                        Nenhuma máquina encontrada.
                        <a class="table-link" href="{{ route('maquinas.index') }}">Limpar filtros</a>
                        @if(in_array(auth()->user()->perfil->tipo_perfil ?? '', ['Gestor', 'Administrador']))
                            <a class="table-link" href="{{ route('maquinas.create') }}">Cadastrar máquina</a>
                        @endif
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
    </div>

    <div class="pagination-wrap">
        {{ $maquinas->links() }}
    </div>
@endsection