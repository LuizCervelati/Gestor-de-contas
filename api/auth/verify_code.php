<?php
// /gestor-de-contas/api/auth/verify_code.php
require_once __DIR__ . '/../../conexao.php';
header('Content-Type: application/json');
$conn->set_charset('utf8mb4');

$body = json_decode(file_get_contents('php://input'), true);
$identifier = trim($body['identifier'] ?? '');
$code = trim($body['code'] ?? '');
if ($identifier==='' || $code===''){ echo json_encode(['status'=>'err','msg'=>'Dados inválidos']); exit; }

$stmt = $conn->prepare("SELECT id FROM usuarios WHERE user=? OR email=? LIMIT 1");
$stmt->bind_param('ss',$identifier,$identifier);
$stmt->execute();
$u = $stmt->get_result()->fetch_assoc();
if (!$u){ echo json_encode(['status'=>'err','msg'=>'Código inválido']); exit; }

$q = $conn->prepare("SELECT * FROM password_resets
  WHERE user_id=? AND method='email' AND verified=0 AND used=0 AND expires_at>NOW()
  ORDER BY id DESC LIMIT 1");
$q->bind_param('i',$u['id']);
$q->execute();
$r = $q->get_result()->fetch_assoc();
if (!$r){ echo json_encode(['status'=>'err','msg'=>'Código expirado']); exit; }

if ($r['attempts'] >= 5){ echo json_encode(['status'=>'err','msg'=>'Muitas tentativas. Tente novamente mais tarde.']); exit; }

$ok = password_verify($code, $r['code_hash'] ?? '');
if(!$ok){
  $up = $conn->prepare("UPDATE password_resets SET attempts=attempts+1 WHERE id=?");
  $up->bind_param('i',$r['id']); $up->execute();
  echo json_encode(['status'=>'err','msg'=>'Código inválido']); exit;
}

// gera reset_token (retornado ao front)
$token = bin2hex(random_bytes(32));
$tokenHash = password_hash($token, PASSWORD_DEFAULT);

$up = $conn->prepare("UPDATE password_resets SET verified=1, reset_token_hash=?, expires_at=DATE_ADD(NOW(), INTERVAL 30 MINUTE) WHERE id=?");
$up->bind_param('si',$tokenHash,$r['id']);
$up->execute();

echo json_encode(['status'=>'ok','reset_token'=>$token,'user_id'=>$u['id']]);
