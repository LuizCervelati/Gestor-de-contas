<?php
// /gestor-de-contas/api/auth/request_code.php
require_once __DIR__ . '/../../conexao.php';
header('Content-Type: application/json');
$conn->set_charset('utf8mb4');

$body = json_decode(file_get_contents('php://input'), true);
$identifier = trim($body['identifier'] ?? ''); // user OU email
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 250);

if ($identifier === '') { echo json_encode(['status'=>'err','msg'=>'Informe usuário ou e-mail']); exit; }

// busca user
$stmt = $conn->prepare("SELECT id, user, email, status FROM usuarios WHERE user=? OR email=? LIMIT 1");
$stmt->bind_param('ss', $identifier, $identifier);
$stmt->execute();
$u = $stmt->get_result()->fetch_assoc();
if (!$u) { echo json_encode(['status'=>'ok']); exit; } // não revela
if (!in_array(strtolower($u['status']), ['ativado','ativo','1'])) { echo json_encode(['status'=>'ok']); exit; }

if (empty($u['email'])) { echo json_encode(['status'=>'err','msg'=>'Sua conta não tem e-mail cadastrado. Use CPF + Data de Nasc.']); exit; }

// rate-limit simples: 1 pedido/minuto por usuário
$check = $conn->prepare("SELECT COUNT(*) c FROM password_resets WHERE user_id=? AND created_at > (NOW() - INTERVAL 1 MINUTE)");
$check->bind_param('i', $u['id']);
$check->execute();
$rl = (int)$check->get_result()->fetch_assoc()['c'];
if ($rl > 0) { echo json_encode(['status'=>'err','msg'=>'Aguarde um minuto para pedir novo código.']); exit; }

// gera código 6 dígitos + armazena hash
$code   = random_int(100000, 999999);
$hash   = password_hash((string)$code, PASSWORD_DEFAULT);
$expira = date('Y-m-d H:i:s', time()+10*60); // 10 min

$ins = $conn->prepare("INSERT INTO password_resets (user_id,method,code_hash,expires_at,ip,user_agent) VALUES (?,?,?,?,?,?)");
$method = 'email';
$ins->bind_param('isssss', $u['id'], $method, $hash, $expira, $ip, $ua);
$ins->execute();

// TODO: enviar e-mail de verdade
// enviar_email($u['email'], 'Código para redefinição', "Seu código é: $code (expira em 10 min)");
//
// Por enquanto só retorno "enviado"
echo json_encode(['status'=>'ok','sent'=>true]);
// Em dev você pode ver o código no log do servidor se quiser
