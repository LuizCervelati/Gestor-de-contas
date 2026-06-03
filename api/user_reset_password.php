<?php
session_start(); header('Content-Type: application/json; charset=utf-8');
try{
  if (!in_array($_SESSION['nivel_acesso'] ?? '', ['admin','gestor'], true)) throw new Exception('noauth');
  $p = json_decode(file_get_contents('php://input'), true);
  if (!hash_equals($_SESSION['csrf_token'] ?? '', $p['csrf_token'] ?? '')) throw new Exception('csrf');
  $id = (int)($p['id'] ?? 0); if (!$id) throw new Exception('id');

  $temp = bin2hex(random_bytes(4));
  $hash = password_hash($temp, PASSWORD_DEFAULT);

  require_once __DIR__ . '/../config/db.php';
  $db = db();

  $sql="UPDATE usuarios SET senha=? WHERE id=?";
  $stmt=$db->prepare($sql); if(!$stmt) throw new Exception($db->error.' | '.$sql);
  $stmt->bind_param('si',$hash,$id); $ok=$stmt->execute(); $stmt->close(); if(!$ok) throw new Exception('dbfail');

  echo json_encode(['status'=>'ok','temp_password'=>$temp]);
} catch(Throwable $e){ http_response_code(400); echo json_encode(['status'=>'error','message'=>$e->getMessage()]); }
