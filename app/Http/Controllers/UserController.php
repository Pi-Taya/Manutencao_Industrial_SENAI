<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Perfil;
use App\Models\Turno;
use App\Models\Setor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    private const PERFIS_GERENCIAVEIS_PELO_GESTOR = ['Técnico', 'Operador'];

    public function index(Request $request)
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:ativo,inativo'],
        ]);
        $userLogado = Auth::user();

        $consultaUsuarios = User::with(['perfil', 'turno', 'setor']);

        // Gestores administram usuários operacionais, mas não perfis de governança.
        if ($userLogado->perfil->tipo_perfil === 'Gestor') {
            $consultaUsuarios->whereHas('perfil', function ($consulta) {
                $consulta->whereIn('tipo_perfil', self::PERFIS_GERENCIAVEIS_PELO_GESTOR);
            });
        }

        // Filtro de Busca (Nome ou Email)
        if ($request->filled('search')) {
            $busca = $request->search;
            $consultaUsuarios->where(function ($consulta) use ($busca) {
                $consulta->where('nome_usuario', 'like', "%{$busca}%")
                ->orWhere('email', 'like', "%{$busca}%");
            });
        }

        // Filtro por Perfil (apenas para Admin)
        if ($request->filled('perfil_id') && $userLogado->perfil->tipo_perfil === 'Administrador') {
            $consultaUsuarios->where('id_perfil', $request->perfil_id);
        }

        // Filtro por Especialidade
        if ($request->filled('especialidade')) {
            $consultaUsuarios->where('especialidade', $request->especialidade);
        }

        if ($request->input('status') === 'ativo') {
            $consultaUsuarios->where('status', true);
        } elseif ($request->input('status') === 'inativo') {
            $consultaUsuarios->where('status', false);
        }

        $usuarios = $consultaUsuarios->paginate(10)->withQueryString();
        $perfis = Perfil::all();

        return view('users.index', compact('usuarios', 'perfis'));
    }

    public function create()
    {
        $userLogado = Auth::user();

        if ($userLogado->perfil->tipo_perfil === 'Administrador') {
            $perfis = Perfil::all();
        } elseif ($userLogado->perfil->tipo_perfil === 'Gestor') {
            $perfis = Perfil::whereIn('tipo_perfil', self::PERFIS_GERENCIAVEIS_PELO_GESTOR)->get();
        } else {
            abort(403);
        }

        $turnos = Turno::orderBy('nome_turno')->get();
        $setores = Setor::where('status', true)->orderBy('nome_setor')->get();

        return view('users.create', compact('perfis', 'turnos', 'setores'));
    }

    public function store(Request $request)
    {
        $userLogado = Auth::user();

        $dadosValidados = $request->validate([
            'nome_usuario'  => 'required|string|max:100',
            'email'         => 'required|email|max:100|unique:users,email',
            'senha'         => 'required|string|min:6',
            'id_perfil'     => 'required|exists:perfis,id_perfil',
            'id_turno'      => 'required|exists:turnos,id_turno',
            'id_setor'      => 'required|exists:setores,id_setor',
            'especialidade' => 'nullable|string|max:100',
        ]);

        $perfilSelecionado = Perfil::findOrFail($dadosValidados['id_perfil']);
        if (!Setor::whereKey($dadosValidados['id_setor'])->where('status', true)->exists()) {
            return back()->withErrors(['id_setor' => 'Selecione um setor ativo.'])->withInput();
        }
        if (
            $userLogado->perfil->tipo_perfil === 'Gestor'
            && !in_array($perfilSelecionado->tipo_perfil, self::PERFIS_GERENCIAVEIS_PELO_GESTOR, true)
        ) {
            return back()->withErrors([
                'id_perfil' => 'Gestores só podem cadastrar usuários operacionais.',
            ])->withInput();
        }

        User::create([
            'nome_usuario'  => $dadosValidados['nome_usuario'],
            'email'         => $dadosValidados['email'],
            'senha'         => Hash::make($dadosValidados['senha']),
            'id_perfil'     => $dadosValidados['id_perfil'],
            'id_turno'      => $dadosValidados['id_turno'],
            'id_setor'      => $dadosValidados['id_setor'],
            'especialidade' => $dadosValidados['especialidade'] ?? 'Geral',
            'status'        => true,
        ]);

        return redirect()->route('usuarios.index')->with('success', 'Usuário/Técnico cadastrado com sucesso!');
    }

    public function edit(string $id)
    {
        $userLogado = Auth::user();
        $usuario = User::findOrFail($id);

        // Gestores não podem alterar perfis de governança nem outros gestores.
        if (
            $userLogado->perfil->tipo_perfil === 'Gestor'
            && !in_array($usuario->perfil->tipo_perfil, self::PERFIS_GERENCIAVEIS_PELO_GESTOR, true)
        ) {
            abort(403, 'Ação não autorizada para este perfil.');
        }

        if ($userLogado->perfil->tipo_perfil === 'Administrador') {
            $perfis = Perfil::all();
        } elseif ($userLogado->perfil->tipo_perfil === 'Gestor') {
            $perfis = Perfil::whereIn('tipo_perfil', self::PERFIS_GERENCIAVEIS_PELO_GESTOR)->get();
        } else {
            abort(403);
        }

        $turnos = Turno::orderBy('nome_turno')->get();
        $setores = Setor::where('status', true)
            ->orWhere('id_setor', $usuario->id_setor)
            ->orderBy('nome_setor')
            ->get();

        return view('users.edit', compact('usuario', 'perfis', 'turnos', 'setores'));
    }

    public function update(Request $request, string $id)
    {
        $userLogado = Auth::user();
        $usuario = User::findOrFail($id);

        // Gestores só podem alterar usuários operacionais.
        if (
            $userLogado->perfil->tipo_perfil === 'Gestor'
            && !in_array($usuario->perfil->tipo_perfil, self::PERFIS_GERENCIAVEIS_PELO_GESTOR, true)
        ) {
            abort(403, 'Ação não autorizada.');
        }

        $dadosValidados = $request->validate([
            'nome_usuario'  => 'required|string|max:100',
            'email'         => 'required|email|max:100|unique:users,email,' . $id . ',id_usuario',
            'senha'         => 'nullable|string|min:6',
            'id_perfil'     => 'required|exists:perfis,id_perfil',
            'id_turno'      => 'required|exists:turnos,id_turno',
            'id_setor'      => 'required|exists:setores,id_setor',
            'especialidade' => 'nullable|string|max:100',
            'status'        => 'sometimes|boolean',
        ]);

        $perfilNovo = Perfil::findOrFail($dadosValidados['id_perfil']);
        $novoStatus = array_key_exists('status', $dadosValidados)
            ? (bool) $dadosValidados['status']
            : $usuario->status;

        if (
            (string) $dadosValidados['id_setor'] !== (string) $usuario->id_setor
            && !Setor::whereKey($dadosValidados['id_setor'])->where('status', true)->exists()
        ) {
            return back()->withErrors(['id_setor' => 'Não é possível vincular o usuário a um setor inativo.'])->withInput();
        }

        if ($usuario->status && !$novoStatus) {
            if ($this->possuiAlocacaoEmAndamento($usuario)) {
                return back()->with('error', 'Não é possível inativar este usuário enquanto estiver alocado em uma OS em andamento.')->withInput();
            }

            if ($this->ehUltimoAdministradorAtivo($usuario)) {
                return back()->withErrors([
                    'status' => 'Não é possível inativar o único Administrador ativo do sistema.',
                ])->withInput();
            }
        }

        // TRAVA DE SEGURANÇA: Proteção do último Administrador
        if ($usuario->perfil->tipo_perfil === 'Administrador') {
            // Conta quantos administradores ativos existem no sistema
            $totalAdminsAtivos = User::whereHas('perfil', function ($consulta) {
                $consulta->where('tipo_perfil', 'Administrador');
            })->where('status', true)->count();

            // Se for o único Administrador ativo e tentar mudar de perfil ou inativar
            if ($totalAdminsAtivos <= 1 && ($perfilNovo->tipo_perfil !== 'Administrador' || !$novoStatus)) {
                return back()->withErrors([
                    'id_perfil' => 'Segurança do Sistema: Não é possível alterar o perfil ou inativar o único Administrador do sistema.'
                ])->withInput();
            }
        }

        // Gestores não podem atribuir perfis de governança ou planejamento.
        if (
            $userLogado->perfil->tipo_perfil === 'Gestor'
            && !in_array($perfilNovo->tipo_perfil, self::PERFIS_GERENCIAVEIS_PELO_GESTOR, true)
        ) {
            return back()->withErrors([
                'id_perfil' => 'Gestores só podem atribuir perfis operacionais.',
            ])->withInput();
        }

        $usuario->nome_usuario  = $dadosValidados['nome_usuario'];
        $usuario->email         = $dadosValidados['email'];
        $usuario->id_perfil     = $dadosValidados['id_perfil'];
        $usuario->id_turno      = $dadosValidados['id_turno'];
        $usuario->id_setor      = $dadosValidados['id_setor'];
        $usuario->especialidade = $dadosValidados['especialidade'] ?? 'Geral';
        $usuario->status        = $novoStatus;

        if (!empty($dadosValidados['senha'])) {
            $usuario->senha = Hash::make($dadosValidados['senha']);
        }

        $usuario->save();

        return redirect()->route('usuarios.index')->with('success', 'Usuário/Técnico atualizado com sucesso!');
    }

    public function show(string $id)
    {
        $userLogado = Auth::user();
        $usuario = User::with(['perfil', 'turno', 'setor'])->findOrFail($id);

        // Gestores só podem consultar usuários operacionais.
        if (
            $userLogado->perfil->tipo_perfil === 'Gestor'
            && !in_array($usuario->perfil->tipo_perfil, self::PERFIS_GERENCIAVEIS_PELO_GESTOR, true)
        ) {
            abort(403, 'Ação não autorizada.');
        }

        return view('users.show', compact('usuario'));
    }

    public function alternarStatus(Request $request, string $id)
    {
        $dadosValidados = $request->validate(['status' => ['required', 'boolean']]);
        $userLogado = Auth::user();
        $usuario = User::with('perfil')->findOrFail($id);
        $novoStatus = (bool) $dadosValidados['status'];

        if (
            $userLogado->perfil->tipo_perfil === 'Gestor'
            && !in_array($usuario->perfil->tipo_perfil, self::PERFIS_GERENCIAVEIS_PELO_GESTOR, true)
        ) {
            abort(403, 'Ação não autorizada para este perfil.');
        }

        if ($usuario->status === $novoStatus) {
            return back()->with('warning', 'O usuário já está nessa situação.');
        }

        if (!$novoStatus && $this->possuiAlocacaoEmAndamento($usuario)) {
            return back()->with('error', 'Não é possível inativar este usuário enquanto estiver alocado em uma OS em andamento.');
        }

        if (!$novoStatus && $this->ehUltimoAdministradorAtivo($usuario)) {
            return back()->with('error', 'Não é possível inativar o único Administrador ativo do sistema.');
        }

        DB::transaction(function () use ($usuario, $novoStatus) {
            $usuarioBloqueado = User::whereKey($usuario->id_usuario)->lockForUpdate()->firstOrFail();
            $usuarioBloqueado->update(['status' => $novoStatus]);
        });

        return back()->with('success', $novoStatus ? 'Usuário reativado com sucesso.' : 'Usuário inativado com sucesso.');
    }

    private function possuiAlocacaoEmAndamento(User $usuario): bool
    {
        return $usuario->ordensComoTecnico()
            ->where('ordem_servicos.status', 'Em Andamento')
            ->exists();
    }

    private function ehUltimoAdministradorAtivo(User $usuario): bool
    {
        return $usuario->perfil->tipo_perfil === 'Administrador'
            && User::whereHas('perfil', fn ($consulta) => $consulta->where('tipo_perfil', 'Administrador'))
                ->where('status', true)
                ->count() <= 1;
    }
}
