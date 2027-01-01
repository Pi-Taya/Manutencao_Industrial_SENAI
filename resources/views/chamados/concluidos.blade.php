@extends('layouts.app')

@section('title', 'Chamados encerrados - PITAYA Control')

@section('content')
    <header class="page-header">
        <div>
            <p class="page-eyebrow">Manutenção industrial</p>
            <h1>Chamados encerrados</h1>
        </div>
        <a class="btn-secondary" href="{{ route('chamados.index') }}">Voltar aos chamados abertos</a>
    </header>

    <section class="card">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Chamado</th>
                        <th>Máquina</th>
                        <th>Solicitante</th>
                        <th>Situação</th>
                        <th>Data de encerramento</th>
                        <th>Ação</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($chamados as $item)
                        <tr>
                            <td>{{ $item['numero'] ?? $item['id'] }}</td>
                            <td>{{ $item['maquina'] }}</td>
                            <td>{{ $item['operador'] }}</td>
                            <td><span class="badge">{{ $item['status'] }}</span></td>
                            <td>
                                {{ !empty($item['data_conversao'])
                                    ? \Carbon\Carbon::parse($item['data_conversao'])->format('d/m/Y H:i')
                                    : (!empty($item['data_abertura']) ? \Carbon\Carbon::parse($item['data_abertura'])->format('d/m/Y H:i') : 'Não informado') }}
                            </td>
                            <td><a class="table-link" href="{{ route('chamados.show', $item['id']) }}">Visualizar</a></td>
                        </tr>
                    @empty
                        <tr>
                            <td class="empty-state" colspan="6">
                                Não há chamados encerrados para exibir.
                                <a class="table-link" href="{{ route('chamados.index') }}">Ver chamados abertos</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
