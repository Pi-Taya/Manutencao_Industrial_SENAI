@extends('layouts.app')

@section('title', 'Chamados - PITAYA Control')

@section('content')
    <header class="page-header">
        <div>
            <p class="page-eyebrow">Manutenção industrial</p>
            <h1>Chamados abertos <span class="badge">{{ $painel['total'] }}</span></h1>
        </div>
        <div class="page-actions">
            @if ($permissoes['pode_abrir'])
                <a class="button" href="{{ route('chamados.create') }}">+ Abrir chamado</a>
            @endif
            <a class="btn-secondary" href="{{ route('chamados.concluidos') }}">Chamados encerrados</a>
        </div>
    </header>

    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif

    <section class="card">
        <h2>Painel de alertas</h2>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Chamado</th>
                        <th>Máquina</th>
                        <th>Solicitante</th>
                        <th>Prioridade</th>
                        <th>Prazo</th>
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
                                <span class="badge {{ in_array($alerta['prioridade'], ['Crítica', 'Alta'], true) ? 'badge-danger' : ($alerta['prioridade'] === 'Média' ? 'badge-warning' : 'badge-success') }}">
                                    {{ $alerta['prioridade'] }}
                                </span>
                                @if ($alerta['atrasado'])
                                    <span class="badge badge-danger">Atrasado</span>
                                @endif
                            </td>
                            <td>{{ $alerta['data_abertura'] ? \Carbon\Carbon::parse($alerta['data_abertura'])->format('d/m/Y H:i') : 'Não informado' }}</td>
                            <td><a class="table-link" href="{{ route('chamados.show', $alerta['id']) }}">Visualizar</a></td>
                        </tr>
                    @empty
                        <tr>
                            <td class="empty-state" colspan="6">
                                Não há chamados abertos para exibir.
                                @if ($permissoes['pode_abrir'])
                                    <a class="table-link" href="{{ route('chamados.create') }}">Abrir chamado</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
