<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Histórico de Serviços - Auditoria</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 text-gray-800 p-6">
    <div class="max-w-7xl mx-auto bg-white shadow-md rounded-lg p-6">
        <div class="flex justify-between items-center mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Histórico de Serviços (Auditoria)</h1>
                <p class="text-sm text-gray-500">Linha do tempo de alterações de status das Ordens de Serviço</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full border border-gray-200 divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold text-gray-700">Data / Hora</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-700">OS #</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-700">Máquina</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-700">Status Anterior</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-700">Status Atual</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-700">Observação</th>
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
                            <td class="px-4 py-3 text-gray-600">
                                {{ $item->historico->observacao ?? '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-6 text-center text-gray-500">
                                Nenhum registro de histórico encontrado.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $registros->links() }}
        </div>
    </div>
</body>
</html>
