<?php

namespace App\Http\Controllers;

use App\Models\Maquina;
use App\Models\Setor;
use App\Models\StatusMaquina;
use App\Models\Modelo;
use App\Models\Fabricante;
use App\Models\OrdemServico;
use Illuminate\Http\Request;

class MaquinaController extends Controller
{
    public function index(Request $request)
    {
        $dadosValidados = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:ativo,inativo'],
        ]);

        $consulta = Maquina::with(['modelo', 'setor', 'fabricante', 'statusMaquina']);
        if (!empty($dadosValidados['search'])) {
            $busca = $dadosValidados['search'];
            $consulta->where(fn ($construtor) => $construtor
                ->where('codigo_tag', 'like', '%' . $busca . '%')
                ->orWhere('nome_maquina', 'like', '%' . $busca . '%'));
        }
        if (($dadosValidados['status'] ?? '') === 'ativo') {
            $consulta->where('status', true);
        } elseif (($dadosValidados['status'] ?? '') === 'inativo') {
            $consulta->where('status', false);
        }

        $maquinas = $consulta->orderBy('nome_maquina')->paginate(10)->withQueryString();
        return view('maquinas.index', compact('maquinas'));
    }

    public function create()
    {
        $modelos     = Modelo::where('status', true)->orderBy('nome_modelo')->get();
        $fabricantes = Fabricante::where('status', true)->orderBy('nome_fabricante')->get();
        $setores     = Setor::where('status', true)->orderBy('nome_setor')->get();
        $statusMaquinas = StatusMaquina::all();

        return view('maquinas.create', compact('modelos', 'fabricantes', 'setores', 'statusMaquinas'));
    }

    public function store(Request $request)
    {
        $dadosValidados = $request->validate([
            'codigo_tag'        => 'required|string|max:50|unique:maquinas,codigo_tag',
            'nome_maquina'      => 'required|string|max:100',
            'id_modelo'         => 'required|exists:modelos,id_modelo',
            'id_fabricante'     => 'required|exists:fabricantes,id_fabricante',
            'data_aquisicao'    => 'required|date',
            'id_setor'          => 'required|exists:setores,id_setor',
            'id_status_maquina' => 'required|exists:status_maquinas,id_status_maquina',
        ]);

        if (
            !Modelo::whereKey($dadosValidados['id_modelo'])->where('status', true)->exists()
            || !Fabricante::whereKey($dadosValidados['id_fabricante'])->where('status', true)->exists()
            || !Setor::whereKey($dadosValidados['id_setor'])->where('status', true)->exists()
        ) {
            return back()->withErrors([
                'id_setor' => 'Selecione um setor, fabricante e modelo ativos.',
            ])->withInput();
        }

        $dadosValidados['status'] = true;

        Maquina::create($dadosValidados);

        return redirect()->route('maquinas.index')->with('success', 'Máquina cadastrada com sucesso!');
    }

    public function show(string $id)
    {
        $maquina = Maquina::with(['modelo', 'fabricante', 'setor', 'statusMaquina'])->findOrFail($id);
        return view('maquinas.show', compact('maquina'));
    }

    public function edit(string $id)
    {
        $maquina     = Maquina::findOrFail($id);
        $modelos     = Modelo::where('status', true)->orWhere('id_modelo', $maquina->id_modelo)->orderBy('nome_modelo')->get();
        $fabricantes = Fabricante::where('status', true)->orWhere('id_fabricante', $maquina->id_fabricante)->orderBy('nome_fabricante')->get();
        $setores     = Setor::where('status', true)->orWhere('id_setor', $maquina->id_setor)->orderBy('nome_setor')->get();
        $statusMaquinas = StatusMaquina::all();

        return view('maquinas.edit', compact('maquina', 'modelos', 'fabricantes', 'setores', 'statusMaquinas'));
    }

    public function update(Request $request, string $id)
    {
        $maquina = Maquina::findOrFail($id);

        $dadosValidados = $request->validate([
            'codigo_tag'        => 'required|string|max:50|unique:maquinas,codigo_tag,' . $id . ',id_maquina',
            'nome_maquina'      => 'required|string|max:100',
            'id_modelo'         => 'required|exists:modelos,id_modelo',
            'id_fabricante'     => 'required|exists:fabricantes,id_fabricante',
            'data_aquisicao'    => 'required|date',
            'id_setor'          => 'required|exists:setores,id_setor',
            'id_status_maquina' => 'required|exists:status_maquinas,id_status_maquina',
            'status'            => 'nullable|boolean',
        ]);

        $referenciasAtivas = (
            (string) $dadosValidados['id_modelo'] === (string) $maquina->id_modelo
            || Modelo::whereKey($dadosValidados['id_modelo'])->where('status', true)->exists()
        ) && (
            (string) $dadosValidados['id_fabricante'] === (string) $maquina->id_fabricante
            || Fabricante::whereKey($dadosValidados['id_fabricante'])->where('status', true)->exists()
        ) && (
            (string) $dadosValidados['id_setor'] === (string) $maquina->id_setor
            || Setor::whereKey($dadosValidados['id_setor'])->where('status', true)->exists()
        );

        if (!$referenciasAtivas) {
            return back()->withErrors([
                'id_setor' => 'Não é possível vincular a máquina a um setor, fabricante ou modelo inativo.',
            ])->withInput();
        }

        if ($request->has('status')) {
            $ativo = (bool) $request->status;

            if (!$ativo && $this->possuiOrdensAbertas($maquina)) {
                return back()->with('error', 'Não é possível inativar a máquina enquanto houver OS aberta, em andamento ou aguardando peça.')->withInput();
            }

            $dadosValidados['status'] = $ativo;

            $statusAtual = StatusMaquina::find($dadosValidados['id_status_maquina']);
            if ($ativo && $statusAtual && $statusAtual->estado_da_maquina === 'Inativa') {
                $statusAtiva = StatusMaquina::where('estado_da_maquina', 'Ativa')->first();
                if ($statusAtiva) {
                    $dadosValidados['id_status_maquina'] = $statusAtiva->id_status_maquina;
                }
            }

            if (!$ativo) {
                $statusInativa = StatusMaquina::where('estado_da_maquina', 'Inativa')->first();
                if ($statusInativa) {
                    $dadosValidados['id_status_maquina'] = $statusInativa->id_status_maquina;
                }
            }
        }

        $maquina->update($dadosValidados);

        return redirect()->route('maquinas.index')->with('success', 'Máquina atualizada com sucesso!');
    }

    public function destroy(string $id)
    {
        return $this->alternarStatus(
            request()->merge(['status' => false]),
            $id
        );
    }

    public function alternarStatus(Request $request, string $id)
    {
        $dadosValidados = $request->validate(['status' => ['required', 'boolean']]);
        $maquina = Maquina::findOrFail($id);
        $ativo = (bool) $dadosValidados['status'];

        if (!$ativo && $this->possuiOrdensAbertas($maquina)) {
            return back()->with('error', 'Não é possível inativar a máquina enquanto houver OS aberta, em andamento ou aguardando peça.');
        }

        $statusOperacional = StatusMaquina::where(
            'estado_da_maquina',
            $ativo ? 'Ativa' : 'Inativa'
        )->first();

        $dados = ['status' => $ativo];
        if ($statusOperacional) {
            $dados['id_status_maquina'] = $statusOperacional->id_status_maquina;
        }

        $maquina->update($dados);

        return back()->with('success', $ativo ? 'Máquina reativada com sucesso.' : 'Máquina inativada com sucesso.');
    }

    private function possuiOrdensAbertas(Maquina $maquina): bool
    {
        return OrdemServico::where('id_maquina', $maquina->id_maquina)
            ->whereIn('status', ['Aberta', 'Em Andamento', 'Aguardando Peça'])
            ->exists();
    }
}