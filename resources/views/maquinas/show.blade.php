@extends('layouts.app')

@section('title', 'Detalhes da máquina - PITAYA Control')

@section('content')
    <header class="page-header">
        <h1>Detalhes da Máquina: {{ $maquina->nome_maquina }}</h1>
        <div class="details-actions">
            <a class="btn-secondary" href="{{ route('maquinas.index') }}">Voltar à Lista</a>
    @if(in_array(auth()->user()->perfil->tipo_perfil ?? '', ['Gestor', 'Administrador']))
            <a class="button" href="{{ route('maquinas.edit', $maquina->id_maquina) }}">Editar</a>
    @endif
        </div>
    </header>

    <div class="table-wrap card details-card">
    <table class="data-table">
        <tr>
            <th>Código TAG:</th>
            <td>{{ $maquina->codigo_tag }}</td>
        </tr>
        <tr>
            <th>Nome da Máquina:</th>
            <td>{{ $maquina->nome_maquina }}</td>
        </tr>
        <tr>
            <th>Modelo:</th>
            <td>{{ $maquina->modelo->nome_modelo ?? 'N/A' }}</td>
        </tr>
        <tr>
            <th>Fabricante:</th>
            <td>{{ $maquina->fabricante->nome_fabricante ?? 'N/A' }}</td>
        </tr>
        <tr>
            <th>Setor:</th>
            <td>{{ $maquina->setor->nome_setor ?? 'N/A' }}</td>
        </tr>
        <tr>
            <th>Data de Aquisição:</th>
            <td>{{ $maquina->data_aquisicao?->format('d/m/Y') ?? 'N/A' }}</td>
        </tr>
        <tr>
            <th>Status:</th>
            <td><span class="badge">{{ $maquina->statusMaquina->estado_da_maquina ?? 'N/A' }}</span></td>
        </tr>
        <tr>
            <th>Criticidade:</th>
            <td><span class="badge badge-criticidade-{{ $maquina->criticidade }}">{{ $maquina->criticidade }} — {{ [1 => 'Muito Baixa', 2 => 'Baixa', 3 => 'Moderada', 4 => 'Alta', 5 => 'Crítica'][$maquina->criticidade] ?? 'N/A' }}</span></td>
        </tr>
    </table>
    </div>
@endsection