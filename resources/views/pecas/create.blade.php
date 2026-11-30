@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="{{ asset('css/pecas.css') }}">

<div class="container py-3">
    <!-- Faixa amarela principal -->
    <div class="pitaya-title-banner text-uppercase">
        Cadastro de Peças
    </div>
<!--________________________________________________________________________________________________________________________________________________________________-->
    <!-- Linha com a aba à esquerda e botão "VOLTAR PARA A LISTA" à direita -->
    <div class="d-flex justify-content-between align-items-end flex-wrap gap-2">
        <div class="pitaya-form-tab">
            Cadastrar Nova Peça
        </div>

        <a href="{{ route('pecas.index') }}" class="btn-pitaya-primary mb-2">
            Voltar para a Lista
        </a>
    </div>

    <form action="{{ route('pecas.store') }}" method="POST">
        @csrf
<!--________________________________________________________________________________________________________________________________________________________________-->
        <!-- Card bege/cinza do formulário -->
        <div class="pitaya-form-card">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Código interno (SKU) <span class="pitaya-required">*</span></label>
                    <input type="text" name="codigo_item" class="form-control" placeholder="Ex: 12354" maxlength="50" required>
                </div>

                <div class="col-md-9">
                    <label class="form-label">Descrição padronizada <span class="pitaya-required">*</span></label>
                    <input type="text" name="nome_peca" class="form-control" placeholder="Ex: Rolamento 2343-SHF" maxlength="100" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Unidade de medida <span class="pitaya-required">*</span></label>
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
                    <label class="form-label">Estoque atual <span class="pitaya-required">*</span></label>
                    <input type="number" name="quantidade_estoque" class="form-control" value="0" min="0" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Ponto de pedido (Gatilho compra) <span class="pitaya-required">*</span></label>
                    <input type="number" name="ponto_pedido" class="form-control" value="0" min="0" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Criticidade (XYZ) <span class="pitaya-required">*</span></label>
                    <select name="criticidade" class="form-select" required>
                        <option value="X">Classe X - Alta (Crítica)</option>
                        <option value="Y" selected>Classe Y - Média</option>
                        <option value="Z">Classe Z - Baixa</option>
                    </select>
                </div>

                <div class="col-md-8">
                    <label class="form-label">Localização Física / Armazenamento</label>
                    <input type="text" name="localizacao" class="form-control pitaya-input-tall" placeholder="Ex: Corredor B - Prat. 03 - Gav. 12 (Local seco)" maxlength="80">
                </div>

                <div class="col-12">
                    <div class="pitaya-checkbox-wrap">
                        <input class="form-check-input" type="checkbox" name="status" id="status" checked>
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
                Salvar Peça
                <!-- Ícone de envio/seta -->
                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/>
                </svg>
            </button>
        </div>
    </form>
</div>
@endsection