@extends('layouts.app')

@section('content')
<div class="container py-3">
    <!-- Título principal -->
    <div class="text-uppercase mb-3">
        Cadastro de Peças
    </div>
    <!-- _____CRIAÇAO DE NOVAS PEÇAS PRA O ALMOXERIFADO___________________-->
    <!-- ______________________________________________________________________________________________________________________________-->
    <div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-3">
        <div>
            Cadastrar Nova Peça
        </div>

        <a href="{{ route('pecas.index') }}" class="btn btn-secondary mb-2">
            Voltar para a Lista
        </a>
    </div>

    <form action="{{ route('pecas.store') }}" method="POST">
        @csrf
        <!-- Campos do formulário -->
<!-- ______________________________________________________________________________________________________________________________-->
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Código interno (SKU) <span>*</span></label>
                <input type="text" name="codigo_item" class="form-control" placeholder="Ex: 12354" maxlength="50" required>
            </div>

            <div class="col-md-9">
                <label class="form-label">Descrição padronizada <span>*</span></label>
                <input type="text" name="nome_peca" class="form-control" placeholder="Ex: Rolamento 2343-SHF" maxlength="100" required>
            </div>

            <div class="col-md-4">
                <label class="form-label">Unidade de medida <span>*</span></label>
                <select name="unidade_medida" class="form-select" required>
                    <option value="UN">UN - Unidade</option>
                    <option value="KG">KG - Quilograma</option>
                    <option value="L">L - Litro</option>
                    <option value="M">M - Metro</option>
                    <option value="CX">CX - Caixa</option>
                    <option value="PCT">PCT - Pacote</option>
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label">Estoque atual <span>*</span></label>
                <input type="number" name="quantidade_estoque" class="form-control" value="0" min="0" required>
            </div>

            <div class="col-md-4">
                <label class="form-label">Ponto de pedido (Gatilho compra) <span>*</span></label>
                <input type="number" name="ponto_pedido" class="form-control" value="0" min="0" required>
            </div>

            <div class="col-md-12">
                <label class="form-label">Localização Física / Armazenamento</label>
                <input type="text" name="localizacao" class="form-control" placeholder="Ex: Corredor B - Prat. 03 - Gav. 12 (Local seco)" maxlength="80">
            </div>

            <div class="col-12">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="status" id="status" checked>
                    <label class="form-check-label" for="status">Peça ativa no sistema?</label>
                </div>
            </div>
        </div>

        <!-- Botões inferiores -->
 <!-- ______________________________________________________________________________________________________________________________-->
        <div class="mt-4 d-flex gap-2">
            <a href="{{ route('pecas.index') }}" class="btn btn-outline-secondary">Cancelar</a>
            <button type="submit" class="btn btn-primary">
                Salvar Peça
                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/>
                </svg>
            </button>
        </div>
    </form>
</div>
@endsection