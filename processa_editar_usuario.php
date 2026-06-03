<?php
session_start();

if (!isset($_SESSION['nivel_acesso']) || !in_array($_SESSION['nivel_acesso'], ['admin', 'gestor'])) {
    header('Location: index.php');
    exit;
}

require_once 'conexao.php';

$id       = (int)($_POST['id'] ?? 0);
$nome     = $_POST['nome']     ?? '';
$email    = $_POST['email']    ?? '';
$telefone = $_POST['telefone'] ?? '';
$setor    = $_POST['setor']    ?? '';
$cargo    = $_POST['cargo']    ?? '';
$status   = $_POST['status']   ?? '';

if ($id <= 0) {
    header('Location: usuarios.php?erro=invalid');
    exit;
}

$stmt = $conn->prepare(
    "UPDATE usuarios SET nome=?, email=?, telefone=?, setor=?, cargo=?, status=? WHERE id=?"
);
$stmt->bind_param('ssssssi', $nome, $email, $telefone, $setor, $cargo, $status, $id);

if ($stmt->execute()) {
    header('Location: editar_usuario.php?id=' . $id . '&success=1');
} else {
    header('Location: editar_usuario.php?id=' . $id . '&erro=update_failed');
}

$stmt->close();
$conn->close();
