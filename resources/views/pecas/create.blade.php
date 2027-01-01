@extends('layouts.app')

@section('title', 'Nova peça - PITAYA Control')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pecas.css') }}">
@endpush

@section('content')
    <header class="page-header">
        <div>
            <p class="stock-eyebrow">ALMOXARIFADO</p>
            <h1>Cadastrar peça</h1>
        </div>
        <a class="btn-secondary" href="{{ route('pecas.index') }}">Voltar ao estoque</a>
    </header>

    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            <strong>Confira os campos informados:</strong>
            <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form action="{{ route('pecas.store') }}" method="POST" class="card form-card stock-form">
        @csrf
        <div class="form-grid">
            <div class="form-field">
                <label for="codigo_item">Código interno (SKU) *</label>
                <input type="text" id="codigo_item" name="codigo_item" value="{{ old('codigo_item') }}" maxlength="50" required placeholder="Ex.: ROL-6204">
            </div>
            <div class="form-field">
                <label for="nome_peca">Nome/descrição da peça *</label>
                <input type="text" id="nome_peca" name="nome_peca" value="{{ old('nome_peca') }}" maxlength="100" required placeholder="Ex.: Rolamento rígido de esferas">
            </div>
            <div class="form-field">
                <label for="unidade_medida">Unidade de medida *</label>
                <select id="unidade_medida" name="unidade_medida" required>
                    @foreach(['UN' => 'Unidade', 'KG' => 'Quilograma', 'L' => 'Litro', 'M' => 'Metro', 'CX' => 'Caixa', 'PCT' => 'Pacote'] as $unidade => $descricao)
                        <option value="{{ $unidade }}" {{ old('unidade_medida', 'UN') === $unidade ? 'selected' : '' }}>{{ $unidade }} — {{ $descricao }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-field">
                <label for="quantidade_estoque">Estoque inicial *</label>
                <input type="number" id="quantidade_estoque" name="quantidade_estoque" value="{{ old('quantidade_estoque', 0) }}" min="0" step="1" required>
            </div>
            <div class="form-field">
                <label for="ponto_pedido">Ponto de pedido *</label>
                <input type="number" id="ponto_pedido" name="ponto_pedido" value="{{ old('ponto_pedido', 0) }}" min="0" step="1" required>
            </div>
            <div class="form-field">
                <label for="localizacao">Localização física</label>
                <input type="text" id="localizacao" name="localizacao" value="{{ old('localizacao') }}" maxlength="80" placeholder="Ex.: Corredor B, prateleira 03">
            </div>
        </div>
        <p class="field-help required-fields-legend">* Campos obrigatórios</p>
        <div class="form-actions">
            <a class="btn-secondary" href="{{ route('pecas.index') }}">Cancelar</a>
            <button type="submit">Salvar peça</button>
        </div>
    </form>
@endsection
