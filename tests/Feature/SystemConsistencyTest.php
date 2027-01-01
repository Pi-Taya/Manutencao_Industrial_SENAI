<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SystemConsistencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_active_test_users_for_each_profile_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $usuariosEsperados = [
            'admin@manutencao.test' => 'Administrador',
            'gestor@manutencao.test' => 'Gestor',
            'pcm@manutencao.test' => 'PCM',
            'tecnico@manutencao.test' => 'Técnico',
            'operador@manutencao.test' => 'Operador',
        ];

        foreach ($usuariosEsperados as $email => $tipoPerfil) {
            $usuario = User::where('email', $email)->firstOrFail();

            $this->assertTrue($usuario->status);
            $this->assertTrue(Hash::check('password', $usuario->senha));
            $this->assertSame($tipoPerfil, $usuario->perfil->tipo_perfil);
            $this->assertSame(1, User::where('email', $email)->count());
        }

        $this->assertSame(
            'Mecânica',
            User::where('email', 'tecnico@manutencao.test')->value('especialidade')
        );
    }

    public function test_pcm_can_open_machine_list_and_sees_the_machine_menu_link(): void
    {
        $this->seed(DatabaseSeeder::class);
        $pcm = User::where('email', 'pcm@manutencao.test')->firstOrFail();

        $this->actingAs($pcm)
            ->get(route('maquinas.index'))
            ->assertOk()
            ->assertSee(route('maquinas.index'))
            ->assertSee('Máquinas');
    }

    public function test_faq_and_user_forms_match_the_current_permissions_and_specialties(): void
    {
        $this->seed(DatabaseSeeder::class);
        $administrador = User::where('email', 'admin@manutencao.test')->firstOrFail();
        $tecnico = User::where('email', 'tecnico@manutencao.test')->firstOrFail();

        $this->actingAs($administrador)
            ->get(route('usuarios.create'))
            ->assertOk()
            ->assertSee('Mecânica')
            ->assertDontSee('Pneumática')
            ->assertDontSee('Automação');

        $this->actingAs($administrador)
            ->get(route('usuarios.edit', $tecnico->id_usuario))
            ->assertOk()
            ->assertSee('Mecânica')
            ->assertDontSee('Pneumática')
            ->assertDontSee('Automação');

        $operador = User::where('email', 'operador@manutencao.test')->firstOrFail();
        $this->actingAs($operador)
            ->get(route('ajuda.index'))
            ->assertOk()
            ->assertSee('Todos os perfis podem abrir chamados')
            ->assertSee('somente os próprios');
    }
}
