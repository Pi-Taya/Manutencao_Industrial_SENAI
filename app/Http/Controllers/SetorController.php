<?php

namespace App\Http\Controllers;

use App\Models\Setor;
use Illuminate\Http\Request;

class SetorController extends Controller
{
    /**
     * Exibe a listagem dos setores.
     */
    public function index(Request $request)
    {
        $dadosValidados = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:ativo,inativo'],
        ]);

        $consulta = Setor::query();
        if (!empty($dadosValidados['search'])) {
            $busca = $dadosValidados['search'];
            $consulta->where(fn ($construtor) => $construtor
                ->where('nome_setor', 'like', '%' . $busca . '%')
                ->orWhere('descricao', 'like', '%' . $busca . '%'));
        }
        if (($dadosValidados['status'] ?? '') === 'ativo') {
            $consulta->where('status', true);
        } elseif (($dadosValidados['status'] ?? '') === 'inativo') {
            $consulta->where('status', false);
        }

        $setores = $consulta->orderBy('nome_setor')->paginate(10)->withQueryString();
        return view('setores.index', compact('setores'));
    }

    /**
     * Exibe o formulário de criação de um novo setor.
     */
    public function create()
    {
        return view('setores.create');
    }

    /**
     * Guarda um novo setor na base de dados.
     */
    public function store(Request $request)
    {
        $request->validate([
            'nome_setor' => 'required|string|max:100|unique:setores,nome_setor',
            'descricao'  => 'nullable|string|max:255',
        ], [
            'nome_setor.required' => 'O nome do setor é obrigatório.',
            'nome_setor.unique'   => 'Este setor já está cadastrado.',
        ]);

        Setor::create([
            'nome_setor' => $request->nome_setor,
            'descricao'  => $request->descricao,
        ]);

        return redirect()->route('setores.index')->with('success', 'Setor cadastrado com sucesso!');
    }

    /**
     * Exibe o formulário de edição do setor.
     */
    public function edit(string $id)
    {
        $setor = Setor::findOrFail($id);
        return view('setores.edit', compact('setor'));
    }

    /**
     * Atualiza o setor na base de dados.
     */
    public function update(Request $request, string $id)
    {
        $setor = Setor::findOrFail($id);

        $request->validate([
            'nome_setor' => 'required|string|max:100|unique:setores,nome_setor,' . $id . ',id_setor',
            'descricao'  => 'nullable|string|max:255',
        ], [
            'nome_setor.required' => 'O nome do setor é obrigatório.',
            'nome_setor.unique'   => 'Este setor já está cadastrado.',
        ]);

        $setor->update([
            'nome_setor' => $request->nome_setor,
            'descricao'  => $request->descricao,
        ]);

        return redirect()->route('setores.index')->with('success', 'Setor atualizado com sucesso!');
    }

    /**
     * Remove um setor da base de dados.
     */
    public function destroy(string $id)
    {
        return $this->alternarStatus(request()->merge(['status' => false]), $id);
    }

    public function alternarStatus(Request $request, string $id)
    {
        $dadosValidados = $request->validate(['status' => ['required', 'boolean']]);
        $setor = Setor::findOrFail($id);
        $ativo = (bool) $dadosValidados['status'];

        if (!$ativo && $setor->maquinas()->where('status', true)->exists()) {
            return back()->with('error', 'Não é possível inativar o setor enquanto houver máquinas ativas vinculadas.');
        }

        $setor->update(['status' => $ativo]);

        return back()->with('success', $ativo ? 'Setor reativado com sucesso.' : 'Setor inativado com sucesso.');
    }
}