<?php

namespace Tests\Feature;

use App\Models\Chamado;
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
use Tests\TestCase;

class RelatorioFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_perfis_autorizados_visualizam_relatorio_e_tecnico_nao_tem_acesso(): void
    {
        $this->seed(DatabaseSeeder::class);
        $administrador = User::where('email', 'admin@manutencao.test')->firstOrFail();
        $tecnico = $this->criarUsuario('Técnico', 'tecnico-relatorio@teste.local');

        $this->actingAs($administrador)
            ->get(route('relatorios.index'))
            ->assertOk()
            ->assertSee('GERAR RELATÓRIO')
            ->assertSee('PRÉ-VISUALIZAÇÃO DO RELATÓRIO');

        $this->actingAs($tecnico)
            ->get(route('relatorios.index'))
            ->assertForbidden();
    }

    public function test_relatorio_de_chamados_filtra_registros_e_exporta_csv_com_bom_e_separador_pt_br(): void
    {
        $this->seed(DatabaseSeeder::class);
        $administrador = User::where('email', 'admin@manutencao.test')->firstOrFail();
        $maquina = $this->criarMaquina();
        Chamado::create([
            'id_operador' => $administrador->id_usuario,
            'id_maquina' => $maquina->id_maquina,
            'situacao_maquina' => 'restrita',
            'risco_seguranca' => false,
            'risco_meio_ambiente' => false,
            'sintoma' => 'vazamento',
            'descricao' => 'Vazamento no conjunto hidráulico.',
            'prioridade' => 'Média',
            'status' => 'Aberto',
            'data_abertura' => now()->setTime(10, 30),
        ]);
        $filtros = [
            'tipo_relatorio' => 'chamados',
            'data_inicial' => now()->toDateString(),
            'data_final' => now()->toDateString(),
            'fabricante_equipamento' => 'maquina:' . $maquina->id_maquina,
            'status' => 'Aberto',
        ];

        $this->actingAs($administrador)
            ->get(route('relatorios.index', $filtros))
            ->assertOk()
            ->assertSee($maquina->codigo_tag)
            ->assertSee('Chamado — Média')
            ->assertSee(now()->format('d/m/Y'));

        $resposta = $this->get(route('relatorios.exportar', $filtros + ['formato' => 'csv']));
        $resposta->assertOk()->assertDownload();
        $conteudo = $resposta->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $conteudo);
        $this->assertStringContainsString('ID;Data;"Equipamento / Fabricante"', $conteudo);
        $this->assertStringContainsString($maquina->codigo_tag, $conteudo);
    }

    public function test_relatorio_de_maquinas_reutiliza_indicadores_e_pdf_tem_acao_de_impressao(): void
    {
        $this->seed(DatabaseSeeder::class);
        $administrador = User::where('email', 'admin@manutencao.test')->firstOrFail();
        $maquina = $this->criarMaquina();
        $filtros = [
            'tipo_relatorio' => 'maquinas_indicadores',
            'data_inicial' => now()->subDays(30)->toDateString(),
            'data_final' => now()->toDateString(),
        ];

        $this->actingAs($administrador)
            ->get(route('relatorios.index', $filtros))
            ->assertOk()
            ->assertSee($maquina->codigo_tag)
            ->assertSee('PARADAS / LIMITE')
            ->assertSee('MTBF')
            ->assertSee('MTTR médio no período');

        $this->get(route('relatorios.exportar', $filtros + ['formato' => 'pdf']))
            ->assertOk()
            ->assertSee('window.print()')
            ->assertSee(now()->format('d/m/Y'));
    }

    private function criarUsuario(string $nomePerfil, string $email): User
    {
        return User::create([
            'id_perfil' => Perfil::where('tipo_perfil', $nomePerfil)->firstOrFail()->id_perfil,
            'id_turno' => Turno::firstOrFail()->id_turno,
            'id_setor' => Setor::firstOrFail()->id_setor,
            'nome_usuario' => $nomePerfil . ' teste',
            'email' => $email,
            'senha' => Hash::make('password'),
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
            'id_fabricante' => Fabricante::where('status', true)->firstOrFail()->id_fabricante,
            'codigo_tag' => 'REL-' . uniqid(),
            'nome_maquina' => 'Equipamento de teste dos relatórios',
            'data_aquisicao' => now()->toDateString(),
            'status' => true,
        ]);
    }
}
