@extends('layouts.app')

@section('title', 'Chamados Concluídos - PITAYA Control')

@section('content')

    <h1>Chamados Concluídos</h1>
    <p><a href="{{ route('chamados.index') }}">← Voltar para chamados abertos</a></p>

    <table border="1" cellpadding="6" cellspacing="0">
        <thead>
            <tr>
                <th>Chamado</th>
                <th>Máquina</th>
                <th>Operador</th>
                <th>Status</th>
                <th>Data</th>
                <th>Ação</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($chamados as $item)
                <tr>
                    <td>{{ $item['numero'] ?? $item['id'] ?? '-' }}</td>
                    <td>{{ $item['maquina'] ?? '-' }}</td>
                    <td>{{ $item['operador'] ?? '-' }}</td>
                    <td>{{ strtoupper((string) ($item['status'] ?? 'CONCLUÍDO')) }}</td>
                    <td>{{ $item['data_encerramento'] ?? $item['data_conversao'] ?? $item['data_abertura'] ?? '-' }}</td>
                    <td>
                        @if (isset($item['id']))
                            <a href="{{ route('chamados.show', $item['id']) }}">VISUALIZAR</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">Nenhum chamado concluído encontrado.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

@endsection
