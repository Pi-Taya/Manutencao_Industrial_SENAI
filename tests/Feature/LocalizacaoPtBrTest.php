<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class LocalizacaoPtBrTest extends TestCase
{
    use RefreshDatabase;

    public function test_locale_e_mensagens_padrao_estao_em_portugues(): void
    {
        $this->assertSame('pt_BR', config('app.locale'));
        $this->assertSame('pt_BR', config('app.fallback_locale'));
        $this->assertSame('pt_BR', config('app.faker_locale'));

        $validador = Validator::make([], ['email' => ['required']]);

        $this->assertSame('O campo e-mail é obrigatório.', $validador->errors()->first('email'));
        $this->assertSame(
            'Estas credenciais não correspondem aos nossos registros.',
            __('auth.failed')
        );
        $this->assertSame('Sessão não autenticada.', __('Unauthenticated.'));
    }

    public function test_urls_publicas_e_gerenciamento_de_usuarios_estao_localizados(): void
    {
        $this->assertStringEndsWith('/entrar', route('login'));
        $this->assertStringEndsWith('/recuperar-senha', route('password.request'));
        $this->assertStringEndsWith('/redefinir-senha/exemplo', route('password.reset', 'exemplo'));
        $this->assertStringEndsWith('/painel', route('painel'));
        $this->assertStringEndsWith('/usuarios', route('usuarios.index'));
        $this->assertStringEndsWith('/perguntas-frequentes', route('ajuda.index'));
    }

    public function test_telas_de_cadastro_renderizam_com_as_variaveis_localizadas(): void
    {
        $this->seed(DatabaseSeeder::class);
        $administrador = User::where('email', 'admin@manutencao.test')->firstOrFail();

        $this->actingAs($administrador)
            ->get(route('maquinas.create'))
            ->assertOk();

        $this->actingAs($administrador)
            ->get(route('usuarios.index'))
            ->assertOk();
    }
}
