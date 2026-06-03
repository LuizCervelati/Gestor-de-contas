<?php
session_start();
include("conexao.php");

// Verifica se o usuário está logado
if (!isset($_SESSION['usuario_id'])) {
    die("Acesso negado. Faça login.");
}

$usuario_id = $_SESSION['usuario_id'];
$conta_id = $_POST['conta_id'];
$setor_origem = $_POST['setor_origem'];
$setor_destino = $_POST['setor_destino'];
$acao = ($setor_destino === 'Todas as Contas') ? 'retornada' : 'movida';

// Atualiza o setor da conta
$update = $conn->prepare("UPDATE contas SET cd_setor = ? WHERE id = ?");
$update->bind_param("si", $setor_destino, $conta_id);

if ($update->execute()) {
    // Registra o log da movimentação
    $log = $conn->prepare("INSERT INTO logs (usuario_id, conta_id, setor_origem, setor_destino, acao)
                           VALUES (?, ?, ?, ?, ?)");
    $log->bind_param("iisss", $usuario_id, $conta_id, $setor_origem, $setor_destino, $acao);
    $log->execute();

    header("Location: log.php?msg=movimentado");
    exit;
} else {
    echo "Erro ao transferir conta: " . $conn->error;
}
?>
