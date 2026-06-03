<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
if (!isset($_SESSION['usuario'])) {
    http_response_code(401);
    echo json_encode(['error' => true, 'message' => 'Não autenticado.']);
    exit;
}
if (!in_array($_SESSION['nivel_acesso'] ?? '', ['admin', 'gestor'], true)) {
    http_response_code(403);
    echo json_encode(['error' => true, 'message' => 'Sem permissão.']);
    exit;
}
ini_set('display_errors','0'); error_reporting(E_ALL);

try {
  require_once __DIR__ . '/../config/db.php';
  $db = db();

  // GET one user (para editar)
  if (isset($_GET['one'])) {
    $id = (int)$_GET['one'];
    $sql = "SELECT id,nome,`user`,telefone,setor,cargo,status,nivel_acesso
            FROM usuarios WHERE id=?";
    $stmt = $db->prepare($sql);
    if (!$stmt) throw new Exception($db->error);
    $stmt->bind_param('i',$id);
    $stmt->execute();
    $stmt->bind_result($id,$nome,$user,$tel,$setor,$cargo,$status,$nivel);
    $u=null; if ($stmt->fetch()) {
      $u=['id'=>$id,'nome'=>$nome,'user'=>$user,'telefone'=>$tel,'setor'=>$setor,'cargo'=>$cargo,
          'status'=>$status,'nivel_acesso'=>$nivel];
    }
    $stmt->close();
    echo json_encode(['user'=>$u]); exit;
  }

  // DataTables
  $draw   = (int)($_POST['draw'] ?? 0);
  $start  = max(0,(int)($_POST['start'] ?? 0));
  $length = (int)($_POST['length'] ?? 20);
  if ($length<=0) $length=20;
  $search = trim($_POST['search']['value'] ?? '');

  $clientColIdx = (int)($_POST['order'][0]['column'] ?? 0);
  $clientDir    = (($_POST['order'][0]['dir'] ?? 'desc')==='asc') ? 'ASC':'DESC';

  $cols = ['id','nome','user','telefone','setor','cargo','nivel_acesso','status'];
  $orderCol = $cols[$clientColIdx] ?? 'id';

  // total
  $r = $db->query("SELECT COUNT(*) c FROM usuarios");
  $recordsTotal = (int)$r->fetch_assoc()['c']; $r->free();

  // filtro
  $where=''; $types=''; $params=[];
  if ($search!=='') {
    $where = " WHERE (id LIKE ? OR nome LIKE ? OR `user` LIKE ? OR telefone LIKE ? OR setor LIKE ?
                    OR cargo LIKE ? OR nivel_acesso LIKE ? OR status LIKE ?)";
    $like="%$search%";
    $params=[$like,$like,$like,$like,$like,$like,$like,$like];
    $types ='ssssssss';
  }

  // filtrado
  if ($where) {
    $stmt = $db->prepare("SELECT COUNT(*) c FROM usuarios $where");
    if (!$stmt) throw new Exception($db->error);
    $stmt->bind_param($types, ...$params);
    $stmt->execute(); $stmt->bind_result($recordsFiltered); $stmt->fetch(); $stmt->close();
  } else $recordsFiltered=$recordsTotal;

  // dados
  $sql = "SELECT ".implode(',',$cols)." FROM usuarios $where ORDER BY $orderCol $clientDir LIMIT ? OFFSET ?";
  $stmt = $db->prepare($sql);
  if (!$stmt) throw new Exception($db->error);
  if ($where) {
    $types2=$types.'ii'; $params2=array_merge($params,[$length,$start]);
    $stmt->bind_param($types2, ...$params2);
  } else {
    $stmt->bind_param('ii',$length,$start);
  }
  $stmt->execute();
  $stmt->bind_result($id,$nome,$user,$tel,$setor,$cargo,$nivel,$status);

  $data=[];
  while ($stmt->fetch()) {
    $data[]=['id'=>$id,'nome'=>$nome,'user'=>$user,'telefone'=>$tel,'setor'=>$setor,
             'cargo'=>$cargo,'nivel_acesso'=>$nivel,'status'=>$status];
  }
  $stmt->close();

  echo json_encode([
    'draw'=>$draw,'recordsTotal'=>$recordsTotal,'recordsFiltered'=>$recordsFiltered,'data'=>$data
  ], JSON_UNESCAPED_UNICODE);

} catch(Throwable $e){
  http_response_code(500);
  echo json_encode(['error'=>true,'message'=>$e->getMessage()]);
}
