<?php

namespace Tests\Feature;

use App\Models\Armazena;
use App\Models\Chamado;
use App\Models\Fabricante;
use App\Models\Maquina;
use App\Models\Modelo;
use App\Models\OrdemServico;
use App\Models\Perfil;
use App\Models\Setor;
use App\Models\StatusMaquina;
use App\Models\TipoManutencao;
use App\Models\Turno;
use App\Models\User;
use App\Services\ChamadoService;
use App\Services\OrdemServicoService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ChamadoFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_todos_os_perfis_podem_abrir_chamados(): void
    {
        $servico = app(ChamadoService::class);

        foreach (['Administrador', 'Gestor', 'PCM', 'Técnico', 'Operador'] as $perfil) {
            $this->assertTrue($servico->perfilPodeAbrirChamado($perfil));
        }
    }

    public function test_apenas_perfis_de_planejamento_podem_abrir_os(): void
    {
        $servico = app(OrdemServicoService::class);

        foreach (['PCM', 'Gestor', 'Administrador'] as $perfil) {
            $this->assertTrue($servico->perfilPodeAbrirOs($perfil));
        }
        foreach (['Técnico', 'Operador'] as $perfil) {
            $this->assertFalse($servico->perfilPodeAbrirOs($perfil));
        }
    }

    public function test_migration_separa_riscos_e_remove_setor_e_anexo(): void
    {
        $this->assertTrue(Schema::hasColumn('chamados', 'risco_seguranca'));
        $this->assertTrue(Schema::hasColumn('chamados', 'risco_meio_ambiente'));
        $this->assertFalse(Schema::hasColumn('chamados', 'setor'));
        $this->assertFalse(Schema::hasColumn('chamados', 'anexo'));
        $this->assertFalse(Schema::hasColumn('chamados', 'id_ordem_servico'));
        $this->assertTrue(Schema::hasColumn('ordem_servicos', 'id_chamado'));
    }

    public function test_qualquer_risco_gera_prioridade_critica(): void
    {
        $servico = app(ChamadoService::class);

        $this->assertSame('Crítica', $servico->sugerirPrioridade('restrita', true, false, 'ruido'));
        $this->assertSame('Crítica', $servico->sugerirPrioridade('restrita', false, true, 'ruido'));
        $this->assertSame('Crítica', $servico->sugerirPrioridade('restrita', true, true, 'ruido'));
    }

    public function test_abertura_grava_riscos_separados_e_prioridade_critica(): void
    {
        $this->seed(DatabaseSeeder::class);
        $tecnico = $this->criarUsuario('Técnico', 'tecnico@teste.local');
        $maquina = $this->criarMaquina();

        $this->actingAs($tecnico)->post(route('chamados.store'), $this->dadosChamado($maquina, [
            'risco_seguranca' => '0',
            'risco_meio_ambiente' => '1',
        ]))->assertRedirect(route('chamados.index'));

        $chamado = Chamado::firstOrFail();
        $this->assertFalse($chamado->risco_seguranca);
        $this->assertTrue($chamado->risco_meio_ambiente);
        $this->assertSame('Crítica', $chamado->prioridade);
        $this->assertArrayNotHasKey('setor', $chamado->getAttributes());
        $this->assertArrayNotHasKey('anexo', $chamado->getAttributes());
    }

    public function test_operador_so_visualiza_os_proprios_chamados(): void
    {
        $this->seed(DatabaseSeeder::class);
        $operador = $this->criarUsuario('Operador', 'operador@teste.local');
        $outroOperador = $this->criarUsuario('Operador', 'outro@teste.local');
        $maquina = $this->criarMaquina();
        $chamadoDoOperador = Chamado::create($this->dadosChamado($maquina, [
            'id_operador' => $operador->id_usuario,
        ]));
        $chamadoDeOutro = Chamado::create($this->dadosChamado($maquina, [
            'id_operador' => $outroOperador->id_usuario,
        ]));

        $this->actingAs($operador)
            ->get(route('chamados.index'))
            ->assertOk()
            ->assertSee($operador->nome_usuario)
            ->assertDontSee($outroOperador->nome_usuario);

        $this->get(route('chamados.show', $chamadoDoOperador))->assertOk();
        $this->get(route('chamados.show', $chamadoDeOutro))->assertForbidden();
    }

    public function test_chamado_so_e_convertido_apos_criar_os_com_tecnico(): void
    {
        $this->seed(DatabaseSeeder::class);
        $pcm = $this->criarUsuario('PCM', 'pcm@teste.local');
        $solicitante = $this->criarUsuario('Operador', 'operador@teste.local');
        $tecnico = $this->criarUsuario('Técnico', 'tecnico@teste.local');
        $maquina = $this->criarMaquina();
        $chamado = Chamado::create($this->dadosChamado($maquina, [
            'id_operador' => $solicitante->id_usuario,
            'situacao_maquina' => 'parada',
            'risco_seguranca' => true,
            'risco_meio_ambiente' => false,
            'prioridade' => 'Crítica',
        ]));

        $this->actingAs($pcm)
            ->post(route('chamados.converter', $chamado))
            ->assertRedirect(route('ordens.create', ['id_chamado' => $chamado->id_chamado]));

        $this->assertSame('Aberto', $chamado->fresh()->status);
        $this->assertSame(0, OrdemServico::where('id_chamado', $chamado->id_chamado)->count());
        $this->get(route('ordens.create', ['id_chamado' => $chamado->id_chamado]))
            ->assertOk()
            ->assertSee($maquina->nome_maquina)
            ->assertSee($tecnico->nome_usuario);

        $this->from(route('ordens.create', ['id_chamado' => $chamado->id_chamado]))
            ->post(route('ordens.store'), [
                'id_chamado' => $chamado->id_chamado,
                'id_tecnico' => $solicitante->id_usuario,
            ])
            ->assertRedirect(route('ordens.create', ['id_chamado' => $chamado->id_chamado]))
            ->assertSessionHasErrors('id_tecnico');
        $this->assertSame('Aberto', $chamado->fresh()->status);
        $this->assertSame(0, OrdemServico::where('id_chamado', $chamado->id_chamado)->count());

        $resposta = $this->post(route('ordens.store'), [
            'id_chamado' => $chamado->id_chamado,
            'id_tecnico' => $tecnico->id_usuario,
        ]);
        $ordem = OrdemServico::where('id_chamado', $chamado->id_chamado)->firstOrFail();
        $chamado->refresh();

        $resposta->assertRedirect(route('ordens.show', $ordem));
        $this->assertSame($chamado->id_chamado, $ordem->id_chamado);
        $this->assertSame($solicitante->id_usuario, $ordem->id_usuario);
        $this->assertSame('Aberta', $ordem->status);
        $this->assertSame('Crítica', $ordem->prioridade->nome_prioridade);
        $this->assertStringContainsString('Risco à segurança: Sim', $ordem->observacoes_pcm);
        $this->assertSame(1, Armazena::where('id_ordem_servico', $ordem->id_ordem_servico)->count());
        $this->assertSame([$tecnico->id_usuario], $ordem->tecnicos->pluck('id_usuario')->all());
        $this->assertSame('Convertido', $chamado->status);
        $this->assertSame(
            StatusMaquina::where('estado_da_maquina', 'Em Manutenção')->value('id_status_maquina'),
            $maquina->fresh()->id_status_maquina
        );

        $this->from(route('ordens.create', ['id_chamado' => $chamado->id_chamado]))
            ->post(route('ordens.store'), [
                'id_chamado' => $chamado->id_chamado,
                'id_tecnico' => $tecnico->id_usuario,
            ])
            ->assertRedirect(route('ordens.create', ['id_chamado' => $chamado->id_chamado]))
            ->assertSessionHasErrors('id_chamado');
        $this->assertSame(1, OrdemServico::where('id_chamado', $chamado->id_chamado)->count());
    }

    public function test_tecnico_nao_pode_acessar_abertura_de_os(): void
    {
        $this->seed(DatabaseSeeder::class);
        $tecnico = $this->criarUsuario('Técnico', 'tecnico@teste.local');

        $this->actingAs($tecnico)
            ->get(route('ordens.create'))
            ->assertForbidden();
        $this->post(route('ordens.store'), [])
            ->assertForbidden();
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
            'codigo_tag' => 'TAG-' . uniqid(),
            'nome_maquina' => 'Máquina de teste',
            'data_aquisicao' => now()->toDateString(),
            'status' => true,
        ]);
    }

    private function dadosChamado(Maquina $maquina, array $sobrescritas = []): array
    {
        return array_merge([
            'id_operador' => User::where('email', 'admin@manutencao.test')->value('id_usuario'),
            'id_maquina' => $maquina->id_maquina,
            'situacao_maquina' => 'restrita',
            'risco_seguranca' => false,
            'risco_meio_ambiente' => false,
            'sintoma' => 'ruido',
            'descricao' => 'Ruído anormal durante a operação.',
            'prioridade' => 'Média',
            'status' => 'Aberto',
            'data_abertura' => now(),
            'prazo_atendimento' => now()->addDay(),
        ], $sobrescritas);
    }
}
