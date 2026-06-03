<?php
// api/contas_data.php — DataTables + status de prazo por fluxo
session_start();
header('Content-Type: application/json; charset=utf-8');
if (!isset($_SESSION['usuario'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'erro' => 'Sessão expirada. Faça login novamente.']);
    exit;
}
ini_set('display_errors','0');
error_reporting(E_ALL);

require_once __DIR__ . '/../config/db.php';

try {
    $db = db(); // conexão centralizada no gestor_tcc

    // ---- Parâmetros do DataTables ----
    $draw   = isset($_POST['draw'])   ? (int)$_POST['draw']   : 0;
    $start  = isset($_POST['start'])  ? max(0,(int)$_POST['start']) : 0;
    $length = isset($_POST['length']) ? (int)$_POST['length'] : 20;
    if ($length <= 0) $length = 20;
    $search = isset($_POST['search']['value']) ? trim($_POST['search']['value']) : '';

    // coluna 0 é o checkbox; mapeamos a partir do índice 1
    $clientColIdx = isset($_POST['order'][0]['column']) ? (int)$_POST['order'][0]['column'] : 1;
    $clientDir    = (isset($_POST['order'][0]['dir']) && $_POST['order'][0]['dir']==='asc') ? 'ASC' : 'DESC';

    // colunas "ordenáveis" (sem incluir o checkbox)
    $cols = [
        'cd_atendimento',
        'nm_paciente',
        'ds_leito',
        'nm_prestador',
        'cd_convenio',
        'dt_internacao',
        'data_hora_alta'
        // dt_inicio_fluxo fica fora da ordenação padrão pra simplificar
    ];

    // coluna padrão
    if ($clientColIdx <= 0) {
        $orderCol = 'dt_internacao';
    } else {
        $idx = $clientColIdx - 1; // porque 0 é o checkbox
        if ($idx < 0 || $idx >= count($cols)) $idx = 5; // dt_internacao
        $orderCol = $cols[$idx];
    }
    $orderDir = $clientDir;

    // ---- Total sem filtro ----
    $res = $db->query("SELECT COUNT(*) AS c FROM contas");
    if (!$res) throw new Exception('COUNT total: '.$db->error);
    $recordsTotal = (int)$res->fetch_assoc()['c'];
    $res->free();

    // ---- WHERE da busca ----
    $where  = '';
    $types  = '';
    $params = [];

    if ($search !== '') {
        $where = " WHERE (
            c.cd_atendimento LIKE ?
            OR c.nm_paciente LIKE ?
            OR c.ds_leito LIKE ?
            OR c.nm_prestador LIKE ?
            OR c.cd_convenio LIKE ?
            OR DATE_FORMAT(c.dt_internacao, '%d-%b-%y') LIKE ?
            OR DATE_FORMAT(c.data_hora_alta,  '%d-%b-%y') LIKE ?
        )";
        $like   = "%{$search}%";
        $params = [$like,$like,$like,$like,$like,$like,$like];
        $types  = 'sssssss';
    }

    // ---- Total filtrado ----
    if ($where) {
        $sqlCnt = "SELECT COUNT(*) AS c FROM contas c $where";
        $stmtCnt = $db->prepare($sqlCnt);
        if (!$stmtCnt) throw new Exception('PREPARE count: '.$db->error);

        $stmtCnt->bind_param($types, ...$params);
        if (!$stmtCnt->execute()) throw new Exception('EXEC count: '.$stmtCnt->error);

        $stmtCnt->bind_result($recordsFiltered);
        $stmtCnt->fetch();
        $stmtCnt->close();
    } else {
        $recordsFiltered = $recordsTotal;
    }

    // ---- Dados (com status de prazo) ----
    // Aqui entra aquele SELECT que te mostrei, adaptado pro DataTables
    $sqlData = "
        SELECT
            c.cd_atendimento,
            c.nm_paciente,
            c.ds_leito,
            c.nm_prestador,
            c.cd_convenio,
            c.dt_internacao,
            c.data_hora_alta,
            c.dt_inicio_fluxo,
            DATEDIFF(CURDATE(), DATE(c.dt_inicio_fluxo)) AS dias_fluxo,
            CASE
                WHEN c.dt_inicio_fluxo IS NULL THEN 'nao_iniciada'
                WHEN DATEDIFF(CURDATE(), DATE(c.dt_inicio_fluxo)) <= 3 THEN 'em_aberto'
                WHEN DATEDIFF(CURDATE(), DATE(c.dt_inicio_fluxo)) BETWEEN 4 AND 6 THEN 'atrasada'
                WHEN DATEDIFF(CURDATE(), DATE(c.dt_inicio_fluxo)) > 6 THEN 'prazo_estourado'
            END AS status_prazo
        FROM contas c
        $where
        ORDER BY $orderCol $orderDir
        LIMIT ? OFFSET ?
    ";

    $stmt = $db->prepare($sqlData);
    if (!$stmt) throw new Exception('PREPARE data: '.$db->error);

    if ($where) {
        $types2  = $types . 'ii';
        $params2 = array_merge($params, [$length, $start]);
        $stmt->bind_param($types2, ...$params2);
    } else {
        $stmt->bind_param('ii', $length, $start);
    }

    if (!$stmt->execute()) throw new Exception('EXEC data: '.$stmt->error);

    // bind_result explícito (sem mysqlnd)
    $stmt->bind_result(
        $cd_atendimento,
        $nm_paciente,
        $ds_leito,
        $nm_prestador,
        $cd_convenio,
        $dt_internacao,
        $data_hora_alta,
        $dt_inicio_fluxo,
        $dias_fluxo,
        $status_prazo
    );

    $data = [];
    while ($stmt->fetch()) {
        $data[] = [
            'cd_atendimento'  => $cd_atendimento,
            'nm_paciente'     => $nm_paciente,
            'ds_leito'        => $ds_leito,
            'nm_prestador'    => $nm_prestador,
            'cd_convenio'     => $cd_convenio,
            'dt_internacao'   => $dt_internacao,
            'data_hora_alta'  => $data_hora_alta,
            'dt_inicio_fluxo' => $dt_inicio_fluxo,
            'dias_fluxo'      => $dias_fluxo,
            'status_prazo'    => $status_prazo
        ];
    }
    $stmt->close();

    echo json_encode([
        'draw'            => $draw,
        'recordsTotal'    => $recordsTotal,
        'recordsFiltered' => $recordsFiltered,
        'data'            => $data
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    error_log('contas_data.php erro: '.$e->getMessage());
    http_response_code(500);
    echo json_encode(['error'=>true,'message'=>$e->getMessage()]);
}
