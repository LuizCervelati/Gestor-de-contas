<?php
// /gestor-de-contas/api/contas/fechar.php
session_start();
header('Content-Type: application/json; charset=utf-8');

// 1) Verifica sessão
if (!isset($_SESSION['usuario'])) {
    http_response_code(401);
    echo json_encode([
        'ok'   => false,
        'erro' => 'Sessão expirada. Faça login novamente.'
    ]);
    exit;
}

$usuarioUser = $_SESSION['usuario'] ?? 'desconhecido';

// 2) Lê JSON do fetch (ou fallback para POST)
$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = $_POST ?? [];
}

/**
 * IMPORTANTE:
 * Aqui, "ids" NA VERDADE são os cd_atendimento,
 * que vêm do faturamento.php via checkbox value="${d.cd_atendimento}"
 */
$ids        = $data['ids'] ?? [];
$csrf_token = $data['csrf_token'] ?? ($_POST['csrf_token'] ?? null);

if (!is_array($ids)) {
    $ids = [$ids];
}

// Mantém apenas valores não vazios (podem ser strings numéricas)
$ids = array_filter(array_map('strval', $ids), fn($v) => $v !== '');

if (!$ids) {
    http_response_code(422);
    echo json_encode([
        'ok'   => false,
        'erro' => 'Nenhuma conta selecionada.'
    ]);
    exit;
}

// 3) Valida CSRF
if (
    empty($_SESSION['csrf_token']) ||
    !$csrf_token ||
    !hash_equals($_SESSION['csrf_token'], (string)$csrf_token)
) {
    http_response_code(403);
    echo json_encode([
        'ok'   => false,
        'erro' => 'Token CSRF inválido.'
    ]);
    exit;
}

// 4) Conexão + funções
require_once __DIR__ . '/../../conexao.php'; // cria $conn (mysqli)
require_once __DIR__ . '/../../funcoes.php';

if (!$conn || $conn->connect_error) {
    http_response_code(500);
    echo json_encode([
        'ok'   => false,
        'erro' => 'Falha ao conectar ao banco.'
    ]);
    exit;
}
$conn->set_charset('utf8mb4');

// 5) Descobre ID do usuário logado
$usuario_id = 0;
if ($stmtUser = $conn->prepare("SELECT id FROM usuarios WHERE `user` = ? LIMIT 1")) {
    $stmtUser->bind_param("s", $usuarioUser);
    $stmtUser->execute();
    $resUser = $stmtUser->get_result();
    if ($resUser && $resUser->num_rows > 0) {
        $rowUser    = $resUser->fetch_assoc();
        $usuario_id = (int)($rowUser['id'] ?? 0);
    }
    $stmtUser->close();
}

// 6) Prepara SELECT na tabela faturamento
// AGORA BUSCANDO POR cd_atendimento (NÃO MAIS POR id)
$sel = $conn->prepare("
    SELECT 
        id,
        cd_paciente,
        nm_paciente,
        cd_atendimento,
        ds_leito,
        data_hora_alta,
        status,
        cd_convenio,
        ds_unid_int,
        cd_unid_int,
        cd_setor,
        nm_prestador,
        dt_internacao
    FROM faturamento
    WHERE cd_atendimento = ?
    LIMIT 1
");
if (!$sel) {
    http_response_code(500);
    echo json_encode([
        'ok'   => false,
        'erro' => 'Falha ao preparar SELECT em faturamento.'
    ]);
    exit;
}

// 7) Prepara INSERT na tabela fechadas (mesma estrutura que você já usava)
$ins = $conn->prepare("
    INSERT INTO fechadas (
        cd_paciente,
        nm_paciente,
        cd_atendimento,
        ds_leito,
        data_hora_alta,
        status,
        cd_convenio,
        ds_unid_int,
        cd_unid_int,
        cd_setor,
        nm_prestador,
        dt_internacao,
        fechado_por,
        obs
    ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)
");
if (!$ins) {
    http_response_code(500);
    echo json_encode([
        'ok'   => false,
        'erro' => 'Falha ao preparar INSERT em fechadas.'
    ]);
    $sel->close();
    exit;
}

// 8) Prepara DELETE na tabela faturamento (também por cd_atendimento)
$del = $conn->prepare("DELETE FROM faturamento WHERE cd_atendimento = ?");
if (!$del) {
    http_response_code(500);
    echo json_encode([
        'ok'   => false,
        'erro' => 'Falha ao preparar DELETE em faturamento.'
    ]);
    $sel->close();
    $ins->close();
    exit;
}

$fechadas = 0;
$falhas   = [];

$conn->begin_transaction();

try {

    foreach ($ids as $cdAtendimento) {
        $cdAtendimento = (string)$cdAtendimento;

        if ($cdAtendimento === '') {
            $falhas[] = ['id' => $cdAtendimento, 'erro' => 'cd_atendimento inválido'];
            continue;
        }

        // 8.1) Busca conta no faturamento pelo cd_atendimento
        $sel->bind_param("s", $cdAtendimento);
        if (!$sel->execute()) {
            $falhas[] = ['id' => $cdAtendimento, 'erro' => 'Falha ao buscar conta em faturamento'];
            continue;
        }
        $res = $sel->get_result();
        if (!$res || !$res->num_rows) {
            $falhas[] = ['id' => $cdAtendimento, 'erro' => 'Conta não encontrada em faturamento'];
            continue;
        }

        $row = $res->fetch_assoc();
        $res->free();

        $cd_paciente    = (string)($row['cd_paciente']    ?? '');
        $nm_paciente    = (string)($row['nm_paciente']    ?? '');
        $cd_atendimento = (string)($row['cd_atendimento'] ?? '');
        $ds_leito       = (string)($row['ds_leito']       ?? '');
        $data_hora_alta = (string)($row['data_hora_alta'] ?? '');
        $status         = (string)($row['status']         ?? '');
        $cd_convenio    = (string)($row['cd_convenio']    ?? '');
        $ds_unid_int    = (string)($row['ds_unid_int']    ?? '');
        $cd_unid_int    = (string)($row['cd_unid_int']    ?? '');
        $cd_setor       = (string)($row['cd_setor']       ?? '');
        $nm_prestador   = (string)($row['nm_prestador']   ?? '');
        $dt_internacao  = (string)($row['dt_internacao']  ?? '');
        $fechado_por    = (int)$usuario_id;
        $obs            = null; // reserva pra futuro motivo de fechamento

        if ($cd_atendimento === '') {
            $falhas[] = ['id' => $cdAtendimento, 'erro' => 'cd_atendimento vazio na conta'];
            continue;
        }

        // 8.2) Insere em fechadas
        $types = "ssssssssssssis"; // 12 strings, 1 int, 1 string
        $ins->bind_param(
            $types,
            $cd_paciente,
            $nm_paciente,
            $cd_atendimento,
            $ds_leito,
            $data_hora_alta,
            $status,
            $cd_convenio,
            $ds_unid_int,
            $cd_unid_int,
            $cd_setor,
            $nm_prestador,
            $dt_internacao,
            $fechado_por,
            $obs
        );

        if (!$ins->execute()) {
            $falhas[] = ['id' => $cdAtendimento, 'erro' => 'Falha ao inserir em fechadas'];
            continue;
        }

        // 8.3) Remove da tabela faturamento
        $del->bind_param("s", $cd_atendimento);
        if (!$del->execute()) {
            $falhas[] = ['id' => $cdAtendimento, 'erro' => 'Falha ao remover da tabela faturamento'];
            continue;
        }

        // 8.4) Registra log
        $meta = [
            'origem_tabela'  => 'faturamento',
            'destino_tabela' => 'fechadas',
            'cd_atendimento' => $cd_atendimento,
            'setor_origem'   => $ds_unid_int,
            'cd_setor'       => $cd_setor,
        ];

        try {
            registrar_log(
                $conn,
                (int)$usuario_id,
                (int)$cd_atendimento,
                'faturamento',
                'fechadas',
                'Conta fechada no faturamento',
                $meta,
                'movimentacao'
            );
        } catch (Throwable $eLog) {
            // não quebra o fechamento se o log falhar
            $falhas[] = ['id' => $cdAtendimento, 'erro' => 'Conta fechada, mas falha ao registrar log'];
        }

        $fechadas++;
    }

    $conn->commit();

    echo json_encode([
        'ok'       => true,
        'fechadas' => $fechadas,
        'falhas'   => $falhas
    ]);

} catch (Throwable $e) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode([
        'ok'   => false,
        'erro' => 'Falha ao fechar contas: '.$e->getMessage()
    ]);
} finally {
    if (isset($sel)) { $sel->close(); }
    if (isset($ins)) { $ins->close(); }
    if (isset($del)) { $del->close(); }
    $conn->close();
}
