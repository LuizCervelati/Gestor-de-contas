<?php
// dashboard_data.php – versão UNIVERSAL (usa a mesma lógica das telas)

if (!isset($conn) || !($conn instanceof mysqli)) {
    require_once __DIR__ . '/conexao.php';
}

$conn->set_charset('utf8mb4');

// ------------------------------------------------------------
// 1) Conta quantas VIGENTES existem usando a mesma lógica da tela
// ------------------------------------------------------------
$qVig = $conn->query("
    SELECT COUNT(*) AS total 
    FROM contas 
    WHERE status = 'Vigente'
");
$vigentes = ($qVig ? (int)$qVig->fetch_assoc()['total'] : 0);

// ------------------------------------------------------------
// 2) Conta quantas ATRASADAS existem
// ------------------------------------------------------------
$qAtr = $conn->query("
    SELECT COUNT(*) AS total 
    FROM contas 
    WHERE status = 'Atrasada'
");
$atrasadas = ($qAtr ? (int)$qAtr->fetch_assoc()['total'] : 0);

// ------------------------------------------------------------
// 3) Conta quantas VENCIDAS existem
// ------------------------------------------------------------
$qVen = $conn->query("
    SELECT COUNT(*) AS total 
    FROM contas 
    WHERE status = 'Vencida'
");
$vencidas = ($qVen ? (int)$qVen->fetch_assoc()['total'] : 0);

// ------------------------------------------------------------
// 4) TOTAL GERAL
// ------------------------------------------------------------
$totalContas = $vigentes + $atrasadas + $vencidas;

// ------------------------------------------------------------
// 5) Retorno final para o dashboard
// ------------------------------------------------------------
echo json_encode([
    'vigentes'  => $vigentes,
    'atrasadas' => $atrasadas,
    'vencidas'  => $vencidas,
    'total'     => $totalContas
]);
