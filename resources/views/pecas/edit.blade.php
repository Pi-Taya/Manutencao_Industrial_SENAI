@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="{{ asset('css/pecas.css') }}">

<div class="container py-3">
                                  <!-- Faixa amarela principal -->
    <div class="pitaya-title-banner text-uppercase">
        Edição de Peças
    </div>
<!--________________________________________________________________________________________________________________________________________________________________-->
                             <!-- Linha com a aba à esquerda e botão "VOLTAR PARA A LISTA" à direita -->
    <div class="d-flex justify-content-between align-items-end flex-wrap gap-2">
        <div class="pitaya-form-tab">
            Editar Peça: {{ $peca->codigo_item }}
        </div>

        <a href="{{ route('pecas.index') }}" class="btn-pitaya-primary mb-2">
            Voltar para a Lista
        </a>
    </div>

    <form action="{{ route('pecas.update', $peca->id_peca) }}" method="POST">
        @csrf
        @method('PUT')
<!--________________________________________________________________________________________________________________________________________________________________-->
                                            <!-- Card bege/cinza do formulário -->
        <div class="pitaya-form-card">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Código interno (SKU) <span class="pitaya-required">*</span></label>
                    <input type="text" name="codigo_item" class="form-control" value="{{ $peca->codigo_item }}" maxlength="50" required>
                </div>

                <div class="col-md-9">
                    <label class="form-label">Descrição padronizada <span class="pitaya-required">*</span></label>
                    <input type="text" name="nome_peca" class="form-control" value="{{ $peca->nome_peca }}" maxlength="100" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Unidade de medida <span class="pitaya-required">*</span></label>
                    <select name="unidade_medida" class="form-select" required>
                        @foreach(['UN', 'KG', 'L', 'M', 'CX', 'PCT'] as $un)
                            <option value="{{ $un }}" {{ $peca->unidade_medida == $un ? 'selected' : '' }}>{{ $un }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Estoque atual <span class="pitaya-required">*</span></label>
                    <input type="number" name="quantidade_estoque" class="form-control" value="{{ $peca->quantidade_estoque }}" min="0" required>
                </div>

                <div class="col-12">
                    <label class="form-label">Novo Registro de Status / Observação (Opcional)</label>
                    <input type="text" name="observacao_status" class="form-control pitaya-input-tall" placeholder="Ex: Reservado 1 UN para OS #105 ou Reposição recebida" maxlength="200">
                </div>

                <div class="col-12">
                    <div class="pitaya-checkbox-wrap">
                        <input class="form-check-input" type="checkbox" name="status" id="status" {{ $peca->status ? 'checked' : '' }}>
                        <label class="form-check-label" for="status">Peça ativa no sistema?</label>
                    </div>
                </div>
            </div>
        </div>
<!--________________________________________________________________________________________________________________________________________________________________-->
                                                  <!-- Botões inferiores e linha amarela -->
        <div class="pitaya-form-actions">
            <a href="{{ route('pecas.index') }}" class="btn-pitaya-cancel">Cancelar</a>
            <button type="submit" class="btn-pitaya-save">
                Atualizar Peça
                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/>
                </svg>
            </button>
        </div>
    </form>
<!--________________________________________________________________________________________________________________________________________________________________-->
                                                    <!-- Histórico da tabela status_pecas -->
    <div class="pitaya-history-card">
        <div class="pitaya-card-header">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#ffca28" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
            <span>Histórico de Status / Ficha Técnica</span>
        </div>

        <ul class="pitaya-history-list">
            @forelse($peca->statusPecas as $st)
                <li class="pitaya-history-item">
                    <span>{{ $st->descricao_status_peca }}</span>
                    <small class="pitaya-history-date">{{ $st->created_at->format('d/m/Y H:i') }}</small>
                </li>
            @empty
                <li class="pitaya-history-item text-muted">Nenhum histórico registrado.</li>
            @endforelse
        </ul>
    </div>
</div>
@endsection