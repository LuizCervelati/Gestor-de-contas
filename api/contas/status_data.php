<?php
// /gestor-de-contas/api/contas/status_data.php
session_start();
header('Content-Type: application/json; charset=utf-8');
if (!isset($_SESSION['usuario'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'erro' => 'Sessão expirada. Faça login novamente.']);
    exit;
}

require_once __DIR__ . '/../../conexao.php';

if (!($conn instanceof mysqli)) {
    echo json_encode([
        'draw' => 0,
        'recordsTotal' => 0,
        'recordsFiltered' => 0,
        'data' => [],
        'error' => 'Conexão inválida'
    ]);
    exit;
}

// ------------------------- CONSTANTES DE PRAZO -------------------------
define('PRAZO_VIGENTE', 72);   // até 72 horas
define('PRAZO_ATRASADA', 144); // até 144 horas

function calcularSituacao($dt_inicio_fluxo)
{
    if (!$dt_inicio_fluxo || $dt_inicio_fluxo === '0000-00-00 00:00:00') {
        return 'Sem prazo';
    }

    try {
        $inicio = new DateTime($dt_inicio_fluxo);
        $agora  = new DateTime();

        $diff = $inicio->diff($agora);
        $horas = ($diff->days * 24) + $diff->h;

        if ($horas < PRAZO_VIGENTE) {
            return 'Vigente';
        } elseif ($horas < PRAZO_ATRASADA) {
            return 'Atrasada';
        } else {
            return 'Vencida';
        }

    } catch (Exception $e) {
        return 'Sem prazo';
    }
}

// ------------------------- PARÂMETROS DO DATATABLES -------------------------
$draw   = intval($_POST['draw'] ?? 1);
$start  = intval($_POST['start'] ?? 0);
$length = intval($_POST['length'] ?? 10);

$search = trim($_POST['search']['value'] ?? '');
$statusFiltro = $_POST['status'] ?? 'todas';
$statusFiltro = ucfirst(strtolower($statusFiltro));

$validStatuses = ['Vigente', 'Atrasada', 'Vencida', 'todas'];
if (!in_array($statusFiltro, $validStatuses)) {
    $statusFiltro = 'todas';
}

// ------------------------- CONSULTA BASE (AUDITORIA + FATURAMENTO + SAME) -------------------------
$sqlBase = "
    FROM (
        SELECT cd_atendimento, nm_paciente, ds_leito, nm_prestador, cd_convenio,
               dt_internacao, data_hora_alta, dt_inicio_fluxo
        FROM auditoria

        UNION ALL

        SELECT cd_atendimento, nm_paciente, ds_leito, nm_prestador, cd_convenio,
               dt_internacao, data_hora_alta, dt_inicio_fluxo
        FROM faturamento

        UNION ALL

        SELECT cd_atendimento, nm_paciente, ds_leito, nm_prestador, cd_convenio,
               dt_internacao, data_hora_alta, dt_inicio_fluxo
        FROM same
    ) AS contas
    WHERE 1=1
";

// TOTAL SEM FILTRO
$resTotal = $conn->query("SELECT COUNT(*) AS total " . $sqlBase);
$totalRow = $resTotal->fetch_assoc();
$recordsTotal = intval($totalRow['total'] ?? 0);

// ------------------------- APLICA BUSCA -------------------------
$whereSearch = "";
$params = [];
$types  = "";

if ($search !== '') {
    $whereSearch .= " AND (cd_atendimento LIKE ? OR nm_paciente LIKE ? OR nm_prestador LIKE ?)";
    $s = "%{$search}%";
    $params = [$s, $s, $s];
    $types  = "sss";
}

// ------------------------- CONSULTA DOS DADOS -------------------------
$sql = "
    SELECT cd_atendimento, nm_paciente, ds_leito, nm_prestador,
           cd_convenio, dt_internacao, data_hora_alta, dt_inicio_fluxo
    " . $sqlBase . $whereSearch . "
    ORDER BY dt_internacao DESC
";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$linhas = [];
while ($r = $result->fetch_assoc()) {

    $situacao = calcularSituacao($r['dt_inicio_fluxo']);

    if ($statusFiltro !== 'todas' && $statusFiltro !== $situacao) {
        continue;
    }

    $linhas[] = [
        'cd_atendimento' => $r['cd_atendimento'],
        'nm_paciente'    => $r['nm_paciente'],
        'ds_leito'       => $r['ds_leito'],
        'nm_prestador'   => $r['nm_prestador'],
        'cd_convenio'    => $r['cd_convenio'],
        'dt_internacao'  => $r['dt_internacao'],
        'data_hora_alta' => $r['data_hora_alta'],
        'status'         => $situacao
    ];
}

$recordsFiltered = count($linhas);

$dadosPaginados = array_slice($linhas, $start, $length);

echo json_encode([
    'draw'            => $draw,
    'recordsTotal'    => $recordsTotal,
    'recordsFiltered' => $recordsFiltered,
    'data'            => $dadosPaginados
]);
