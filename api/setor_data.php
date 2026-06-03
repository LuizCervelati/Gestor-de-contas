<?php
// /gestor-de-contas/api/setor_data.php
session_start();
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);
error_reporting(E_ALL);

function jexit($arr, $code = 200) {
    http_response_code($code);
    if (function_exists('ob_get_length') && ob_get_length()) { @ob_clean(); }
    echo json_encode($arr, JSON_UNESCAPED_UNICODE);
    exit;
}

// ---- CONSTANTES DE PRAZO ----
const PRAZO_VALIDO_HORAS = 72;   // até 3 dias
const PRAZO_TOTAL_HORAS  = 144;  // até 6 dias

// 1) CONEXÃO PDO
$DB_HOST = $_ENV['DB_HOST'] ?? '127.0.0.1';
$DB_PORT = $_ENV['DB_PORT'] ?? '3306';
$DB_NAME = $_ENV['DB_NAME'] ?? 'gestor_tcc';
$DB_USER = $_ENV['DB_USER'] ?? 'root';
$DB_PASS = $_ENV['DB_PASS'] ?? '';

try {
    $dsn = "mysql:host={$DB_HOST};port={$DB_PORT};dbname={$DB_NAME};charset=utf8mb4";
    $db  = new PDO($dsn, $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (Throwable $e) {
    jexit(['error' => 'db_error', 'message' => 'Falha ao conectar no MySQL.'], 500);
}

// 2) Auth
if (!isset($_SESSION['usuario'])) {
    jexit(['error' => 'unauthorized', 'message' => 'Faça login'], 401);
}

// 3) Parâmetros DataTables
$draw   = (int)($_POST['draw']   ?? 1);
$start  = (int)($_POST['start']  ?? 0);
$length = (int)($_POST['length'] ?? 20);
$search = trim($_POST['search']['value'] ?? '');
$setor  = $_POST['setor'] ?? 'faturamento';

$length = max(1, min(200, $length));
$start  = max(0, $start);

// 4) Mapeia setor -> tabela
$mapSetorTabela = [
    'faturamento' => 'faturamento',
    'auditoria'   => 'auditoria',
    'same'        => 'same',
];

if (!isset($mapSetorTabela[$setor])) {
    jexit(['error' => 'invalid_setor', 'message' => 'Setor inválido.'], 400);
}

$table  = $mapSetorTabela[$setor];
$where  = " WHERE 1=1 ";
$params = [];

// 5) Filtro de busca
if ($search !== '') {
    // Com PDO + ATTR_EMULATE_PREPARES=false não pode repetir placeholder nomeado.
    $where .= " AND (
        cd_atendimento LIKE :q1
        OR nm_paciente LIKE :q2
        OR nm_prestador LIKE :q3
    ) ";
    $like = "%{$search}%";
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
}

try {
    // 6) Totais
    $recordsTotal = (int)$db->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();

    $st = $db->prepare("SELECT COUNT(*) FROM `{$table}` {$where}");
    foreach ($params as $k => $v) {
        $st->bindValue($k, $v);
    }
    $st->execute();
    $recordsFiltered = (int)$st->fetchColumn();

    // 7) Dados (já trazendo horas desde o início do fluxo)
    $sql = "
        SELECT
            id,
            cd_atendimento,
            nm_paciente,
            ds_leito,
            nm_prestador,
            cd_convenio,
            dt_internacao,
            data_hora_alta,
            dt_inicio_fluxo,
            TIMESTAMPDIFF(HOUR, dt_inicio_fluxo, NOW()) AS horas
        FROM `{$table}`
        {$where}
        ORDER BY dt_internacao DESC, cd_atendimento DESC
        LIMIT :start, :len
    ";

    $st = $db->prepare($sql);
    foreach ($params as $k => $v) {
        $st->bindValue($k, $v);
    }
    $st->bindValue(':start', $start, PDO::PARAM_INT);
    $st->bindValue(':len',   $length, PDO::PARAM_INT);
    $st->execute();

    $data = [];
    while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
        $situacao = 'Sem prazo';

        if (!empty($r['dt_inicio_fluxo']) && $r['dt_inicio_fluxo'] !== '0000-00-00 00:00:00') {
            $horas = (int)$r['horas'];

            if ($horas < PRAZO_VALIDO_HORAS) {
                $situacao = 'Vigente';
            } elseif ($horas < PRAZO_TOTAL_HORAS) {
                $situacao = 'Atrasada';
            } else {
                $situacao = 'Vencida';
            }
        }

        $data[] = [
            'id'             => (int)$r['id'],
            'cd_atendimento' => (string)$r['cd_atendimento'],
            'nm_paciente'    => (string)$r['nm_paciente'],
            'ds_leito'       => (string)($r['ds_leito'] ?? ''),
            'nm_prestador'   => (string)($r['nm_prestador'] ?? ''),
            'cd_convenio'    => (string)$r['cd_convenio'],
            'dt_internacao'  => (string)$r['dt_internacao'],
            'data_hora_alta' => (string)$r['data_hora_alta'],
            'dt_inicio_fluxo'=> (string)$r['dt_inicio_fluxo'],
            'situacao'       => $situacao,
        ];
    }

    jexit([
        'draw'            => $draw,
        'recordsTotal'    => $recordsTotal,
        'recordsFiltered' => $recordsFiltered,
        'data'            => $data
    ]);
} catch (Throwable $e) {
    jexit([
        'error'   => 'server_error',
        'message' => 'Erro ao carregar dados'
    ], 500);
}
