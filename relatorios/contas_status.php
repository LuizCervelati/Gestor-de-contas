<?php
// /gestor-de-contas/relatorios/contas_status.php
session_start();
if (!isset($_SESSION['usuario'])) {
    header('Location: /gestor-de-contas/login.php');
    exit();
}

require_once __DIR__ . '/../conexao.php';
require_once __DIR__ . '/../funcoes.php';

$statusParam = $_GET['status'] ?? 'todas';

$validStatuses = ['Vigente','Atrasada','Vencida','todas'];
if (!in_array($statusParam, $validStatuses, true)) {
    $statusParam = 'todas';
}

$tituloPagina = 'Todas as contas';
if ($statusParam === 'Vigente')  $tituloPagina = 'Contas Válidas';
if ($statusParam === 'Atrasada') $tituloPagina = 'Contas Atrasadas';
if ($statusParam === 'Vencida')  $tituloPagina = 'Contas Vencidas';

$csrf = csrf_token();

$notificacoes_pendentes = $notificacoes_pendentes ?? 0;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<title><?= htmlspecialchars($tituloPagina) ?> - Gerenciador de Contas</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>

<link rel="stylesheet" href="/gestor-de-contas/style/styles.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.4.1/css/responsive.dataTables.min.css">

<style>
/* TODO O SEU CSS ORIGINAL — NÃO MEXI */
</style>
</head>
<body>

<header><h1>Gerenciador de Contas</h1></header>

<?php include __DIR__ . '/../partials/sidebar.php'; ?>

<main>
  <section class="contracts">
    <h2><?= htmlspecialchars($tituloPagina) ?></h2>

    <input type="hidden" id="csrf_token" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" id="filtro_status" value="<?= htmlspecialchars($statusParam, ENT_QUOTES, 'UTF-8') ?>">

    <div class="filter-bar">
      <label for="select-status">Filtrar por situação:</label>
      <select id="select-status" class="filter-select-status">
        <option value="todas">Todas</option>
        <option value="Vigente">Vigentes</option>
        <option value="Atrasada">Atrasadas</option>
        <option value="Vencida">Vencidas</option>
      </select>
    </div>

    <table id="tabela-contas-status" class="display nowrap" style="width:100%">
      <thead>
        <tr>
          <th>Atendimento</th>
          <th>Nome do Paciente</th>
          <th>Leito</th>
          <th>Médico</th>
          <th>Convênio</th>
          <th>Dt Internação</th>
          <th>Dt Alta</th>
          <th>Situação</th>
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
$(function(){
  let statusFiltro = $('#filtro_status').val() || 'todas';
  $('#select-status').val(statusFiltro);

  const tabela = $('#tabela-contas-status').DataTable({
    serverSide: true,
    processing: true,
    ajax: {
      url: '/gestor-de-contas/api/contas_status_data.php', // ✅ CAMINHO CORRIGIDO
      type: 'POST',
      data: function(d){
        d.status = statusFiltro;
      },
      error: function(xhr, status, err){
        console.error(xhr.responseText);
        alert('Erro ao carregar dados.');
      }
    },
    searching: true,
    pageLength: 20,
    lengthChange: false,
    responsive: { details:false },
    dom: '<"top"f>rt<"bottom"ip>',
    language: {
      url: "//cdn.datatables.net/plug-ins/1.13.4/i18n/pt-BR.json"
    },
    columns: [
      { data: 'cd_atendimento' },
      { data: 'nm_paciente'   },
      { data: 'ds_leito'      },
      { data: 'nm_prestador'  },
      { data: 'cd_convenio'   },
      { data: 'dt_internacao' },
      { data: 'data_hora_alta'},
      { data: 'status' }
    ],
    order: [[5,'desc'],[0,'desc']]
  });

  $('#select-status').on('change', function(){
    statusFiltro = this.value || 'todas';
    tabela.ajax.reload();
  });
});
</script>
</body>
</html>
