<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors','0'); error_reporting(E_ALL);

try{
  if (!in_array($_SESSION['nivel_acesso'] ?? '', ['admin','gestor'], true)) {
    http_response_code(403); echo json_encode(['status'=>'error','message'=>'Sem permissão']); exit;
  }

  $p = json_decode(file_get_contents('php://input'), true);
  if (!hash_equals($_SESSION['csrf_token'] ?? '', $p['csrf_token'] ?? '')) {
    http_response_code(403); echo json_encode(['status'=>'error','message'=>'CSRF inválido']); exit;
  }

  $id   = isset($p['id']) && $p['id']!=='' ? (int)$p['id'] : null;
  $nome = trim($p['nome'] ?? '');
  $user = trim($p['user'] ?? '');
  $tel  = trim($p['telefone'] ?? '');
  $setor= trim($p['setor'] ?? '');
  $cargo= trim($p['cargo'] ?? '');
  $nivel= trim($p['nivel_acesso'] ?? 'usuario'); // valores: usuario | gestor | admin
  $status= trim($p['status'] ?? 'Ativado');      // 'Ativado'|'Desativado'
  $senha= trim($p['senha'] ?? '');

  if ($nome==='' || $user==='') throw new Exception('Nome e usuário são obrigatórios.');

  require_once __DIR__ . '/../config/db.php';
  $db = db();

  // valida usuario único
  if ($id) {
    $sql = "SELECT COUNT(*) c FROM usuarios WHERE `user`=? AND id<>?";
    $stmt = $db->prepare($sql); if(!$stmt) throw new Exception($db->error.' | '.$sql);
    $stmt->bind_param('si',$user,$id);
  } else {
    $sql = "SELECT COUNT(*) c FROM usuarios WHERE `user`=?";
    $stmt = $db->prepare($sql); if(!$stmt) throw new Exception($db->error.' | '.$sql);
    $stmt->bind_param('s',$user);
  }
  $stmt->execute(); $stmt->bind_result($c); $stmt->fetch(); $stmt->close();
  if ($c>0) throw new Exception('Nome de usuário já existe.');

  if ($id) {
    if ($senha!=='') {
      $hash = password_hash($senha, PASSWORD_DEFAULT);
      $sql = "UPDATE usuarios
              SET nome=?,`user`=?,telefone=?,setor=?,cargo=?,nivel_acesso=?,status=?,senha=?
              WHERE id=?";
      $stmt=$db->prepare($sql); if(!$stmt) throw new Exception($db->error.' | '.$sql);
      $stmt->bind_param('ssssssssi',$nome,$user,$tel,$setor,$cargo,$nivel,$status,$hash,$id);
    } else {
      $sql = "UPDATE usuarios
              SET nome=?,`user`=?,telefone=?,setor=?,cargo=?,nivel_acesso=?,status=?
              WHERE id=?";
      $stmt=$db->prepare($sql); if(!$stmt) throw new Exception($db->error.' | '.$sql);
      $stmt->bind_param('sssssssi',$nome,$user,$tel,$setor,$cargo,$nivel,$status,$id);
    }
    $ok=$stmt->execute(); $stmt->close(); if(!$ok) throw new Exception('Falha ao atualizar.');
  } else {
    if ($senha==='') $senha = bin2hex(random_bytes(4)); // senha inicial opcional
    $hash = password_hash($senha, PASSWORD_DEFAULT);
    $sql = "INSERT INTO usuarios (nome,`user`,telefone,setor,cargo,nivel_acesso,status,senha,reg_date)
            VALUES (?,?,?,?,?,?,?,?,NOW())";
    $stmt=$db->prepare($sql); if(!$stmt) throw new Exception($db->error.' | '.$sql);
    $stmt->bind_param('ssssssss',$nome,$user,$tel,$setor,$cargo,$nivel,$status,$hash);
    $ok=$stmt->execute(); $stmt->close(); if(!$ok) throw new Exception('Falha ao inserir.');
  }

  echo json_encode(['status'=>'ok']);

} catch(Throwable $e){
  http_response_code(400);
  echo json_encode(['status'=>'error','message'=>$e->getMessage()]);
}
