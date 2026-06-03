<?php
session_start();

require_once __DIR__ . '/conexao.php';
require_once __DIR__ . '/funcoes.php';

if (!isset($_SESSION['usuario'])) {
  header('Location: /gestor-de-contas/login.php'); exit();
}
$role = $_SESSION['nivel_acesso'] ?? '';
if (!in_array($role, ['admin', 'gestor'], true)) {
  header('Location: /gestor-de-contas/index.php'); exit();
}
$notificacoes_pendentes = $notificacoes_pendentes ?? 0;

$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Gerenciador de Contas – Usuários</title>

<link rel="stylesheet" href="/gestor-de-contas/style/styles.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.4.1/css/responsive.dataTables.min.css">

<style>
.dataTables_wrapper .top{display:flex;justify-content:space-between;align-items:center;margin:8px 0 6px}
.dataTables_wrapper .dataTables_filter label{display:flex;align-items:center;gap:.5rem;font-weight:600;color:#0b4a8f;margin:0}
.dataTables_wrapper .dataTables_filter input{height:36px;padding:0 10px;border:1px solid #cbd5e1;border-radius:6px;outline:none}
.dataTables_wrapper .dataTables_filter input:focus{border-color:#0b4a8f;box-shadow:0 0 0 2px rgba(11,74,143,.15)}
.dataTables_wrapper .bottom{display:flex;justify-content:space-between;align-items:center;margin-top:8px}
#table-users tbody tr:hover{background:#f6faff}

.badge-status{padding:4px 10px;border-radius:999px;font-weight:700;font-size:.75rem}
.badge-on{background:#16a34a;color:#fff}
.badge-off{background:#dc2626;color:#fff}

.btn{cursor:pointer;border:none;border-radius:8px;padding:8px 12px;font-weight:600;background:#0b4a8f;color:#fff}
.btn:hover{background:#093b73}
.btn:disabled{opacity:.6;cursor:not-allowed}
.btn-primary{background:#114ca3}
.btn-primary:hover{background:#0e3f88}
.btn-danger{background:#dc2626}
.btn-danger:hover{background:#b61f1f}
.btn-sm{padding:6px 10px;border-radius:7px;font-size:.92rem}
.btn-icon{display:inline-flex;align-items:center;gap:.4rem}
.table-actions{display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;margin:10px 0}

/* Modal */
.modal{position:fixed;inset:0;background:rgba(0,0,0,.35);display:none;align-items:center;justify-content:center;z-index:9999}
.modal.open{display:flex}
.modal-card{width:100%;max-width:680px;background:#fff;border-radius:14px;box-shadow:0 20px 60px rgba(0,0,0,.18);overflow:hidden}
.modal-header{display:flex;align-items:center;justify-content:space-between;padding:14px 18px;background:#0b4a8f;color:#fff}
.modal-body{padding:16px 18px}
.modal-footer{display:flex;justify-content:flex-end;gap:.5rem;padding:12px 18px;background:#f8fafc}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.form-row .full{grid-column:1 / -1}
.input{width:100%;padding:9px 10px;border:1px solid #cbd5e1;border-radius:8px}
.input:focus{border-color:#0b4a8f;outline:0;box-shadow:0 0 0 2px rgba(11,74,143,.12)}

/* Toasts */
.toast-container{position:fixed;right:20px;bottom:20px;z-index:9999;display:flex;flex-direction:column;gap:8px}
.toast{display:flex;align-items:center;gap:10px;color:#fff;border-radius:10px;padding:10px 12px;min-width:280px;box-shadow:0 10px 30px rgba(0,0,0,.12);animation:slideIn .18s ease-out}
.toast.success{background:#16a34a}
.toast.info{background:#1e40af}
.toast.error{background:#dc2626}
.toast .toast-close{margin-left:auto;background:transparent;border:none;color:inherit;font-size:16px;cursor:pointer;opacity:.9}
@keyframes slideIn{from{transform:translateY(10px);opacity:0}to{transform:translateY(0);opacity:1}}
</style>
</head>
<body>
<header><h1>Gerenciador de Contas - Usuários</h1></header>

<?php include __DIR__ . '/partials/sidebar.php'; ?>

<main>
<section class="contracts">
  <h2>Usuários Cadastrados</h2>

  <div id="toastContainer" class="toast-container" aria-live="polite" aria-atomic="true"></div>

  <div class="table-actions">
    <button id="btnNovo" class="btn btn-primary btn-sm btn-icon"><i class="fas fa-user-plus"></i> Novo usuário</button>
  </div>

  <table id="table-users" class="display nowrap" style="width:100%">
    <thead>
      <tr>
        <th>ID</th>
        <th>Nome</th>
        <th>Usuário</th>
        <th>Telefone</th>
        <th>Setor</th>
        <th>Cargo</th>
        <th>Nível</th>
        <th>Status</th>
        <th>Ações</th>
      </tr>
    </thead>
    <tbody></tbody>
  </table>
</section>
</main>

<!-- Modal: Criar/Editar -->
<div id="modalUser" class="modal" role="dialog" aria-modal="true" aria-labelledby="mTitle">
  <div class="modal-card">
    <div class="modal-header">
      <h3 id="mTitle">Novo usuário</h3>
      <button class="btn btn-sm" id="mClose" title="Fechar">✕</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="u_id" />
      <div class="form-row">
        <div><label>Nome</label><input id="u_nome" class="input" required></div>
        <div><label>Usuário (login)</label><input id="u_user" class="input" required></div>
        <div><label>Telefone</label><input id="u_tel" class="input"></div>
        <div><label>Setor</label><input id="u_setor" class="input"></div>
        <div><label>Cargo</label><input id="u_cargo" class="input"></div>
        <div>
          <label>Nível de acesso</label>
          <select id="u_nivel" class="input">
            <option value="usuario">Usuário</option>
            <option value="gestor">Gestor</option>
            <option value="admin">Administrador</option>
          </select>
        </div>
        <div>
          <label>Status</label>
          <select id="u_status" class="input">
            <option value="Ativado">Ativado</option>
            <option value="Desativado">Desativado</option>
          </select>
        </div>
        <div class="full" id="rowPass">
          <label>Senha </label>
          <input id="u_senha" class="input" type="password" autocomplete="new-password" placeholder="">
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn" id="mCancel">Cancelar</button>
      <button class="btn btn-primary" id="mSave">Salvar</button>
    </div>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.4.1/js/dataTables.responsive.min.js"></script>

<script>
// MENU LATERAL – abre/fecha o submenu "Contas"
document.addEventListener("DOMContentLoaded", () => {
  document.querySelectorAll(".submenu > a").forEach(el => {
    el.addEventListener("click", e => {
      e.preventDefault();
      const sub = el.parentElement.querySelector(".submenu-contas");
      if (sub) sub.classList.toggle("visible");
    });
  });
});
</script>


<script>
const CSRF = "<?= htmlspecialchars($csrf) ?>";

function showToast(msg, type='success', timeout=2600){
  const c = document.getElementById('toastContainer');
  const el = document.createElement('div');
  el.className = 'toast ' + type;
  el.innerHTML = `<span>${msg}</span><button class="toast-close">&times;</button>`;
  c.appendChild(el);
  const rm = ()=>{ if (el.parentNode) el.parentNode.removeChild(el); };
  el.querySelector('.toast-close').onclick = rm;
  setTimeout(rm, timeout);
}

let table;

$(function(){
  table = $('#table-users').DataTable({
    serverSide: true,
    processing: true,
    ajax: {
      url: '/gestor-de-contas/api/users_data.php',
      type: 'POST',
      dataSrc: function (json) {
        if (!json || typeof json.data === 'undefined') {
          showToast('Erro ao carregar usuários.', 'error', 3500); return [];
        }
        return json.data;
      },
      error: function(xhr){ console.error(xhr.responseText); showToast('Falha ao carregar usuários.', 'error', 3500); }
    },
    searching: true, searchDelay: 350, pageLength: 20, lengthChange: false, responsive: true, deferRender: true,
    dom: '<"top"fB>rt<"bottom"ip><"clear">',
    language: { url: "//cdn.datatables.net/plug-ins/1.13.4/i18n/pt-BR.json",
                search: "Pesquisar", searchPlaceholder: "Buscar" },
    columns: [
      { data: 'id' },
      { data: 'nome' },
      { data: 'user' },
      { data: 'telefone' },
      { data: 'setor' },
      { data: 'cargo' },
      { data: 'nivel_acesso' },
      { data: 'status', render: v => v==='Ativado'
            ? '<span class="badge-status badge-on">Ativado</span>'
            : '<span class="badge-status badge-off">Desativado</span>' },
      { data: null, orderable:false, render: row => `
          <button class="btn btn-sm btn-icon" onclick="openEdit(${row.id})"><i class="fas fa-edit"></i> Editar</button>
          <button class="btn btn-sm btn-icon" onclick="toggleUser(${row.id})"><i class="fas fa-toggle-on"></i> ${row.status==='Ativado'?'Desativar':'Ativar'}</button>
          <button class="btn btn-danger btn-sm btn-icon" onclick="removeUser(${row.id})"><i class="fas fa-trash"></i> Excluir</button>
      ` }
    ],
    order: [[0,'desc']]
  });
});

// Modal helpers
const modal = document.getElementById('modalUser');
const mTitle = document.getElementById('mTitle');
const mClose = document.getElementById('mClose');
const mCancel = document.getElementById('mCancel');
const mSave = document.getElementById('mSave');
function openModal(){ modal.classList.add('open'); }
function closeModal(){ modal.classList.remove('open'); }

document.getElementById('btnNovo').onclick = ()=>{
  mTitle.textContent = 'Novo usuário';
  document.getElementById('u_id').value = '';
  document.getElementById('u_nome').value = '';
  document.getElementById('u_user').value = '';
  document.getElementById('u_tel').value = '';
  document.getElementById('u_setor').value = '';
  document.getElementById('u_cargo').value = '';
  document.getElementById('u_nivel').value = 'usuario';
  document.getElementById('u_status').value = 'Ativado';
  document.getElementById('u_senha').value = '';
  document.getElementById('rowPass').style.display = 'block';
  openModal();
};
mClose.onclick = mCancel.onclick = closeModal;

async function openEdit(id){
  const r = await fetch('/gestor-de-contas/api/users_data.php?one='+id);
  const j = await r.json();
  if (!j || !j.user) { showToast('Usuário não encontrado.', 'error'); return; }
  mTitle.textContent = 'Editar usuário';
  document.getElementById('u_id').value = j.user.id;
  document.getElementById('u_nome').value = j.user.nome || '';
  document.getElementById('u_user').value = j.user.user || '';
  document.getElementById('u_tel').value  = j.user.telefone || '';
  document.getElementById('u_setor').value= j.user.setor || '';
  document.getElementById('u_cargo').value= j.user.cargo || '';
  document.getElementById('u_nivel').value= j.user.nivel_acesso || 'usuario';
  document.getElementById('u_status').value= j.user.status || 'Ativado';
  document.getElementById('u_senha').value = '';
  document.getElementById('rowPass').style.display = 'block';
  openModal();
}

mSave.onclick = async ()=>{
  const payload = {
    id: document.getElementById('u_id').value || null,
    nome: document.getElementById('u_nome').value.trim(),
    user: document.getElementById('u_user').value.trim(),
    telefone: document.getElementById('u_tel').value.trim(),
    setor: document.getElementById('u_setor').value.trim(),
    cargo: document.getElementById('u_cargo').value.trim(),
    nivel_acesso: document.getElementById('u_nivel').value,
    status: document.getElementById('u_status').value,
    senha: document.getElementById('u_senha').value,
    csrf_token: CSRF
  };
  if (!payload.nome || !payload.user) { showToast('Nome e usuário são obrigatórios.', 'info'); return; }

  const res = await fetch('/gestor-de-contas/api/user_save.php', {
    method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(payload)
  });
  const j = await res.json();
  if (!res.ok || j.status!=='ok'){ showToast(j.message || 'Falha ao salvar.', 'error', 3500); return; }

  showToast('Usuário salvo.', 'success');
  closeModal(); table.ajax.reload(null,false);
};

async function toggleUser(id){
  const res = await fetch('/gestor-de-contas/api/user_toggle.php',{method:'POST',headers:{'Content-Type':'application/json'},
    body: JSON.stringify({id, csrf_token: CSRF})
  });
  const j = await res.json();
  if (!res.ok || j.status!=='ok'){ showToast(j.message || 'Falha ao alterar status.', 'error'); return; }
  showToast('Status atualizado.', 'success'); table.ajax.reload(null,false);
}

async function resetPass(id){
  if (!confirm('Gerar nova senha temporária para este usuário?')) return;
  const res = await fetch('/gestor-de-contas/api/user_reset_password.php',{method:'POST',headers:{'Content-Type':'application/json'},
    body: JSON.stringify({id, csrf_token: CSRF})
  });
  const j = await res.json();
  if (!res.ok || j.status!=='ok'){ showToast(j.message || 'Falha ao resetar senha.', 'error'); return; }
  showToast('Senha temporária: ' + j.temp_password, 'info', 6000);
}

async function removeUser(id){
  if (!confirm('Confirmar exclusão deste usuário?')) return;
  const res = await fetch('/gestor-de-contas/api/user_delete.php',{method:'POST',headers:{'Content-Type':'application/json'},
    body: JSON.stringify({id, csrf_token: CSRF})
  });
  const j = await res.json();
  if (!res.ok || j.status!=='ok'){ showToast(j.message || 'Falha ao excluir.', 'error'); return; }
  showToast('Usuário excluído.', 'success'); table.ajax.reload(null,false);
}
</script>
</body>
</html>
