<?php

namespace App\Http\Controllers;

use App\Models\Armazena;
use App\Models\HistoricoMaquina;
use App\Models\Maquina;
use App\Models\Setor;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HistoricoMaquinaController extends Controller
{
    private const TIPOS_EVENTO = ['Preventiva', 'Corretiva', 'Preditiva', 'Troca de Peça'];

    private const STATUS = [
        'Aberta',
        'Aguardando Aprovação',
        'Em Andamento',
        'Aguardando Peça',
        'Aguardando Validação',
        'Concluída',
        'Cancelada',
    ];

    public function index(Request $request): View
    {
        $filtros = $request->validate([
            'busca' => ['nullable', 'string', 'max:100'],
            'id_maquina' => ['nullable', 'integer', 'exists:maquinas,id_maquina'],
            'id_setor' => ['nullable', 'integer', 'exists:setores,id_setor'],
            'tipo_evento' => ['nullable', 'in:' . implode(',', self::TIPOS_EVENTO)],
            'status' => ['nullable', 'in:' . implode(',', self::STATUS)],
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
            'ordemServico.prioridade',
            'ordemServico.tipoManutencao',
            'maquina.setor',
        ])->whereHas('historico');

        if (!empty($filtros['busca'])) {
            $busca = $filtros['busca'];
            $consulta->whereHas('maquina', function ($consultaMaquina) use ($busca) {
                $consultaMaquina
                    ->where('codigo_tag', 'like', '%' . $busca . '%')
                    ->orWhere('nome_maquina', 'like', '%' . $busca . '%');

                if (ctype_digit($busca)) {
                    $consultaMaquina->orWhere('id_maquina', (int) $busca);
                }
            });
        }

        if (!empty($filtros['id_maquina'])) {
            $consulta->where('id_maquina', $filtros['id_maquina']);
        }

        if (!empty($filtros['id_setor'])) {
            $consulta->whereHas(
                'maquina',
                fn($consultaMaquina) => $consultaMaquina->where('id_setor', $filtros['id_setor'])
            );
        }

        if (!empty($filtros['status'])) {
            $consulta->whereHas(
                'historico',
                fn($consultaHistorico) => $consultaHistorico->where('status_atual', $filtros['status'])
            );
        }

        if (!empty($filtros['tipo_evento'])) {
            if ($filtros['tipo_evento'] === 'Troca de Peça') {
                $consulta->whereHas(
                    'historico',
                    fn($consultaHistorico) => $consultaHistorico->where('observacao', 'like', 'Troca de peça:%')
                );
            } else {
                $consulta->whereHas(
                    'ordemServico.tipoManutencao',
                    fn($consultaTipo) => $consultaTipo->where('nome_manutencao', $filtros['tipo_evento'])
                );
            }
        }

        if (!empty($filtros['data_inicial']) || !empty($filtros['data_final'])) {
            $consulta->whereHas('historico', function ($consultaHistorico) use ($filtros) {
                if (!empty($filtros['data_inicial'])) {
                    $consultaHistorico->whereDate('data_modificacao', '>=', $filtros['data_inicial']);
                }

                if (!empty($filtros['data_final'])) {
                    $consultaHistorico->whereDate('data_modificacao', '<=', $filtros['data_final']);
                }
            });
        }

        $registros = $consulta
            ->orderByDesc(
                HistoricoMaquina::query()
                    ->select('data_modificacao')
                    ->whereColumn('historico_maquina.id_historico', 'armazenas.id_historico')
                    ->limit(1)
            )
            ->paginate(15)
            ->withQueryString();

        return view('historico.index', [
            'registros' => $registros,
            'maquinas' => Maquina::orderBy('nome_maquina')->get(['id_maquina', 'nome_maquina', 'codigo_tag']),
            'setores' => Setor::orderBy('nome_setor')->get(['id_setor', 'nome_setor']),
            'tiposEvento' => self::TIPOS_EVENTO,
            'statusDisponiveis' => self::STATUS,
        ]);
    }

    public function show(Armazena $registro): View
    {
        $registro->load([
            'historico',
            'ordemServico.prioridade',
            'ordemServico.tipoManutencao',
            'ordemServico.solicitante',
            'ordemServico.tecnicos',
            'ordemServico.pecas',
            'ordemServico.parecer',
            'maquina.setor',
        ]);

        return view('historico.show', compact('registro'));
    }
}
