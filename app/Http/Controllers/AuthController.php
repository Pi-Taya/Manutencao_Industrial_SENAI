<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use App\Models\User;

class AuthController extends Controller
{
    public function exibirLogin()
    {
        if (Auth::check()) {
            return $this->redirecionarPorPerfil(Auth::user());
        }

        return view('auth.login');
    }

    public function autenticar(Request $request)
    {
        $credenciais = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required' => 'O e-mail é obrigatório.',
            'email.email' => 'Informe um e-mail válido.',
            'password.required' => 'A senha é obrigatória.',
        ]);

        if (Auth::attempt($credenciais, $request->remember)) {
            $usuario = Auth::user();

            if (!$usuario->status) {
                Auth::logout();
                return back()->withErrors(['email' => 'Sua conta está inativa no sistema.']);
            }

            $request->session()->regenerate();

            return redirect()->intended(
                ($usuario->perfil->tipo_perfil ?? '') === 'Operador'
                    ? route('chamados.aguardando')
                    : route('painel')
            );
        }

        return back()->withErrors([
            'email' => 'As credenciais fornecidas estão incorretas.',
        ])->onlyInput('email');
    }

    public function sair(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function redirecionarPorPerfil(User $usuario): RedirectResponse
    {
        return redirect()->route(
            ($usuario->perfil->tipo_perfil ?? '') === 'Operador'
                ? 'chamados.aguardando'
                : 'painel'
        );
    }

    public function exibirRecuperacaoSenha()
    {
        return view('auth.forgot-password');
    }

    public function solicitarRedefinicaoSenha(Request $request)
    {
        $dadosValidados = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Informe o e-mail cadastrado.',
            'email.email' => 'Informe um endereço de e-mail válido.',
        ]);

        if (User::where('email', $dadosValidados['email'])->where('status', true)->exists()) {
            $resultado = Password::sendResetLink(['email' => $dadosValidados['email']]);

            if ($resultado === Password::RESET_THROTTLED) {
                return back()->with('error', 'Aguarde um minuto antes de solicitar outro link de recuperação.');
            }
        }

        return back()->with(
            'status',
            'Se o e-mail estiver cadastrado e a conta ativa, enviaremos as instruções para redefinir sua senha.'
        );
    }

    public function exibirRedefinicaoSenha(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function redefinirSenha(Request $request)
    {
        $dadosValidados = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.required' => 'Informe uma nova senha.',
            'password.min' => 'A senha deve ter pelo menos 8 caracteres.',
            'password.confirmed' => 'A confirmação da senha não confere.',
        ]);

        $resultado = User::where('email', $dadosValidados['email'])->where('status', true)->exists()
            ? Password::reset(
                $dadosValidados,
                function (User $usuario, string $novaSenha): void {
                    $usuario->forceFill([
                        'senha' => Hash::make($novaSenha),
                        'remember_token' => Str::random(60),
                    ])->save();
                }
            )
            : Password::INVALID_USER;

        if ($resultado === Password::PASSWORD_RESET) {
            return redirect()->route('login')
                ->with('status', 'Senha redefinida com sucesso!');
        }

        return back()->withErrors([
            'email' => 'O link de recuperação é inválido, expirou ou já foi utilizado. Solicite outro.',
        ])->withInput(['email' => $dadosValidados['email']]);
    }
}
