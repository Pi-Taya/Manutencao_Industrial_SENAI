@extends('layouts.app')

@section('title', 'Chamados - PITAYA Control')

@section('content')

    @if (session('sucesso'))
        <p><strong>Sucesso:</strong> {{ session('sucesso') }}</p>
    @endif

    <h1>Chamados</h1>

    @if ($permissoes['pode_abrir'])
        <p>
            <a href="{{ route('chamados.create') }}">+ Abrir novo chamado</a>
            | <a href="{{ route('chamados.concluidos') }}">Acessar chamados concluídos</a>
        </p>
    @endif

    <h2>Painel de Alertas ({{ $painel['total'] }} CHAMADOS)</h2>

    <table border="1" cellpadding="6" cellspacing="0">
        <thead>
            <tr>
                <th>Chamado</th>
                <th>Máquina</th>
                <th>Operador</th>
                <th>Prioridade</th>
                <th>Alerta</th>
                <th>Ação</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($painel['alertas'] as $alerta)
                <tr>
                    <td>{{ $alerta['numero'] }}</td>
                    <td>{{ $alerta['maquina'] }}</td>
                    <td>{{ $alerta['operador'] }}</td>
                    <td>
                        {{ $alerta['prioridade'] }}
                        @if ($alerta['atrasado'])
                            <strong>(ATRASADO)</strong>
                        @endif
                    </td>
                    <td>{{ strtoupper($alerta['cor']) }}</td>
                    <td><a href="{{ route('chamados.show', $alerta['id']) }}">ENTRAR</a></td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">Nenhum chamado aberto visível para este perfil.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

@endsection