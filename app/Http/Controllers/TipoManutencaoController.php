<?php

namespace App\Http\Controllers;

use App\Models\TipoManutencao;
use Illuminate\Http\Request;

class TipoManutencaoController extends Controller
{
    public function index(Request $request)
    {
        $dadosValidados = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:ativo,inativo'],
        ]);

        $consulta = TipoManutencao::query();
        if (!empty($dadosValidados['search'])) {
            $busca = $dadosValidados['search'];
            $consulta->where(fn ($construtor) => $construtor
                ->where('nome_manutencao', 'like', '%' . $busca . '%')
                ->orWhere('descricao', 'like', '%' . $busca . '%'));
        }
        if (($dadosValidados['status'] ?? '') === 'ativo') {
            $consulta->where('status', true);
        } elseif (($dadosValidados['status'] ?? '') === 'inativo') {
            $consulta->where('status', false);
        }

        $tipos = $consulta->orderBy('nome_manutencao')->paginate(10)->withQueryString();
        return view('tipos_manutencao.index', compact('tipos'));
    }

    public function create()
    {
        return view('tipos_manutencao.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nome_manutencao' => 'required|string|max:100|unique:tipo_manutencaos,nome_manutencao',
            'descricao'       => 'nullable|string|max:255',
        ], [
            'nome_manutencao.unique' => 'Este tipo de manutenção já está cadastrado.',
        ]);

        TipoManutencao::create([
            'nome_manutencao' => $request->nome_manutencao,
            'descricao'       => $request->descricao,
            'status'          => true,
        ]);

        return redirect()->route('tipos-manutencao.index')
            ->with('success', 'Tipo de manutenção cadastrado com sucesso!');
    }

    public function edit($id)
    {
        $tipo = TipoManutencao::findOrFail($id);
        return view('tipos_manutencao.edit', compact('tipo'));
    }

    public function update(Request $request, $id)
    {
        $tipo = TipoManutencao::findOrFail($id);

        $request->validate([
            'nome_manutencao' => 'required|string|max:100|unique:tipo_manutencaos,nome_manutencao,' . $tipo->id_tipo_manutencao . ',id_tipo_manutencao',
            'descricao'       => 'nullable|string|max:255',
        ], [
            'nome_manutencao.unique' => 'Este tipo de manutenção já está cadastrado.',
        ]);

        $tipo->update([
            'nome_manutencao' => $request->nome_manutencao,
            'descricao'       => $request->descricao,
        ]);

        return redirect()->route('tipos-manutencao.index')
            ->with('success', 'Tipo de manutenção atualizado com sucesso!');
    }

    public function destroy($id)
    {
        return $this->alternarStatus(request()->merge(['status' => false]), $id);
    }

    public function alternarStatus(Request $request, $id)
    {
        $dadosValidados = $request->validate(['status' => ['required', 'boolean']]);
        $tipo = TipoManutencao::findOrFail($id);
        $ativo = (bool) $dadosValidados['status'];
        $tipo->update(['status' => $ativo]);

        return back()->with('success', $ativo ? 'Tipo de manutenção reativado com sucesso.' : 'Tipo de manutenção inativado com sucesso.');
    }
}