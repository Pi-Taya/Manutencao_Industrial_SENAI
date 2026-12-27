<?php

namespace Database\Seeders;

use App\Models\Fabricante;
use App\Models\Modelo;
use App\Models\Perfil;
use App\Models\Setor;
use App\Models\StatusMaquina;
use App\Models\StatusPrioridade;
use App\Models\TipoManutencao;
use App\Models\Turno;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Popula o banco de dados da aplicação.
     */
    public function run(): void
    {
        // 1. Perfis de acesso
        $this->call(PerfilSeeder::class);

        // 2. Turnos Padronizados (Escala Industrial)
        foreach (['1º Turno', '2º Turno', '3º Turno', 'Comercial'] as $nomeTurno) {
            Turno::firstOrCreate(['nome_turno' => $nomeTurno]);
        }

        // 3. Status de Máquina
        foreach (['Ativa', 'Em Manutenção', 'Inativa'] as $estado) {
            StatusMaquina::firstOrCreate(['estado_da_maquina' => $estado]);
        }

        // 4. Tipos de Manutenção
        foreach (['Preventiva', 'Corretiva', 'Preditiva', 'Inspeção'] as $nomeManutencao) {
            TipoManutencao::firstOrCreate(['nome_manutencao' => $nomeManutencao]);
        }

        // 5. Status de Prioridade (SLAs para Ordens de Serviço)
        $prioridades = [
            ['nome_prioridade' => 'Baixa',   'tempo_limite_atendimento' => '48:00:00'],
            ['nome_prioridade' => 'Média',   'tempo_limite_atendimento' => '24:00:00'],
            ['nome_prioridade' => 'Alta',    'tempo_limite_atendimento' => '04:00:00'],
            ['nome_prioridade' => 'Crítica', 'tempo_limite_atendimento' => '01:00:00'],
        ];

        foreach ($prioridades as $prioridade) {
            StatusPrioridade::firstOrCreate(
                ['nome_prioridade' => $prioridade['nome_prioridade']],
                ['tempo_limite_atendimento' => $prioridade['tempo_limite_atendimento']]
            );
        }

        // 6. Fabricantes
        $fabricanteRomi    = Fabricante::firstOrCreate(['nome_fabricante' => 'Romi']);
        $fabricanteSiemens = Fabricante::firstOrCreate(['nome_fabricante' => 'Siemens']);
        $fabricanteKuka    = Fabricante::firstOrCreate(['nome_fabricante' => 'Kuka']);
        Fabricante::firstOrCreate(['nome_fabricante' => 'WEG']);
        Fabricante::firstOrCreate(['nome_fabricante' => 'Bosch']);

        // 7. Modelos (com id_fabricante vinculado)
        $modelos = [
            ['nome_modelo' => 'Torno CNC Galaxy', 'ano_modelo' => 2022, 'id_fabricante' => $fabricanteRomi->id_fabricante],
            ['nome_modelo' => 'Centro de Usinagem Discovery', 'ano_modelo' => 2021, 'id_fabricante' => $fabricanteRomi->id_fabricante],
            ['nome_modelo' => 'Prensa Hidráulica PH-100', 'ano_modelo' => 2020, 'id_fabricante' => $fabricanteSiemens->id_fabricante],
            ['nome_modelo' => 'Robô Articulado KR6', 'ano_modelo' => 2023, 'id_fabricante' => $fabricanteKuka->id_fabricante],
        ];

        foreach ($modelos as $modelo) {
            Modelo::firstOrCreate(
                ['nome_modelo' => $modelo['nome_modelo']],
                [
                    'ano_modelo'    => $modelo['ano_modelo'],
                    'id_fabricante' => $modelo['id_fabricante'],
                ]
            );
        }

        // 8. Setores Industriais Ampliados
        $setores = [
            ['nome_setor' => 'Manutenção', 'descricao' => 'Setor responsável pela manutenção industrial'],
            ['nome_setor' => 'Usinagem', 'descricao' => 'Usinagem de peças e centros CNC'],
            ['nome_setor' => 'Caldeiraria e Solda', 'descricao' => 'Corte, dobra e caldeiraria pesada'],
            ['nome_setor' => 'Estamparia e Injeção', 'descricao' => 'Prensas hidráulicas e injetoras'],
            ['nome_setor' => 'Montagem', 'descricao' => 'Linha final de montagem'],
            ['nome_setor' => 'Utilidades', 'descricao' => 'Central de compressores, caldeiras e chillers'],
            ['nome_setor' => 'Almoxarifado', 'descricao' => 'Estoque de peças e matérias-primas'],
            ['nome_setor' => 'Controle de Qualidade', 'descricao' => 'Laboratório de testes e metrologia'],
        ];

        foreach ($setores as $setor) {
            Setor::firstOrCreate(
                ['nome_setor' => $setor['nome_setor']],
                ['descricao' => $setor['descricao']]
            );
        }

        // 9. Busca de Referências
        $setorManutencao = Setor::where('nome_setor', 'Manutenção')->firstOrFail();
        $turnoPadrao = Turno::where('nome_turno', '1º Turno')->firstOrFail();
        $perfis = Perfil::whereIn('tipo_perfil', [
            'Administrador',
            'Gestor',
            'PCM',
            'Técnico',
            'Operador',
        ])->get()->keyBy('tipo_perfil');

        // 10. Usuários de teste para cada perfil
        User::updateOrCreate(
            ['email' => 'admin@manutencao.test'],
            [
                'id_perfil'     => $perfis['Administrador']->id_perfil,
                'id_turno'      => $turnoPadrao->id_turno,
                'id_setor'      => $setorManutencao->id_setor,
                'nome_usuario'  => 'Administrador do Sistema',
                'senha'         => Hash::make('password'),
                'especialidade' => 'Geral',
                'status'        => true,
            ]
        );

        $usuariosTeste = [
            [
                'email' => 'gestor@manutencao.test',
                'nome_usuario' => 'Gestor de Teste',
                'perfil' => 'Gestor',
                'especialidade' => 'Geral',
            ],
            [
                'email' => 'pcm@manutencao.test',
                'nome_usuario' => 'PCM de Teste',
                'perfil' => 'PCM',
                'especialidade' => 'Geral',
            ],
            [
                'email' => 'tecnico@manutencao.test',
                'nome_usuario' => 'Técnico de Teste',
                'perfil' => 'Técnico',
                'especialidade' => 'Mecânica',
            ],
            [
                'email' => 'operador@manutencao.test',
                'nome_usuario' => 'Operador de Teste',
                'perfil' => 'Operador',
                'especialidade' => 'Geral',
            ],
        ];

        foreach ($usuariosTeste as $dadosUsuario) {
            $usuario = User::firstOrCreate(
                ['email' => $dadosUsuario['email']],
                [
                    'id_perfil' => $perfis[$dadosUsuario['perfil']]->id_perfil,
                    'id_turno' => $turnoPadrao->id_turno,
                    'id_setor' => $setorManutencao->id_setor,
                    'nome_usuario' => $dadosUsuario['nome_usuario'],
                    'senha' => Hash::make('password'),
                    'especialidade' => $dadosUsuario['especialidade'],
                    'status' => true,
                ]
            );

            if (!$usuario->status) {
                $usuario->update(['status' => true]);
            }
        }
    }
}