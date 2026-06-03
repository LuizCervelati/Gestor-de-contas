<?php
// /gestor-de-contas/api/transferir_setor.php — move da origem (auditoria/faturamento/same) p/ destino
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../conexao.php';
require_once __DIR__ . '/../funcoes.php';

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors','0');
error_reporting(E_ALL);

try {
    // ---------- Lê payload ----------
    $raw     = file_get_contents('php://input');
    $payload = json_decode($raw, true);
    if (!is_array($payload)) {
        throw new Exception('JSON inválido');
    }

    $origem  = $payload['origem']        ?? '';
    $destino = $payload['destino']       ?? '';
    $ids     = $payload['selected_items']?? [];
    $csrf    = $payload['csrf_token']    ?? '';

    // ---------- Validação básica ----------
    $valid = ['auditoria','faturamento','same'];
    if (!in_array($origem, $valid, true) || !in_array($destino, $valid, true) || $origem === $destino) {
        http_response_code(400);
        echo json_encode(['status'=>'error','message'=>'Parâmetros inválidos']);
        exit;
    }

    if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrf)) {
        http_response_code(403);
        echo json_encode(['status'=>'error','message'=>'Sessão expirada']);
        exit;
    }

    // IDs numéricos
    $ids = array_filter((array)$ids, fn($v)=>preg_match('/^\d+$/', (string)$v));
    if (empty($ids)) {
        http_response_code(400);
        echo json_encode(['status'=>'error','message'=>'Nenhuma conta selecionada']);
        exit;
    }

    // ---------- Conexão com o banco ----------
    require_once __DIR__ . '/../config/db.php';
    $db = db();

    if (!isset($_SESSION['usuario'])) {
        throw new Exception('Auth');
    }
    $user = $_SESSION['usuario'];

    // Descobre ID do usuário
    $stmtU = $db->prepare("SELECT id FROM usuarios WHERE user = ? LIMIT 1");
    if (!$stmtU) {
        throw new Exception('Prepare usuario');
    }
    $stmtU->bind_param("s", $user);
    $stmtU->execute();
    $stmtU->bind_result($usuario_id);
    if (!$stmtU->fetch()) {
        throw new Exception('Usuário');
    }
    $stmtU->close();

    // Monta IN (...)
    $inClause = implode(',', array_map('intval', $ids));

    $db->begin_transaction();

    // ---------- PREPARE: atualizar tabela CONTAS (início do fluxo) ----------
    // Se dt_inicio_fluxo ainda está vazio, grava $agora.
    // Se dt_prazo está vazio, grava $prazo (agora + 6 dias).
    // Se status está vazio, define 'Vigente'.
    $stmtFluxo = $db->prepare("
        UPDATE contas
        SET
          dt_inicio_fluxo = IF(
            dt_inicio_fluxo IS NULL OR dt_inicio_fluxo = '0000-00-00 00:00:00',
            ?,
            dt_inicio_fluxo
          ),
          dt_prazo = IF(
            dt_prazo IS NULL OR dt_prazo = '0000-00-00',
            ?,
            dt_prazo
          ),
          status = IF(
            status IS NULL OR status = '',
            'Vigente',
            status
          )
        WHERE cd_atendimento = ?
    ");
    if (!$stmtFluxo) {
        throw new Exception('Prepare fluxo');
    }

    // ---------- Busca dados na origem ----------
    $sqlSel = "SELECT * FROM `$origem` WHERE cd_atendimento IN ($inClause)";
    $res = $db->query($sqlSel);
    if (!$res) {
        throw new Exception('Select origem');
    }

    $first = $res->fetch_assoc();
    if (!$first) {
        throw new Exception('Nenhum registro');
    }

    $columns  = array_keys($first);
    $colsList = '`' . implode('`,`', $columns) . '`';
    $ph       = implode(',', array_fill(0, count($columns), '?'));
    $typesAll = str_repeat('s', count($columns));

    $sqlIns = "INSERT IGNORE INTO `$destino` ($colsList) VALUES ($ph)";
    $stmtIns = $db->prepare($sqlIns);
    if (!$stmtIns) {
        throw new Exception('Prepare insert');
    }

    require_once __DIR__ . '/../funcoes.php'; // registrar_log($db,...)

    // ---------- Função para inserir + log + atualizar CONTAS ----------
    $ins = function(array $row) use ($stmtIns,$typesAll,$db,$usuario_id,$destino,$stmtFluxo) {

        // --------- LÓGICA DE PRAZO (na tabela do setor) ---------
        $agora = date('Y-m-d H:i:s');
        $prazo = date('Y-m-d', strtotime($agora . ' +6 days'));

        // se ainda não houver início de fluxo, liga agora
        if (
            !isset($row['dt_inicio_fluxo']) ||
            $row['dt_inicio_fluxo'] === null ||
            $row['dt_inicio_fluxo'] === '' ||
            $row['dt_inicio_fluxo'] === '0000-00-00 00:00:00'
        ) {
            $row['dt_inicio_fluxo'] = $agora;
            // dt_prazo é DATE
            $row['dt_prazo'] = $prazo;
        }

        // status: só define Vigente se vier vazio
        if (array_key_exists('status', $row) && ($row['status'] === null || $row['status'] === '')) {
            $row['status'] = 'Vigente';
        }
        // --------- FIM LÓGICA PRAZO (setor) ---------

        // Insere na tabela destino
        $vals = array_values($row);
        $stmtIns->bind_param($typesAll, ...$vals);
        if (!$stmtIns->execute()) {
            throw new Exception('Insert destino');
        }

        // Atualiza também a TABELA CONTAS (para o dashboard enxergar)
        $conta_id = (string)$row['cd_atendimento'];

        $stmtFluxo->bind_param('sss', $agora, $prazo, $conta_id);
        if (!$stmtFluxo->execute()) {
            throw new Exception('Update contas fluxo');
        }

        // Registra log de movimento
        $setor_origem = $row['ds_unid_int'] ?? 'N/D';
        $acao         = "Conta enviada para o setor $destino";
        registrar_log($db, $usuario_id, $conta_id, $setor_origem, $destino, $acao);
    };

    // Primeiro registro que já foi lido
    $ins($first);
    // Demais registros
    while ($row = $res->fetch_assoc()) {
        $ins($row);
    }
    $res->free();
    $stmtIns->close();
    $stmtFluxo->close();

    // ---------- Remove da origem ----------
    if (!$db->query("DELETE FROM `$origem` WHERE cd_atendimento IN ($inClause)")) {
        throw new Exception('Delete origem');
    }

    $db->commit();
    echo json_encode(['status'=>'ok']);

} catch (Throwable $e) {
    if (isset($db) && $db instanceof mysqli) {
        @ $db->rollback();
    }
    error_log('transferir_setor.php: '.$e->getMessage());
    http_response_code(500);
    echo json_encode(['status'=>'error','message'=>'Falha interna']);
}
