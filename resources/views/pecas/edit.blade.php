@extends('layouts.app')

@section('title', 'Editar peça - PITAYA Control')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pecas.css') }}">
@endpush

@section('content')
    <header class="page-header">
        <div>
            <p class="stock-eyebrow">ALMOXARIFADO / {{ $peca->codigo_item }}</p>
            <h1>Editar peça</h1>
        </div>
        <a class="btn-secondary" href="{{ route('pecas.index') }}">Voltar ao estoque</a>
    </header>

    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            <strong>Confira os campos informados:</strong>
            <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form action="{{ route('pecas.update', $peca->id_peca) }}" method="POST" class="card form-card stock-form">
        @csrf
        @method('PUT')
        <div class="form-grid">
            <div class="form-field">
                <label for="codigo_item">Código interno (SKU) *</label>
                <input type="text" id="codigo_item" name="codigo_item" value="{{ old('codigo_item', $peca->codigo_item) }}" maxlength="50" required placeholder="Ex.: ROL-6204">
            </div>
            <div class="form-field">
                <label for="nome_peca">Nome/descrição da peça *</label>
                <input type="text" id="nome_peca" name="nome_peca" value="{{ old('nome_peca', $peca->nome_peca) }}" maxlength="100" required placeholder="Ex.: Rolamento rígido de esferas">
            </div>
            <div class="form-field">
                <label for="unidade_medida">Unidade de medida *</label>
                <select id="unidade_medida" name="unidade_medida" required>
                    @foreach(['UN', 'KG', 'L', 'M', 'CX', 'PCT'] as $unidade)
                        <option value="{{ $unidade }}" {{ old('unidade_medida', $peca->unidade_medida) === $unidade ? 'selected' : '' }}>{{ $unidade }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-field">
                <label for="quantidade_estoque">Estoque atual *</label>
                <input type="number" id="quantidade_estoque" name="quantidade_estoque" value="{{ old('quantidade_estoque', $peca->quantidade_estoque) }}" min="0" step="1" required>
            </div>
            <div class="form-field">
                <label for="ponto_pedido">Ponto de pedido *</label>
                <input type="number" id="ponto_pedido" name="ponto_pedido" value="{{ old('ponto_pedido', $peca->ponto_pedido) }}" min="0" step="1" required>
            </div>
            <div class="form-field">
                <label for="localizacao">Localização física</label>
                <input type="text" id="localizacao" name="localizacao" value="{{ old('localizacao', $peca->localizacao) }}" maxlength="80" placeholder="Ex.: Corredor B, prateleira 03">
            </div>
            <div class="form-field stock-full-field">
                <label for="observacao_status">Observação de movimentação (opcional)</label>
                <input type="text" id="observacao_status" name="observacao_status" value="{{ old('observacao_status') }}" maxlength="200" placeholder="Registre o motivo de um ajuste manual no estoque">
            </div>
        </div>
        <p class="field-help required-fields-legend">* Campos obrigatórios</p>
        <div class="form-actions">
            <a class="btn-secondary" href="{{ route('pecas.index') }}">Cancelar</a>
            <button type="submit">Atualizar peça</button>
        </div>
    </form>

    <section class="card stock-log-card">
        <header class="stock-section-heading">
            <p class="stock-eyebrow">AUDITORIA</p>
            <h2>Histórico de status e estoque</h2>
        </header>
        <ol class="stock-log-list">
            @forelse($peca->statusPecas as $registro)
                <li>
                    <span>{{ $registro->descricao_status_peca }}</span>
                    <time datetime="{{ $registro->created_at?->toIso8601String() }}">{{ $registro->created_at?->format('d/m/Y H:i') ?? 'Data indisponível' }}</time>
                </li>
            @empty
                <li class="stock-log-empty">Ainda não há eventos registrados para esta peça.</li>
            @endforelse
        </ol>
    </section>
@endsection
