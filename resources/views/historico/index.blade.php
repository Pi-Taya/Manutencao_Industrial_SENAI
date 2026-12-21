@extends('layouts.app')

@section('title', 'Máquinas - PITAYA Control')

@section('content')
    <div class="max-w-7xl mx-auto bg-white shadow-md rounded-lg p-6">
        <div class="flex justify-between items-center mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Histórico de Máquinas (Auditoria)</h1>
                <p class="text-sm text-gray-500">Linha do tempo de alterações de status das Ordens de Serviço</p>
            </div>
        </div>

        {{-- Barra de Filtros: BUSCA, STATUS, FILTRAR e LIMPAR --}}
        <form method="GET" action="{{ url()->current() }}" class="flex flex-wrap items-end gap-4 mb-6">
            <div class="flex flex-col">
                <label for="busca" class="text-xs font-extrabold uppercase text-gray-900 mb-1.5 tracking-wide">
                    BUSCA
                </label>
                <input
                    type="text"
                    id="busca"
                    name="busca"
                    value="{{ request('busca') }}"
                    placeholder="MÁQUINA ID"
                    class="w-48 px-4 py-2 text-sm bg-white border border-gray-400 rounded-full text-gray-800 placeholder-gray-500 focus:outline-none focus:border-[#FFCA28] focus:ring-1 focus:ring-[#FFCA28]"
                >
            </div>

            <div class="flex flex-col">
                <label for="status" class="text-xs font-extrabold uppercase text-gray-900 mb-1.5 tracking-wide">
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

            <button
                type="submit"
                class="bg-[#FFCA28] hover:bg-[#f5be18] text-gray-900 font-bold text-xs uppercase tracking-wider px-8 py-2.5 rounded-full transition cursor-pointer shadow-sm"
            >
                FILTRAR
            </button>

            <a
                href="{{ url()->current() }}"
                class="bg-white hover:bg-gray-100 text-gray-900 font-bold text-xs uppercase tracking-wider px-8 py-2.5 rounded-full border border-[#FFCA28] transition text-center"
            >
                LIMPAR
            </a>
        </form>

        {{-- Tabela com Coluna Prioridade e Ações --}}
        <div class="overflow-x-auto">
            <table class="min-w-full border border-gray-200 divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold text-gray-700">Data / Hora</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-700">OS #</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-700">Máquina</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-700">Status Anterior</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-700">Status Atual</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-700">Prioridade</th>
                        <th class="px-4 py-3 text-center font-semibold text-gray-700">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                    @forelse ($registros as $item)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 whitespace-nowrap">
                                {{ $item->historico->data_modificacao->format('d/m/Y H:i:s') }}
                            </td>
                            <td class="px-4 py-3 font-medium">
                                #{{ $item->id_ordem_servico }}
                            </td>
                            <td class="px-4 py-3">
                                {{ $item->maquina->nome_maquina ?? 'N/A' }}
                                @if(!empty($item->maquina->codigo_tag))
                                    <span class="text-xs text-gray-500">({{ $item->maquina->codigo_tag }})</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-1 text-xs rounded bg-gray-200 text-gray-800">
                                    {{ $item->historico->status_anterior }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-1 text-xs rounded bg-blue-100 text-blue-800 font-semibold">
                                    {{ $item->historico->status_atual }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-gray-700 font-medium">
                                {{ $item->ordemServico->prioridade->nome_prioridade ?? '-' }}
                            </td>
                            <td class="px-4 py-3 text-center whitespace-nowrap">
                                <a
                                    href="{{ route('historico.show', $item->id_historico) }}"
                                    class="inline-block px-4 py-1.5 rounded-full border border-[#FFCA28] bg-[#23272D] text-white hover:bg-[#FFCA28] hover:text-gray-900 text-xs font-semibold uppercase tracking-wider transition"
                                >
                                    DETALHES
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-6 text-center text-gray-500">
                                Nenhum registro de histórico encontrado.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </form>

        <div class="mt-4">
            {{ $registros->withQueryString()->links() }}
        </div>
    </div>
@endsection