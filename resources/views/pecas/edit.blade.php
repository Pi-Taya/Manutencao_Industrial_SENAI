@extends('layouts.app')

@section('content')
<div class="container py-3">
    <!-- Título principal -->
    <div class="text-uppercase mb-3">
        Edição de Peças
    </div>

    <!-- Linha com o subtítulo à esquerda e botão "VOLTAR PARA A LISTA" à direita -->
<!-- ____________________EDICAO PEÇAS_________________________________________-->
<!-- ______________________________________________________________________________________________________________________________-->
    <div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-3">
        <div>
            Editar Peça: {{ $peca->codigo_item }}
        </div>

        <a href="{{ route('pecas.index') }}" class="btn btn-secondary mb-2">
            Voltar para a Lista
        </a>
    </div>

    <form action="{{ route('pecas.update', $peca->id_peca) }}" method="POST">
        @csrf
        @method('PUT')
        <!-- Campos do formulário -->
 <!-- ______________________________________________________________________________________________________________________________-->
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Código interno (SKU) <span>*</span></label>
                <input type="text" name="codigo_item" class="form-control" value="{{ $peca->codigo_item }}" maxlength="50" required>
            </div>

            <div class="col-md-9">
                <label class="form-label">Descrição padronizada <span>*</span></label>
                <input type="text" name="nome_peca" class="form-control" value="{{ $peca->nome_peca }}" maxlength="100" required>
            </div>

            <div class="col-md-6">
                <label class="form-label">Unidade de medida <span>*</span></label>
                <select name="unidade_medida" class="form-select" required>
                    @foreach(['UN', 'KG', 'L', 'M', 'CX', 'PCT'] as $un)
                        <option value="{{ $un }}" {{ $peca->unidade_medida == $un ? 'selected' : '' }}>{{ $un }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label">Estoque atual <span>*</span></label>
                <input type="number" name="quantidade_estoque" class="form-control" value="{{ $peca->quantidade_estoque }}" min="0" required>
            </div>

            <div class="col-12">
                <label class="form-label">Novo Registro de Status / Observação (Opcional)</label>
                <input type="text" name="observacao_status" class="form-control" placeholder="Ex: Reservado 1 UN para OS #105 ou Reposição recebida" maxlength="200">
            </div>

            <div class="col-12">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="status" id="status" {{ $peca->status ? 'checked' : '' }}>
                    <label class="form-check-label" for="status">Peça ativa no sistema?</label>
                </div>
            </div>
        </div>

        <!-- Botões inferiores -->
<!-- ______________________________________________________________________________________________________________________________-->
        <div class="mt-4 d-flex gap-2">
            <a href="{{ route('pecas.index') }}" class="btn btn-outline-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">
                Atualizar Peça
                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/>
                </svg>
            </button>
        </div>
    </form>

    <!-- Histórico da tabela status_pecas -->
     <!-- ______________________________________________________________________________________________________________________________-->
    <div class="mt-5">
        <div class="d-flex align-items-center gap-2 mb-3">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
            <span>Histórico de Status / Ficha Técnica</span>
        </div>

        <ul class="list-group">
            @forelse($peca->statusPecas as $st)
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <span>{{ $st->descricao_status_peca }}</span>
                    <small class="text-muted">{{ $st->created_at->format('d/m/Y H:i') }}</small>
                </li>
            @empty
                <li class="list-group-item text-muted">Nenhum histórico registrado.</li>
            @endforelse
        </ul>
    </div>
</div>
@endsection
