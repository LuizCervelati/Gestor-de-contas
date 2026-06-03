<?php
// /gestor-de-contas/api/contas/reabrir.php
session_start();
header('Content-Type: application/json; charset=utf-8');

// 1) Autenticação
if (!isset($_SESSION['usuario'])) {
    http_response_code(401);
    echo json_encode([
        'ok'   => false,
        'erro' => 'Sessão expirada. Faça login novamente.'
    ]);
    exit;
}

$usuarioUser = $_SESSION['usuario'] ?? '';
$nivelUser   = $_SESSION['nivel_acesso'] ?? '';

// Permissão: somente ADMIN pode reabrir
if ($nivelUser !== 'admin') {
    http_response_code(403);
    echo json_encode([
        'ok'   => false,
        'erro' => 'Apenas administradores podem reabrir contas.'
    ]);
    exit;
}

// 2) Lê JSON / POST
$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) {
    $data = $_POST ?? [];
}

$ids        = $data['ids'] ?? [];
$destino    = $data['destino'] ?? '';
$csrf_token = $data['csrf_token'] ?? ($_POST['csrf_token'] ?? null);

if (!is_array($ids)) {
    $ids = [$ids];
}
$ids = array_filter(array_map('intval', $ids), fn($v) => $v > 0);

if (!$ids) {
    http_response_code(422);
    echo json_encode([
        'ok'   => false,
        'erro' => 'Nenhuma conta selecionada para reabrir.'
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

// 4) Valida destino
$destino = strtolower(trim($destino));
$mapDestinos = [
    'contas'     => ['tabela' => 'contas',     'status' => 'ABERTA'],
    'auditoria'  => ['tabela' => 'auditoria',  'status' => 'AUDITORIA'],
    'faturamento'=> ['tabela' => 'faturamento','status' => 'FATURAMENTO'],
    'same'       => ['tabela' => 'same',       'status' => 'SAME'],
];

if (!isset($mapDestinos[$destino])) {
    http_response_code(422);
    echo json_encode([
        'ok'   => false,
        'erro' => 'Destino inválido para reabrir conta.'
    ]);
    exit;
}

$destTabela = $mapDestinos[$destino]['tabela'];
$novoStatus = $mapDestinos[$destino]['status'];

// 5) Conexão + funções
require_once __DIR__ . '/../../conexao.php'; // $conn (mysqli)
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

// 6) Descobre ID do usuário logado
$usuario_id = 0;
if ($stmtUser = $conn->prepare("SELECT id FROM usuarios WHERE `user` = ? LIMIT 1")) {
    $stmtUser->bind_param("s", $usuarioUser);
    $stmtUser->execute();
    $resUser = $stmtUser->get_result();
    if ($resUser && $resUser->num_rows > 0) {
        $rowUser   = $resUser->fetch_assoc();
        $usuario_id = (int)($rowUser['id'] ?? 0);
    }
    $stmtUser->close();
}

// 7) Prepara SELECT em fechadas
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
    FROM fechadas
    WHERE id = ?
    LIMIT 1
");
if (!$sel) {
    http_response_code(500);
    echo json_encode([
        'ok'   => false,
        'erro' => 'Falha ao preparar SELECT em fechadas.'
    ]);
    exit;
}

// 8) Prepara INSERT na tabela de destino
$insSql = "
    INSERT INTO {$destTabela} (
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
    ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)
";
$ins = $conn->prepare($insSql);
if (!$ins) {
    http_response_code(500);
    echo json_encode([
        'ok'   => false,
        'erro' => 'Falha ao preparar INSERT na tabela de destino.'
    ]);
    $sel->close();
    exit;
}

// 9) Prepara DELETE em fechadas
$del = $conn->prepare("DELETE FROM fechadas WHERE id = ?");
if (!$del) {
    http_response_code(500);
    echo json_encode([
        'ok'   => false,
        'erro' => 'Falha ao preparar DELETE em fechadas.'
    ]);
    $sel->close();
    $ins->close();
    exit;
}

$reabertas = 0;
$falhas    = [];

$conn->begin_transaction();

try {

    foreach ($ids as $id) {
        if ($id <= 0) {
            $falhas[] = ['id' => $id, 'erro' => 'ID inválido'];
            continue;
        }

        // 9.1) Busca conta em fechadas
        $sel->bind_param("i", $id);
        if (!$sel->execute()) {
            $falhas[] = ['id' => $id, 'erro' => 'Erro ao buscar conta em fechadas'];
            continue;
        }
        $res = $sel->get_result();
        if (!$res || !$res->num_rows) {
            $falhas[] = ['id' => $id, 'erro' => 'Conta não encontrada em fechadas'];
            continue;
        }

        $row = $res->fetch_assoc();
        $res->free();

        $cd_paciente    = (string)($row['cd_paciente']    ?? '');
        $nm_paciente    = (string)($row['nm_paciente']    ?? '');
        $cd_atendimento = (string)($row['cd_atendimento'] ?? '');
        $ds_leito       = (string)($row['ds_leito']       ?? '');
        $data_hora_alta = (string)($row['data_hora_alta'] ?? '');
        $cd_convenio    = (string)($row['cd_convenio']    ?? '');
        $ds_unid_int    = (string)($row['ds_unid_int']    ?? '');
        $cd_unid_int    = (string)($row['cd_unid_int']    ?? '');
        $cd_setor       = (string)($row['cd_setor']       ?? '');
        $nm_prestador   = (string)($row['nm_prestador']   ?? '');
        $dt_internacao  = (string)($row['dt_internacao']  ?? '');

        if ($cd_atendimento === '') {
            $falhas[] = ['id' => $id, 'erro' => 'cd_atendimento vazio na conta'];
            continue;
        }

        // 9.2) Insere na tabela de destino com novo status
        $statusNovo = $novoStatus;

        $types = "ssssssssssss"; // 12 strings
        $ins->bind_param(
            $types,
            $cd_paciente,
            $nm_paciente,
            $cd_atendimento,
            $ds_leito,
            $data_hora_alta,
            $statusNovo,
            $cd_convenio,
            $ds_unid_int,
            $cd_unid_int,
            $cd_setor,
            $nm_prestador,
            $dt_internacao
        );

        if (!$ins->execute()) {
            $falhas[] = ['id' => $id, 'erro' => 'Falha ao inserir na tabela de destino'];
            continue;
        }

        // 9.3) Remove da tabela fechadas
        $del->bind_param("i", $id);
        if (!$del->execute()) {
            $falhas[] = ['id' => $id, 'erro' => 'Falha ao remover da tabela fechadas'];
            continue;
        }

        // 9.4) Log de movimentação
        $meta = [
            'origem_tabela'  => 'fechadas',
            'destino_tabela' => $destTabela,
            'fechadas_id'    => $id,
            'setor_destino'  => $destino,
        ];

        try {
            registrar_log(
                $conn,
                (int)$usuario_id,
                (int)$cd_atendimento,
                'fechadas',
                $destino,
                'Conta reaberta do histórico',
                $meta,
                'movimentacao'
            );
        } catch (Throwable $eLog) {
            // Não quebra fluxo se log der erro
            $falhas[] = ['id' => $id, 'erro' => 'Conta reaberta, mas falha ao registrar log'];
        }

        $reabertas++;
    }

    $conn->commit();

    echo json_encode([
        'ok'        => true,
        'reabertas' => $reabertas,
        'falhas'    => $falhas
    ]);

} catch (Throwable $e) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode([
        'ok'   => false,
        'erro' => 'Falha geral ao reabrir contas: '.$e->getMessage()
    ]);
} finally {
    if (isset($sel)) { $sel->close(); }
    if (isset($ins)) { $ins->close(); }
    if (isset($del)) { $del->close(); }
    $conn->close();
}
