<?php

namespace Tests\Feature;

use App\Models\AgendaPreventiva;
use App\Models\Fabricante;
use App\Models\Maquina;
use App\Models\Modelo;
use App\Models\Perfil;
use App\Models\Setor;
use App\Models\StatusMaquina;
use App\Models\Turno;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AgendaFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_agenda_schema_tem_campos_pontuais_e_responsaveis(): void
    {
        $this->assertTrue(Schema::hasColumn('agenda_preventivas', 'tipo'));
        $this->assertTrue(Schema::hasColumn('agenda_preventivas', 'id_maquina'));
        $this->assertTrue(Schema::hasColumn('agenda_preventivas', 'data_agendamento'));
        $this->assertTrue(Schema::hasColumn('agenda_preventivas', 'hora_agendamento'));
        $this->assertTrue(Schema::hasColumn('agenda_preventivas', 'id_tecnico_previsto'));
        $this->assertTrue(Schema::hasColumn('agenda_preventivas', 'id_responsavel'));
        $this->assertTrue(Schema::hasColumn('agenda_preventivas', 'status_agendamento'));
    }

    public function test_usuario_autorizado_cria_agendamento_com_responsavel_definido_no_servidor(): void
    {
        $this->seed(DatabaseSeeder::class);
        $gestor = $this->criarUsuario('Gestor', 'gestor-agenda@teste.local');
        $tecnico = $this->criarUsuario('Técnico', 'tecnico-agenda@teste.local');
        $maquina = $this->criarMaquina();

        $this->actingAs($gestor)
            ->from(route('agenda.create'))
            ->post(route('agenda.store'), [
                'tipo' => 'Preditiva',
                'id_maquina' => $maquina->id_maquina,
                'data_agendamento' => now()->addDay()->toDateString(),
                'hora_agendamento' => '09:30',
                'id_tecnico_previsto' => $tecnico->id_usuario,
                'id_responsavel' => $tecnico->id_usuario,
            ])
            ->assertRedirect(route('agenda.index', ['data' => now()->addDay()->toDateString()]))
            ->assertSessionHas('success');

        $agendamento = AgendaPreventiva::firstOrFail();
        $this->assertSame('Preditiva', $agendamento->tipo);
        $this->assertSame($gestor->id_usuario, $agendamento->id_responsavel);
        $this->assertSame($tecnico->id_usuario, $agendamento->id_tecnico_previsto);
        $this->assertSame('Agendado', $agendamento->status_agendamento);
    }

    public function test_agenda_mostra_calendario_e_agendamentos_da_data_selecionada(): void
    {
        $this->seed(DatabaseSeeder::class);
        $pcm = $this->criarUsuario('PCM', 'pcm-agenda@teste.local');
        $tecnico = $this->criarUsuario('Técnico', 'tecnico-agenda@teste.local');
        $maquina = $this->criarMaquina();
        $data = now()->addDays(2)->toDateString();
        AgendaPreventiva::create([
            'tipo' => 'Preventiva',
            'id_maquina' => $maquina->id_maquina,
            'data_agendamento' => $data,
            'hora_agendamento' => '10:00',
            'id_tecnico_previsto' => $tecnico->id_usuario,
            'id_responsavel' => $pcm->id_usuario,
            'status_agendamento' => 'Agendado',
        ]);

        $this->actingAs($pcm)
            ->get(route('agenda.index', ['data' => $data]))
            ->assertOk()
            ->assertSee('DATA SELECIONADA ' . now()->addDays(2)->format('d/m/Y'))
            ->assertSee($maquina->nome_maquina)
            ->assertSee('10:00');
    }

    public function test_transicao_de_status_nao_permite_reabrir_agendamento_concluido(): void
    {
        $this->seed(DatabaseSeeder::class);
        $pcm = $this->criarUsuario('PCM', 'pcm-agenda@teste.local');
        $tecnico = $this->criarUsuario('Técnico', 'tecnico-agenda@teste.local');
        $maquina = $this->criarMaquina();
        $agendamento = AgendaPreventiva::create([
            'tipo' => 'Preventiva',
            'id_maquina' => $maquina->id_maquina,
            'data_agendamento' => now()->toDateString(),
            'hora_agendamento' => '10:00',
            'id_tecnico_previsto' => $tecnico->id_usuario,
            'id_responsavel' => $pcm->id_usuario,
            'status_agendamento' => 'Agendado',
        ]);

        $this->actingAs($pcm)->patch(route('agenda.status', $agendamento), [
            'status_agendamento' => 'Em Andamento',
        ])->assertRedirect();
        $this->patch(route('agenda.status', $agendamento), [
            'status_agendamento' => 'Concluído',
        ])->assertRedirect();
        $this->assertSame('Concluído', $agendamento->fresh()->status_agendamento);

        $this->from(route('agenda.index'))->patch(route('agenda.status', $agendamento), [
            'status_agendamento' => 'Agendado',
        ])->assertRedirect(route('agenda.index'))->assertSessionHasErrors('status_agendamento');
        $this->assertSame('Concluído', $agendamento->fresh()->status_agendamento);
    }

    public function test_tecnico_visualiza_agenda_mas_nao_pode_cadastrar_agendamento(): void
    {
        $this->seed(DatabaseSeeder::class);
        $tecnico = $this->criarUsuario('Técnico', 'tecnico-agenda@teste.local');

        $this->actingAs($tecnico)
            ->get(route('agenda.index'))
            ->assertOk();
        $this->get(route('agenda.create'))->assertForbidden();
        $this->post(route('agenda.store'), [])->assertForbidden();
    }

    public function test_tecnico_so_atualiza_agendamentos_previstos_para_ele(): void
    {
        $this->seed(DatabaseSeeder::class);
        $pcm = $this->criarUsuario('PCM', 'pcm-agenda@teste.local');
        $tecnicoDesignado = $this->criarUsuario('Técnico', 'designado-agenda@teste.local');
        $outroTecnico = $this->criarUsuario('Técnico', 'outro-tecnico-agenda@teste.local');
        $maquina = $this->criarMaquina();
        $agendamento = AgendaPreventiva::create([
            'tipo' => 'Preventiva',
            'id_maquina' => $maquina->id_maquina,
            'data_agendamento' => now()->toDateString(),
            'hora_agendamento' => '10:00',
            'id_tecnico_previsto' => $tecnicoDesignado->id_usuario,
            'id_responsavel' => $pcm->id_usuario,
            'status_agendamento' => 'Agendado',
        ]);

        $this->actingAs($outroTecnico)
            ->patch(route('agenda.status', $agendamento), ['status_agendamento' => 'Em Andamento'])
            ->assertForbidden();
        $this->assertSame('Agendado', $agendamento->fresh()->status_agendamento);
    }

    private function criarUsuario(string $nomePerfil, string $email): User
    {
        $perfil = Perfil::where('tipo_perfil', $nomePerfil)->firstOrFail();

        return User::create([
            'id_perfil' => $perfil->id_perfil,
            'id_turno' => Turno::firstOrFail()->id_turno,
            'id_setor' => Setor::firstOrFail()->id_setor,
            'nome_usuario' => $nomePerfil . ' ' . strstr($email, '@', true),
            'email' => $email,
            'senha' => Hash::make('senha-segura-123'),
            'especialidade' => 'Geral',
            'status' => true,
        ]);
    }

    private function criarMaquina(): Maquina
    {
        return Maquina::create([
            'id_setor' => Setor::firstOrFail()->id_setor,
            'id_modelo' => Modelo::firstOrFail()->id_modelo,
            'id_status_maquina' => StatusMaquina::where('estado_da_maquina', 'Ativa')->firstOrFail()->id_status_maquina,
            'id_fabricante' => Fabricante::firstOrFail()->id_fabricante,
            'codigo_tag' => 'AGENDA-' . uniqid(),
            'nome_maquina' => 'Máquina de agenda',
            'data_aquisicao' => now()->toDateString(),
            'status' => true,
        ]);
    }
}
