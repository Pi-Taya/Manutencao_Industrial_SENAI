<?php

namespace Tests\Feature;

use App\Models\Perfil;
use App\Models\User;
use Database\Seeders\PerfilSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PasswordRecoveryFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_migrations_include_status_stock_and_password_reset_schema(): void
    {
        foreach (['setores', 'fabricantes', 'modelos', 'tipo_manutencaos'] as $table) {
            $this->assertTrue(Schema::hasColumn($table, 'status'));
        }

        $this->assertTrue(Schema::hasColumn('pecas', 'ponto_pedido'));
        $this->assertTrue(Schema::hasColumn('pecas', 'localizacao'));
        $this->assertTrue(Schema::hasTable('password_reset_tokens'));
        $this->assertFalse(Schema::hasColumn('maquinas', 'criticidade'));
    }

    public function test_active_account_receives_secure_reset_link_with_generic_feedback(): void
    {
        $this->seed(PerfilSeeder::class);
        $user = $this->createUser('Técnico', 'tecnico@example.com');
        Notification::fake();

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect()
            ->assertSessionHas(
                'status',
                'Se o e-mail estiver cadastrado e a conta ativa, enviaremos as instruções para redefinir sua senha.'
            );

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_unknown_and_inactive_accounts_receive_the_same_feedback_without_a_link(): void
    {
        $this->seed(PerfilSeeder::class);
        $inactiveUser = $this->createUser('Técnico', 'inativo@example.com', false);
        Notification::fake();
        $genericStatus = 'Se o e-mail estiver cadastrado e a conta ativa, enviaremos as instruções para redefinir sua senha.';

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'desconhecido@example.com'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', $genericStatus);

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $inactiveUser->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', $genericStatus);

        Notification::assertNothingSent();
    }

    public function test_password_is_changed_only_with_a_valid_reset_token(): void
    {
        $this->seed(PerfilSeeder::class);
        $user = $this->createUser('Técnico', 'tecnico@example.com');
        $oldPasswordHash = $user->senha;
        $token = Password::broker()->createToken($user);

        $this->post(route('password.update'), [
            'email' => $user->email,
            'token' => $token,
            'password' => 'nova-senha-segura-123',
            'password_confirmation' => 'nova-senha-segura-123',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Senha redefinida com sucesso!');

        $user->refresh();
        $this->assertNotSame($oldPasswordHash, $user->senha);
        $this->assertTrue(Hash::check('nova-senha-segura-123', $user->senha));

        $this->post(route('password.update'), [
            'email' => $user->email,
            'token' => 'token-invalido',
            'password' => 'outra-senha-segura-123',
            'password_confirmation' => 'outra-senha-segura-123',
        ])->assertSessionHasErrors('email');

        $user->refresh();
        $this->assertTrue(Hash::check('nova-senha-segura-123', $user->senha));
    }

    private function createUser(string $profileName, string $email, bool $active = true): User
    {
        $profile = Perfil::where('tipo_perfil', $profileName)->firstOrFail();
        $now = now();
        $sectorId = DB::table('setores')->insertGetId([
            'nome_setor' => 'Setor de teste ' . $email,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $shiftId = DB::table('turnos')->insertGetId([
            'nome_turno' => 'Comercial',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return User::create([
            'id_perfil' => $profile->id_perfil,
            'id_turno' => $shiftId,
            'id_setor' => $sectorId,
            'nome_usuario' => $profileName,
            'email' => $email,
            'senha' => Hash::make('senha-original-segura'),
            'especialidade' => 'Geral',
            'status' => $active,
        ]);
    }
}
