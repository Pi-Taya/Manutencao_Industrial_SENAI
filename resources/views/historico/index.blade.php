@extends('layouts.app')

@section('title', 'Histórico de Máquinas - PITAYA Control')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6">
    
    {{-- Banner Título Amarelo --}}
    <div class="flex justify-center mb-8">
        <div class="bg-[#FFCA28] text-[#212529] font-extrabold text-2xl md:text-3xl tracking-wide uppercase px-16 py-3 rounded-full shadow-sm text-center">
            HISTÓRICO DE MÁQUINAS
        </div>
    </div>

    {{-- Formulário de Filtros (Busca, Status, Filtrar e Limpar) --}}
    <form method="GET" action="{{ url()->current() }}" class="flex flex-wrap items-end gap-4 mb-6">
        {{-- Campo Busca --}}
        <div class="flex flex-col">
            <label for="busca" class="text-xs font-extrabold uppercase text-[#212529] mb-1.5 tracking-wide">
                BUSCA
            </label>
            <input 
                type="text" 
                id="busca" 
                name="busca" 
                value="{{ request('busca') }}"
                placeholder="MÁQUINA ID" 
                class="w-44 px-4 py-2 text-sm bg-white border border-gray-400 rounded-full text-gray-800 placeholder-gray-500 focus:outline-none focus:border-[#FFCA28] focus:ring-1 focus:ring-[#FFCA28]"
            >
        </div>

        {{-- Campo Status --}}
        <div class="flex flex-col">
            <label for="status" class="text-xs font-extrabold uppercase text-[#212529] mb-1.5 tracking-wide">
                STATUS
            </label>
            <select 
                id="status" 
                name="status" 
                class="w-48 px-4 py-2 text-sm bg-white border border-gray-400 rounded-full text-gray-700 focus:outline-none focus:border-[#FFCA28] focus:ring-1 focus:ring-[#FFCA28]"
            >
                <option value="">SELECIONE</option>
                <option value="Em andamento" {{ request('status') == 'Em andamento' ? 'selected' : '' }}>Em andamento</option>
                <option value="Aguardando peça" {{ request('status') == 'Aguardando peça' ? 'selected' : '' }}>Aguardando peça</option>
                <option value="Concluído" {{ request('status') == 'Concluído' ? 'selected' : '' }}>Concluído</option>
                <option value="Aberta" {{ request('status') == 'Aberta' ? 'selected' : '' }}>Aberta</option>
            </select>
        </div>

        {{-- Botão Filtrar --}}
        <button 
            type="submit" 
            class="bg-[#FFCA28] hover:bg-[#f5be18] text-[#212529] font-bold text-xs uppercase tracking-wider px-8 py-2.5 rounded-full transition cursor-pointer shadow-sm"
        >
            FILTRAR
        </button>

        {{-- Botão Limpar --}}
        <a 
            href="{{ url()->current() }}" 
            class="bg-[#FDFBF7] hover:bg-gray-100 text-[#212529] font-bold text-xs uppercase tracking-wider px-8 py-2.5 rounded-full border border-[#FFCA28] transition text-center"
        >
            LIMPAR
        </a>
    </form>

    {{-- Card Escuro da Tabela --}}
    <div class="bg-[#23272D] rounded-3xl shadow-xl overflow-hidden pb-5">
        
        {{-- Cabeçalho do Card --}}
        <div class="px-6 py-4 flex items-center gap-3">
            <svg class="w-7 h-7 text-[#FFCA28]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <h2 class="text-[#FFCA28] font-bold text-xl tracking-wide uppercase">
                HISTÓRICO DE MÁQUINAS
            </h2>
        </div>

        {{-- Faixa de Títulos das Colunas --}}
        <div class="bg-[#343941] px-6 py-3 hidden md:grid md:grid-cols-12 gap-4 text-xs font-bold text-gray-200 uppercase tracking-wider text-center">
            <div class="col-span-2 text-left pl-3">ORDEM DE SERVIÇO</div>
            <div class="col-span-2">DATA MODIFICAÇÃO</div>
            <div class="col-span-2">MÁQUINA</div>
            <div class="col-span-2">STATUS ATUAL</div>
            <div class="col-span-2">OBSERVAÇÃO</div>
            <div class="col-span-2">AÇÕES</div>
        </div>

        {{-- Lista de Registros em Cards Horizontais --}}
        <div class="px-4 pt-3 space-y-2.5">
            @forelse ($registros as $item)
                @php
                    $statusAtual = $item->historico->status_atual ?? '-';
                    $corStatus = match(mb_strtolower($statusAtual)) {
                        'concluído', 'concluido' => 'text-emerald-400',
                        'em andamento', 'aguardando peça', 'aguardando peca' => 'text-[#FFCA28]',
                        default => 'text-gray-200',
                    };
                @endphp

                <div class="bg-[#3A3F47] hover:bg-[#434952] transition rounded-xl px-4 py-3 grid grid-cols-1 md:grid-cols-12 gap-3 items-center text-sm text-gray-100">
                    
                    {{-- Ordem de Serviço com barra vertical amarela --}}
                    <div class="col-span-2 flex items-center gap-3 font-bold">
                        <span class="w-1 h-6 bg-[#FFCA28] rounded-full inline-block"></span>
                        <span>OS-{{ $item->id_ordem_servico }}</span>
                    </div>

                    {{-- Data Modificação --}}
                    <div class="col-span-2 text-center text-gray-200 text-xs md:text-sm">
                        {{ $item->historico->data_modificacao->format('d/m/Y H:i') }}
                    </div>

                    {{-- Máquina --}}
                    <div class="col-span-2 text-center font-medium text-gray-100">
                        MÁQUINA: {{ $item->maquina->codigo_tag ?? ($item->maquina->nome_maquina ?? 'N/A') }}
                    </div>

                    {{-- Status Atual colorido --}}
                    <div class="col-span-2 text-center font-semibold {{ $corStatus }}">
                        {{ $statusAtual }}
                    </div>

                    {{-- Observação --}}
                    <div class="col-span-2 text-center text-xs text-gray-200 line-clamp-2" title="{{ $item->historico->observacao ?? '-' }}">
                        {{ $item->historico->observacao ?? '-' }}
                    </div>

                    {{-- Ações (Botão Detalhes) --}}
                    <div class="col-span-2 flex justify-center">
                        <button 
                            type="button"
                            onclick="abrirModalDetalhes({
                                os: 'OS-{{ $item->id_ordem_servico }}',
                                data: '{{ $item->historico->data_modificacao->format('d/m/Y H:i:s') }}',
                                maquina: '{{ addslashes($item->maquina->nome_maquina ?? 'N/A') }} {{ !empty($item->maquina->codigo_tag) ? '(' . addslashes($item->maquina->codigo_tag) . ')' : '' }}',
                                statusAnterior: '{{ addslashes($item->historico->status_anterior ?? '-') }}',
                                statusAtual: '{{ addslashes($statusAtual) }}',
                                observacao: '{{ addslashes($item->historico->observacao ?? 'Nenhuma observação registrada.') }}'
                            })"
                            class="px-5 py-1.5 rounded-full border border-[#FFCA28] text-gray-100 hover:bg-[#FFCA28] hover:text-[#212529] text-xs font-semibold uppercase tracking-wider transition cursor-pointer"
                        >
                            DETALHES
                        </button>
                    </div>
                </div>
            @empty
                <div class="bg-[#3A3F47] rounded-xl px-6 py-8 text-center text-gray-300 text-sm">
                    Nenhum registro de histórico encontrado.
                </div>
            @endforelse
        </div>
    </div>

    {{-- Paginação --}}
    <div class="mt-4">
        {{ $registros->withQueryString()->links() }}
    </div>
</div>

{{-- Modal de Detalhes --}}
<div id="modalDetalhes" class="fixed inset-0 bg-black/60 hidden items-center justify-center z-50 px-4">
    <div class="bg-[#23272D] border border-[#3A3F47] text-gray-100 rounded-2xl max-w-lg w-full p-6 shadow-2xl">
        <div class="flex justify-between items-center border-b border-[#3A3F47] pb-3 mb-4">
            <h3 class="text-lg font-bold text-[#FFCA28] uppercase" id="modalTituloOs">Detalhes da OS</h3>
            <button type="button" onclick="fecharModalDetalhes()" class="text-gray-400 hover:text-white text-xl font-bold cursor-pointer">&times;</button>
        </div>

        <div class="space-y-3 text-sm">
            <div>
                <span class="text-gray-400 block text-xs uppercase font-semibold">Máquina</span>
                <span id="modalMaquina" class="font-medium text-white"></span>
            </div>
            <div>
                <span class="text-gray-400 block text-xs uppercase font-semibold">Data / Hora da Modificação</span>
                <span id="modalData" class="text-gray-200"></span>
            </div>
            <div class="grid grid-cols-2 gap-4 bg-[#343941] p-3 rounded-xl">
                <div>
                    <span class="text-gray-400 block text-xs uppercase font-semibold">Status Anterior</span>
                    <span id="modalStatusAnterior" class="font-semibold text-gray-300"></span>
                </div>
                <div>
                    <span class="text-gray-400 block text-xs uppercase font-semibold">Status Atual</span>
                    <span id="modalStatusAtual" class="font-semibold text-[#FFCA28]"></span>
                </div>
            </div>
            <div>
                <span class="text-gray-400 block text-xs uppercase font-semibold">Observação Completa</span>
                <p id="modalObservacao" class="bg-[#343941] p-3 rounded-xl text-gray-200 mt-1"></p>
            </div>
        </div>

        <div class="mt-6 flex justify-end">
            <button type="button" onclick="fecharModalDetalhes()" class="bg-[#FFCA28] hover:bg-[#f5be18] text-[#212529] font-bold text-xs uppercase px-6 py-2 rounded-full cursor-pointer">
                Fechar
            </button>
        </div>
    </div>
</div>

<script>
    function abrirModalDetalhes(dados) {
        document.getElementById('modalTituloOs').textContent = 'Detalhes - ' + dados.os;
        document.getElementById('modalMaquina').textContent = dados.maquina;
        document.getElementById('modalData').textContent = dados.data;
        document.getElementById('modalStatusAnterior').textContent = dados.statusAnterior;
        document.getElementById('modalStatusAtual').textContent = dados.statusAtual;
        document.getElementById('modalObservacao').textContent = dados.observacao;

        const modal = document.getElementById('modalDetalhes');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function fecharModalDetalhes() {
        const modal = document.getElementById('modalDetalhes');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
</script>
@endsection