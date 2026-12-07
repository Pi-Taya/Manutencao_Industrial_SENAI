<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/chamados.php';

use App\Services\ChamadoService;

$service = new ChamadoService();

if (!isset($_SESSION['chamados'])) {
    $_SESSION['chamados'] = [
        [
            'id_chamado'          => 1090,
            'id_maquina'          => 202,
            'id_operador'         => 18,
            'prioridade'          => 'Média',
            'status'              => 'Aberto',
            'importancia_maquina' => 3,
            'data_abertura'       => '2026-12-06 08:00:00',
            'prazo_atendimento'   => '2026-12-07 08:00:00',
        ],
    ];
}

// Define o perfil atual (se nenhum foi escolhido ainda, assume Operador por padrão)
$perfisDisponiveis = [
    ChamadoService::PERFIL_OPERADOR,
    ChamadoService::PERFIL_PCM,
    ChamadoService::PERFIL_TECNICO,
    ChamadoService::PERFIL_GERENTE,
    ChamadoService::PERFIL_ADM,
];

if (isset($_GET['perfil']) && in_array($_GET['perfil'], $perfisDisponiveis, true)) {
    $_SESSION['perfil_logado'] = $_GET['perfil'];
}

$perfilLogado = $_SESSION['perfil_logado'] ?? ChamadoService::PERFIL_OPERADOR;
$idUsuario    = 42;
$permissoes   = $service->permissoesChamados($perfilLogado);
$agora        = new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo'));

$erro             = null;
$sucesso          = null;
$exibirFormulario = isset($_GET['abrir']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['limpar_teste'])) {
        unset($_SESSION['chamados']);
        header('Location: abrir_chamado.php');
        exit;
    }

    if (isset($_POST['acao']) && $_POST['acao'] === 'salvar_chamado') {
        $exibirFormulario = true;

        try {
            $caminhoAnexo = null;
            if (isset($_FILES['anexo']) && $_FILES['anexo']['error'] === UPLOAD_ERR_OK) {
                $pastaUploads = __DIR__ . '/uploads';
                if (!is_dir($pastaUploads)) {
                    mkdir($pastaUploads, 0777, true);
                }
                $nomeArquivo = uniqid('anexo_') . '_' . basename($_FILES['anexo']['name']);
                $destino     = $pastaUploads . '/' . $nomeArquivo;
                if (move_uploaded_file($_FILES['anexo']['tmp_name'], $destino)) {
                    $caminhoAnexo = 'uploads/' . $nomeArquivo;
                }
            }

            $dados = [
                'id_operador'      => $_POST['id_operador'] ?? '',
                'setor'            => $_POST['setor'] ?? '',
                'id_maquina'       => $_POST['id_maquina'] ?? '',
                'situacao_maquina' => $_POST['situacao_maquina'] ?? '',
                'risco_seguranca'  => $_POST['risco_seguranca'] ?? null,
                'sintoma'          => $_POST['sintoma'] ?? '',
                'descricao'        => $_POST['descricao'] ?? '',
                'anexo'            => $caminhoAnexo,
            ];

            $chamadoNovo = $service->abrirChamado($dados, $perfilLogado, $agora);

            $proximoId = count($_SESSION['chamados']) + 1091;
            $chamadoNovo['id_chamado']          = $proximoId;
            $chamadoNovo['importancia_maquina'] = (int) ($_POST['importancia_maquina'] ?? 3);

            $_SESSION['chamados'][] = $chamadoNovo;

            $numeroFormatado  = $service->numeroChamado($proximoId, $chamadoNovo['data_abertura']);
            $sucesso          = "Chamado {$numeroFormatado} aberto com sucesso! Prioridade: {$chamadoNovo['prioridade']}.";
            $exibirFormulario = false;
        } catch (InvalidArgumentException $e) {
            $erro = $e->getMessage();
        }
    }
}

$chamadosVisiveis = $service->filtrarPorPerfil($_SESSION['chamados'], $perfilLogado, $idUsuario);
$painel           = $service->painelAlertas($chamadosVisiveis, $agora);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Chamados</title>
</head>
<body>

    <p>
        <strong>Simular Perfil (ID <?= $idUsuario ?>):</strong>
        <?php foreach ($perfisDisponiveis as $p) { ?>
            <a href="?perfil=<?= urlencode($p) ?>">
                <?= $perfilLogado === $p ? '[' . htmlspecialchars($p) . ']' : htmlspecialchars($p) ?>
            </a> |
        <?php } ?>
    </p>

    <hr>

    <?php if ($erro) { ?>
        <p><strong>Erro:</strong> <?= htmlspecialchars($erro) ?></p>
    <?php } ?>

    <?php if ($sucesso) { ?>
        <p><strong>Sucesso:</strong> <?= htmlspecialchars($sucesso) ?></p>
    <?php } ?>

    <?php if ($exibirFormulario && $permissoes['pode_abrir']) { ?>
        <h1>Novo Chamado</h1>
        <p><a href="abrir_chamado.php">Cancelar</a></p>

        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="acao" value="salvar_chamado">

            <p>
                <label for="id_operador">ID do Solicitante (Operador):</label><br>
                <input type="number" id="id_operador" name="id_operador" value="<?= htmlspecialchars($_POST['id_operador'] ?? (string) $idUsuario) ?>" required>
            </p>

            <p>
                <label for="setor">Setor / Linha de Produção:</label><br>
                <input type="text" id="setor" name="setor" value="<?= htmlspecialchars($_POST['setor'] ?? '') ?>" required>
            </p>

            <p>
                <label for="id_maquina">Equipamento (ID da Máquina):</label><br>
                <select id="id_maquina" name="id_maquina" required>
                    <option value="">Selecione a máquina...</option>
                    <option value="105" <?= ($_POST['id_maquina'] ?? '') === '105' ? 'selected' : '' ?>>ID 105 — Prensa Hidráulica 01</option>
                    <option value="202" <?= ($_POST['id_maquina'] ?? '') === '202' ? 'selected' : '' ?>>ID 202 — Torno CNC Romi</option>
                    <option value="310" <?= ($_POST['id_maquina'] ?? '') === '310' ? 'selected' : '' ?>>ID 310 — Esteira Transportadora B</option>
                </select>
            </p>

            <p>
                <label for="importancia_maquina">Importância da Máquina (1 a 5):</label><br>
                <select id="importancia_maquina" name="importancia_maquina">
                    <option value="5">5 — Crítica</option>
                    <option value="4">4 — Alta</option>
                    <option value="3" selected>3 — Média</option>
                    <option value="2">2 — Baixa</option>
                    <option value="1">1 — Mínima</option>
                </select>
            </p>

            <p>
                <strong>A máquina está parada?</strong><br>
                <?php foreach (ChamadoService::SITUACOES_MAQUINA as $valor => $texto) { ?>
                    <label>
                        <input type="radio" name="situacao_maquina" value="<?= $valor ?>" <?= ($_POST['situacao_maquina'] ?? '') === $valor ? 'checked' : '' ?> required>
                        <?= htmlspecialchars($texto) ?>
                    </label><br>
                <?php } ?>
            </p>

            <p>
                <strong>Há risco de segurança ou meio ambiente?</strong><br>
                <label>
                    <input type="radio" name="risco_seguranca" value="1" <?= ($_POST['risco_seguranca'] ?? '') === '1' ? 'checked' : '' ?> required> Sim
                </label>
                <label>
                    <input type="radio" name="risco_seguranca" value="0" <?= ($_POST['risco_seguranca'] ?? '') === '0' ? 'checked' : '' ?> required> Não
                </label>
            </p>

            <p>
                <label for="sintoma">Sintoma observado:</label><br>
                <select id="sintoma" name="sintoma" required>
                    <option value="">Selecione o sintoma...</option>
                    <?php foreach (ChamadoService::SINTOMAS as $valor => $texto) { ?>
                        <option value="<?= $valor ?>" <?= ($_POST['sintoma'] ?? '') === $valor ? 'selected' : '' ?>>
                            <?= htmlspecialchars($texto) ?>
                        </option>
                    <?php } ?>
                </select>
            </p>

            <p>
                <label for="descricao">Descrição detalhada do problema:</label><br>
                <textarea id="descricao" name="descricao" rows="4" cols="50" required><?= htmlspecialchars($_POST['descricao'] ?? '') ?></textarea>
            </p>

            <p>
                <label for="anexo">Foto ou anexo (opcional):</label><br>
                <input type="file" id="anexo" name="anexo" accept="image/*,.pdf">
            </p>

            <p>
                <button type="submit">Concluir chamado e enviar para a lista</button>
            </p>
        </form>

        <hr>
    <?php } ?>

    <h2>Painel de Alertas (<?= $painel['total'] ?> CHAMADOS)</h2>

    <?php if ($permissoes['pode_abrir'] && !$exibirFormulario) { ?>
        <p><a href="?abrir=1"><button type="button">+ Abrir Chamado</button></a></p>
    <?php } ?>

    <form method="POST">
        <button type="submit" name="limpar_teste" value="1">Resetar lista</button>
    </form>

    <br>

    <table border="1" cellpadding="6" cellspacing="0">
        <thead>
            <tr>
                <th>Chamado</th>
                <th>Máquina</th>
                <th>Operador</th>
                <th>Prioridade</th>
                <th>Alerta</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($painel['alertas'])) { ?>
                <tr>
                    <td colspan="5">Nenhum chamado aberto visível para este perfil.</td>
                </tr>
            <?php } else { ?>
                <?php foreach ($painel['alertas'] as $alerta) { ?>
                    <tr>
                        <td><?= htmlspecialchars($alerta['numero']) ?></td>
                        <td><?= htmlspecialchars($alerta['maquina']) ?></td>
                        <td><?= htmlspecialchars($alerta['operador']) ?></td>
                        <td>
                            <?= htmlspecialchars($alerta['prioridade']) ?>
                            <?= $alerta['atrasado'] ? '<strong>(ATRASADO)</strong>' : '' ?>
                        </td>
                        <td><?= strtoupper(htmlspecialchars($alerta['cor'])) ?></td>
                    </tr>
                <?php } ?>
            <?php } ?>
        </tbody>
    </table>

</body>
</html>