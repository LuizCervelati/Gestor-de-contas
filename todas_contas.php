<?php
require_once 'conexao.php';
session_start();
if (!isset($_SESSION['usuario'])) {
    header('Location: login.php');
    exit();
}


require_once __DIR__ . '/conexao.php';
require_once __DIR__ . '/funcoes.php';
$conn->set_charset("utf8mb4");

// Notificações (se vierem de outro arquivo, não quebra)
$notificacoes_pendentes = $notificacoes_pendentes ?? 0;

// CSRF
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sistema de Controle de Contas</title>

<link rel="stylesheet" href="../gestor-de-contas/style/styles.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

<!-- DataTables -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.4.1/css/responsive.dataTables.min.css">

<style>
/* ===================== GERAL ===================== */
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
#tabela-todas-contas tbody tr:hover{ background:#f6faff }
.dataTables_wrapper .dt-buttons{ display:none !important }

/* ===================== AÇÕES ===================== */
.table-actions{
    display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;margin:10px 0;
}
.checkbox-cell{ text-align:center }

/* ===================== BOTÕES ===================== */
.btn{ cursor:pointer;border:none;border-radius:8px;padding:8px 12px;font-weight:600;background:#0b4a8f;color:#fff; }
.btn:hover{ background:#093b73 }
.btn:disabled{ opacity:.6;cursor:not-allowed }
.btn-sm{ padding:6px 10px;font-size:.92rem;border-radius:7px; }
.btn-primary{ background:#114ca3 }
.btn-primary:hover{ background:#0e3f88 }

/* ===================== DROPDOWN ===================== */
.dropdown{ position:relative; }
.dropdown-toggle{ display:flex;align-items:center;gap:.5rem }
.dropdown-caret{ font-size:.8rem;opacity:.8 }
.dropdown-menu{
  position:absolute;top:110%;left:0;min-width:180px;display:none;background:#fff;
  border:1px solid #e5e7eb;border-radius:10px;box-shadow:0 10px 30px rgba(0,0,0,.08);
  padding:6px;z-index:20;
}
.dropdown-menu a{
  display:block;padding:8px 10px;border-radius:8px;color:#0b4a8f;text-decoration:none;font-weight:600;
}
.dropdown-menu a:hover{ background:#f1f5f9 }
.dropdown.open .dropdown-menu{ display:block; }

/* ===================== REMOVE O "+" DO DATATABLES ===================== */
table.dataTable.dtr-inline.collapsed > tbody > tr > td.checkbox-cell:before,
table.dataTable.dtr-inline.collapsed > tbody > tr > th.checkbox-cell:before {
    content: '' !important;
    display:none !important;
    background:none !important;
    border:none !important;
    box-shadow:none !important;
}

/* ===================== TOAST ===================== */
.toast-container{
  position:fixed; right:20px; bottom:20px; z-index:9999; display:flex; flex-direction:column; gap:8px;
}
.toast{
  display:flex; align-items:center; gap:10px; color:#fff; border-radius:10px;
  padding:10px 12px; min-width:260px; box-shadow:0 10px 30px rgba(0,0,0,.12);
  animation:slideIn .18s ease-out;
}
.toast.success{ background:#16a34a; }
.toast.info{ background:#1e40af; }
.toast.error{ background:#dc2626; }
.toast .toast-close{
  margin-left:auto;background:transparent;border:none;color:inherit;font-size:16px;cursor:pointer;opacity:.9;
}
@keyframes slideIn{ from{ transform:translateY(10px); opacity:0 } to{ transform:translateY(0); opacity:1 } }
</style>
</head>
<body>

<header><h1>Gerenciador de Contas</h1></header>

<?php include __DIR__ . '/partials/sidebar.php'; ?>


<main>
<section class="contracts">
<h2>Contas de todos os Setores</h2>

<div id="toastContainer" class="toast-container"></div>

<!-- ================= AÇÕES ================= -->
<div class="table-actions">
    <div class="dropdown" id="destinoDropdown">
        <button type="button" class="btn btn-secondary btn-sm dropdown-toggle">
            <i class="fas fa-layer-group"></i> Escolha o setor <span class="dropdown-caret">▾</span>
        </button>

        <div class="dropdown-menu">
            <a href="#" data-value="auditoria">Auditoria</a>
            <a href="#" data-value="faturamento">Faturamento</a>
            <a href="#" data-value="same">Same</a>
        </div>
    </div>

    <span id="destinoLabel">Destino: nenhum</span>

    <button id="btnEnviar" class="btn btn-primary btn-sm" type="button">
        <i class="fas fa-paper-plane"></i> Enviar
    </button>

    <label style="margin-left:12px;">
        <input type="checkbox" id="check-all"> Selecionar todos (página)
    </label>

    <input type="hidden" id="csrf_token" value="<?= $csrf ?>">
    <input type="hidden" id="destino" value="">
</div>

<!-- ================= TABELA ================= -->
<table id="tabela-todas-contas" class="display nowrap" style="width:100%">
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
    <th>Status</th>
</tr>
</thead>
<tbody></tbody>
</table>

</section>
</main>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.4.1/js/dataTables.responsive.min.js"></script>

<script>
// MENU LATERAL
document.addEventListener("DOMContentLoaded", () => {
    document.querySelectorAll(".submenu > a").forEach(el => {
        el.addEventListener("click", e => {
            e.preventDefault();
            const sub = el.parentElement.querySelector(".submenu-contas");
            if (sub) sub.classList.toggle("visible");
        });
    });
});

// DROPDOWN DESTINO
const dropdown      = document.getElementById('destinoDropdown');
const destinoInput  = document.getElementById('destino');
const destinoLabel  = document.getElementById('destinoLabel');

dropdown.querySelector('.dropdown-toggle').addEventListener('click', (e)=>{
    e.stopPropagation();
    dropdown.classList.toggle('open');
});

dropdown.querySelectorAll('.dropdown-menu a').forEach(a=>{
    a.addEventListener('click', e=>{
        e.preventDefault();
        destinoInput.value = a.dataset.value;
        destinoLabel.textContent = 'Destino: ' + a.dataset.value;
        dropdown.classList.remove('open');
    });
});

document.addEventListener('click', e=>{
    if (!dropdown.contains(e.target)) dropdown.classList.remove('open');
});

// TOASTS
function showToast(msg, type='success', timeout=2500){
    const ctn = document.getElementById('toastContainer');
    const el = document.createElement('div');
    el.className = 'toast ' + type;
    el.innerHTML = `<span>${msg}</span><button class="toast-close">&times;</button>`;
    ctn.appendChild(el);
    el.querySelector('.toast-close').addEventListener('click', ()=> el.remove());
    setTimeout(()=> el.remove(), timeout);
}

// DATATABLES (AJUSTADO)
const selected = new Set();
let table;

$(function(){
    table = $('#tabela-todas-contas').DataTable({
        serverSide: true,
        processing: true,

        ajax: {
            url: 'api/contas_data.php',
            type: 'POST',
            dataSrc: json => json.data ?? [],
        },

        searching: true,
        searchDelay: 400,
        pageLength: 20,
        lengthChange: false,

        /* RESPONSIVE SEM "+"" */
        responsive: {
            details: false  // remove completamente o comportamento que gera o "+"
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
                render: d => `<input type="checkbox" class="row-check" value="${d.cd_atendimento}">`
            },
            { data: 'cd_atendimento' },
            { data: 'nm_paciente' },
            { data: 'ds_leito' },
            { data: 'nm_prestador' },
            { data: 'cd_convenio' },
            { data: 'dt_internacao' },
            { data: 'data_hora_alta' },
            {
                data: 'status_prazo',
                orderable: false,
                render: function(v) {
                    const map = {
                        'em_aberto':       ['#16a34a', 'Vigente'],
                        'atrasada':        ['#eab308', 'Atrasada'],
                        'prazo_estourado': ['#dc2626', 'Vencida'],
                        'nao_iniciada':    ['#94a3b8', 'Sem prazo'],
                    };
                    const [cor, label] = map[v] || ['#94a3b8', 'Sem prazo'];
                    return `<span title="${label}" style="display:inline-flex;align-items:center;gap:5px;">
                        <span style="width:11px;height:11px;border-radius:50%;background:${cor};display:inline-block;flex-shrink:0;"></span>
                        <span style="color:${cor};font-weight:600;font-size:.85rem;">${label}</span>
                    </span>`;
                }
            }
        ],

        order: [[6,'desc'], [1,'desc']]
    });

    // MARCAR / DESMARCAR INDIVIDUAL
    $('#tabela-todas-contas').on('change','.row-check',function(){
        if (this.checked) selected.add(this.value); 
        else selected.delete(this.value);
    });

    // REAPLICAR CHECKS
    table.on('draw', ()=>{
        $('#tabela-todas-contas .row-check').each(function(){
            this.checked = selected.has(this.value);
        });
        $('#check-all').prop(
            'checked',
            $('#tabela-todas-contas .row-check').toArray().every(ch => selected.has(ch.value))
        );
    });

    // CHECK ALL
    $('#check-all').on('change', function(){
        const marcar = this.checked;
        $('#tabela-todas-contas .row-check').each(function(){
            this.checked = marcar;
            if (marcar) selected.add(this.value); 
            else selected.delete(this.value);
        });
    });
});

// ENVIO AJAX
document.getElementById('btnEnviar').addEventListener('click', async ()=>{
    const destino = destinoInput.value;
    if (!destino) return showToast('Escolha um destino.', 'info');
    if (selected.size === 0) return showToast('Selecione ao menos uma conta.', 'info');

    const btn = document.getElementById('btnEnviar');
    btn.disabled = true;

    try{
        const payload = {
            destino,
            selected_items: [...selected],
            csrf_token: document.getElementById('csrf_token').value
        };

        const res = await fetch('api/transferir_contas.php',{
            method: 'POST',
            headers: {'Content-Type':'application/json'},
            body: JSON.stringify(payload)
        });

        const data = await res.json();
        if (!res.ok || data.status !== 'ok') throw new Error();

        showToast(`Enviado para ${destino}: ${payload.selected_items.length} conta(s).`);
        selected.clear();
        $('#check-all').prop('checked', false);
        table.ajax.reload(null, false);

    }catch(err){
        showToast('Erro ao enviar.', 'error');
    }finally{
        btn.disabled = false;
    }
});
</script>

</body>
</html>

<?php if (isset($conn) && $conn instanceof mysqli) $conn->close(); ?>
