<?php

namespace Tests\Feature;

use App\Models\AgendaPreventiva;
use App\Models\Chamado;
use App\Models\Fabricante;
use App\Models\Maquina;
use App\Models\Modelo;
use App\Models\OrdemServico;
use App\Models\Perfil;
use App\Models\Setor;
use App\Models\StatusMaquina;
use App\Models\StatusPrioridade;
use App\Models\TipoManutencao;
use App\Models\Turno;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class IndicadorFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_indicadores_calculam_mtbf_mttr_paradas_os_preventivas_e_maquinas(): void
    {
        $this->seed(DatabaseSeeder::class);
        $gestor = $this->criarUsuario('Gestor', 'gestor-indicadores@teste.local');
        $maquina = $this->criarMaquina();
        $corretiva = TipoManutencao::where('nome_manutencao', 'Corretiva')->firstOrFail();
        $preventiva = TipoManutencao::where('nome_manutencao', 'Preventiva')->firstOrFail();
        $prioridade = StatusPrioridade::where('nome_prioridade', 'Alta')->firstOrFail();
        $hoje = now();

        $this->criarOs($maquina, $corretiva, $prioridade, $gestor, $hoje->copy()->subDays(10), true, 240);
        $this->criarOs($maquina, $corretiva, $prioridade, $gestor, $hoje->copy()->subDays(5), true, 120);
        $this->criarOs($maquina, $preventiva, $prioridade, $gestor, $hoje->copy()->subDays(2), false, null);

        AgendaPreventiva::create([
            'tipo' => 'Preventiva',
            'id_maquina' => $maquina->id_maquina,
            'data_agendamento' => $hoje->copy()->subDay()->toDateString(),
            'hora_agendamento' => '09:00',
            'id_tecnico_previsto' => $gestor->id_usuario,
            'id_responsavel' => $gestor->id_usuario,
            'status_agendamento' => 'Concluído',
        ]);

        $inicio = $hoje->copy()->subMonth()->toDateString();
        $fim = $hoje->toDateString();

        $this->actingAs($gestor)
            ->get(route('indicadores.index', [
                'inicio' => $inicio,
                'fim' => $fim,
                'id_maquina' => $maquina->id_maquina,
                'id_setor' => $maquina->id_setor,
            ]))
            ->assertOk()
            ->assertSee('MTBF')
            ->assertSee('120,00 h')
            ->assertSee('3,00 h')
            ->assertSee('6 h 0 min')
            ->assertSee('100,0%')
            ->assertSee($maquina->nome_maquina);
    }

    public function test_filtro_por_tipo_restringe_ordens_e_tipo_de_agendamento(): void
    {
        $this->seed(DatabaseSeeder::class);
        $gestor = User::where('email', 'admin@manutencao.test')->firstOrFail();
        $maquina = $this->criarMaquina();
        $this->criarOs(
            $maquina,
            TipoManutencao::where('nome_manutencao', 'Corretiva')->firstOrFail(),
            StatusPrioridade::where('nome_prioridade', 'Média')->firstOrFail(),
            $gestor,
            now()->subDay(),
            false,
            null
        );
        AgendaPreventiva::create([
            'tipo' => 'Preventiva',
            'id_maquina' => $maquina->id_maquina,
            'data_agendamento' => now()->toDateString(),
            'hora_agendamento' => '09:00',
            'id_tecnico_previsto' => $gestor->id_usuario,
            'id_responsavel' => $gestor->id_usuario,
            'status_agendamento' => 'Agendado',
        ]);

        $this->actingAs($gestor)
            ->get(route('indicadores.index', [
                'inicio' => now()->subMonth()->toDateString(),
                'fim' => now()->toDateString(),
                'tipo' => 'Corretiva',
            ]))
            ->assertOk()
            ->assertSee('Ordens de Serviço')
            ->assertSee('Manutenções preventivas / preditivas')
            ->assertSee('0 concluída(s) de 0 agendamento(s)');
    }

    public function test_apenas_perfis_pcm_gestor_e_administrador_acessam_indicadores(): void
    {
        $this->seed(DatabaseSeeder::class);
        $tecnico = $this->criarUsuario('Técnico', 'tecnico-indicadores@teste.local');

        $this->actingAs($tecnico)
            ->get(route('indicadores.index'))
            ->assertForbidden();
    }

    public function test_pagina_de_indicadores_usa_periodo_padrao_sem_query_string(): void
    {
        $this->seed(DatabaseSeeder::class);
        $administrador = User::where('email', 'admin@manutencao.test')->firstOrFail();

        $this->actingAs($administrador)
            ->get(route('indicadores.index'))
            ->assertOk()
            ->assertSee('Indicadores Operacionais');
    }

    private function criarOs(
        Maquina $maquina,
        TipoManutencao $tipo,
        StatusPrioridade $prioridade,
        User $solicitante,
        \Illuminate\Support\Carbon $abertura,
        bool $parouProducao,
        ?int $tempoParada
    ): OrdemServico {
        $chamado = Chamado::create([
            'id_operador' => $solicitante->id_usuario,
            'id_maquina' => $maquina->id_maquina,
            'situacao_maquina' => $parouProducao ? 'parada' : 'restrita',
            'risco_seguranca' => false,
            'risco_meio_ambiente' => false,
            'sintoma' => 'ruido',
            'descricao' => 'Falha usada para validar os indicadores.',
            'prioridade' => $prioridade->nome_prioridade,
            'status' => 'Convertido',
            'data_abertura' => $abertura,
            'prazo_atendimento' => $abertura->copy()->addDay(),
            'id_pcm' => $solicitante->id_usuario,
            'data_conversao' => $abertura,
        ]);

        $concluida = $tempoParada !== null;

        return OrdemServico::create([
            'id_chamado' => $chamado->id_chamado,
            'id_tipo_manutencao' => $tipo->id_tipo_manutencao,
            'id_maquina' => $maquina->id_maquina,
            'id_usuario' => $solicitante->id_usuario,
            'id_status_prioridade' => $prioridade->id_status_prioridade,
            'status' => $concluida ? 'Concluída' : 'Aberta',
            'descricao_falha' => 'Falha para teste de indicadores.',
            'parou_producao' => $parouProducao,
            'data_abertura' => $abertura,
            'data_previsao' => $abertura->copy()->addDay(),
            'data_inicio_atendimento' => $concluida ? $abertura->copy()->addHour() : null,
            'data_fechamento' => $concluida ? $abertura->copy()->addHours(1)->addMinutes($tempoParada) : null,
            'tempo_parada_minutos' => $tempoParada,
        ]);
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
            'codigo_tag' => 'IND-' . uniqid(),
            'nome_maquina' => 'Máquina dos indicadores',
            'data_aquisicao' => now()->toDateString(),
            'status' => true,
        ]);
    }
}
