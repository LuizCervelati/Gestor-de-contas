<?php
// /gestor-de-contas/setores/fechadas.php
session_start();

if (!isset($_SESSION['usuario'])) {
    header('Location: /gestor-de-contas/login.php');
    exit();
}

require_once __DIR__ . '/../conexao.php';
require_once __DIR__ . '/../funcoes.php';

$nivel   = $_SESSION['nivel_acesso'] ?? '';
$isAdmin = ($nivel === 'admin');

// Só admin e gestor podem ver
if (!$isAdmin && $nivel !== 'gestor') {
    http_response_code(403);
    echo 'Acesso negado.';
    exit();
}

// Notificações (mantém padrão das outras telas)
$notificacoes_pendentes = $notificacoes_pendentes ?? 0;

require_once __DIR__ . '/../conexao.php';

if ($conn instanceof mysqli) {
    $conn->set_charset('utf8mb4');
}

// Busca contas fechadas + info de quem fechou
$sql = "
    SELECT 
        f.*,
        u.nome AS nome_fechador,
        u.user AS user_fechador
    FROM fechadas f
    LEFT JOIN usuarios u ON u.id = f.fechado_por
    ORDER BY f.dt_fechamento DESC, f.id DESC
";
$result = $conn->query($sql);
if (!$result) {
    die('Erro ao buscar contas fechadas: ' . $conn->error);
}

// CSRF
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Contas Fechadas - Gerenciador de Contas</title>

<!-- CSS principal do sistema -->
<link rel="stylesheet" href="/gestor-de-contas/style/styles.css">

<!-- FontAwesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

<!-- DataTables -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.4.1/css/responsive.dataTables.min.css">

<style>
/* Ajuste do DataTables (mesmo estilo das outras telas) */
.dataTables_wrapper .top{
    display:flex;
    justify-content:flex-end;
    align-items:center;
    margin:8px 0 6px;
}
.dataTables_wrapper .dataTables_filter label{
    display:flex;
    align-items:center;
    gap:.5rem;
    font-weight:600;
    color:#0b4a8f;
    margin:0;
}
.dataTables_wrapper .dataTables_filter input{
    height:36px;
    padding:4px 10px;
    border:1px solid #cbd5e1;
    border-radius:6px;
    outline:none;
}
.dataTables_wrapper .dataTables_filter input:focus{
    border-color:#0b4a8f;
    box-shadow:0 0 0 2px rgba(11,74,143,.15);
}
.dataTables_wrapper .bottom{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-top:8px;
}
.dataTables_wrapper .dataTables_paginate .paginate_button{
    border-radius:6px!important;
    padding:4px 10px;
    margin:0 2px;
    border:1px solid #e2e8f0;
    background:#fff;
    color:#0f172a;
}
.dataTables_wrapper .dataTables_paginate .paginate_button.current{
    background:#0b4a8f!important;
    color:#fff!important;
    border-color:#0b4a8f!important;
}

.table-actions{
    display:flex;
    gap:.75rem;
    align-items:flex-end;
    flex-wrap:wrap;
    margin:10px 0 16px;
}
.table-actions .form-group{margin:0;}
.checkbox-cell{text-align:center;}

.btn-sm{
    padding:6px 10px;
    font-size:.85rem;
    border-radius:6px;
    font-weight:600;
    border:none;
    cursor:pointer;
}
.btn-warning{
    background:#f59e0b;
    color:#111827;
}
.btn-warning:hover{
    background:#d97706;
}

/* Toast */
.toast-container{
    position:fixed;
    right:1rem;
    bottom:1rem;
    z-index:1050;
    display:flex;
    flex-direction:column;
    gap:.5rem;
}
.toast{
    min-width:260px;
    padding:8px 12px;
    border-radius:6px;
    box-shadow:0 2px 6px rgba(15,23,42,.35);
    display:flex;
    align-items:center;
    justify-content:space-between;
    font-size:.9rem;
    background:#0b4a8f;
    color:#fff;
}
.toast.error{background:#dc2626;}
.toast.info{background:#0ea5e9;}
.toast .toast-close{
    background:transparent;
    border:none;
    color:inherit;
    font-size:1rem;
    margin-left:8px;
    cursor:pointer;
}

/* Layout principal (segue padrão do sistema) */
main{
    flex:1;
    padding:20px;
    margin-left:70px;
    transition:margin-left .3s ease;
}
aside:hover + main{
    margin-left:220px;
}
@media (max-width:768px){
  main{margin-left:0;padding:12px;}
}
</style>
</head>
<body>

<header><h1>Gerenciador de Contas</h1></header>

<?php include __DIR__ . '/../partials/sidebar.php'; ?>

<main>
  <div class="container-fluid">
    <h2 class="mb-3">Contas Fechadas</h2>

    <input type="hidden" id="csrf_token" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>">

    <?php if ($isAdmin): ?>
      <div class="table-actions">
        <div class="form-group">
          <label for="setorDestino" class="mb-1">Reabrir para o setor:</label>
          <select id="setorDestino" class="form-control form-control-sm">
            <option value="">Selecione...</option>
            <option value="contas">Todas as Contas</option>
            <option value="auditoria">Auditoria</option>
            <option value="faturamento">Faturamento</option>
            <option value="same">Same</option>
          </select>
        </div>
        <button id="btnReabrir" class="btn btn-warning btn-sm" type="button">
          <i class="fas fa-undo-alt"></i> Reabrir selecionadas
        </button>
      </div>
    <?php endif; ?>

    <div class="table-responsive">
      <table id="tabela-fechadas" class="display nowrap" style="width:100%">
        <thead>
          <tr>
            <?php if ($isAdmin): ?>
              <th class="checkbox-cell">
                <input type="checkbox" id="check-all" title="Selecionar todas" />
              </th>
            <?php endif; ?>
            <th>Atendimento</th>
            <th>Nome do Paciente</th>
            <th>Unidade / Setor</th>
            <th>Leito</th>
            <th>Médico</th>
            <th>Convênio</th>
            <th>Dt Internação</th>
            <th>Dt Alta</th>
            <th>Dt Fechamento</th>
            <th>Fechado por</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($row = $result->fetch_assoc()): ?>
            <tr data-id="<?php echo (int)$row['id']; ?>">
              <?php if ($isAdmin): ?>
                <td class="checkbox-cell">
                  <input
                    type="checkbox"
                    class="row-check"
                    value="<?php echo (int)$row['id']; ?>"
                    title="Selecionar conta"
                  />
                </td>
              <?php endif; ?>

              <td><?php echo htmlspecialchars($row['cd_atendimento'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
              <td><?php echo htmlspecialchars($row['nm_paciente'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
              <td>
                <?php
                  $unid  = trim($row['ds_unid_int'] ?? '');
                  $setor = trim($row['cd_setor'] ?? '');
                  $txt   = $unid . ($setor ? ' - '.$setor : '');
                  echo htmlspecialchars($txt, ENT_QUOTES, 'UTF-8');
                ?>
              </td>
              <td><?php echo htmlspecialchars($row['ds_leito'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
              <td><?php echo htmlspecialchars($row['nm_prestador'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
              <td><?php echo htmlspecialchars($row['cd_convenio'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
              <td><?php echo htmlspecialchars($row['dt_internacao'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
              <td><?php echo htmlspecialchars($row['data_hora_alta'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
              <td><?php echo htmlspecialchars($row['dt_fechamento'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
              <td>
                <?php
                  $nomeFechador = $row['nome_fechador'] ?? '';
                  $userFechador = $row['user_fechador'] ?? '';
                  $fechador = $nomeFechador ?: $userFechador ?: '-';
                  echo htmlspecialchars($fechador, ENT_QUOTES, 'UTF-8');
                ?>
              </td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>

    <div id="toastContainer" class="toast-container"></div>
  </div>
</main>

<!-- JS -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.4.1/js/dataTables.responsive.min.js"></script>

<script>
// Submenu lateral (mesmo padrão das outras telas)
document.addEventListener("DOMContentLoaded", function() {
  document.querySelectorAll(".submenu > a").forEach(function(el){
    el.addEventListener("click", function(e){
      e.preventDefault();
      const sub = this.parentElement.querySelector(".submenu-contas");
      if (sub) sub.classList.toggle("visible");
    });
  });
});

// Toast
function showToast(msg, type = 'success', timeout = 2500) {
  const ctn = document.getElementById('toastContainer');
  if (!ctn) return;
  const el = document.createElement('div');
  el.className = 'toast ' + type;
  el.innerHTML = `<span>${msg}</span><button class="toast-close" aria-label="Fechar">&times;</button>`;
  ctn.appendChild(el);
  const remove = () => { if (el.parentNode) el.parentNode.removeChild(el); };
  el.querySelector('.toast-close').addEventListener('click', remove);
  setTimeout(remove, timeout);
}

$(function(){
  const isAdmin = <?php echo $isAdmin ? 'true' : 'false'; ?>;
  const selected = new Set();

  const table = $('#tabela-fechadas').DataTable({
    responsive: true,
    scrollX: true,
    pageLength: 20,
    // NÃO tem 'l' aqui → some o "Exibir X"
    dom: '<"top d-flex justify-content-between align-items-center"f>rt<"bottom d-flex justify-content-between align-items-center"ip><"clear">',
    language: {
      url: "//cdn.datatables.net/plug-ins/1.13.4/i18n/pt-BR.json"
    },
    order: [[ isAdmin ? 9 : 8, 'desc' ]] // coluna Dt Fechamento
  });

  if (isAdmin) {
    // Seleção por checkbox
    $('#tabela-fechadas').on('change', '.row-check', function(){
      const id = this.value;
      if (this.checked) selected.add(id);
      else selected.delete(id);
    });

    // Marcar/Desmarcar todas
    $('#check-all').on('change', function(){
      const checked = this.checked;
      $('#tabela-fechadas .row-check').each(function(){
        this.checked = checked;
        const id = this.value;
        if (checked) selected.add(id);
        else selected.delete(id);
      });
    });

    // Reabrir selecionadas
    $('#btnReabrir').on('click', async function(){
      const btn = this;
      const destino = $('#setorDestino').val();

      if (!destino) {
        showToast('Selecione o setor de destino.', 'error', 3000);
        return;
      }
      if (selected.size === 0) {
        showToast('Selecione ao menos uma conta.', 'error', 3000);
        return;
      }

      btn.disabled = true;
      btn.innerText = 'Reabrindo...';

      try {
        const resp = await fetch('/gestor-de-contas/api/contas/reabrir.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            ids: Array.from(selected),
            destino: destino,
            csrf_token: document.getElementById('csrf_token').value
          })
        });

        const data = await resp.json();

        if (resp.ok && data.ok) {
          showToast(`Reabertas: ${data.reabertas} | Falhas: ${data.falhas.length}`, 'success', 4000);
          selected.clear();
          $('#check-all').prop('checked', false);
          setTimeout(() => { location.reload(); }, 800);
        } else {
          showToast(data.erro || 'Erro ao reabrir contas.', 'error', 4000);
        }
      } catch (e) {
        console.error(e);
        showToast('Falha na requisição ao reabrir.', 'error', 4000);
      } finally {
        btn.disabled = false;
        btn.innerText = 'Reabrir selecionadas';
      }
    });
  }
});
</script>

</body>
</html>
