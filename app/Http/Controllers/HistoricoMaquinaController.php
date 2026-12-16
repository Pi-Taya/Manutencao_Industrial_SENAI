<?php

namespace App\Http\Controllers;

use App\Models\Armazena;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HistoricoMaquinaController extends Controller
{
    public function index(Request $request): View
    {
        $query = Armazena::with(['historico', 'ordemServico', 'maquina'])
            ->join('historico_maquina', 'armazenas.id_historico', '=', 'historico_maquina.id_historico')
            ->orderByDesc('historico_maquina.data_modificacao')
            ->select('armazenas.*');

        // Filtro de BUSCA (por ID da máquina, código_tag ou nome da máquina)
        if ($request->filled('busca')) {
            $busca = $request->busca;
            $query->whereHas('maquina', function ($q) use ($busca) {
                $q->where('id_maquina', $busca)
                  ->orWhere('codigo_tag', 'like', "%{$busca}%")
                  ->orWhere('nome_maquina', 'like', "%{$busca}%");
            });
        }

        // Filtro de STATUS (pela coluna status_atual da tabela historico_maquina)
        if ($request->filled('status')) {
            $query->where('historico_maquina.status_atual', $request->status);
        }

        $registros = $query->paginate(15);

        return view('historico.index', compact('registros'));
    }

    public function show($id): View
    {
        $registro = Armazena::with(['historico', 'ordemServico', 'maquina'])
            ->where('id_historico', $id)
            ->firstOrFail();

        return view('historico.show', compact('registro'));
    }
}