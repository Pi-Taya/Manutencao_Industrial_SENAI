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







    // Transições permitidas para o status do agendamento
    private const TRANSICOES = [
        'Agendado'  => ['Realizado', 'Atrasado', 'Cancelado'],
        'Atrasado'  => ['Realizado', 'Cancelado'],
        'Realizado' => [], //não tem destino []: é um estado final
        'Cancelado' => [], //não tem destino []: é um estado final
    ];

    //para mudar uma regra (por exemplo, permitir reabrir um Cancelado), basta editar esta tabela, sem mexer em nenhuma função ********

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

    // ------------------------------------------------------------------
    // 2. CRONOGRAMA PREVENTIVO
    // ------------------------------------------------------------------

    // Valida os dados de um cronograma. Retorna lista de erros (vazia = válido).
    
    public function validarCronograma(array $c): array // valida os dados de um cronograma preventivo e devolve uma lista de mensagens de erro : Lista vazia significa que está tudo válido
    {
        $erros = [];

        if (empty($c['id_maquina'])) { //exige uma máquina selecionada.
            $erros[] = 'Selecione a máquina.';
        }
        if (!isset($c['frequencia_dias']) || (int) $c['frequencia_dias'] < 1) {//Erro se o campo não existir ou se, convertido para inteiro, for menor que 1
            //Como (int) "abc" vira 0, textos inválidos também caem aqui
            $erros[] = 'A frequência deve ser de pelo menos 1 dia.';
        }
        if (trim((string) ($c['descricao_atividade'] ?? '')) === '') {
            //uma descrição só com espaços também é rejeitada
            $erros[] = 'Descreva a atividade preventiva.';
        }
        if (empty($c['data_inicio'])) {
            $erros[] = 'Informe a data de início.';
            //Se data_inicio estiver vazia: erro "Informe a data de início".
        } elseif (!empty($c['data_fim']) && $this->data($c['data_fim']) < $this->data($c['data_inicio'])) {
            //se data_fim foi preenchida e é anterior a data_inicio: erro de ordem das datas.
            $erros[] = 'A data de fim não pode ser anterior à data de início.';
        }

        return $erros;
        //ps: normalmente ids começam em 1, por isso id-maquina = 0 é rejeitado
    }

    /** Próxima data depois de $base. Retorna null se passar de data_fim. */
    public function proximaData(
        DateTimeInterface $base,
        int $frequenciaDias,
        ?DateTimeInterface $dataFim = null
    ): ?DateTimeImmutable {
        if ($frequenciaDias < 1) {
            throw new InvalidArgumentException('Frequência deve ser >= 1 dia.');
        }

        $proxima = $this->dia($base)->modify("+{$frequenciaDias} days");
//** dia() converte para DateTimeImmutable com hora zerada (00:00) e modify soma os dias, devolvendo uma nova data. A hora é descartada porque o cronograma trabalha por dia */
        if ($dataFim !== null && $proxima > $this->dia($dataFim)) {
            return null;
            //** Se existe dataFim e a próxima data é posterior a ela, retorna null. Como o > é estrito, uma próxima data igual ao fim ainda é válida. */
        }
//** usada em ocorrencias (para montar a lista de datas do plano) e em gerarOrdemServico (para avançar proxima_data depois de gerar a OS). Nas duas, o null é o sinal para parar. */
        return $proxima;
    }

    /**
     * Lista todas as datas previstas do cronograma entre data_inicio e data limite = $ate.
     * Útil para montar a agenda (Agenda_preventiva) e o calendário.
     *
     * @return DateTimeImmutable[]
     */
    public function ocorrencias(array $cronograma, DateTimeInterface $ate, int $limite = 200): array // limite de 200 datas geradas
    /** array $cronograma: precisa de frequencia_dias, data_inicio e, opcionalmente, data_fim. */
    
    {
        $frequencia = (int) $cronograma['frequencia_dias']; //vira inteiro
        $fim        = !empty($cronograma['data_fim']) ? $this->data($cronograma['data_fim']) : null; //é a data final do plano, ou null se não houver (operador ternário)
        $ate        = $this->dia($ate); //são zerados para 00:00, comparando só por dia
        $atual      = $this->dia($cronograma['data_inicio']); //são zerados para 00:00, comparando só por dia
        $datas      = [];

        while ($atual <= $ate && count($datas) < $limite) { // a cada volta, continua só se a data atual n passou do limite
            $datas[] = $atual; // guarda a data na lista
            $atual = $this->proximaData($atual, $frequencia, $fim); // calcula a próxima
            if ($atual === null) { // se vier null o break encerra
                break;
            }
        }

        return $datas;
    }

        // ------------------------------------------------------------------
    // 3. STATUS DO AGENDAMENTO PREVENTIVO
    // ------------------------------------------------------------------

    // Status que um agendamento deveria ter hoje
    public function statusAgendamento(
        DateTimeInterface $dataPrevista, // quando a manutenção estava prevista
        DateTimeInterface $hoje,         // data de referência
        bool $realizada = false,         // já foi feita?
        bool $cancelada = false          // foi cancelada?
    ): string {
        // não consulta TRANSICOES: quem aplica essas regras é transitar

        if ($cancelada) {
            return 'Cancelado';
        }
        if ($realizada) {
            return 'Realizado';
        }

        // compara só os dias (dia() zera a hora): antes de hoje = Atrasado
        return $this->dia($dataPrevista) < $this->dia($hoje) ? 'Atrasado' : 'Agendado';
    }

    // limita a alteração de status aos perfis permitidos
    public function perfilPodeAlterarAgendamento(string $perfil): bool
    {
        return in_array($perfil, self::PERFIS_ALTERAR_AGENDAMENTO, true);
    }

    // A mudança de status é permitida para esse perfil? constante perfilPodeAlterarAgendamento regula isso
    public function podeTransitar(string $de, string $para, string $perfil): bool
    {
        // primeiro o perfil, depois a regra de transição
        return $this->perfilPodeAlterarAgendamento($perfil)
            && in_array($para, self::TRANSICOES[$de] ?? [], true);
    }

    // Valida perfil e transição; devolve o novo status ou lança exceção
    public function transitar(string $de, string $para, string $perfil): string
    {
        // checagem separada para a mensagem dizer o motivo real
        if (!$this->perfilPodeAlterarAgendamento($perfil)) {
            throw new InvalidArgumentException('Seu perfil não tem permissão para alterar o status do agendamento.');
        }
        if (!$this->podeTransitar($de, $para, $perfil)) {
            throw new InvalidArgumentException("Não é possível mudar de '{$de}' para '{$para}'.");
        }

        return $para;
    }
    // ------------------------------------------------------------------
    // 4. GERAÇÃO AUTOMÁTICA DE ORDEM DE SERVIÇO
    // ------------------------------------------------------------------

    //função que separa, de uma lista de cronogramas, apenas os que já venceram
    // cronogramas = lista de cronogramas, cada um com proxima_data
    public function cronogramasVencidos(array $cronogramas, DateTimeInterface $hoje): array
    {
        $hoje = $this->dia($hoje);
        //Zerar a hora de hoje: Converte para DateTimeImmutable às 00:00, para comparar só por dia


        //filtrar : mantém apenas os itens para os quais a função devolve true
        //é uma arrow function (fn), que enxerga $hoje e $this automaticamente, sem precisar de use
        return array_values(array_filter(
            $cronogramas,
            fn(array $c) => !empty($c['proxima_data']) && $this->dia($c['proxima_data']) <= $hoje
        ));

        //condições: !empty(...): ignora cronogramas sem proxima_data (por exemplo, planos encerrados, onde ela vira null)
        // <= $hoje: vencido se a data é hoje ou anterior. O <= inclui o dia de hoje
        //O array_filter preserva as chaves originais (pode sobrar [0, 3, 5]). O array_values renumera para [0, 1, 2], deixando a lista limpa
    }

    // Gera os dados da Ordem de Serviço preventiva e já calcula a próxima data do cronograma- Retorna null se o cronograma ainda não venceu.
    
    public function gerarOrdemServico(
        array $cronograma,
        DateTimeInterface $hoje,
        string $prioridade = 'Média'
    ): ?array {
        $hoje = $this->dia($hoje);
        $prevista = $this->dia($cronograma['proxima_data']);

        if ($prevista > $hoje) {
            return null;
        }
        //prevista= a a data em que a manutenção deveria acontecer. Será usada depois no registro da agend
//Se a data prevista é futura, não há OS a gerar e a função retorna null. Se for hoje ou anterior, segue adiante
        $fim = !empty($cronograma['data_fim']) ? $this->data($cronograma['data_fim']) : null;
//Operador ternário: se existe data_fim, converte para data; senão, null (plano sem fim). Esse valor vai para proximaData mais adiante


        // Avança mantendo o ritmo do plano até cair numa data futura
        // (evita gerar várias OS de uma vez se o sistema ficou parado).
        $proxima = $prevista;
        while ($proxima !== null && $proxima <= $hoje) {
            $proxima = $this->proximaData($proxima, (int) $cronograma['frequencia_dias'], $fim);
        }

        $cronograma['proxima_data'] = $proxima?->format('Y-m-d');

        return [
            'ordem' => [
                'id_maquina'      => $cronograma['id_maquina'],
                'tipo_manutencao' => 'Preventiva',
                'descricao_falha' => $cronograma['descricao_atividade'],
                'prioridade'      => $prioridade,
                'data_abertura'   => $hoje->format('Y-m-d H:i:s'),
                'data_prevista'   => $this->prazoAtendimento($prioridade, $hoje)->format('Y-m-d H:i:s'),
            ],
            'cronograma' => $cronograma,
            'agenda' => [
                'id_cronograma' => $cronograma['id_cronograma'] ?? null,
                'status'        => 'Agendado',
                'data_prevista' => $prevista->format('Y-m-d'),
            ],
        ];
        //Exemplo (hoje = 30/11, prevista = 10/11, frequência 7):
       //10/11 → 17/11 → 24/11 → 01/12 (futura, para)
    }

    // ------------------------------------------------------------------
    // 5. CHECKLIST (Lista_manutencao)
    // ------------------------------------------------------------------

    /**
     * Progresso do checklist de uma manutenção.
     * Cada item: ['descricao_atividade' => '...', 'status_manutencao' => true|false]
     */
    public function progressoChecklist(array $itens): array
    {
        $total      = count($itens);
        $concluidos = count(array_filter($itens, fn(array $i) => !empty($i['status_manutencao'])));

        return [
            'total'      => $total, //Quantidade de itens do checklist
            'concluidos' => $concluidos,
            'percentual' => $total > 0 ? (int) round($concluidos / $total * 100) : 0, //Divide concluídos pelo total, multiplica por 100 e arredonda para inteiro
            'completo'   => $total > 0 && $concluidos === $total, // Só é true se há pelo menos um item e todos foram feitos
        ];
    }

    //ex: 4 itens, 3 feitos → total 4, concluidos 3, percentual 75, completo false

    // ------------------------------------------------------------------
    // 6. CHAMADOS (solicitação do operador) E PAINEL DE ALERTAS
    // ------------------------------------------------------------------

    /** Número exibido na tela: 457 -> "M457". */
    public function numeroChamado(int $id): string
    {
        return self::PREFIXO_CHAMADO . $id;
    }

    /** Valida a abertura de um chamado. Retorna lista de erros (vazia = válido). */
    public function validarChamado(array $c): array
    {
        $erros = [];

        if (empty($c['id_maquina'])) {
            $erros[] = 'Informe a máquina que precisa de reparo.';
        }
        if (empty($c['id_operador'])) {
            $erros[] = 'Informe o operador que abriu o chamado.';
        }
        if (!isset(self::PRIORIDADES[$c['prioridade'] ?? ''])) {
            $erros[] = 'Prioridade inválida.';
        }
        if (trim((string) ($c['descricao'] ?? '')) === '') {
            $erros[] = 'Descreva o problema.';
        }

        return $erros;
    }

    /**
     * Monta o chamado novo, pronto para salvar. O número (M457) vem do id gerado pelo banco.
     * Entrada: id_maquina, id_operador, prioridade, descricao.
     */
    public function abrirChamado(array $dados, DateTimeInterface $agora): array
    {
        $erros = $this->validarChamado($dados);
        if ($erros !== []) {
            throw new InvalidArgumentException(implode(' ', $erros));
        }

        $abertura = $this->data($agora);

        return [
            'id_maquina'        => $dados['id_maquina'],
            'id_operador'       => $dados['id_operador'],
            'prioridade'        => $dados['prioridade'],
            'descricao'         => trim($dados['descricao']),
            'status'            => 'Aberto',
            'data_abertura'     => $abertura->format('Y-m-d H:i:s'),
            'prazo_atendimento' => $this->prazoAtendimento($dados['prioridade'], $abertura)->format('Y-m-d H:i:s'),
        ];
    }

    /** Chamado ainda precisa de atenção? */
    public function chamadoAberto(array $chamado): bool
    {
        return ($chamado['status'] ?? 'Aberto') === 'Aberto';
    }

    /** Quantidade para o contador "5 CHAMADOS". */
    public function contarChamadosAbertos(array $chamados): int
    {
        return count(array_filter($chamados, fn(array $c) => $this->chamadoAberto($c)));
    }

    /**
     * Linha do painel de alertas:
     * CHAMADO: M457 | MÁQUINA: ID332 | OPERADOR: ID20582 | triângulo colorido | ENTRAR
     * Entrada: id_chamado, id_maquina, id_operador, prioridade, status, prazo_atendimento (opcional)
     */
    public function montarAlerta(array $chamado, DateTimeInterface $agora): array
    {
        $prioridade = $chamado['prioridade'];
        $prazo      = $chamado['prazo_atendimento'] ?? null;

        return [
            'id'         => $chamado['id_chamado'],
            'numero'     => $this->numeroChamado((int) $chamado['id_chamado']),
            'maquina'    => 'ID' . $chamado['id_maquina'],
            'operador'   => 'ID' . $chamado['id_operador'],
            'prioridade' => $prioridade,
            'cor'        => self::COR_PRIORIDADE[$prioridade] ?? 'verde',
            'atrasado'   => $prazo !== null
                && $this->atendimentoAtrasado($this->data($prazo), $agora, !$this->chamadoAberto($chamado)),
        ];
    }

    /**
     * Ordem do painel de alertas (só chamados Abertos):
     *  1. cor da prioridade (vermelho > amarelo > verde)
     *  2. dentro da mesma cor, máquina de maior importância primeiro
     *     (campo 'importancia_maquina' do chamado, vindo do cadastro da máquina)
     *  3. em empate, prioridade mais alta (Crítica antes de Alta)
     *  4. por fim, o chamado mais antigo primeiro
     */
    public function ordenarAlertas(array $chamados): array
    {
        $abertos = array_values(array_filter($chamados, fn(array $c) => $this->chamadoAberto($c)));

        usort($abertos, function (array $a, array $b): int {
            $ka = $this->chaveAlerta($a);
            $kb = $this->chaveAlerta($b);

            // Três primeiros critérios em ordem decrescente; data em ordem crescente.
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

    // ------------------------------------------------------------------
    // 6.1 PCM: CHAMADO -> ORDEM DE SERVIÇO -> TÉCNICO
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