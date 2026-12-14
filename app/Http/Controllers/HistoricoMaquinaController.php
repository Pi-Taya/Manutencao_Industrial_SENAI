<?php

namespace App\Http\Controllers;

use App\Models\Armazena;
use App\Models\Maquina;
use App\Models\Setor;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HistoricoMaquinaController extends Controller
{
    private const TIPOS_EVENTO = ['Preventiva', 'Corretiva', 'Preditiva', 'Troca de Peça'];

    public function index(Request $request): View
    {
        $dadosValidados = $request->validate([
            'id_maquina' => ['nullable', 'integer', 'exists:maquinas,id_maquina'],
            'id_setor' => ['nullable', 'integer', 'exists:setores,id_setor'],
            'tipo_evento' => ['nullable', 'in:Preventiva,Corretiva,Preditiva,Troca de Peça'],
            'data_inicial' => ['nullable', 'date_format:Y-m-d'],
            'data_final' => [
                'nullable',
                'date_format:Y-m-d',
                Rule::when($request->filled('data_inicial'), ['after_or_equal:data_inicial']),
            ],
        ], [
            'data_final.after_or_equal' => 'A data final deve ser igual ou posterior à data inicial.',
        ]);

        $consulta = Armazena::with([
            'historico',
            'ordemServico.tipoManutencao',
            'maquina.setor',
        ])->whereHas('historico');

        if (!empty($dadosValidados['id_maquina'])) {
            $consulta->where('id_maquina', $dadosValidados['id_maquina']);
        }

        if (!empty($dadosValidados['id_setor'])) {
            $consulta->whereHas('maquina', fn ($consultaMaquina) => $consultaMaquina->where('id_setor', $dadosValidados['id_setor']));
        }

        if (!empty($dadosValidados['tipo_evento'])) {
            if ($dadosValidados['tipo_evento'] === 'Troca de Peça') {
                $consulta->whereHas('historico', fn ($consultaHistorico) => $consultaHistorico
                    ->where('observacao', 'like', 'Troca de peça:%'));
            } else {
                $consulta->whereHas(
                    'ordemServico.tipoManutencao',
                    fn ($consultaTipo) => $consultaTipo->where('nome_manutencao', $dadosValidados['tipo_evento'])
                );
            }
        }

        if (!empty($dadosValidados['data_inicial']) || !empty($dadosValidados['data_final'])) {
            $consulta->whereHas('historico', function ($consultaHistorico) use ($dadosValidados) {
                if (!empty($dadosValidados['data_inicial'])) {
                    $consultaHistorico->whereDate('data_modificacao', '>=', $dadosValidados['data_inicial']);
                }

                if (!empty($dadosValidados['data_final'])) {
                    $consultaHistorico->whereDate('data_modificacao', '<=', $dadosValidados['data_final']);
                }
            });
        }

        $registros = $consulta
            ->orderByDesc(
                \App\Models\HistoricoMaquina::select('data_modificacao')
                    ->whereColumn('historico_maquina.id_historico', 'armazenas.id_historico')
                    ->limit(1)
            )
            ->paginate(15)
            ->withQueryString();

        $maquinas = Maquina::orderBy('nome_maquina')->get(['id_maquina', 'nome_maquina', 'codigo_tag']);
        $setores = Setor::orderBy('nome_setor')->get(['id_setor', 'nome_setor']);
        $tiposEvento = self::TIPOS_EVENTO;

        return view('historico.index', compact('registros', 'maquinas', 'setores', 'tiposEvento'));
    }
}
