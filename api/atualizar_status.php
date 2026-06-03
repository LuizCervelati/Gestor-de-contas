<?php
// /gestor-de-contas/api/atualizar_status.php
// Atualiza status das contas em fluxo com base em dt_inicio_fluxo
session_start();
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);

if (!isset($_SESSION['usuario'])) {
    http_response_code(401);
    echo json_encode(['ok' => false]);
    exit;
}

require_once __DIR__ . '/../conexao.php';
$conn->set_charset('utf8mb4');

// Regra: <72h = Vigente | 72–144h = Atrasada | >144h = Vencida
$sql = "
    UPDATE contas
    SET status = CASE
        WHEN TIMESTAMPDIFF(HOUR, dt_inicio_fluxo, NOW()) < 72  THEN 'Vigente'
        WHEN TIMESTAMPDIFF(HOUR, dt_inicio_fluxo, NOW()) < 144 THEN 'Atrasada'
        ELSE 'Vencida'
    END
    WHERE setor_atual IN ('Auditoria','Faturamento','SAME')
      AND dt_inicio_fluxo IS NOT NULL
      AND dt_inicio_fluxo != '0000-00-00 00:00:00'
";

$ok1 = $conn->query($sql);
$afetadas_contas = $conn->affected_rows;

// Atualiza também as tabelas dos setores
$afetadas_setores = 0;
foreach (['auditoria', 'faturamento', 'same'] as $tabela) {
    $sqlSetor = "
        UPDATE `$tabela`
        SET status = CASE
            WHEN TIMESTAMPDIFF(HOUR, dt_inicio_fluxo, NOW()) < 72  THEN 'Vigente'
            WHEN TIMESTAMPDIFF(HOUR, dt_inicio_fluxo, NOW()) < 144 THEN 'Atrasada'
            ELSE 'Vencida'
        END
        WHERE dt_inicio_fluxo IS NOT NULL
          AND dt_inicio_fluxo != '0000-00-00 00:00:00'
    ";
    $conn->query($sqlSetor);
    $afetadas_setores += $conn->affected_rows;
}

$conn->close();

echo json_encode([
    'ok'               => true,
    'contas_atualizadas' => $afetadas_contas,
    'setores_atualizados' => $afetadas_setores,
]);
