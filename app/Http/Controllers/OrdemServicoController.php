<?php

namespace App\Http\Controllers;

use App\Models\OrdemServico;
use App\Models\Maquina;
use App\Models\TipoManutencao;
use App\Models\StatusPrioridade;
use App\Models\StatusMaquina;
use App\Models\User;
use App\Models\Armazena;    
use App\Models\HistoricoServico;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

class OrdemServicoController extends Controller
{
    // ... (métodos index, create, store, show e alocarTecnicos permanecem iguais) ...

    /**
     * Atualizar o status do atendimento, registrar auditoria e encerrar a OS (RF09)
     */
    public function atualizarStatus(Request $request, $id)
    {
        $request->validate([
            'status'     => 'required|in:Aberta,Aguardando Aprovação,Em Andamento,Aguardando Peça,Aguardando Validação,Concluída,Cancelada',
            'observacao' => 'nullable|string|max:500', // <-- Validação da observação adicionada
        ]);

        $ordem = OrdemServico::findOrFail($id);
        $novoStatus = $request->status;
        $agora = Carbon::now();

        DB::transaction(function () use ($ordem, $novoStatus, $agora, $request) {
            
            // 1. Ponto de Integração: Registro de Auditoria antes de atualizar a OS
            $historico = HistoricoServico::create([
                'data_modificacao' => $agora,
                'status_anterior'  => $ordem->status,
                'status_atual'     => $novoStatus,
                'observacao'       => $request->input('observacao'),
            ]);

            Armazena::create([
                'id_ordem_servico' => $ordem->id_ordem_servico,
                'id_historico'     => $historico->id_historico,
                'id_maquina'       => $ordem->id_maquina, // Evita uma query extra ao banco em relação a $ordem->maquina->id_maquina
            ]);

            // 2. Preparação dos dados de atualização da OS
            $dadosAtualizacao = ['status' => $novoStatus];

            if ($novoStatus === 'Em Andamento' && is_null($ordem->data_inicio_atendimento)) {
                $dadosAtualizacao['data_inicio_atendimento'] = $agora;
            }

            $isEncerramento = in_array($novoStatus, ['Concluída', 'Cancelada']);

            if ($isEncerramento && is_null($ordem->data_fechamento)) {
                $dadosAtualizacao['data_fechamento'] = $agora;
                $dadosAtualizacao['tempo_parada_minutos'] = Carbon::parse($ordem->data_abertura)->diffInMinutes($agora);

                if ($ordem->parou_producao) {
                    $outraOsParando = OrdemServico::where('id_maquina', $ordem->id_maquina)
                        ->where('id_ordem_servico', '!=', $ordem->id_ordem_servico)
                        ->where('parou_producao', true)
                        ->whereNotIn('status', ['Concluída', 'Cancelada'])
                        ->exists();

                    if (!$outraOsParando) {
                        $statusAtiva = StatusMaquina::where('estado_da_maquina', 'Ativa')->first();
                        if ($statusAtiva && $ordem->maquina) {
                            $ordem->maquina->update(['id_status_maquina' => $statusAtiva->id_status_maquina]);
                        }
                    }
                }
            }

            // 3. Atualização efetiva da Ordem de Serviço
            $ordem->update($dadosAtualizacao);
        });

        return redirect()->route('ordens.show', $ordem->id_ordem_servico)
            ->with('success', "Status da OS alterado para: {$novoStatus}");
    }
}