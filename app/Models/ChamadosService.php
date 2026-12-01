<?php

declare(strict_types=1);

namespace App\Services;

// classes importadas
use DateTimeImmutable; //data e hora, devolve uma nova data que é o prazo final
use DateTimeInterface; // para aceitar qq um dos 2: datatime ou datatimeimmutable
use InvalidArgumentException; //qndo um argumento é invalido, usado em : prazodeatendimento(prioridade invalida); proximadata(frequencia <1) e etc



final class ChamadoService // final impede que outras classemherdem ela,pra lógica não ser alterada por herança
{
    //chave vem da tabela:status_prioridade e o valor de:tempo_limite_atendimento : prazo máx de atendimento em horas.
    public const PRIORIDADES = [
        'Baixa'   => 48, // 2 dias
        'Média'   => 24, // 1 dia
        'Alta'    => 6, // 6h
        'Crítica' => 4, // 2h
    ];

    
    //Prefixo do número exibido no painel 
    public const PREFIXO_CHAMADO = 'CHA'; // CHA, seguido do numero Chamado

    // Cor do triângulo de prioridade no painel de alertas. 
    public const COR_PRIORIDADE = [
        'Crítica' => 'vermelho',
        'Alta'    => 'vermelho',
        'Média'   => 'amarelo',
        'Baixa'   => 'verde',
    ];

    // Peso para ordenar a lista ,maior - aparece primeiro
    private const PESO_PRIORIDADE = ['Crítica' => 4, 'Alta' => 3, 'Média' => 2, 'Baixa' => 1];

    //Ciclo do chamado: Aberto (aparece como alerta) -> Convertido (virou OS) ou Cancelado, é excluido??
    public const STATUS_CHAMADO = ['Aberto', 'Convertido', 'Cancelado'];


     // perfis da matriz de acesso (iguais a perfis.tipo_perfil; falta alinhar com o ENUM do banco)
     public const PERFIL_ADM      = 'ADM';
     public const PERFIL_GERENTE  = 'Gerente';
     public const PERFIL_PCM      = 'PCM';
     public const PERFIL_TECNICO  = 'Técnico';
     public const PERFIL_OPERADOR = 'Operador';
  
     // quem abre chamado (matriz: técnico não abre)
     public const PERFIS_ABRIR_CHAMADO = [
         self::PERFIL_ADM, self::PERFIL_GERENTE, self::PERFIL_PCM, self::PERFIL_OPERADOR,
     ];
  
     // quem vê chamados (todos)
     public const PERFIS_VER_CHAMADOS = [
         self::PERFIL_ADM, self::PERFIL_GERENTE, self::PERFIL_PCM, self::PERFIL_TECNICO, self::PERFIL_OPERADOR,
     ];

// -----------------------------------------------------------------------
    // Ordem de peso da cor do alerta 
    private const PESO_COR = ['vermelho' => 3, 'amarelo' => 2, 'verde' => 1];

    // Importância da máquina, definida no cadastro dela: 1 (menor) a 5 (maior)
    public const IMPORTANCIA_MIN = 1;
    public const IMPORTANCIA_MAX = 5;

    //------------------------------------------------------------------------


     // Bloco 2 do formulário: valor gravado => texto exibido
    public const SITUACOES_MAQUINA = [
        'parada'   => 'Sim — Linha totalmente parada',
        'restrita' => 'Não — Operando com restrição / anomalia',
        'reserva'  => 'Não — Equipamento reserva ou fora de turno',
    ];
 
    public const SINTOMAS = [
        'ruido'       => 'Ruído anormal / estalos',
        'aquecimento' => 'Aquecimento excessivo / cheiro de queimado',
        'vibracao'    => 'Vibração forte',
        'vazamento'   => 'Vazamento (óleo, água, ar comprimido)',
        'eletrica'    => 'Falha elétrica / não liga / desarmando',
        'travamento'  => 'Travamento mecânico / quebra visível',
    ];
 
    // sintomas que sobem a prioridade quando a máquina está com restrição
    private const SINTOMAS_GRAVES = ['aquecimento', 'eletrica', 'travamento'];
 
    //---------------------------------------------------------------

    // ------------------------------------------------------------------
    // 1. PRIORIDADE E PRAZO DE ATENDIMENTO
    // ------------------------------------------------------------------

    // Calcula até quando o chamado deve ser atendido ->Retorno: DateTimeImmutable ->Sempre devolve uma data imutável, o prazo final
    public function prazoAtendimento(
        string $prioridade,
        DateTimeInterface $abertura,
        ?int $limiteHoras = null
    ): DateTimeImmutable {
        if (!isset(self::PRIORIDADES[$prioridade])) { // para n calcular prazo com nome errado.
            throw new InvalidArgumentException("Prioridade inválida: {$prioridade}");
        }

        $horas = $limiteHoras ?? self::PRIORIDADES[$prioridade];

        return $this->data($abertura)->modify("+{$horas} hours"); 
        /**  calculo: data() converte a abertura para DateTimeImmutable. 
         * Depois modify("+24 hours"), por exemplo, devolve uma nova data 24 horas à frente, sem alterar a original. 
         * ex: Abertura 30/11 às 10:00, "Crítica" → prazo 30/11 às 14:00 / 0 ou negativo não é validado: 0 gera prazo igual à abertura (o ?? só ignora null).**/
    }

    /** Chamado está fora do prazo? (só vale se ainda não foi concluído) - devolve true ou false */
    public function atendimentoAtrasado(
        DateTimeInterface $prazo,
        DateTimeInterface $agora,
        bool $concluido = false
    ): bool {
        return !$concluido && $this->data($agora) > $this->data($prazo); // !$concluido: o chamado ainda não foi concluído.
        //Duas condições ligadas por &&:  $this->data($agora) > $this->data($prazo): o momento atual é posterior ao prazo 
        // usada em montarAlerta: para preencher o campo atrasado de cada linha do painel
    }

    //----------------------------------------------------------------------------------------------

// ------------------------------------------------------------------
    // 2. CHAMADOS (solicitação do operador) E PAINEL DE ALERTAS
    // ------------------------------------------------------------------
 
    // número exibido na tela: id 1094 + abertura em 2026 -> "CHA-2026-1094"
    public function numeroChamado(int $id, DateTimeInterface|string $abertura): string
    {
        return sprintf('%s-%s-%d', self::PREFIXO_CHAMADO, $this->data($abertura)->format('Y'), $id);
    }
 
    // só os perfis da matriz abrem chamado
    public function perfilPodeAbrirChamado(string $perfil): bool
    {
        return in_array($perfil, self::PERFIS_ABRIR_CHAMADO, true);
    }
 
    public function perfilPodeVerChamados(string $perfil): bool
    {
        return in_array($perfil, self::PERFIS_VER_CHAMADOS, true);
    }
 
    // o que a tela de chamados mostra para cada perfil (botões)
    public function permissoesChamados(string $perfil): array
    {
        return [
            'pode_ver'       => $this->perfilPodeVerChamados($perfil),
            'pode_abrir'     => $this->perfilPodeAbrirChamado($perfil),
            'pode_converter' => $this->podeConverterChamado($perfil),
        ];
    }
 
    // operador vê só os próprios chamados; os demais perfis veem todos
    public function filtrarPorPerfil(array $chamados, string $perfil, int|string $idUsuario): array
    {
        if ($perfil !== self::PERFIL_OPERADOR) {
            return $chamados;
        }
 
        return array_values(array_filter(
            $chamados,
            fn(array $c) => (string) ($c['id_operador'] ?? '') === (string) $idUsuario
        ));
    }
 
    // prioridade a partir das respostas do questionário
    public function sugerirPrioridade(string $situacao, bool $riscoSeguranca, string $sintoma): string
    {
        if ($riscoSeguranca || $situacao === 'parada') {
            return 'Crítica';
        }
        if ($situacao === 'reserva') {
            return 'Baixa';
        }
 
        return in_array($sintoma, self::SINTOMAS_GRAVES, true) ? 'Alta' : 'Média';
    }
 
    // página 1 - formulário (dentro de chamados) valida o formulário; retorna lista de erros (vazia = válido)
    public function validarChamado(array $c): array
    {
        $erros = [];
 
        if (empty($c['id_operador'])) {
            $erros[] = 'Informe o solicitante.';
        }
        if (trim((string) ($c['setor'] ?? '')) === '') {
            $erros[] = 'Informe o setor / linha de produção.';
        }
        if (empty($c['id_maquina'])) {
            $erros[] = 'Informe o equipamento.';
        }
        if (!isset(self::SITUACOES_MAQUINA[$c['situacao_maquina'] ?? ''])) {
            $erros[] = 'Informe se a máquina está parada.';
        }
        // aceita true/false, 1/0, "sim"/"não" vindos do formulário
        if (!isset($c['risco_seguranca'])
            || filter_var($c['risco_seguranca'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) === null) {
            $erros[] = 'Informe se há risco de segurança ou meio ambiente.';
        }
        if (!isset(self::SINTOMAS[$c['sintoma'] ?? ''])) {
            $erros[] = 'Selecione o sintoma observado.';
        }
        if (trim((string) ($c['descricao'] ?? '')) === '') {
            $erros[] = 'Descreva o problema.';
        }
 
        return $erros;
    }
 
    // botão "Concluir chamado e enviar para a lista": monta o chamado novo, pronto para salvar
    public function abrirChamado(array $dados, string $perfil, DateTimeInterface $agora): array
    {
        // técnico não abre chamado
        if (!$this->perfilPodeAbrirChamado($perfil)) {
            throw new InvalidArgumentException('Seu perfil não tem permissão para abrir chamado.');
        }
 
        $erros = $this->validarChamado($dados);
        if ($erros !== []) {
            throw new InvalidArgumentException(implode(' ', $erros));
        }
 
        $abertura   = $this->data($agora);
        $risco      = filter_var($dados['risco_seguranca'], FILTER_VALIDATE_BOOLEAN);
        $prioridade = $this->sugerirPrioridade($dados['situacao_maquina'], $risco, $dados['sintoma']);
 
        return [
            'id_operador'       => $dados['id_operador'],
            'setor'             => trim($dados['setor']),
            'id_maquina'        => $dados['id_maquina'],
            'situacao_maquina'  => $dados['situacao_maquina'],
            'risco_seguranca'   => $risco,
            'sintoma'           => $dados['sintoma'],
            'descricao'         => trim($dados['descricao']),
            'anexo'             => $dados['anexo'] ?? null, // caminho do arquivo (o upload é do Controller)
            'prioridade'        => $prioridade,
            'status'            => 'Aberto',
            'data_abertura'     => $abertura->format('Y-m-d H:i:s'),
            'prazo_atendimento' => $this->prazoAtendimento($prioridade, $abertura)->format('Y-m-d H:i:s'),
        ];
    }
 
    // chamado ainda precisa de atenção?
    public function chamadoAberto(array $chamado): bool
    {
        return ($chamado['status'] ?? 'Aberto') === 'Aberto';
    }
 
    // quantidade para o contador "5 CHAMADOS"
    public function contarChamadosAbertos(array $chamados): int
    {
        return count(array_filter($chamados, fn(array $c) => $this->chamadoAberto($c)));
    }
 
    // linha do painel de alertas: CHAMADO | MÁQUINA | OPERADOR | triângulo colorido | ENTRAR
    // entrada: id_chamado, id_maquina, id_operador, prioridade, status, data_abertura, prazo_atendimento (opcional)
    public function montarAlerta(array $chamado, DateTimeInterface $agora): array
    {
        $prioridade = $chamado['prioridade'];
        $prazo      = $chamado['prazo_atendimento'] ?? null;
 
        return [
            'id'         => $chamado['id_chamado'],
            'numero'     => $this->numeroChamado((int) $chamado['id_chamado'], $chamado['data_abertura']),
            'numero'     => $this->numeroChamado((int) $chamado['id_chamado']),
            'maquina'    => 'ID' . $chamado['id_maquina'],
            'operador'   => 'ID' . $chamado['id_operador'],
            'prioridade' => $prioridade,
            'status'     => $chamado['status'] ?? 'Aberto',
            'cor'        => self::COR_PRIORIDADE[$prioridade] ?? 'verde',
            'atrasado'   => $prazo !== null
                && $this->atendimentoAtrasado($this->data($prazo), $agora, !$this->chamadoAberto($chamado)),
        ];
    }
 
    // ordem do painel de alertas (só chamados Abertos):
    //  1. cor da prioridade (vermelho > amarelo > verde)
    //  2. dentro da mesma cor, máquina de maior importância primeiro ('importancia_maquina', do cadastro da máquina)
    //  3. se empate: prioridade mais alta (Crítica antes de Alta)
    //  4. por fim: o chamado mais antigo primeiro
    public function ordenarAlertas(array $chamados): array
    {
        $abertos = array_values(array_filter($chamados, fn(array $c) => $this->chamadoAberto($c)));
 
        usort($abertos, function (array $a, array $b): int {
            $ka = $this->chaveAlerta($a);
            $kb = $this->chaveAlerta($b);
 
            // três primeiros critérios em ordem decrescente; data em ordem crescente
            return [$kb[0], $kb[1], $kb[2], (string) ($a['data_abertura'] ?? '')]
                <=> [$ka[0], $ka[1], $ka[2], (string) ($b['data_abertura'] ?? '')];
        });
 
        return $abertos;
    }
 
    /** @return int[] [pesoCor, importanciaMaquina, pesoPrioridade] */
    private function chaveAlerta(array $c): array
    {
        $prioridade  = $c['prioridade'] ?? '';
        $cor         = self::COR_PRIORIDADE[$prioridade] ?? 'verde';
        $importancia = $c['importancia_maquina'] ?? 0;
 
        return [
            self::PESO_COR[$cor],
            $this->importanciaValida($importancia) ? (int) $importancia : 0, // sem importância válida: fica abaixo das demais
            self::PESO_PRIORIDADE[$prioridade] ?? 0,
        ];
    }
 
    // página 2 (dentro de cahmados) "chamados concluídos": tudo que não está mais Aberto, do mais recente para o mais antigo
    public function listarChamadosConcluidos(array $chamados, DateTimeInterface $agora): array
    {
        $fechados = array_values(array_filter($chamados, fn(array $c) => !$this->chamadoAberto($c)));
 
        usort($fechados, fn(array $a, array $b) => strcmp(
            (string) ($b['data_conversao'] ?? $b['data_abertura'] ?? ''),
            (string) ($a['data_conversao'] ?? $a['data_abertura'] ?? '')
        ));
 
        return array_map(fn(array $c) => $this->montarAlerta($c, $agora), $fechados);
    }


    // ------------------------------------------------------------------
    // 2.1 PCM: CHAMADO -> ORDEM DE SERVIÇO -> TÉCNICO
    // ------------------------------------------------------------------

    /** Importância válida = inteiro de 1 a 5. Use também na validação do cadastro da máquina. */
    public function importanciaValida(mixed $valor): bool
    {
        return filter_var($valor, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => self::IMPORTANCIA_MIN, 'max_range' => self::IMPORTANCIA_MAX],
        ]) !== false;
    }

    public function podeConverterChamado(string $perfil): bool
    {
        return $perfil === self::PERFIL_PCM;
    }

    /**
     * Técnicos livres para a PCM escolher. Quem decide é a PCM; aqui só se filtra.
     * Cada técnico: id_usuario, nome, ativo (bool), ordens_em_andamento (int)
     */
    public function tecnicosDisponiveis(array $tecnicos, int $maxSimultaneas = 1): array
    {
        return array_values(array_filter(
            $tecnicos,
            fn(array $t) => !empty($t['ativo']) && (int) ($t['ordens_em_andamento'] ?? 0) < $maxSimultaneas
        ));
    }

    /**
     * A PCM transforma o chamado em ordem de serviço.
     * O prazo continua contando a partir da abertura do chamado pelo operador.
     *
     * Retorno:
     *  - 'ordem'   => dados para criar a OrdemServico
     *  - 'chamado' => chamado atualizado (status Convertido, quem converteu e quando)
     */
    public function converterEmOrdemServico(
        array $chamado,
        int|string $idPcm,
        string $perfil,
        DateTimeInterface $agora,
        int|string|null $idTecnico = null
    ): array {
        if (!$this->podeConverterChamado($perfil)) {
            throw new InvalidArgumentException('Somente a PCM pode transformar chamado em ordem de serviço.');
        }
        if (!$this->chamadoAberto($chamado)) {
            throw new InvalidArgumentException('Este chamado já foi tratado.');
        }

        $agora = $this->data($agora);
        $prazo = $chamado['prazo_atendimento']
            ?? $this->prazoAtendimento($chamado['prioridade'], $this->data($chamado['data_abertura']))->format('Y-m-d H:i:s');

        $chamado['status']         = 'Convertido';
        $chamado['id_pcm']         = $idPcm;
        $chamado['data_conversao'] = $agora->format('Y-m-d H:i:s');

        return [
            'ordem' => [
                'id_chamado'      => $chamado['id_chamado'],
                'id_maquina'      => $chamado['id_maquina'],
                'id_solicitante'  => $chamado['id_operador'],
                'id_tecnico'      => $idTecnico,
                'tipo_manutencao' => 'Corretiva',
                'descricao_falha' => $chamado['descricao'],
                'prioridade'      => $chamado['prioridade'],
                'status'          => 'Aberta',
                'data_abertura'   => $agora->format('Y-m-d H:i:s'),
                'data_prevista'   => $prazo,
            ],
            'chamado' => $chamado,
        ];
    }

    /** Painel completo de alertas: contador + linhas ordenadas. */
    public function painelAlertas(array $chamados, DateTimeInterface $agora, int $limite = 5): array
    {
        $ordenados = $this->ordenarAlertas($chamados);

        return [
            'total'   => count($ordenados),
            'alertas' => array_map(
                fn(array $c) => $this->montarAlerta($c, $agora),
                array_slice($ordenados, 0, $limite)
            ),
        ];
    }

    // ------------------------------------------------------------------
    // 7. CALENDÁRIO DE MANUTENÇÃO (painéis "HOJE" e mês)
    // ------------------------------------------------------------------

    /**
     * Itens do painel HOJE, em ordem de horário.
     * Cada agendamento: titulo, id_maquina, data_prevista ('Y-m-d H:i')
     */
    public function agendaDoDia(array $agendamentos, DateTimeInterface $hoje): array
    {
        $dia = $this->dia($hoje)->format('Y-m-d');

        $itens = array_filter(
            $agendamentos,
            fn(array $a) => $this->data($a['data_prevista'])->format('Y-m-d') === $dia
        );

        usort($itens, fn(array $a, array $b) => strcmp($a['data_prevista'], $b['data_prevista']));

        return array_map(fn(array $a) => [
            'titulo'  => $a['titulo'],
            'maquina' => 'ID' . $a['id_maquina'],
            'hora'    => $this->data($a['data_prevista'])->format('H:i'),
        ], array_values($itens));
    }

    /** Dias do mês que têm manutenção (para destacar no calendário). */
    public function diasComManutencao(array $agendamentos, int $ano, int $mes): array
    {
        $dias = [];

        foreach ($agendamentos as $a) {
            $d = $this->data($a['data_prevista']);
            if ((int) $d->format('Y') === $ano && (int) $d->format('n') === $mes) {
                $dias[(int) $d->format('j')] = true;
            }
        }

        $dias = array_keys($dias);
        sort($dias);

        return $dias;
    }

    // ------------------------------------------------------------------
    // Auxiliares
    // ------------------------------------------------------------------

    private function data(DateTimeInterface|string $valor): DateTimeImmutable
    {
        return $valor instanceof DateTimeInterface
            ? DateTimeImmutable::createFromInterface($valor)
            : new DateTimeImmutable($valor);
    }

    /** Mesma data, zerada para 00:00 (comparar por dia). */
    private function dia(DateTimeInterface|string $valor): DateTimeImmutable
    {
        return $this->data($valor)->setTime(0, 0);
    }
}