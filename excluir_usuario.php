<?php
session_start();

if (!isset($_SESSION['nivel_acesso']) || !in_array($_SESSION['nivel_acesso'], ['admin', 'gestor'])) {
    header('Location: index.php');
    exit;
}

require_once 'conexao.php';

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    header('Location: usuarios.php?erro=invalid');
    exit;
}

$stmt = $conn->prepare("DELETE FROM usuarios WHERE id = ?");
$stmt->bind_param('i', $id);

if ($stmt->execute()) {
    header('Location: usuarios.php?success=delete');
} else {
    header('Location: usuarios.php?erro=delete_failed');
}

$stmt->close();
$conn->close();
