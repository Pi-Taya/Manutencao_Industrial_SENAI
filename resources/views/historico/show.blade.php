@extends('layouts.app')

@section('title', 'Detalhes do Histórico - PITAYA Control')

@section('content')
<style>
    .detalhes-container {
        max-width: 1100px;
        margin: 0 auto;
        padding: 1.5rem 1rem;
        font-family: inherit;
    }

    /* Banner Título Amarelo */
    .detalhes-banner-wrapper {
        display: flex;
        justify-content: center;
        margin-bottom: 1.5rem;
    }
    .detalhes-banner {
        background-color: #FFCA28;
        color: #212529;
        font-weight: 800;
        font-size: 1.65rem;
        line-height: 1.25;
        text-align: center;
        text-transform: uppercase;
        padding: 1rem 4.5rem;
        border-radius: 9999px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.08);
    }

    /* Botão Voltar para Histórico */
    .detalhes-voltar-wrapper {
        display: flex;
        justify-content: flex-end;
        margin-bottom: 1.25rem;
    }
    .btn-voltar-historico {
        background-color: #FFCA28;
        color: #212529;
        font-weight: 700;
        font-size: 0.8rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 0.65rem 1.75rem;
        border-radius: 9999px;
        text-decoration: none;
        transition: background-color 0.2s;
        box-shadow: 0 2px 4px rgba(0,0,0,0.08);
    }
    .btn-voltar-historico:hover {
        background-color: #f3bc16;
    }

    /* Card Escuro Principal */
    .resumo-card {
        background-color: #23272D;
        border-radius: 1.5rem;
        padding: 1.75rem;
        color: #F3F4F6;
        box-shadow: 0 10px 25px rgba(0,0,0,0.15);
    }

    /* Cabeçalho do Card */
    .resumo-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 1rem;
        padding-bottom: 1.25rem;
        margin-bottom: 1.5rem;
        border-bottom: 1px solid #3A3F47;
    }
    .resumo-title-group {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    .resumo-title-group svg {
        width: 28px;
        height: 28px;
        color: #FFCA28;
    }
    .resumo-title {
        color: #FFCA28;
        font-size: 1.35rem;
        font-weight: 800;
        text-transform: uppercase;
        margin: 0;
        letter-spacing: 0.03em;
    }
    .badge-prioridade {
        border: 1px solid #FFCA28;
        color: #FFCA28;
        background-color: rgba(255, 202, 40, 0.08);
        padding: 0.4rem 1.35rem;
        border-radius: 9999px;
        font-size: 0.85rem;
        font-weight: 600;
    }

    /* Grid de Blocos Internos */
    .resumo-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 1rem;
    }
    @media (max-width: 768px) {
        .resumo-grid {
            grid-template-columns: 1fr;
        }
    }

    .info-box {
        background-color: #3A3F47;
        border-radius: 0.85rem;
        padding: 1rem 1.25rem;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }
    .info-box-full {
        grid-column: 1 / -1;
    }
    .info-label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        color: #CBD5E1;
        letter-spacing: 0.05em;
        margin-bottom: 0.4rem;
    }
    .info-value {
        font-size: 1.25rem;
        font-weight: 700;
        color: #FFFFFF;
    }

    /* Barra vertical amarela na OS */
    .os-highlight {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    .os-bar {
        width: 4px;
        height: 26px;
        background-color: #FFCA28;
        border-radius: 9999px;
        display: inline-block;
    }

    /* Cores dos Status */
    .status-verde { color: #22C55E; }
    .status-amarelo { color: #FFCA28; }

    /* Rodapé Responsável Técnico + Tipo de Manutenção */
    .responsavel-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 1rem;
    }
    .badge-tipo-manutencao {
        background-color: #23272D;
        color: #F3F4F6;
        padding: 0.55rem 1.25rem;
        border-radius: 0.65rem;
        font-size: 0.85rem;
        font-weight: 700;
    }
</style>

@php
    $statusAnterior = $registro->historico->status_anterior ?? '-';
    $statusAtual = $registro->historico->status_atual ?? '-';

    $corAnterior = in_array(mb_strtolower($statusAnterior), ['aberta', 'concluído', 'concluido']) ? 'status-verde' : 'status-amarelo';
    $corAtual = in_array(mb_strtolower($statusAtual), ['concluído', 'concluido']) ? 'status-verde' : 'status-amarelo';

    $prioridade = $registro->ordemServico->prioridade->nome_prioridade
        ?? $registro->ordemServico->statusPrioridade->nome_prioridade
        ?? 'Prioridade Normal';

    $setor = $registro->maquina->setor->nome_setor
        ?? $registro->maquina->setor->nome
        ?? 'Setor não informado';

    $tipoManutencao = $registro->ordemServico->tipoManutencao->nome_tipo
        ?? $registro->ordemServico->tipoManutencao->descricao
        ?? 'Manutenção';

    $tecnicoNome = $registro->ordemServico->usuario->name
        ?? $registro->ordemServico->tecnico->name
        ?? auth()->user()->name
        ?? 'Não atribuído';
@endphp

<div class="detalhes-container">
    {{-- Banner Superior Amarelo --}}
    <div class="detalhes-banner-wrapper">
        <div class="detalhes-banner">
            HISTÓRICO DE MÁQUINAS<br>
            DETALHES DA OS - {{ $registro->id_ordem_servico }}
        </div>
    </div>

    {{-- Botão Voltar para Histórico --}}
    <div class="detalhes-voltar-wrapper">
        <a href="{{ route('historico.index') }}" class="btn-voltar-historico">
            VOLTAR PARA HISTÓRICO
        </a>
    </div>

    {{-- Card Escuro: RESUMO DA ORDEM DE SERVIÇO --}}
    <div class="resumo-card">
        <div class="resumo-header">
            <div class="resumo-title-group">
                <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <h2 class="resumo-title">RESUMO DA ORDEM DE SERVIÇO</h2>
            </div>

            <span class="badge-prioridade">{{ $prioridade }}</span>
        </div>

        <div class="resumo-grid">
            {{-- Ordem de Serviço --}}
            <div class="info-box">
                <span class="info-label">ORDEM DE SERVIÇO</span>
                <div class="os-highlight">
                    <span class="os-bar"></span>
                    <span class="info-value">OS - {{ $registro->id_ordem_servico }}</span>
                </div>
            </div>

            {{-- Máquina / Equipamento --}}
            <div class="info-box">
                <span class="info-label">MÁQUINA / EQUIPAMENTO</span>
                <span class="info-value">
                    @if(!empty($registro->maquina->codigo_tag))
                        {{ $registro->maquina->codigo_tag }} ({{ $registro->maquina->nome_maquina ?? 'N/A' }})
                    @else
                        {{ $registro->maquina->nome_maquina ?? 'N/A' }}
                    @endif
                </span>
            </div>

            {{-- Setor Operacional --}}
            <div class="info-box">
                <span class="info-label">SETOR OPERACIONAL</span>
                <span class="info-value">{{ $setor }}</span>
            </div>

            {{-- Status Anterior --}}
            <div class="info-box">
                <span class="info-label">STATUS ANTERIOR</span>
                <span class="info-value {{ $corAnterior }}">{{ $statusAnterior }}</span>
            </div>

            {{-- Status Atual --}}
            <div class="info-box">
                <span class="info-label">STATUS ATUAL</span>
                <span class="info-value {{ $corAtual }}">{{ $statusAtual }}</span>
            </div>

            {{-- Data / Hora Modificação --}}
            <div class="info-box">
                <span class="info-label">DATA / HORA MODIFICAÇÃO</span>
                <span class="info-value">{{ $registro->historico->data_modificacao->format('d/m/Y H:i') }}</span>
            </div>

            {{-- Responsável Técnico + Tipo de Manutenção --}}
            <div class="info-box info-box-full">
                <div class="responsavel-row">
                    <div>
                        <span class="info-label" style="display:block;">RESPONSÁVEL TÉCNICO</span>
                        <span class="info-value" style="font-size: 1.05rem;">{{ $tecnicoNome }}</span>
                    </div>

                    <span class="badge-tipo-manutencao">{{ $tipoManutencao }}</span>
                </div>
            </div>

            {{-- Observação --}}
            <div class="info-box info-box-full">
                <span class="info-label">OBSERVAÇÃO</span>
                <span class="info-value" style="font-size: 0.95rem; font-weight: 400; color: #E2E8F0;">
                    {{ $registro->historico->observacao ?? 'Nenhuma observação registrada.' }}
                </span>
            </div>
        </div>
    </div>
</div>
@endsection