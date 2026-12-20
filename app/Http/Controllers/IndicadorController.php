<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Maquina;
use App\Models\Setor;
use App\Services\IndicadorService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class IndicadorController extends Controller
{
    public function __construct(private readonly IndicadorService $indicadorService)
    {
    }

    public function index(Request $request): View
    {
        $perfil = Auth::user()->perfil->tipo_perfil ?? '';
        abort_unless($this->indicadorService->perfilPodeVer($perfil), 403);

        $filtros = $request->validate([
            'inicio' => ['nullable', 'date_format:Y-m-d'],
            'fim' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:inicio'],
            'id_maquina' => ['nullable', 'integer', 'exists:maquinas,id_maquina'],
            'id_setor' => ['nullable', 'integer', 'exists:setores,id_setor'],
            'tipo' => ['nullable', 'in:' . implode(',', IndicadorService::TIPOS_MANUTENCAO)],
        ], [
            'fim.after_or_equal' => 'A data final deve ser igual ou posterior à data inicial.',
            'tipo.in' => 'Selecione um tipo de manutenção válido.',
        ]);

        $inicio = CarbonImmutable::parse($filtros['inicio'] ?? now()->startOfMonth()->toDateString());
        $fim = CarbonImmutable::parse($filtros['fim'] ?? now()->toDateString());
        $indicadores = $this->indicadorService->calcular(
            $inicio,
            $fim,
            isset($filtros['id_maquina']) ? (int) $filtros['id_maquina'] : null,
            isset($filtros['id_setor']) ? (int) $filtros['id_setor'] : null,
            $filtros['tipo'] ?? null
        );

        return view('indicadores.index', [
            'indicadores' => $indicadores,
            'filtros' => [
                'inicio' => $inicio->toDateString(),
                'fim' => $fim->toDateString(),
                'id_maquina' => $filtros['id_maquina'] ?? '',
                'id_setor' => $filtros['id_setor'] ?? '',
                'tipo' => $filtros['tipo'] ?? '',
            ],
            'maquinas' => Maquina::orderBy('nome_maquina')->get(['id_maquina', 'codigo_tag', 'nome_maquina']),
            'setores' => Setor::orderBy('nome_setor')->get(['id_setor', 'nome_setor']),
            'tiposManutencao' => IndicadorService::TIPOS_MANUTENCAO,
        ]);
    }
}
