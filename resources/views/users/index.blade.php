@extends('layouts.app')

@section('title', 'Usuários - PITAYA Control')

@section('content')
    <header class="page-header">
        <h1>Gestão de Usuários</h1>
        <div class="page-actions"><a class="button" href="{{ route('usuarios.create') }}">Cadastrar usuário</a></div>
    </header>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('warning'))
        <div class="alert alert-warning">{{ session('warning') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <form method="GET" action="{{ route('usuarios.index') }}" class="card filter-card">
        <h2 class="filter-heading">FILTROS DE USUÁRIOS</h2>
        <div class="form-grid">
            <div class="form-field">
                <label for="search">Busca</label>
                <input type="text" id="search" name="search" placeholder="Nome ou e-mail" value="{{ request('search') }}">
            </div>

            @if(auth()->user()->perfil->tipo_perfil === 'Administrador')
                <div class="form-field">
                    <label for="perfil_id">Perfil</label>
                    <select id="perfil_id" name="perfil_id">
                        <option value="">Todos os perfis</option>
                        @foreach($perfis as $p)
                            <option value="{{ $p->id_perfil }}" {{ request('perfil_id') == $p->id_perfil ? 'selected' : '' }}>
                                {{ $p->tipo_perfil }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="form-field">
                <label for="especialidade">Especialidade</label>
                <select id="especialidade" name="especialidade">
                    <option value="">Todas</option>
                    @foreach(['Geral', 'Mecânica', 'Elétrica', 'Hidráulica'] as $esp)
                        <option value="{{ $esp }}" {{ request('especialidade') == $esp ? 'selected' : '' }}>{{ $esp }}</option>
                    @endforeach
                </select>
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
        <div class="form-actions">
            <button type="submit">Filtrar</button>
            <a class="button button-filter-clear" href="{{ route('usuarios.index') }}">Limpar filtros</a>
        </div>
    </form>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Nome</th><th>E-mail</th><th>Perfil</th><th>Especialidade</th>
                    <th>Turno</th><th>Setor</th><th>Status</th><th>Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse($usuarios as $usuario)
                    <tr>
                        <td>{{ $usuario->nome_usuario }}</td>
                        <td>{{ $usuario->email }}</td>
                        <td>{{ $usuario->perfil->tipo_perfil ?? 'Não informado' }}</td>
                        <td>{{ $usuario->especialidade ?? 'Não informado' }}</td>
                        <td>{{ $usuario->turno->nome_turno ?? 'Não informado' }}</td>
                        <td>{{ $usuario->setor->nome_setor ?? 'Não informado' }}</td>
                        <td><span class="badge {{ $usuario->status ? 'badge-success' : 'badge-danger' }}">{{ $usuario->status ? 'Ativo' : 'Inativo' }}</span></td>
                        <td>
                            <a class="table-link" href="{{ route('usuarios.show', $usuario->id_usuario) }}">Visualizar</a>
                            <a class="table-link" href="{{ route('usuarios.edit', $usuario->id_usuario) }}">Editar</a>
                            <form action="{{ route('usuarios.status', $usuario->id_usuario) }}" method="POST" class="inline-form"
                                data-confirm-title="{{ $usuario->status ? 'Inativar usuário' : 'Reativar usuário' }}"
                                data-confirm-message="{{ $usuario->status ? 'Confirma a inativação deste usuário? O histórico será preservado.' : 'Confirma a reativação deste usuário?' }}"
                                data-confirm-tone="{{ $usuario->status ? 'danger' : 'normal' }}"
                                data-confirm-accept="{{ $usuario->status ? 'Inativar' : 'Reativar' }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="{{ $usuario->status ? 0 : 1 }}">
                                <button type="submit" class="{{ $usuario->status ? 'btn-danger' : 'btn-secondary' }}">{{ $usuario->status ? 'Inativar' : 'Reativar' }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td class="empty-state" colspan="8">Nenhum usuário encontrado.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination-wrap">{{ $usuarios->links() }}</div>
@endsection
