@extends('layouts.app')

@section('title', 'Detalhes do usuário - PITAYA Control')

@section('content')
    <header class="page-header">
        <h1>Detalhes do Usuário</h1>
        <a class="btn-secondary" href="{{ route('usuarios.index') }}">Voltar à lista</a>
    </header>

    <section class="card details-card">
        <dl class="details-list">
            <dt>Nome</dt><dd>{{ $usuario->nome_usuario }}</dd>
            <dt>E-mail</dt><dd>{{ $usuario->email }}</dd>
            <dt>Perfil de acesso</dt><dd>{{ $usuario->perfil->tipo_perfil ?? 'Não informado' }}</dd>
            <dt>Especialidade</dt><dd>{{ $usuario->especialidade ?? 'Não informado' }}</dd>
            <dt>Turno de trabalho</dt><dd>{{ $usuario->turno->nome_turno ?? 'Não informado' }}</dd>
            <dt>Setor principal</dt><dd>{{ $usuario->setor->nome_setor ?? 'Não informado' }}</dd>
            <dt>Status no sistema</dt><dd>{{ $usuario->status ? 'Ativo' : 'Inativo' }}</dd>
        </dl>
        <a class="button" href="{{ route('usuarios.edit', $usuario->id_usuario) }}">Editar dados</a>
    </section>
@endsection
