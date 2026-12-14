<?php

namespace App\Http\Controllers;

use App\Models\Fabricante;
use Illuminate\Http\Request;

class FabricanteController extends Controller
{
    public function index(Request $request)
    {
        $dadosValidados = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:ativo,inativo'],
        ]);

        $consulta = Fabricante::query();
        if (!empty($dadosValidados['search'])) {
            $consulta->where('nome_fabricante', 'like', '%' . $dadosValidados['search'] . '%');
        }
        if (($dadosValidados['status'] ?? '') === 'ativo') {
            $consulta->where('status', true);
        } elseif (($dadosValidados['status'] ?? '') === 'inativo') {
            $consulta->where('status', false);
        }

        $fabricantes = $consulta->orderBy('nome_fabricante')->paginate(10)->withQueryString();
        return view('fabricantes.index', compact('fabricantes'));
    }

    public function create()
    {
        return view('fabricantes.create');
    }

    public function store(Request $request)
    {
        $dadosValidados = $request->validate([
            'nome_fabricante' => 'required|string|max:100|unique:fabricantes,nome_fabricante',
            'telefone'        => 'nullable|string|max:20',
            'email'           => 'nullable|email|max:100',
        ], [
            'nome_fabricante.required' => 'O nome do fabricante é obrigatório.',
            'nome_fabricante.unique'   => 'Este fabricante já está cadastrado.',
        ]);

        Fabricante::create([
            'nome_fabricante' => $dadosValidados['nome_fabricante'],
            'status' => true,
        ]);

        return redirect()->route('fabricantes.index')->with('success', 'Fabricante cadastrado com sucesso!');
    }

    public function edit(string $id)
    {
        $fabricante = Fabricante::findOrFail($id);
        return view('fabricantes.edit', compact('fabricante'));
    }

    public function update(Request $request, string$id)
    {
        $fabricante = Fabricante::findOrFail($id);

        $dadosValidados = $request->validate([
            'nome_fabricante' => 'required|string|max:100|unique:fabricantes,nome_fabricante,' . $id . ',id_fabricante',
            'telefone'        => 'nullable|string|max:20',
            'email'           => 'nullable|email|max:100',
        ], [
            'nome_fabricante.required' => 'O nome do fabricante é obrigatório.',
            'nome_fabricante.unique'   => 'Este fabricante já está cadastrado.',
        ]);

        $fabricante->update(['nome_fabricante' => $dadosValidados['nome_fabricante']]);

        return redirect()->route('fabricantes.index')->with('success', 'Fabricante atualizado com sucesso!');
    }

    public function destroy(string $id)
    {
        return $this->alternarStatus(request()->merge(['status' => false]), $id);
    }

    public function alternarStatus(Request $request, string $id)
    {
        $dadosValidados = $request->validate(['status' => ['required', 'boolean']]);
        $fabricante = Fabricante::findOrFail($id);
        $ativo = (bool) $dadosValidados['status'];

        if (!$ativo && $fabricante->maquinas()->where('status', true)->exists()) {
            return back()->with('error', 'Não é possível inativar o fabricante enquanto houver máquinas ativas vinculadas.');
        }

        $fabricante->update(['status' => $ativo]);

        return back()->with('success', $ativo ? 'Fabricante reativado com sucesso.' : 'Fabricante inativado com sucesso.');
    }
}