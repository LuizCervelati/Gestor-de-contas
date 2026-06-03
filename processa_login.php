<?php
// /gestor-de-contas/processa_login.php
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: /gestor-de-contas/login.php'); exit();
}

require_once __DIR__ . '/conexao.php';
if (method_exists($conn, 'set_charset')) { $conn->set_charset('utf8mb4'); }

// --------- Parâmetros ----------
const MAX_FAILS  = 5;   // tentativas falhas permitidas
const WINDOW_MIN = 10;  // janela de rate limit (min)

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 250);

// --------- Helpers ----------
function ensure_login_logs_table(mysqli $conn): void {
  $sql = "CREATE TABLE IF NOT EXISTS login_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            usuario_id INT NULL,
            `user` VARCHAR(60) NULL,
            status ENUM('sucesso','falha') NOT NULL,
            ip_acesso VARCHAR(45) NULL,
            user_agent VARCHAR(255) NULL,
            mensagem VARCHAR(255) NULL,
            data_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_user_time (`user`, data_hora),
            INDEX idx_ip_time (ip_acesso, data_hora)
          ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
  @$conn->query($sql);
}
function log_login(mysqli $conn, ?int $usuario_id, ?string $user, string $status, string $msg, string $ip, string $ua): void {
  $stmt = $conn->prepare("INSERT INTO login_logs (usuario_id, `user`, status, ip_acesso, user_agent, mensagem)
                          VALUES (?, ?, ?, ?, ?, ?)");
  if ($stmt) {
    $stmt->bind_param('isssss', $usuario_id, $user, $status, $ip, $ua, $msg);
    $stmt->execute(); $stmt->close();
  }
}
function is_active_user(array $u): bool {
  // Seu schema usa `status` (varchar): “Ativado”, “Ativo”, “1”, etc.
  $s = mb_strtolower((string)($u['status'] ?? ''), 'UTF-8');
  return $s === '' || in_array($s, ['ativado','ativo','1','on'], true);
}
function col_exists(mysqli $conn, string $table, string $col): bool {
  $table = $conn->real_escape_string($table);
  $col   = $conn->real_escape_string($col);
  $q = $conn->query("SHOW COLUMNS FROM `$table` LIKE '$col'");
  return $q && $q->num_rows > 0;
}

// --------- Inputs ----------
$user = trim($_POST['user'] ?? '');
$pass = (string)($_POST['senha'] ?? '');
if ($user === '' || $pass === '') {
  header('Location: /gestor-de-contas/login.php?erro=usuario'); exit();
}

// --------- Tabela de logs ----------
ensure_login_logs_table($conn);

// --------- Busca usuário (sem `ativo`) ----------
$sqlUser = "SELECT id, `user`, senha, nivel_acesso, status
            FROM usuarios
            WHERE TRIM(`user`) = TRIM(?)
            LIMIT 1";
$stmt = $conn->prepare($sqlUser);
if (!$stmt) {
  error_log('prepare usuarios falhou: ' . $conn->error);
  header('Location: /gestor-de-contas/login.php?erro=usuario'); exit();
}
$stmt->bind_param('s', $user);
$stmt->execute();
$res = $stmt->get_result();
$u   = $res ? $res->fetch_assoc() : null;
$stmt->close();

if (!$u) {
  log_login($conn, null, $user, 'falha', 'usuario_inexistente', $ip, $ua);
  header('Location: /gestor-de-contas/login.php?erro=usuario'); exit();
}

// --------- Rate-limit (INTERVAL sem placeholder) ----------
$win  = (int)WINDOW_MIN;

$rlUser = $conn->prepare("SELECT COUNT(*) AS c FROM login_logs
    WHERE `user` = ? AND status = 'falha'
      AND data_hora > (NOW() - INTERVAL $win MINUTE)");
if (!$rlUser) {
  error_log('Rate-limit (user) prepare failed: ' . $conn->error);
  $cFalhasPorUser = 0;
} else {
  $rlUser->bind_param('s', $u['user']);
  $rlUser->execute();
  $resUser = $rlUser->get_result();
  $cFalhasPorUser = $resUser ? (int)$resUser->fetch_assoc()['c'] : 0;
  $rlUser->close();
}

$rlIp = $conn->prepare("SELECT COUNT(*) AS c FROM login_logs
    WHERE ip_acesso = ? AND status = 'falha'
      AND data_hora > (NOW() - INTERVAL $win MINUTE)");
if (!$rlIp) {
  error_log('Rate-limit (ip) prepare failed: ' . $conn->error);
  $cFalhasPorIp = 0;
} else {
  $rlIp->bind_param('s', $ip);
  $rlIp->execute();
  $resIp = $rlIp->get_result();
  $cFalhasPorIp = $resIp ? (int)$resIp->fetch_assoc()['c'] : 0;
  $rlIp->close();
}

if ($cFalhasPorUser >= MAX_FAILS || $cFalhasPorIp >= 20) {
  log_login($conn, (int)$u['id'], $u['user'], 'falha', 'rate_limit', $ip, $ua);
  header('Location: /gestor-de-contas/login.php?erro=senha'); exit();
}

// --------- Verifica “ativo” via `status` ----------
if (!is_active_user($u)) {
  log_login($conn, (int)$u['id'], $u['user'], 'falha', 'usuario_inativo', $ip, $ua);
  header('Location: /gestor-de-contas/login.php?erro=inativo'); exit();
}

// --------- Verifica senha ----------
$hash = (string)($u['senha'] ?? '');
$ok = false;

// Se vier hash moderno (bcrypt/argon), usa password_verify normalmente
$info = password_get_info($hash);
if (($info['algo'] ?? 0) !== 0) {
  $ok = password_verify($pass, $hash);
} else {
  // se não parecer hash (legado), aceita igualdade simples e já re-hash
  if (hash_equals($hash, $pass)) $ok = true;
}

if (!$ok) {
  log_login($conn, (int)$u['id'], $u['user'], 'falha', 'senha_incorreta', $ip, $ua);
  header('Location: /gestor-de-contas/login.php?erro=senha'); exit();
}

// --------- Rehash se necessário ----------
if (password_get_info($hash)['algo'] === 0 || password_needs_rehash($hash, PASSWORD_DEFAULT)) {
  $novo = password_hash($pass, PASSWORD_DEFAULT);
  $up = $conn->prepare("UPDATE usuarios SET senha=? WHERE id=? LIMIT 1");
  if ($up) {
    $uid = (int)$u['id'];
    $up->bind_param('si', $novo, $uid);
    $up->execute(); $up->close();
  }
}

// --------- Login OK ----------
session_regenerate_id(true);
$_SESSION['usuario']      = $u['user'];
$_SESSION['nivel_acesso'] = $u['nivel_acesso'] ?? 'usuario';
$_SESSION['user_id']      = (int)$u['id'];

// Atualiza último login, se a coluna existir
if (col_exists($conn, 'usuarios', 'ultimo_login')) {
  $uid = (int)$u['id'];
  @$conn->query("UPDATE usuarios SET ultimo_login = NOW() WHERE id = {$uid}");
}

log_login($conn, (int)$u['id'], $u['user'], 'sucesso', 'login_ok', $ip, $ua);
header('Location: /gestor-de-contas/index.php'); exit();
