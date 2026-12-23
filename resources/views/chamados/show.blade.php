@extends('layouts.app')

@section('title', "Chamado {$numero} - PITAYA Control")

@section('content')
    <header class="page-header">
        <div>
            <p class="page-eyebrow">Detalhes da solicitação</p>
            <h1>Chamado {{ $numero }}</h1>
        </div>
        <a class="btn-secondary" href="{{ route('chamados.index') }}">Voltar aos chamados</a>
    </header>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            @foreach ($errors->all() as $erro)
                <p>{{ $erro }}</p>
            @endforeach
        </div>
    @endif
    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif

    <section class="card details-card">
        <h2>Informações do chamado</h2>
        <dl class="details-list">
            <dt>Situação</dt>
            <dd><span class="badge">{{ $chamado->status }}</span></dd>

            <dt>Data de abertura</dt>
            <dd>{{ $chamado->data_abertura?->format('d/m/Y H:i') ?? 'Não informado' }}</dd>

            <dt>Prioridade</dt>
            <dd><span class="badge {{ in_array($chamado->prioridade, ['Crítica', 'Alta'], true) ? 'badge-danger' : ($chamado->prioridade === 'Média' ? 'badge-warning' : 'badge-success') }}">{{ $chamado->prioridade }}</span></dd>

            <dt>Máquina</dt>
            <dd>{{ $chamado->maquina?->codigo_tag }} — {{ $chamado->maquina?->nome_maquina }}</dd>

            <dt>Setor da máquina</dt>
            <dd>{{ $chamado->maquina?->setor?->nome_setor ?? 'Não informado' }}</dd>

            <dt>Solicitante</dt>
            <dd>{{ $chamado->solicitante?->nome_usuario ?? 'Não informado' }}</dd>

            <dt>Situação da máquina</dt>
            <dd>{{ $situacoes[$chamado->situacao_maquina] ?? $chamado->situacao_maquina }}</dd>

            <dt>Risco à segurança</dt>
            <dd>{{ $chamado->risco_seguranca ? 'Sim' : 'Não' }}</dd>

            <dt>Risco ao meio ambiente</dt>
            <dd>{{ $chamado->risco_meio_ambiente ? 'Sim' : 'Não' }}</dd>

            <dt>Sintoma observado</dt>
            <dd>{{ $sintomas[$chamado->sintoma] ?? $chamado->sintoma }}</dd>

            <dt>Descrição</dt>
            <dd>{{ $chamado->descricao }}</dd>
        </dl>
    </section>

    @if ($chamado->ordemServico)
        <section class="card details-card">
            <h2>Ordem de Serviço vinculada</h2>
            <p>Este chamado foi convertido em uma Ordem de Serviço.</p>
            <a class="table-link" href="{{ route('ordens.show', $chamado->ordemServico->id_ordem_servico) }}">
                Consultar OS #{{ $chamado->ordemServico->id_ordem_servico }}
            </a>
        </section>
    @elseif (!empty($permissoes['pode_converter']) && $chamado->status === 'Aberto')
        <section class="card details-card">
            <h2>Encaminhar para manutenção</h2>
            <p>A conversão cria uma OS corretiva vinculada a este chamado e registra o evento no histórico da máquina.</p>
            <form
                method="POST"
                action="{{ route('chamados.converter', $chamado) }}"
                data-confirm-title="Converter chamado em OS"
                data-confirm-message="Deseja criar uma Ordem de Serviço corretiva para este chamado? A ação será registrada no histórico da máquina."
                data-confirm-accept="Criar OS"
            >
                @csrf
                <button type="submit">Transformar em OS</button>
            </form>
        </section>
    @endif
@endsection
