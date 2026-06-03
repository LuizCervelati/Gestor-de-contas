<?php
// /gestor-de-contas/setores/auditoria.php
session_start();
if (!isset($_SESSION['usuario'])) {
    header('Location: /gestor-de-contas/login.php');
    exit();
}

require_once __DIR__ . '/../conexao.php';
require_once __DIR__ . '/../funcoes.php';

$notificacoes_pendentes = $notificacoes_pendentes ?? 0;

// CSRF
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Auditoria - Gerenciador de Contas</title>

<!-- CSS do projeto (ABSOLUTO) -->
<link rel="stylesheet" href="/gestor-de-contas/style/styles.css">

<!-- FontAwesome (icons) -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

<!-- DataTables -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.4.1/css/responsive.dataTables.min.css">

<style>
/* DataTables layout */
.dataTables_wrapper .top{
    display:flex;justify-content:flex-end;align-items:center;margin:8px 0 6px;
}
.dataTables_wrapper .dataTables_filter label{
    display:flex;align-items:center;gap:.5rem;font-weight:600;color:#0b4a8f;margin:0;
}
.dataTables_wrapper .dataTables_filter input{
    height:36px;padding:0 10px;border:1px solid #cbd5e1;border-radius:6px;outline:none;
}
.dataTables_wrapper .dataTables_filter input:focus{
    border-color:#0b4a8f;box-shadow:0 0 0 2px rgba(11,74,143,.15);
}
.dataTables_wrapper .bottom{
    display:flex;justify-content:space-between;align-items:center;margin-top:8px;
}
#tabela-auditoria tbody tr:hover{background:#f6faff}
.dataTables_wrapper .dt-buttons{display:none!important}

/* Barra de ações */
.table-actions{
    display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;margin:10px 0;
}
.checkbox-cell{text-align:center}

/* Botões */
.btn{
    cursor:pointer;border:none;border-radius:8px;padding:8px 12px;font-weight:600;
    background:#0b4a8f;color:#fff;
}
.btn:hover{background:#093b73}
.btn:disabled{opacity:.6;cursor:not-allowed}
.btn-secondary{background:#0b4a8f}
.btn-primary{background:#114ca3}
.btn-primary:hover{background:#0e3f88}
.btn-sm{padding:6px 10px;border-radius:7px;font-size:.92rem}

/* Dropdown */
.dropdown{position:relative}
.dropdown-toggle{display:flex;align-items:center;gap:.5rem}
.dropdown-caret{font-size:.8rem;opacity:.8}
.dropdown-menu{
    position:absolute;top:110%;left:0;min-width:180px;display:none;background:#fff;
    border:1px solid #e5e7eb;border-radius:10px;box-shadow:0 10px 30px rgba(0,0,0,.08);
    padding:6px;z-index:20;
}
.dropdown-menu a{
    display:block;padding:8px 10px;border-radius:8px;color:#0b4a8f;
    text-decoration:none;font-weight:600;
}
.dropdown-menu a:hover{background:#f1f5f9}
.dropdown.open .dropdown-menu{display:block}
#destinoLabel{font-weight:700;color:#0b4a8f}

/* REMOVE o ícone de + da coluna do checkbox no modo responsivo */
table.dataTable.dtr-inline.collapsed > tbody > tr > td.checkbox-cell:before,
table.dataTable.dtr-inline.collapsed > tbody > tr > th.checkbox-cell:before {
    content:'' !important;
    display:none !important;
    background:none !important;
    border:none !important;
    box-shadow:none !important;
}

/* Toasts */
.toast-container{
    position:fixed;right:20px;bottom:20px;z-index:9999;
    display:flex;flex-direction:column;gap:8px;
}
.toast{
    display:flex;align-items:center;gap:10px;color:#fff;border-radius:10px;
    padding:10px 12px;min-width:260px;
    box-shadow:0 10px 30px rgba(0,0,0,.12);animation:slideIn .18s ease-out;
}
.toast.success{background:#16a34a}
.toast.info{background:#1e40af}
.toast.error{background:#dc2626}
.toast .toast-close{
    margin-left:auto;background:transparent;border:none;color:inherit;
    font-size:16px;cursor:pointer;opacity:.9;
}
@keyframes slideIn{
    from{transform:translateY(10px);opacity:0}
    to{transform:translateY(0);opacity:1}
}

/* Badges de situação */
.badge{
    display:inline-block;
    padding:4px 8px;
    border-radius:6px;
    font-size:0.85rem;
    font-weight:bold;
    color:#fff;
}
.badge-success  { background:#16a34a; }  /* verde */
.badge-warning  { background:#f59e0b; }  /* amarelo */
.badge-danger   { background:#dc2626; }  /* vermelho */
.badge-secondary{ background:#6b7280; }  /* cinza */
</style>
</head>
<body>
<header><h1>Gerenciador de Contas</h1></header>

<?php include __DIR__ . '/../partials/sidebar.php'; ?>

<main>
  <section class="contracts">
    <h2>Contas – Auditoria</h2>

    <div id="toastContainer" class="toast-container" aria-live="polite" aria-atomic="true"></div>

    <div class="table-actions">
      <div class="dropdown" id="destinoDropdown">
        <button type="button" class="btn btn-secondary btn-sm dropdown-toggle" id="dropdownSetorButton" aria-haspopup="true" aria-expanded="false">
          <i class="fas fa-layer-group"></i> Escolha o setor <span class="dropdown-caret">▾</span>
        </button>
        <div class="dropdown-menu" role="menu" aria-labelledby="dropdownSetorButton">
          <a href="#" data-value="faturamento"><i class="fas fa-file-invoice-dollar"></i> Faturamento</a>
          <a href="#" data-value="same"><i class="fas fa-archive"></i> Same</a>
        </div>
      </div>

      <span id="destinoLabel">Destino: nenhum</span>

      <button id="btnEnviar" class="btn btn-primary btn-sm" type="button" title="Enviar contas selecionadas">
        <i class="fas fa-paper-plane"></i> Enviar
      </button>

      <label style="margin-left:12px">
        <input type="checkbox" id="check-all"> Selecionar todos (página)
      </label>

      <input type="hidden" id="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
      <input type="hidden" id="origem" value="auditoria">
      <input type="hidden" id="destino" value="">
    </div>

    <table id="tabela-auditoria" class="display nowrap" style="width:100%">
      <thead>
        <tr>
          <th class="checkbox-cell">✓</th>
          <th>Atendimento</th>
          <th>Nome do Paciente</th>
          <th>Leito</th>
          <th>Médico</th>
          <th>Convênio</th>
          <th>Dt Internação</th>
          <th>Dt Alta</th>
          <th>Situação</th> <!-- NOVA COLUNA -->
        </tr>
      </thead>
      <tbody></tbody>
    </table>
  </section>
</main>

<!-- JS -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.4.1/js/dataTables.responsive.min.js"></script>

<script>
fetch('/gestor-de-contas/api/atualizar_status.php').catch(() => {});

// Submenu lateral
document.addEventListener("DOMContentLoaded", function() {
  document.querySelectorAll(".submenu > a").forEach(function(el){
    el.addEventListener("click", function(e){
      e.preventDefault();
      const sub = this.parentElement.querySelector(".submenu-contas");
      if (sub) sub.classList.toggle("visible");
    });
  });
});


// Dropdown
const dropdown = document.getElementById('destinoDropdown');
const destinoInput = document.getElementById('destino');
const destinoLabel = document.getElementById('destinoLabel');

dropdown.querySelector('.dropdown-toggle').addEventListener('click', (e)=>{
  e.stopPropagation();
  dropdown.classList.toggle('open');
});
dropdown.querySelectorAll('.dropdown-menu a').forEach(a=>{
  a.addEventListener('click', (e)=>{
    e.preventDefault();
    const val = a.getAttribute('data-value');
    destinoInput.value = val;
    destinoLabel.textContent = 'Destino: ' + val;
    dropdown.classList.remove('open');
    showToast('Destino selecionado: ' + val, 'info', 1800);
  });
});
document.addEventListener('click', (e)=>{
  if (!dropdown.contains(e.target)) dropdown.classList.remove('open');
});

// Toast
function showToast(msg, type='success', timeout=2500){
  const ctn = document.getElementById('toastContainer');
  const el = document.createElement('div');
  el.className = 'toast ' + type;
  el.innerHTML = `<span>${msg}</span><button class="toast-close" aria-label="Fechar">&times;</button>`;
  ctn.appendChild(el);
  const remove = ()=>{ if (el.parentNode) el.parentNode.removeChild(el); };
  el.querySelector('.toast-close').addEventListener('click', remove);
  setTimeout(remove, timeout);
}

// DataTables (ABSOLUTE API PATHS)
const selected = new Set();
let table;

$(function(){
  table = $('#tabela-auditoria').DataTable({
    serverSide: true,
    processing: true,
    ajax: {
      url: '/gestor-de-contas/api/setor_data.php',
      type: 'POST',
      data: function(d){ d.setor = 'auditoria'; },
      dataSrc: function (json) {
        if (!json || typeof json.data === 'undefined') {
          console.error('DT JSON inválido:', json);
          showToast('Resposta inválida do servidor.', 'error', 4000);
          return [];
        }
        return json.data;
      },
      error: function (xhr, status, err) {
        console.error('DT Ajax error:', status, err, xhr.responseText);
        showToast('Erro ao carregar dados (' + xhr.status + ').', 'error', 4000);
      }
    },
    searching: true,
    searchDelay: 400,
    pageLength: 20,
    lengthChange: false,

    // REMOVE comportamento que gera o "+" (detalhes responsivos)
    responsive: {
      details: false
    },

    deferRender: true,
    dom: '<"top"f>rt<"bottom"ip><"clear">',
    language: {
      url: "//cdn.datatables.net/plug-ins/1.13.4/i18n/pt-BR.json",
      search: "Pesquisar",
      searchPlaceholder: "Buscar registros"
    },
    columns: [
      {
        data: null,
        orderable:false,
        className:'checkbox-cell',
        render: (d)=> `<input type="checkbox" class="row-check" value="${d.cd_atendimento}" aria-label="Selecionar atendimento ${d.cd_atendimento}">`
      },
      { data: 'cd_atendimento' },
      { data: 'nm_paciente'   },
      { data: 'ds_leito'      },
      { data: 'nm_prestador'  },
      { data: 'cd_convenio'   },
      { data: 'dt_internacao' },
      { data: 'data_hora_alta'},
      {
        data: 'situacao',
        render: function(data) {
          if (data === 'Vigente')  return '<span class="badge badge-success">Vigente</span>';
          if (data === 'Atrasada') return '<span class="badge badge-warning">Atrasada</span>';
          if (data === 'Vencida')  return '<span class="badge badge-danger">Vencida</span>';
          return '<span class="badge badge-secondary">'+ (data || 'Sem prazo') +'</span>';
        }
      }
    ],
    order: [[6,'desc'], [1,'desc']]
  });

  // seleção persistente
  $('#tabela-auditoria').on('change','.row-check',function(){
    const id = this.value;
    if (this.checked) selected.add(id); else selected.delete(id);
  });
  table.on('draw', function(){
    $('#tabela-auditoria .row-check').each(function(){
      this.checked = selected.has(this.value);
    });
    const allOnPage = $('#tabela-auditoria .row-check').toArray();
    const allChecked = allOnPage.length>0 && allOnPage.every(ch => selected.has(ch.value));
    $('#check-all').prop('checked', allChecked);
  });
  $('#check-all').on('change', function(){
    const marcar = this.checked;
    $('#tabela-auditoria .row-check').each(function(){
      this.checked = marcar;
      if (marcar) selected.add(this.value); else selected.delete(this.value);
    });
  });
});

// Enviar via AJAX (ABSOLUTE API PATH)
document.getElementById('btnEnviar').addEventListener('click', async ()=>{
  const destino = destinoInput.value;
  const origem  = document.getElementById('origem').value;
  if (!destino){ showToast('Escolha um destino antes de enviar.', 'info'); return; }
  if (selected.size === 0){ showToast('Selecione ao menos uma conta.', 'info'); return; }

  const btn = document.getElementById('btnEnviar');
  btn.disabled = true;

  try{
    const payload = {
      origem,
      destino,
      selected_items: Array.from(selected),
      csrf_token: document.getElementById('csrf_token').value
    };
    const res = await fetch('/gestor-de-contas/api/transferir_setor.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const data = await res.json();

    if (!res.ok || data.status !== 'ok') throw new Error(data.message || 'Falha ao enviar');

    showToast(`Enviado para ${destino}: ${payload.selected_items.length} conta(s).`, 'success');
    selected.clear();
    $('#check-all').prop('checked', false);
    table.ajax.reload(null, false);
  } catch(err){
    console.error(err);
    showToast('Erro ao enviar as contas. Tente novamente.', 'error', 3500);
  } finally{
    btn.disabled = false;
  }
});

</script>
</body>
</html>
