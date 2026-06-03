<?php
// api/transferir_contas.php — envia de "contas" para auditoria/faturamento/same, com prazo

session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../conexao.php';
require_once __DIR__ . '/../funcoes.php';

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors','0');
error_reporting(E_ALL);

// 6 dias = 144 horas
const PRAZO_TOTAL_HORAS  = 144; // não usamos diretamente aqui, mas mantive se quiser reaproveitar
const PRAZO_VALIDO_HORAS = 72;

try {
    // ---------- Entrada JSON ----------
    $raw     = file_get_contents('php://input');
    $payload = json_decode($raw, true);

    if (!is_array($payload)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'JSON inválido']);
        exit;
    }

    $destino = $payload['destino']        ?? '';
    $ids     = $payload['selected_items'] ?? [];
    $csrf    = $payload['csrf_token']     ?? '';

    // ---------- CSRF ----------
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrf)) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Sessão expirada. Recarregue a página.']);
        exit;
    }

    // ---------- Validação ----------
    $validDest = ['auditoria','faturamento','same'];
    if (!in_array($destino, $validDest, true)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Destino inválido']);
        exit;
    }

    // IDs numéricos
    $ids = array_filter((array)$ids, fn($v) => preg_match('/^\d+$/', (string)$v));
    if (empty($ids)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Nenhuma conta selecionada']);
        exit;
    }

    $inClause = implode(',', array_map('intval', $ids));

    // ---------- Conexão ----------
    require_once __DIR__ . '/../config/db.php';
    $db = db();

    // ---------- Usuário ----------
    if (!isset($_SESSION['usuario'])) {
        throw new Exception('Não autenticado');
    }
    $user = $_SESSION['usuario'];

    $stmtU = $db->prepare("SELECT id FROM usuarios WHERE user = ? LIMIT 1");
    if (!$stmtU) {
        throw new Exception('Prepare user falhou');
    }
    $stmtU->bind_param("s", $user);
    $stmtU->execute();
    $stmtU->bind_result($usuario_id);
    if (!$stmtU->fetch()) {
        throw new Exception('Usuário não encontrado');
    }
    $stmtU->close();

    require_once __DIR__ . '/../funcoes.php'; // registrar_log($db,...)

    // ---------- Execução ----------
    $db->begin_transaction();

    // 1) Copia da tabela "contas" para o destino (todas as colunas iguais)
    $sqlInsert = "
        INSERT IGNORE INTO `$destino`
        SELECT *
        FROM `contas`
        WHERE cd_atendimento IN ($inClause)
    ";
    if (!$db->query($sqlInsert)) {
        throw new Exception('Erro ao inserir no destino: ' . $db->error);
    }

    // 2) Atualiza prazo e status no destino (liga o cronômetro)
    $agora    = date('Y-m-d H:i:s');
    $dtPrazo  = date('Y-m-d', strtotime($agora . ' +6 days'));

    $sqlUpdate = "
        UPDATE `$destino`
        SET
            dt_inicio_fluxo = CASE
                WHEN dt_inicio_fluxo IS NULL
                     OR dt_inicio_fluxo = '0000-00-00 00:00:00'
                THEN ?
                ELSE dt_inicio_fluxo
            END,
            dt_prazo = CASE
                WHEN dt_prazo IS NULL
                     OR dt_prazo = '0000-00-00'
                THEN ?
                ELSE dt_prazo
            END,
            status = 'Vigente'
        WHERE cd_atendimento IN ($inClause)
    ";
    $stmtUpd = $db->prepare($sqlUpdate);
    if (!$stmtUpd) {
        throw new Exception('Erro ao preparar UPDATE de prazo: ' . $db->error);
    }
    $stmtUpd->bind_param('ss', $agora, $dtPrazo);
    if (!$stmtUpd->execute()) {
        throw new Exception('Erro ao executar UPDATE de prazo: ' . $stmtUpd->error);
    }
    $stmtUpd->close();

    // 3) Gera LOG para cada conta movimentada
    $sqlLog = "
        SELECT cd_atendimento, ds_unid_int
        FROM `$destino`
        WHERE cd_atendimento IN ($inClause)
    ";
    if (!$resLog = $db->query($sqlLog)) {
        throw new Exception('Erro ao buscar dados para log: ' . $db->error);
    }
    while ($row = $resLog->fetch_assoc()) {
        $conta_id     = $row['cd_atendimento'];
        $setor_origem = $row['ds_unid_int'] ?? 'N/D';
        $acao         = "Conta enviada para o setor $destino";
        registrar_log($db, $usuario_id, $conta_id, $setor_origem, $destino, $acao);
    }
    $resLog->free();

    // 4) Remove da tabela "contas" (todas as contas selecionadas)
    if (!$db->query("DELETE FROM `contas` WHERE cd_atendimento IN ($inClause)")) {
        throw new Exception('Erro ao remover da origem: ' . $db->error);
    }

    $db->commit();

    echo json_encode(['status' => 'ok']);

} catch (Throwable $e) {
    if (isset($db) && $db instanceof mysqli) {
        @$db->rollback();
    }
    error_log('transferir_contas.php: '.$e->getMessage());
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Falha interna ao transferir contas']);
}
