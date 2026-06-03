<?php
// api/registrar_visualizacao.php
session_start();
header('Content-Type: application/json; charset=utf-8');
if (!isset($_SESSION['usuario'])) { http_response_code(401); echo json_encode(['error'=>'noauth']); exit; }

require_once __DIR__ . '/../conexao.php';
require_once __DIR__ . '/../funcoes.php';

$conta_id = (int)($_POST['conta_id'] ?? 0);
$setor    = trim($_POST['setor_atual'] ?? ''); // se souber o setor da lista atual

if ($conta_id <= 0) { http_response_code(400); echo json_encode(['error'=>'conta inválida']); exit; }

// Pega id do usuário logado
$usuario_user = $_SESSION['usuario'];
$stmt = $conn->prepare("SELECT id FROM usuarios WHERE `user` = ?");
$stmt->bind_param("s", $usuario_user);
$stmt->execute();
$usuario = $stmt->get_result()->fetch_assoc();
$stmt->close();
$usuario_id = $usuario['id'] ?? null;

registrar_log(
    $conn,
    (int)$usuario_id,
    $conta_id,
    $setor ?: 'desconhecido',
    $setor ?: 'desconhecido',
    "Visualizou detalhes da conta",
    ['pagina'=>$_POST['pagina'] ?? null],
    'visualizacao'
);

echo json_encode(['ok'=>true]);
