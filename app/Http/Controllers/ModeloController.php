<?php

namespace App\Http\Controllers;

use App\Models\Modelo;
use App\Models\Fabricante;
use Illuminate\Http\Request;

class ModeloController extends Controller
{
    public function index(Request $request)
    {
        $dadosValidados = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:ativo,inativo'],
        ]);

        $consulta = Modelo::with('fabricante');
        if (!empty($dadosValidados['search'])) {
            $consulta->where('nome_modelo', 'like', '%' . $dadosValidados['search'] . '%');
        }
        if (($dadosValidados['status'] ?? '') === 'ativo') {
            $consulta->where('status', true);
        } elseif (($dadosValidados['status'] ?? '') === 'inativo') {
            $consulta->where('status', false);
        }

        $modelos = $consulta->orderBy('nome_modelo')->paginate(10)->withQueryString();
        return view('modelos.index', compact('modelos'));
    }

    public function create()
    {
        $fabricantes = Fabricante::where('status', true)->orderBy('nome_fabricante')->get();
        return view('modelos.create', compact('fabricantes'));
    }

    public function store(Request $request)
    {
        $dadosValidados = $request->validate([
            'nome_modelo'   => 'required|string|max:100',
            'id_fabricante' => 'required|exists:fabricantes,id_fabricante',
            'especificacoes_tecnicas' => 'nullable|string',
        ], [
            'nome_modelo.required'   => 'O nome do modelo é obrigatório.',
            'id_fabricante.required' => 'Selecione um fabricante válido.',
        ]);

        if (!Fabricante::whereKey($dadosValidados['id_fabricante'])->where('status', true)->exists()) {
            return back()->withErrors(['id_fabricante' => 'Selecione um fabricante ativo.'])->withInput();
        }

        Modelo::create([
            'nome_modelo' => $dadosValidados['nome_modelo'],
            'id_fabricante' => $dadosValidados['id_fabricante'],
            'especificacoes_tecnicas' => $dadosValidados['especificacoes_tecnicas'] ?? null,
            'status' => true,
        ]);

        return redirect()->route('modelos.index')->with('success', 'Modelo cadastrado com sucesso!');
    }

    public function edit(string $id)
    {
        $modelo = Modelo::findOrFail($id);
        $fabricantes = Fabricante::where('status', true)
            ->orWhere('id_fabricante', $modelo->id_fabricante)
            ->orderBy('nome_fabricante')
            ->get();
        return view('modelos.edit', compact('modelo', 'fabricantes'));
    }

    public function update(Request $request, string $id)
    {
        $modelo = Modelo::findOrFail($id);

        $dadosValidados = $request->validate([
            'nome_modelo'   => 'required|string|max:100',
            'id_fabricante' => 'required|exists:fabricantes,id_fabricante',
            'especificacoes_tecnicas' => 'nullable|string',
        ], [
            'nome_modelo.required'   => 'O nome do modelo é obrigatório.',
            'id_fabricante.required' => 'Selecione um fabricante válido.',
        ]);

        if (
            (string) $dadosValidados['id_fabricante'] !== (string) $modelo->id_fabricante
            && !Fabricante::whereKey($dadosValidados['id_fabricante'])->where('status', true)->exists()
        ) {
            return back()->withErrors(['id_fabricante' => 'Não é possível vincular o modelo a um fabricante inativo.'])->withInput();
        }

        $modelo->update([
            'nome_modelo' => $dadosValidados['nome_modelo'],
            'id_fabricante' => $dadosValidados['id_fabricante'],
            'especificacoes_tecnicas' => $dadosValidados['especificacoes_tecnicas'] ?? null,
        ]);

        return redirect()->route('modelos.index')->with('success', 'Modelo atualizado com sucesso!');
    }

    public function destroy(string $id)
    {
        return $this->alternarStatus(request()->merge(['status' => false]), $id);
    }

    public function alternarStatus(Request $request, string $id)
    {
        $dadosValidados = $request->validate(['status' => ['required', 'boolean']]);
        $modelo = Modelo::findOrFail($id);
        $ativo = (bool) $dadosValidados['status'];

        if (!$ativo && $modelo->maquinas()->where('status', true)->exists()) {
            return back()->with('error', 'Não é possível inativar o modelo enquanto houver máquinas ativas vinculadas.');
        }

        $modelo->update(['status' => $ativo]);

        return back()->with('success', $ativo ? 'Modelo reativado com sucesso.' : 'Modelo inativado com sucesso.');
    }
}