<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class CheckPerfil
{
    /**
     * Processa a solicitação após verificar a autenticação e o perfil permitido.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$perfis
     */
    public function handle(Request $request, Closure $next, ...$perfis): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $usuario = Auth::user();

        // Verifica se o usuário está ativo.
        if (!$usuario->status) {
            Auth::logout();
            return redirect()->route('login')->withErrors([
                'email' => 'Sua conta está inativa. Contate o administrador.'
            ]);
        }

        // Obtém e normaliza o nome do perfil (remove acentos e coloca em minúsculas)
        $tipoPerfil = $usuario->perfil->tipo_perfil ?? null;

        if (!$tipoPerfil) {
            abort(403, 'Usuário sem perfil atribuído.');
        }

        $perfilNormalizado = Str::ascii(mb_strtolower(trim($tipoPerfil)));
        $permitidos = array_map(fn($perfil) => Str::ascii(mb_strtolower(trim($perfil))), $perfis);

        if (!in_array($perfilNormalizado, $permitidos, true)) {
            abort(403, 'Acesso não autorizado para o seu perfil de usuário.');
        }

        return $next($request);
    }
}