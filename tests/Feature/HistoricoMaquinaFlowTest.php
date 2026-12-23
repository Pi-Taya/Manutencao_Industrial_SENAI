<?php

namespace Tests\Feature;

use App\Models\Armazena;
use App\Models\Chamado;
use App\Models\Fabricante;
use App\Models\HistoricoMaquina;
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

class HistoricoMaquinaFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_historico_mantem_filtros_e_abre_detalhes_com_relacionamentos_atuais(): void
    {
        $this->seed(DatabaseSeeder::class);
        $administrador = User::where('email', 'admin@manutencao.test')->firstOrFail();
        $tecnico = $this->criarTecnico();
        $maquina = $this->criarMaquina();
        $ordem = $this->criarOrdem($maquina, $administrador);
        $ordem->tecnicos()->attach($tecnico->id_usuario);
        $ordem->pecas()->attach(
            \App\Models\Peca::create([
                'codigo_item' => 'ROL-HIST-01',
                'nome_peca' => 'Rolamento de teste',
                'unidade_medida' => 'UN',
                'quantidade_estoque' => 5,
                'ponto_pedido' => 1,
                'status' => true,
            ])->id_peca,
            ['quantidade_utilizada' => 2]
        );

        $evento = HistoricoMaquina::create([
            'data_modificacao' => now()->subDay(),
            'status_anterior' => 'Em Andamento',
            'status_atual' => 'Concluída',
            'observacao' => 'Reparo concluído após troca do rolamento.',
        ]);
        $registro = Armazena::create([
            'id_ordem_servico' => $ordem->id_ordem_servico,
            'id_historico' => $evento->id_historico,
            'id_maquina' => $maquina->id_maquina,
        ]);

        $this->actingAs($administrador)
            ->get(route('historico.index', [
                'busca' => $maquina->codigo_tag,
                'id_maquina' => $maquina->id_maquina,
                'id_setor' => $maquina->id_setor,
                'tipo_evento' => 'Corretiva',
                'status' => 'Concluída',
                'data_inicial' => now()->subDays(2)->toDateString(),
                'data_final' => now()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('Máquina de teste do histórico')
            ->assertSee('Alta')
            ->assertSee(route('historico.show', $registro->id_armazena));

        $this->actingAs($administrador)
            ->get(route('historico.show', $registro->id_armazena))
            ->assertOk()
            ->assertSee('Máquina de teste do histórico')
            ->assertSee($tecnico->nome_usuario)
            ->assertSee('Rolamento de teste')
            ->assertSee('Reparo concluído após troca do rolamento.');
    }

    private function criarTecnico(): User
    {
        return User::create([
            'id_perfil' => Perfil::where('tipo_perfil', 'Técnico')->firstOrFail()->id_perfil,
            'id_turno' => Turno::firstOrFail()->id_turno,
            'id_setor' => Setor::firstOrFail()->id_setor,
            'nome_usuario' => 'Técnico do histórico',
            'email' => 'tecnico-historico@teste.local',
            'senha' => Hash::make('senha-segura-123'),
            'especialidade' => 'Mecânica',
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
            'codigo_tag' => 'HIST-01',
            'nome_maquina' => 'Máquina de teste do histórico',
            'data_aquisicao' => now()->toDateString(),
            'status' => true,
        ]);
    }

    private function criarOrdem(Maquina $maquina, User $solicitante): OrdemServico
    {
        $tipo = TipoManutencao::where('nome_manutencao', 'Corretiva')->firstOrFail();
        $prioridade = StatusPrioridade::where('nome_prioridade', 'Alta')->firstOrFail();
        $chamado = Chamado::create([
            'id_operador' => $solicitante->id_usuario,
            'id_maquina' => $maquina->id_maquina,
            'situacao_maquina' => 'restrita',
            'risco_seguranca' => false,
            'risco_meio_ambiente' => false,
            'sintoma' => 'ruido',
            'descricao' => 'Falha registrada para teste do histórico.',
            'prioridade' => 'Alta',
            'status' => 'Convertido',
            'data_abertura' => now()->subDays(2),
            'prazo_atendimento' => now()->subDay(),
        ]);

        return OrdemServico::create([
            'id_chamado' => $chamado->id_chamado,
            'id_tipo_manutencao' => $tipo->id_tipo_manutencao,
            'id_maquina' => $maquina->id_maquina,
            'id_usuario' => $solicitante->id_usuario,
            'id_status_prioridade' => $prioridade->id_status_prioridade,
            'status' => 'Concluída',
            'descricao_falha' => 'Falha de teste do histórico.',
            'parou_producao' => false,
            'data_abertura' => now()->subDays(2),
            'data_previsao' => now()->subDay(),
        ]);
    }
}
