<?php
// api/conta_trilha.php
session_start();
if (!isset($_SESSION['usuario'])) { http_response_code(401); exit; }
require_once __DIR__ . '/../conexao.php';

$conta_id = (int)($_GET['conta_id'] ?? 0);
if ($conta_id <= 0) { http_response_code(400); echo json_encode(['error'=>'conta inválida']); exit; }

$sql = "SELECT l.data_hora, l.acao, l.setor_origem, l.setor_destino, l.ip_acesso,
               u.user AS usuario, l.event_type
        FROM logs l
        JOIN usuarios u ON u.id = l.usuario_id
        WHERE l.conta_id = ?
        ORDER BY l.data_hora ASC";
$stmt = $conn->prepare($sql);
if (!$stmt) { http_response_code(500); echo json_encode(['error'=>$conn->error]); exit; }
$stmt->bind_param("i", $conta_id);
$stmt->execute();
$res = $stmt->get_result();
$events = [];
while ($r = $res->fetch_assoc()) $events[] = $r;
$stmt->close();

header('Content-Type: application/json; charset=utf-8');
echo json_encode(['events'=>$events], JSON_UNESCAPED_UNICODE);
