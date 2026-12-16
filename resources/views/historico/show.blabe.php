@extends('layouts.app')

@section('title', 'Detalhes do Histórico - PITAYA Control')

@section('content')
    <div class="max-w-4xl mx-auto bg-white shadow-md rounded-lg p-6">
        <div class="flex justify-between items-center border-b pb-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">
                    Detalhes da Ordem de Serviço #{{ $registro->id_ordem_servico }}
                </h1>
                <p class="text-sm text-gray-500">
                    Registro de auditoria realizado em {{ $registro->historico->data_modificacao->format('d/m/Y \à\s H:i:s') }}
                </p>
            </div>

            <a
                href="{{ url()->previous() }}"
                class="bg-white hover:bg-gray-100 text-gray-900 font-bold text-xs uppercase tracking-wider px-6 py-2.5 rounded-full border border-[#FFCA28] transition"
            >
                VOLTAR
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-sm">
            <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                <span class="block text-xs font-bold uppercase text-gray-500 mb-1">Máquina</span>
                <p class="text-base font-semibold text-gray-900">
                    {{ $registro->maquina->nome_maquina ?? 'N/A' }}
                    @if(!empty($registro->maquina->codigo_tag))
                        <span class="text-gray-500 font-normal">({{ $registro->maquina->codigo_tag }})</span>
                    @endif
                </p>
            </div>

            <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                <span class="block text-xs font-bold uppercase text-gray-500 mb-1">Ordem de Serviço</span>
                <p class="text-base font-semibold text-gray-900">#{{ $registro->id_ordem_servico }}</p>
            </div>

            <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                <span class="block text-xs font-bold uppercase text-gray-500 mb-1">Status Anterior</span>
                <span class="inline-block px-3 py-1 text-xs rounded bg-gray-200 text-gray-800 font-medium">
                    {{ $registro->historico->status_anterior }}
                </span>
            </div>

            <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                <span class="block text-xs font-bold uppercase text-gray-500 mb-1">Status Atual</span>
                <span class="inline-block px-3 py-1 text-xs rounded bg-blue-100 text-blue-800 font-semibold">
                    {{ $registro->historico->status_atual }}
                </span>
            </div>

            <div class="md:col-span-2 bg-gray-50 p-4 rounded-lg border border-gray-200">
                <span class="block text-xs font-bold uppercase text-gray-500 mb-1">Observação Completa</span>
                <p class="text-gray-700 leading-relaxed">
                    {{ $registro->historico->observacao ?? 'Nenhuma observação registrada.' }}
                </p>
            </div>
        </div>
    </div>
@endsection