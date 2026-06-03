<?php
// /gestor-de-contas/api/auth/reset_password.php
require_once __DIR__ . '/../../conexao.php';
header('Content-Type: application/json');
$conn->set_charset('utf8mb4');

function insere_log($conn, $usuario_id, $user, $status, $mensagem) {
  @$stmt = $conn->prepare("INSERT INTO login_logs (usuario_id, user, status, ip_acesso, user_agent, mensagem)
                           VALUES (?, ?, ?, ?, ?, ?)");
  if ($stmt) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 250);
    $stmt->bind_param('isssss', $usuario_id, $user, $status, $ip, $ua, $mensagem);
    $stmt->execute();
  }
}

$body = json_decode(file_get_contents('php://input'), true);
$user = trim($body['user'] ?? '');
$token = trim($body['reset_token'] ?? '');
$pass  = (string)($body['password'] ?? '');

if ($user==='' || $token==='' || strlen($pass)<6){
  echo json_encode(['status'=>'err','msg'=>'Preencha os campos corretamente (mín. 6 caracteres).']); exit;
}

$stmt = $conn->prepare("SELECT id, user FROM usuarios WHERE user=? LIMIT 1");
$stmt->bind_param('s',$user);
$stmt->execute();
$u = $stmt->get_result()->fetch_assoc();
if(!$u){ echo json_encode(['status'=>'err','msg'=>'Token inválido']); exit; }

$q = $conn->prepare("SELECT * FROM password_resets
  WHERE user_id=? AND verified=1 AND used=0 AND expires_at>NOW()
  ORDER BY id DESC LIMIT 1");
$q->bind_param('i',$u['id']);
$q->execute();
$r = $q->get_result()->fetch_assoc();
if(!$r){ echo json_encode(['status'=>'err','msg'=>'Token expirado']); exit; }

if (!password_verify($token, $r['reset_token_hash'] ?? '')){
  echo json_encode(['status'=>'err','msg'=>'Token inválido']); exit;
}

// troca senha
$hash = password_hash($pass, PASSWORD_DEFAULT);
$up1 = $conn->prepare("UPDATE usuarios SET senha=? WHERE id=? LIMIT 1");
$up1->bind_param('si',$hash,$u['id']);
$up1->execute();

// invalida token
$up2 = $conn->prepare("UPDATE password_resets SET used=1 WHERE id=?");
$up2->bind_param('i',$r['id']);
$up2->execute();

insere_log($conn, $u['id'], $u['user'], 'sucesso', 'Senha redefinida');

echo json_encode(['status'=>'ok']);
