<?php
// /gestor-de-contas/index.php
session_start();

if (!isset($_SESSION['usuario'])) {
    header('Location: login.php');
    exit();
}

require_once __DIR__ . '/conexao.php';
require_once __DIR__ . '/funcoes.php';

// -------------------------------------------
// 1) CONTADOR GERAL -> TABELA CONTAS
// -------------------------------------------
$sqlTotal = "SELECT COUNT(*) AS total FROM contas";
$resTotal = $conn->query($sqlTotal);

if ($resTotal && $rowT = $resTotal->fetch_assoc()) {
    $total = (int)($rowT['total'] ?? 0);
} else {
    $total = 0;
}
if ($resTotal) { $resTotal->free(); }

// -------------------------------------------
// 2) CONTADORES POR STATUS -> FLUXO (AUDITORIA + FATURAMENTO + SAME)
// -------------------------------------------
$sqlFluxo = "
    SELECT
        SUM(CASE WHEN status = 'Vigente'  THEN 1 ELSE 0 END) AS validas,
        SUM(CASE WHEN status = 'Atrasada' THEN 1 ELSE 0 END) AS atrasadas,
        SUM(CASE WHEN status = 'Vencida'  THEN 1 ELSE 0 END) AS vencidas
    FROM (
        SELECT status FROM auditoria
        UNION ALL
        SELECT status FROM faturamento
        UNION ALL
        SELECT status FROM same
    ) AS fluxo
";

$validas = $atrasadas = $vencidas = 0;

if ($resFluxo = $conn->query($sqlFluxo)) {
    if ($rowF = $resFluxo->fetch_assoc()) {
        $validas   = (int)($rowF['validas']   ?? 0);
        $atrasadas = (int)($rowF['atrasadas'] ?? 0);
        $vencidas  = (int)($rowF['vencidas']  ?? 0);
    }
    $resFluxo->free();
}

// -------------------------------------------
// 3) NOTIFICAÇÕES PENDENTES (sidebar)
// -------------------------------------------
$notificacoes_pendentes = 0;
if ($resNotif = $conn->query("SELECT COUNT(*) AS total FROM notificacoes WHERE status = 'Pendente'")) {
    if ($rowN = $resNotif->fetch_assoc()) {
        $notificacoes_pendentes = (int)($rowN['total'] ?? 0);
    }
    $resNotif->free();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciador de Contas</title>

    <!-- CSS global -->
    <link rel="stylesheet" href="/gestor-de-contas/style/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        /* Layout principal do main (combina com sidebar atual) */
        main {
            flex: 1;
            padding: 20px;
            margin-left: 70px;
            transition: margin-left .3s ease;
        }
        aside:hover + main {
            margin-left: 220px;
        }
        @media (max-width: 768px) {
            main { margin-left: 0; padding: 12px; }
        }

        /* Cards do topo (resumo) */
        .dashboard {
            max-width: 1200px;
            margin: 18px auto 10px;
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }
        .dashboard-card {
            flex: 1 1 220px;
            min-width: 200px;
            padding: 16px 12px;
            border-radius: 12px;
            color: #fff;
            font-weight: 700;
            font-size: 1.2rem;
            text-align: center;
            cursor: pointer;
            box-shadow: 0 8px 18px rgba(15, 23, 42, .18);
            transition: transform .15s ease, box-shadow .15s ease, opacity .15s ease;
        }
        .dashboard-card span {
            display: block;
            font-size: .9rem;
            font-weight: 500;
            opacity: .9;
            margin-top: 4px;
        }
        .dashboard-card.blue   { background: #1d4ed8; }
        .dashboard-card.green  { background: #16a34a; }
        .dashboard-card.yellow { background: #eab308; }
        .dashboard-card.red    { background: #dc2626; }

        .dashboard-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 24px rgba(15, 23, 42, .28);
            opacity: .95;
        }

        /* Wrapper geral do gráfico */
        .chart-section {
            max-width: 1200px;
            margin: 10px auto 0;
            display: flex;
            flex-wrap: wrap;
            gap: 24px;
            align-items: flex-start;
            justify-content: center;
        }

        /* Donut compacto */
        .chart-card {
            background: #ffffff;
            border-radius: 14px;
            padding: 16px 18px 22px;
            box-shadow: 0 10px 25px rgba(15, 23, 42, .12);
            flex: 0 0 380px;
        }
        .chart-card h3 {
            margin: 0 0 12px;
            font-size: 1rem;
            font-weight: 700;
            color: #0f172a;
            text-align: center;
        }

        .donut-container {
            width: 320px;
            height: 320px;
            margin: 0 auto;
            position: relative;
        }
        #donutChart {
            width: 100% !important;
            height: 100% !important;
        }

        /* Pequenos indicadores ao lado do donut (extra) */
        .chart-legend {
            margin-top: 10px;
            display: flex;
            justify-content: center;
            gap: 14px;
            flex-wrap: wrap;
            font-size: .85rem;
        }
        .chart-legend-item {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .legend-dot {
            width: 10px;
            height: 10px;
            border-radius: 999px;
        }
        .legend-dot.green  { background: #16a34a; }
        .legend-dot.yellow { background: #eab308; }
        .legend-dot.red    { background: #dc2626; }

        /* Bloco de texto / visão do gestor */
        .summary-card {
            background: #ffffff;
            border-radius: 14px;
            padding: 16px 18px;
            box-shadow: 0 10px 25px rgba(15, 23, 42, .12);
            flex: 1 1 280px;
            min-width: 260px;
            font-size: .92rem;
            color: #0f172a;
        }

        .summary-card-inner{
            display:flex;
            flex-direction:column;
            gap:14px;
        }

        .summary-item{
            background:#f8fafc;
            padding:12px 14px;
            border-radius:10px;
            box-shadow:0 2px 6px rgba(15,23,42,.06);
            border-left:4px solid #cbd5e1;
            font-size:.9rem;
        }
        .summary-item.sla      { border-left-color:#0ea5e9; }
        .summary-item.sinaliza { border-left-color:#f59e0b; }
        .summary-item.analise  { border-left-color:#6366f1; }

        .summary-item h3{
            margin:0 0 4px;
            font-size:.95rem;
            color:#0f172a;
            font-weight:700;
        }

        .summary-item p,
        .summary-item ul{
            margin:0;
            color:#334155;
        }

        .summary-item ul{
            padding-left:18px;
        }
    </style>
</head>
<body>
<header>
    <h1>Gerenciador de Contas</h1>
</header>

<?php include __DIR__ . '/partials/sidebar.php'; ?>

<main>

    <section class="dashboard">
        <div class="dashboard-card blue" data-url="todas_contas.php">
            <?php echo $total; ?> Contas
        </div>
        <div class="dashboard-card green" data-url="./relatorios/contas_status.php?status=Vigente">
            <?php echo $validas; ?> Contas válidas
        </div>
        <div class="dashboard-card yellow" data-url="./relatorios/contas_status.php?status=Atrasada">
            <?php echo $atrasadas; ?> Contas atrasadas
        </div>
        <div class="dashboard-card red" data-url="./relatorios/contas_status.php?status=Vencida">
            <?php echo $vencidas; ?> Contas vencidas
        </div>
    </section>

    <section class="chart-section">
        <div class="chart-card">
            <h3>Distribuição das contas por situação</h3>
            <div class="donut-container">
                <canvas id="donutChart"></canvas>
            </div>
            <div class="chart-legend">
                <div class="chart-legend-item">
                    <span class="legend-dot green"></span> Vigentes: <?php echo $validas; ?>
                </div>
                <div class="chart-legend-item">
                    <span class="legend-dot yellow"></span> Atrasadas: <?php echo $atrasadas; ?>
                </div>
                <div class="chart-legend-item">
                    <span class="legend-dot red"></span> Vencidas: <?php echo $vencidas; ?>
                </div>
            </div>
        </div>

        <div class="summary-card">
            <div class="summary-card-inner">
                <div class="summary-item sla">
                    <h3>📄 Regras de prazo (SLA)</h3>
                    <p>
                        O prazo começa a contar quando a conta entra em
                        <strong>Auditoria</strong>, <strong>Faturamento</strong> ou <strong>SAME</strong>.
                        O período padrão é de <strong>até 3 dias</strong> sem risco de glosa.
                    </p>
                </div>

                <div class="summary-item sinaliza">
                    <h3>⏳ Sinalização do fluxo</h3>
                    <ul>
                        <li><strong style="color:#16a34a;">Vigente:</strong> até 3 dias</li>
                        <li><strong style="color:#eab308;">Atrasada:</strong> entre 3 e 6 dias</li>
                        <li><strong style="color:#dc2626;">Vencida:</strong> acima de 6 dias</li>
                    </ul>
                </div>

                <div class="summary-item analise">
                    <h3>📊 Análises e histórico</h3>
                    <p>
                        Para análise detalhada utilize as telas de
                        <strong>Contas Fechadas</strong> e os <strong>Logs</strong> de movimentação
                        disponíveis no menu lateral.
                    </p>
                </div>
            </div>
        </div>
    </section>

</main>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
// Atualiza status automaticamente ao carregar o dashboard
fetch('/gestor-de-contas/api/atualizar_status.php').catch(() => {});

document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll(".submenu > a").forEach(function (el) {
        el.addEventListener("click", function (e) {
            e.preventDefault();
            const sub = this.parentElement.querySelector(".submenu-contas");
            if (sub) sub.classList.toggle("visible");
        });
    });

    document.querySelectorAll(".submenu-2 > a").forEach(function (el) {
        el.addEventListener("click", function (e) {
            e.preventDefault();
            const sub = this.parentElement.querySelector(".submenu-3");
            if (sub) sub.classList.toggle("visible");
        });
    });

    document.querySelectorAll(".dashboard-card").forEach(function (card) {
        card.addEventListener("click", function () {
            const url = this.getAttribute("data-url");
            if (url) window.location.href = url;
        });
    });
});

const ctx = document.getElementById('donutChart').getContext('2d');

const validas   = <?php echo (int)$validas; ?>;
const atrasadas = <?php echo (int)$atrasadas; ?>;
const vencidas  = <?php echo (int)$vencidas; ?>;

new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: ['Vigentes', 'Atrasadas', 'Vencidas'],
        datasets: [{
            data: [validas, atrasadas, vencidas],
            backgroundColor: ['#16a34a', '#eab308', '#dc2626'],
            borderColor: '#f8fafc',
            borderWidth: 2,
            hoverOffset: 8
        }]
    },
    options: {
        maintainAspectRatio: false,
        cutout: '60%',
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        const total = validas + atrasadas + vencidas || 1;
                        const value = context.parsed;
                        const pct = ((value / total) * 100).toFixed(1);
                        return `${context.label}: ${value} conta(s) (${pct}%)`;
                    }
                }
            }
        }
    }
});
</script>
</body>
</html>
