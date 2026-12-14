<?php

namespace App\Http\Controllers;

use App\Models\Peca;
use App\Models\StatusPeca;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PecaController extends Controller
{
    public function index(Request $request)
    {
        $dadosValidados = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'estoque' => ['nullable', 'in:disponivel,baixo,indisponivel'],
            'status' => ['nullable', 'in:ativo,inativo'],
        ]);

        $consulta = Peca::with('ultimoStatus')->orderBy('nome_peca');

        if (!empty($dadosValidados['search'])) {
            $busca = $dadosValidados['search'];
            $consulta->where(function ($construtor) use ($busca) {
                $construtor->where('codigo_item', 'like', '%' . $busca . '%')
                    ->orWhere('nome_peca', 'like', '%' . $busca . '%');
            });
        }

        if (($dadosValidados['status'] ?? '') === 'ativo') {
            $consulta->where('status', true);
        } elseif (($dadosValidados['status'] ?? '') === 'inativo') {
            $consulta->where('status', false);
        }

        if (($dadosValidados['estoque'] ?? '') === 'disponivel') {
            $consulta->whereColumn('quantidade_estoque', '>', 'ponto_pedido');
        } elseif (($dadosValidados['estoque'] ?? '') === 'baixo') {
            $consulta->where('quantidade_estoque', '>', 0)
                ->whereColumn('quantidade_estoque', '<=', 'ponto_pedido');
        } elseif (($dadosValidados['estoque'] ?? '') === 'indisponivel') {
            $consulta->where('quantidade_estoque', 0);
        }

        $pecas = $consulta->paginate(10)->withQueryString();

        return view('pecas.index', compact('pecas'));
    }

    public function create()
    {
        return view('pecas.create');
    }

    public function store(Request $request)
    {
        $dadosValidados = $request->validate([
            'codigo_item' => ['required', 'string', 'max:50', 'unique:pecas,codigo_item'],
            'nome_peca' => ['required', 'string', 'max:100'],
            'unidade_medida' => ['required', 'in:UN,KG,L,M,CX,PCT'],
            'quantidade_estoque' => ['required', 'integer', 'min:0'],
            'ponto_pedido' => ['required', 'integer', 'min:0'],
            'localizacao' => ['nullable', 'string', 'max:80'],
        ], [
            'codigo_item.unique' => 'Já existe uma peça cadastrada com este código.',
            'quantidade_estoque.min' => 'O estoque não pode ser negativo.',
            'ponto_pedido.min' => 'O ponto de pedido não pode ser negativo.',
        ]);

        DB::transaction(function () use ($dadosValidados, $request) {
            $peca = Peca::create([
                'codigo_item' => $dadosValidados['codigo_item'],
                'nome_peca' => mb_strtoupper($dadosValidados['nome_peca']),
                'unidade_medida' => $dadosValidados['unidade_medida'],
                'quantidade_estoque' => $dadosValidados['quantidade_estoque'],
                'ponto_pedido' => $dadosValidados['ponto_pedido'],
                'localizacao' => $dadosValidados['localizacao'] ?? null,
                'status' => true,
            ]);

            $this->registrarStatus(
                $peca,
                $this->descricaoSaldo($peca, 'Cadastro inicial')
            );
        });

        return redirect()->route('pecas.index')->with('success', 'Peça cadastrada com sucesso.');
    }

    public function edit(string $id)
    {
        $peca = Peca::with(['statusPecas' => fn ($consulta) => $consulta->latest('created_at')])
            ->findOrFail($id);

        return view('pecas.edit', compact('peca'));
    }

    public function update(Request $request, string $id)
    {
        $peca = Peca::findOrFail($id);
        $dadosValidados = $request->validate([
            'codigo_item' => ['required', 'string', 'max:50', 'unique:pecas,codigo_item,' . $peca->id_peca . ',id_peca'],
            'nome_peca' => ['required', 'string', 'max:100'],
            'unidade_medida' => ['required', 'in:UN,KG,L,M,CX,PCT'],
            'quantidade_estoque' => ['required', 'integer', 'min:0'],
            'ponto_pedido' => ['required', 'integer', 'min:0'],
            'localizacao' => ['nullable', 'string', 'max:80'],
            'observacao_status' => ['nullable', 'string', 'max:200'],
            'status' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($peca, $dadosValidados, $request) {
            $pecaBloqueada = Peca::whereKey($peca->id_peca)->lockForUpdate()->firstOrFail();
            $estoqueAnterior = $pecaBloqueada->quantidade_estoque;
            $pecaBloqueada->update([
                'codigo_item' => $dadosValidados['codigo_item'],
                'nome_peca' => mb_strtoupper($dadosValidados['nome_peca']),
                'unidade_medida' => $dadosValidados['unidade_medida'],
                'quantidade_estoque' => $dadosValidados['quantidade_estoque'],
                'ponto_pedido' => $dadosValidados['ponto_pedido'],
                'localizacao' => $dadosValidados['localizacao'] ?? null,
                'status' => array_key_exists('status', $dadosValidados)
                    ? $request->boolean('status')
                    : $pecaBloqueada->status,
            ]);

            if ($estoqueAnterior !== $pecaBloqueada->quantidade_estoque) {
                $this->registrarStatus($pecaBloqueada, $this->descricaoSaldo($pecaBloqueada, 'Ajuste manual de estoque'));
            }

            if (!empty($dadosValidados['observacao_status'])) {
                $this->registrarStatus($pecaBloqueada, $dadosValidados['observacao_status']);
            }

            if ($peca->status !== $pecaBloqueada->status) {
                $this->registrarStatus(
                    $pecaBloqueada,
                    $pecaBloqueada->status ? 'Peça reativada.' : 'Peça inativada.'
                );
            }
        });

        return redirect()->route('pecas.index')->with('success', 'Peça atualizada com sucesso.');
    }

    public function alternarStatus(Request $request, string $id)
    {
        $dadosValidados = $request->validate([
            'status' => ['required', 'boolean'],
        ], [
            'status.required' => 'Selecione se a peça deve ficar ativa ou inativa.',
        ]);

        $peca = Peca::findOrFail($id);
        $novoStatus = (bool) $dadosValidados['status'];

        if ($peca->status === $novoStatus) {
            return back()->with('warning', 'A peça já está nessa situação.');
        }

        DB::transaction(function () use ($peca, $novoStatus) {
            $pecaBloqueada = Peca::whereKey($peca->id_peca)->lockForUpdate()->firstOrFail();
            $pecaBloqueada->update(['status' => $novoStatus]);
            $this->registrarStatus(
                $pecaBloqueada,
                $novoStatus ? 'Peça reativada.' : 'Peça inativada.'
            );
        });

        return back()->with('success', $novoStatus ? 'Peça reativada com sucesso.' : 'Peça inativada com sucesso.');
    }

    private function registrarStatus(Peca $peca, string $descricao): void
    {
        StatusPeca::create([
            'id_peca' => $peca->id_peca,
            'descricao_status_peca' => mb_substr($descricao, 0, 200),
        ]);
    }

    private function descricaoSaldo(Peca $peca, string $evento): string
    {
        $situacao = $peca->quantidade_estoque === 0
            ? 'Indisponível'
            : ($peca->quantidade_estoque <= $peca->ponto_pedido ? 'Estoque baixo' : 'Disponível');
        $descricao = "{$evento} | Saldo: {$peca->quantidade_estoque} {$peca->unidade_medida} | Ponto de pedido: {$peca->ponto_pedido} | {$situacao}";

        if ($peca->localizacao) {
            $descricao .= " | Local: {$peca->localizacao}";
        }

        return $descricao;
    }
}
