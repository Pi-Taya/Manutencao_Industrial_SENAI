@extends('layouts.app')

@section('title', 'Peças e estoque - PITAYA Control')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pecas.css') }}">
@endpush

@section('content')
    <header class="page-header page-header--section">
        <div>
            <p class="page-eyebrow">ALMOXARIFADO</p>
            <h1>Peças e Estoque</h1>
            <p class="page-description">Acompanhe saldos, pontos de pedido e disponibilidade de peças.</p>
        </div>
        <div class="page-header-action">
            <a class="button" href="{{ route('pecas.create') }}">+ Nova peça</a>
        </div>
    </header>

    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if(session('warning'))<div class="alert alert-warning" role="status">{{ session('warning') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger" role="alert">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif

    <form method="GET" action="{{ route('pecas.index') }}" class="card stock-filter-card">
        <h2 class="filter-heading">FILTROS DE ESTOQUE</h2>
        <div class="form-grid">
            <div class="form-field">
                <label for="search">Buscar peça</label>
                <input type="search" id="search" name="search" value="{{ request('search') }}" placeholder="Ex.: ROL-6204 ou rolamento">
            </div>
            <div class="form-field">
                <label for="estoque">Situação do estoque</label>
                <select id="estoque" name="estoque">
                    <option value="">Todas</option>
                    <option value="disponivel" {{ request('estoque') === 'disponivel' ? 'selected' : '' }}>Disponível</option>
                    <option value="baixo" {{ request('estoque') === 'baixo' ? 'selected' : '' }}>Estoque baixo</option>
                    <option value="indisponivel" {{ request('estoque') === 'indisponivel' ? 'selected' : '' }}>Indisponível</option>
                </select>
            </div>
            <div class="form-field">
                <label for="status">Situação do cadastro</label>
                <select id="status" name="status">
                    <option value="">Todos</option>
                    <option value="ativo" {{ request('status') === 'ativo' ? 'selected' : '' }}>Ativas</option>
                    <option value="inativo" {{ request('status') === 'inativo' ? 'selected' : '' }}>Inativas</option>
                </select>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit">Filtrar</button>
            <a class="button button-filter-clear" href="{{ route('pecas.index') }}">Limpar</a>
        </div>
    </form>

    <div class="table-wrap">
        <table class="data-table stock-table">
            <thead>
                <tr>
                    <th>Código (SKU)</th>
                    <th>Peça</th>
                    <th>Saldo</th>
                    <th>Ponto de pedido</th>
                    <th>Estoque</th>
                    <th>Cadastro</th>
                    <th>Localização</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pecas as $peca)
                    <tr>
                        <td><strong>{{ $peca->codigo_item }}</strong></td>
                        <td>{{ $peca->nome_peca }}</td>
                        <td><strong>{{ $peca->quantidade_estoque }} {{ $peca->unidade_medida }}</strong></td>
                        <td>{{ $peca->ponto_pedido }} {{ $peca->unidade_medida }}</td>
                        <td>
                            @if($peca->quantidade_estoque === 0)
                                <span class="badge badge-danger">Indisponível</span>
                            @elseif($peca->quantidade_estoque <= $peca->ponto_pedido)
                                <span class="badge badge-warning">Estoque baixo</span>
                            @else
                                <span class="badge badge-success">Disponível</span>
                            @endif
                        </td>
                        <td><span class="badge {{ $peca->status ? 'badge-success' : 'badge-danger' }}">{{ $peca->status ? 'Ativa' : 'Inativa' }}</span></td>
                        <td>{{ $peca->localizacao ?: '—' }}</td>
                        <td class="table-actions">
                            <a class="table-link" href="{{ route('pecas.edit', $peca->id_peca) }}">Editar</a>
                            <form action="{{ route('pecas.status', $peca->id_peca) }}" method="POST" class="inline-form"
                                data-confirm-title="{{ $peca->status ? 'Inativar peça' : 'Reativar peça' }}"
                                data-confirm-message="{{ $peca->status ? 'Confirma a inativação? Os vínculos e registros de consumo serão preservados.' : 'Confirma a reativação desta peça?' }}"
                                data-confirm-tone="{{ $peca->status ? 'danger' : 'normal' }}"
                                data-confirm-accept="{{ $peca->status ? 'Inativar' : 'Reativar' }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="{{ $peca->status ? 0 : 1 }}">
                                <button type="submit" class="{{ $peca->status ? 'btn-danger' : 'btn-secondary' }}">{{ $peca->status ? 'Inativar' : 'Reativar' }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="empty-state" colspan="8">
                            Nenhuma peça encontrada para os filtros informados.
                            <a class="table-link" href="{{ route('pecas.index') }}">Limpar filtros</a>
                            <a class="table-link" href="{{ route('pecas.create') }}">Cadastrar peça</a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $pecas->links() }}</div>
@endsection
