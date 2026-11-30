@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="{{ asset('css/pecas.css') }}">
<!--________________________________________________________________________________________________________________________________________________________________-->
<div class="container py-3">
    <div class="pitaya-title-banner">
        Controle de Peças e Almoxarifado
    </div>

    <div class="d-flex justify-content-end mb-4">
        <a href="{{ route('pecas.create') }}" class="btn-pitaya-primary">+ Nova Peça</a>
    </div>

    @if(session('success'))
        <div class="alert alert-success rounded-pill px-4">{{ session('success') }}</div>
    @endif

    <div class="pitaya-table-card">
        <div class="pitaya-card-header">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#ffca28" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="3"></circle>
     <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
            </svg>
            <span>PEÇAS ATUAIS</span>
        </div>
           <div class="table-responsive">
            <table class="table pitaya-table align-middle">
                <thead>
                    <tr>
                        <th>Cód. (SKU)</th>
                        <th>Descrição</th>
                        <th>Estoque</th>
                        <th>Status Estoque</th>
                        <th>Situação</th>
                        <th class="text-center">Ações</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($pecas as $peca)
                    <tr>
                        <td><strong>{{ $peca->codigo_item }}</strong></td>
                        <td class="text-uppercase">{{ $peca->nome_peca }}</td>
                        <td><strong>{{ $peca->quantidade_estoque }} {{ $peca->unidade_medida }}</strong></td>
                        <td>{{ $peca->ultimoStatus->descricao_status_peca ?? 'Sem registro' }}</td>
                        <td>
                            @if($peca->status)
                                <span class="status-ativa">Ativa</span>
                            @else
                                <span class="status-inativa">Inativa</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <a href="{{ route('pecas.edit', $peca->id_peca) }}" class="btn-pitaya-edit">Editar</a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection