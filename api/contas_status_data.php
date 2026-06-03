<?php
// /gestor-de-contas/api/contas_status_data.php
session_start();
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);
error_reporting(E_ALL);

// se quiser debugar, chame com ?debug=1
$DEBUG = isset($_GET['debug']) && $_GET['debug'] == '1';

function jexit($arr, $code = 200){
    http_response_code($code);
    if (function_exists('ob_get_length') && ob_get_length()) { @ob_clean(); }
    echo json_encode($arr, JSON_UNESCAPED_UNICODE);
    exit;
}

// 1) Auth
if (!isset($_SESSION['usuario'])) {
    jexit(['error' => 'unauthorized', 'message' => 'Faça login'], 401);
}

// 2) Conexão
require_once __DIR__ . '/../conexao.php';

if (!$conn || $conn->connect_error) {
    jexit([
        'error'   => 'db_connect',
        'message' => 'Falha ao conectar ao banco.'
    ], 500);
}
$conn->set_charset('utf8mb4');

// 3) Parâmetros do DataTables
$draw   = (int)($_POST['draw']   ?? 1);
$start  = (int)($_POST['start']  ?? 0);
$length = (int)($_POST['length'] ?? 20);
$search = trim($_POST['search']['value'] ?? '');
$status = $_POST['status'] ?? 'todas';

$length = max(1, min(200, $length));
$start  = max(0, $start);

// normaliza status
$validStatuses = ['Vigente','Atrasada','Vencida','todas'];
if (!in_array($status, $validStatuses, true)) {
    $status = 'todas';
}

// 4) WHERE base — contas que já entraram em fluxo (têm dt_inicio_fluxo)
$where  = " WHERE dt_inicio_fluxo IS NOT NULL AND dt_inicio_fluxo != '0000-00-00 00:00:00' ";
$params = [];
$types  = "";

// filtro por status
if ($status !== 'todas') {
    $where .= " AND status = ? ";
    $params[] = $status;
    $types   .= "s";
}

// filtro de busca global
if ($search !== '') {
    $where .= " AND (cd_atendimento LIKE ? OR nm_paciente LIKE ? OR nm_prestador LIKE ?) ";
    $like = "%{$search}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types   .= "sss";
}

// 6) Totais
$resTotal = $conn->query("
    SELECT COUNT(*) AS total
    FROM contas
    WHERE dt_inicio_fluxo IS NOT NULL AND dt_inicio_fluxo != '0000-00-00 00:00:00'
");
$rowTotal = $resTotal ? $resTotal->fetch_assoc() : ['total' => 0];
$recordsTotal = (int)($rowTotal['total'] ?? 0);

// total filtrado
$sqlCount = "SELECT COUNT(*) AS total FROM contas {$where}";
$stmtCount = $conn->prepare($sqlCount);

if ($stmtCount && $params) {
    $stmtCount->bind_param($types, ...$params);
}

if ($stmtCount && $stmtCount->execute()) {
    $resFiltered = $stmtCount->get_result();
    $rowFiltered = $resFiltered->fetch_assoc();
    $recordsFiltered = (int)($rowFiltered['total'] ?? 0);
    $resFiltered->free();
    $stmtCount->close();
} else {
    $recordsFiltered = $recordsTotal;
}

// 7) SELECT paginado
$sqlData = "
    SELECT
        id,
        cd_atendimento,
        nm_paciente,
        ds_leito,
        nm_prestador,
        cd_convenio,
        dt_internacao,
        data_hora_alta,
        status
    FROM contas
    {$where}
    ORDER BY dt_internacao DESC, cd_atendimento DESC
    LIMIT ?, ?
";

$stmtData = $conn->prepare($sqlData);
if (!$stmtData) {
    jexit([
        'error'   => 'prepare',
        'message' => $DEBUG ? $conn->error : 'Falha ao preparar consulta'
    ], 500);
}

$paramsLimit = $params;
$typesLimit  = $types . "ii";
$paramsLimit[] = $start;
$paramsLimit[] = $length;

$stmtData->bind_param($typesLimit, ...$paramsLimit);

if (!$stmtData->execute()) {
    jexit([
        'error'   => 'execute',
        'message' => $DEBUG ? $stmtData->error : 'Falha ao executar consulta'
    ], 500);
}

$result = $stmtData->get_result();
$data   = [];

while ($r = $result->fetch_assoc()) {
    $data[] = [
        'id'             => (int)$r['id'],
        'cd_atendimento' => (string)$r['cd_atendimento'],
        'nm_paciente'    => (string)($r['nm_paciente'] ?? ''),
        'ds_leito'       => (string)($r['ds_leito'] ?? ''),
        'nm_prestador'   => (string)($r['nm_prestador'] ?? ''),
        'cd_convenio'    => (string)($r['cd_convenio'] ?? ''),
        'dt_internacao'  => (string)($r['dt_internacao'] ?? ''),
        'data_hora_alta' => (string)($r['data_hora_alta'] ?? ''),
        'status'         => (string)($r['status'] ?? ''),
    ];
}

$result->free();
$stmtData->close();
$conn->close();

// 8) Retorno padrão DataTables
jexit([
    'draw'            => $draw,
    'recordsTotal'    => $recordsTotal,
    'recordsFiltered' => $recordsFiltered,
    'data'            => $data
]);
