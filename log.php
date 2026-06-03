<?php
// /gestor-de-contas/log.php
session_start();

// Permite admin e gestor
require_once __DIR__ . '/conexao.php';
require_once __DIR__ . '/funcoes.php';

if (!isset($_SESSION['usuario']) || !in_array($_SESSION['nivel_acesso'] ?? '', ['admin','gestor'], true)) {
    header('Location: /gestor-de-contas/login.php');
    exit();
}
if (method_exists($conn, 'set_charset')) { $conn->set_charset('utf8mb4'); }

$notificacoes_pendentes = $notificacoes_pendentes ?? 0;

// Consulta dos logs (últimos primeiro)
$sql = "SELECT l.id, l.conta_id, u.user AS login, l.acao AS operacao, l.setor_origem, l.setor_destino,
               l.data_hora, COALESCE(l.ip_acesso,'-') AS ip_acesso, l.event_type
        FROM logs l
        JOIN usuarios u ON l.usuario_id = u.id
        ORDER BY l.data_hora DESC";
$res = $conn->query($sql);
if (!$res) {
    die('Erro ao consultar logs: ' . $conn->error);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Logs do Sistema</title>

<link rel="stylesheet" href="/gestor-de-contas/style/styles.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.3.6/css/buttons.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.4.1/css/responsive.dataTables.min.css">

<style>
  /* Botões do DataTables */
  .dt-buttons .btn {
    background:#0b72ff; color:#fff; border:none;
    padding:8px 12px; border-radius:8px; font-weight:600
  }
  .dt-buttons .btn:hover { filter:brightness(.95) }
  .dt-button-collection .dt-button{
    background:#fff !important; color:#0f172a !important;
    border:1px solid #e2e8f0 !important; border-radius:8px;
    margin:4px 0; text-align:left
  }
  .dt-button-collection .dt-button:hover{ background:#f8fafc !important; }
  .buttons-collection{ position:relative; }
  .dt-button-collection{ border-radius:10px; overflow:hidden; box-shadow:0 14px 38px rgba(0,0,0,.12) }
  .dt-button-collection .dt-button > span i{ width:18px; text-align:center; margin-right:6px }

  /* Ícone expand (+) */
  td.dt-control {
    background: url('https://www.datatables.net/examples/resources/details_open.png') no-repeat center center;
    cursor: pointer;
  }
  tr.shown td.dt-control {
    background: url('https://www.datatables.net/examples/resources/details_close.png') no-repeat center center;
  }

  /* Timeline */
  .timeline{padding:10px 4px;border-left:3px solid #e2e8f0;margin-left:18px}
  .timeline-item{position:relative;margin:0 0 10px 14px;padding-left:12px}
  .timeline-item:before{content:"";position:absolute;left:-19px;top:3px;width:10px;height:10px;border-radius:50%;background:#0b72ff}
  .timeline-item .when{font-size:.85rem;color:#475569}
  .timeline-item .who{font-weight:700}
  .timeline-item .action{color:#0f172a}
  .timeline-item .route{color:#334155}
  .timeline-empty{font-style:italic;color:#64748b}

  @media print {
    body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    table.dataTable.compact thead th{ background:#0b72ff !important; color:#fff !important; }
  }
</style>
</head>
<body>
<header><h1>Logs de Auditoria</h1></header>

<?php include __DIR__ . '/partials/sidebar.php'; ?> 

<main>
  <section class="user-list">
    <table id="logTable" class="display nowrap" style="width:100%">
      <thead>
        <tr>
          <th></th>
          <th>ID da Conta</th>
          <th>Setor de Origem</th>
          <th>Setor de Destino</th>
          <th>Data/Hora</th>
          <th>IP de Acesso</th>
          <th>Usuário</th>
          <th>Ação</th>
        </tr>
      </thead>
      <tbody>
        <?php while($row = $res->fetch_assoc()): ?>
        <tr>
          <td class="dt-control"></td>
          <td><?= htmlspecialchars($row['conta_id']) ?></td>
          <td><?= htmlspecialchars($row['setor_origem']) ?></td>
          <td><?= htmlspecialchars($row['setor_destino']) ?></td>
          <td><?= htmlspecialchars($row['data_hora']) ?></td>
          <td><?= htmlspecialchars($row['ip_acesso']) ?></td>
          <td><?= htmlspecialchars($row['login']) ?></td>
          <td><?= htmlspecialchars($row['operacao']) ?></td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </section>
</main>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>

<script src="https://cdn.datatables.net/buttons/2.3.6/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.3.6/js/buttons.print.min.js"></script>
<!-- REMOVIDO: buttons.colVis.min.js, não precisamos mais do botão de colunas -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>

<script src="https://cdn.datatables.net/responsive/2.4.1/js/dataTables.responsive.min.js"></script>

<script>
(function(){
  // Logo em base64 para PDF/Print (se existir)
  let LOGO_BASE64 = null;
  fetch('/gestor-de-contas/img/logo.png')
    .then(r => r.ok ? r.blob() : null)
    .then(b => b ? new Promise(res => { const fr = new FileReader(); fr.onload = () => res(fr.result); fr.readAsDataURL(b); }) : null)
    .then(data => { LOGO_BASE64 = data; })
    .catch(()=>{ /* ok sem logo */ });

  const nowBR = new Date().toLocaleString('pt-BR', {hour12:false});
  const baseTitle = 'Logs de Auditoria';

  function fileStamp(){
    const d = new Date();
    const pad = n => String(n).padStart(2,'0');
    return `${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())}_${pad(d.getHours())}-${pad(d.getMinutes())}-${pad(d.getSeconds())}`;
  }
  const fileBase = 'logs_auditoria_' + fileStamp();

  function renderTimeline(container, events){
    if (!events || !events.length) {
      container.innerHTML = '<div class="timeline-empty">Sem eventos para esta conta.</div>'; return;
    }
    const div = document.createElement('div');
    div.className = 'timeline';
    events.forEach(e => {
      const item = document.createElement('div');
      item.className = 'timeline-item';
      const eventType = e.event_type ? ` <small style="color:#64748b">(${e.event_type})</small>` : '';
      item.innerHTML = `
        <div class="when">${e.data_hora}</div>
        <div class="who">${e.usuario || '-'}${eventType}</div>
        <div class="action">${e.acao || '-'}</div>
        <div class="route">de <b>${e.setor_origem || '-'}</b> para <b>${e.setor_destino || '-'}</b> — IP ${e.ip_acesso || '-'}</div>
      `;
      div.appendChild(item);
    });
    container.innerHTML = ''; container.appendChild(div);
  }

  $(document).ready(function() {
    const table = $('#logTable').DataTable({
      pageLength: 20,
      responsive: true,
      dom: '<"top d-flex justify-content-between align-items-center"Bf>rt<"bottom d-flex justify-content-between align-items-center"ip><"clear">',
      language: { url: "//cdn.datatables.net/plug-ins/1.13.4/i18n/pt-BR.json" },
      columnDefs: [
        { targets: 0, className: 'dt-control', orderable: false, data: null, defaultContent: '' }
      ],
      buttons: [
        {
          extend: 'collection',
          text: '<i class="fas fa-download"></i> Exportar',
          className: 'btn',
          autoClose: true,
          buttons: [
            {
              extend: 'excelHtml5',
              text: '<span><i class="far fa-file-excel"></i> Excel</span>',
              title: baseTitle,
              filename: fileBase,
              exportOptions: {
                columns: ':visible:not(:first-child)',
                modifier: { search: 'applied', order: 'applied' } // mude para {page:'all'} para exportar tudo sempre
              }
            },
            {
              extend: 'csvHtml5',
              text: '<span><i class="far fa-file-alt"></i> CSV</span>',
              title: baseTitle,
              filename: fileBase,
              exportOptions: {
                columns: ':visible:not(:first-child)',
                modifier: { search: 'applied', order: 'applied' }
              }
            },
            {
              extend: 'pdfHtml5',
              text: '<span><i class="far fa-file-pdf"></i> PDF</span>',
              title: baseTitle,
              filename: fileBase,
              orientation: 'landscape',
              pageSize: 'A4',
              exportOptions: {
                columns: ':visible:not(:first-child)',
                modifier: { search: 'applied', order: 'applied' }
              },
              customize: function (doc) {
                doc.pageMargins = [32, 60, 32, 40];

                const header = [];
                if (LOGO_BASE64) header.push({ image: LOGO_BASE64, width: 70, margin:[0, -10, 10, 0] });
                header.push({
                  stack: [
                    { text: baseTitle, style: 'title' },
                    { text: 'Gerado em: ' + nowBR, style: 'sub' }
                  ], alignment:'right'
                });
                doc.header = { columns: header, margin:[32, 20] };

                if (doc.content.length && doc.content[0].text === baseTitle) doc.content.shift();

                doc.styles.tableHeader = { fillColor:'#0b72ff', color:'#fff', bold:true };
                doc.styles.title = { fontSize: 14, bold:true };
                doc.styles.sub = { fontSize: 9, color:'#64748b' };

                const last = doc.content.length - 1;
                const table = doc.content[last];
                table.layout = {
                  fillColor: function (row) { return (row % 2 === 0) ? '#f8fafc' : null; }
                };
              }
            },
            {
              extend: 'print',
              text: '<span><i class="fas fa-print"></i> Imprimir</span>',
              title: baseTitle,
              exportOptions: {
                columns: ':visible:not(:first-child)',
                modifier: { search: 'applied', order: 'applied' }
              },
              customize: function (win) {
                const $ = win.$;
                $(win.document.body).css('font-family','system-ui, -apple-system, Segoe UI, Roboto').css('font-size','12px');
                const head = `
                  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                    ${LOGO_BASE64 ? `<img src="${LOGO_BASE64}" style="height:50px">` : ''}
                    <div style="text-align:right">
                      <div style="font-size:18px;font-weight:800">${baseTitle}</div>
                      <div style="color:#64748b">Gerado em: ${nowBR}</div>
                    </div>
                  </div>
                `;
                $(win.document.body).prepend(head);
                $(win.document.body).find('table')
                  .addClass('compact')
                  .css('font-size','12px');
                $(win.document.body).find('thead th')
                  .css('background','#0b72ff')
                  .css('color','#fff');
              }
            },
            {
              extend: 'copyHtml5',
              text: '<span><i class="far fa-copy"></i> Copiar</span>',
              exportOptions: {
                columns: ':visible:not(:first-child)',
                modifier: { search: 'applied', order: 'applied' }
              }
            }
          ]
        }
        // Botão "Colunas" removido daqui
      ]
    });

    // Expand (+) → timeline
    $('#logTable tbody').on('click', 'td.dt-control', function () {
      const tr  = $(this).closest('tr');
      const row = table.row(tr);

      if (row.child.isShown()) { row.child.hide(); tr.removeClass('shown'); return; }

      const data = row.data();
      const contaId = data[1]; // 2ª coluna = ID da Conta
      const placeholder = document.createElement('div');
      placeholder.style.padding = '10px';
      placeholder.textContent = 'Carregando trilha...';
      row.child(placeholder).show(); tr.addClass('shown');

      $.getJSON('/gestor-de-contas/api/conta_trilha.php', { conta_id: contaId })
        .done(resp => renderTimeline(placeholder, resp.events || []))
        .fail(() => placeholder.innerHTML = '<span style="color:#b91c1c">Falha ao carregar a trilha.</span>');

      // Auditoria: registrando a visualização da trilha
      $.post('/gestor-de-contas/api/registrar_visualizacao.php', { conta_id: contaId, pagina:'logs' });
    });
  });
})();
</script>
</body>
</html>
