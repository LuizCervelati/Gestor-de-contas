<?php
// /gestor-de-contas/api/auth/verify_identity.php
require_once __DIR__ . '/../../conexao.php';
header('Content-Type: application/json');
$conn->set_charset('utf8mb4');

function insere_log($conn, $usuario_id, $user, $status, $mensagem) {
  // se você criou a tabela login_logs (do nosso passo anterior), loga:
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
$cpf  = preg_replace('/\D/','', $body['cpf'] ?? '');
$dn   = trim($body['data_nasc'] ?? ''); // 25/01/1997 ou 1997-01-25

if ($user==='' || $cpf==='' || $dn===''){
  echo json_encode(['status'=>'err','msg'=>'Preencha usuário, CPF e data de nascimento.']); exit;
}
if (strpos($dn,'/')!==false){ [$d,$m,$y] = explode('/',$dn); $dn = sprintf('%04d-%02d-%02d', $y, $m, $d); }

// busca usuário
$stmt = $conn->prepare("SELECT id, user, cpf, data_nasc, status FROM usuarios WHERE user=? LIMIT 1");
$stmt->bind_param('s',$user);
$stmt->execute();
$u = $stmt->get_result()->fetch_assoc();
if(!$u){ echo json_encode(['status'=>'err','msg'=>'Usuário não encontrado']); exit; }
if (!in_array(strtolower($u['status']), ['ativado','ativo','1'])) {
  echo json_encode(['status'=>'err','msg'=>'Usuário inativo']); exit;
}

// rate-limit: 5 tentativas / 10 min p/ user + IP
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$rl = $conn->prepare("SELECT COUNT(*) c
  FROM password_resets
  WHERE user_id=? AND method='cpf' AND created_at > (NOW() - INTERVAL 10 MINUTE) AND ip=?");
$rl->bind_param('is', $u['id'], $ip);
$rl->execute();
$tentativas = (int)$rl->get_result()->fetch_assoc()['c'];
if ($tentativas >= 5){
  insere_log($conn, $u['id'], $u['user'], 'falha', 'Rate limit (CPF)');
  echo json_encode(['status'=>'err','msg'=>'Muitas tentativas. Aguarde alguns minutos.']); exit;
}

// confere dados
$dbCpf = preg_replace('/\D/','', $u['cpf'] ?? '');
if ($dbCpf==='' || $u['data_nasc']==''){
  echo json_encode(['status'=>'err','msg'=>'Dados não disponíveis. Contate o TI.']); exit;
}

if ($dbCpf !== $cpf || substr($u['data_nasc'],0,10) !== substr($dn,0,10)){
  // registra tentativa (não verificada)
  $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 250);
  $ins = $conn->prepare("INSERT INTO password_resets (user_id,method,expires_at,ip,user_agent,verified)
                         VALUES (?,?,DATE_ADD(NOW(), INTERVAL 5 MINUTE),?, ?, 0)");
  $m='cpf'; $ins->bind_param('isss',$u['id'],$m,$ip,$ua); $ins->execute();
  insere_log($conn, $u['id'], $u['user'], 'falha', 'CPF/data não conferem');
  echo json_encode(['status'=>'err','msg'=>'Dados não conferem.']); exit;
}

// ok → emite reset_token (30 min) e marca verified=1
$token = bin2hex(random_bytes(32));
$tokenHash = password_hash($token, PASSWORD_DEFAULT);
$ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 250);
$ins = $conn->prepare("INSERT INTO password_resets (user_id,method,reset_token_hash,expires_at,ip,user_agent,verified)
                       VALUES (?,?,?,?,?,?,1)");
$m='cpf'; $expira = date('Y-m-d H:i:s', time()+30*60);
$ins->bind_param('issssss',$u['id'],$m,$tokenHash,$expira,$ip,$ua);
$ins->execute();

insere_log($conn, $u['id'], $u['user'], 'sucesso', 'Identidade validada (CPF)');

echo json_encode(['status'=>'ok','reset_token'=>$token,'user_id'=>$u['id']]);
