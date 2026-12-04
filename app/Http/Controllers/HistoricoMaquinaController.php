<?php

namespace App\Http\Controllers;

use App\Models\Armazena;
use Illuminate\View\View;

class HistoricoMaquinaController extends Controller
{
    public function index(): View
    {
        $registros = Armazena::with(['historico', 'ordemServico', 'maquina'])
            ->join('historico_maquina', 'armazenas.id_historico', '=', 'historico_maquina.id_historico')
            ->orderByDesc('historico_maquina.data_modificacao')
            ->select('armazenas.*')
            ->paginate(15);

        return view('historico.index.blade.php', compact('registros'));
    }
}