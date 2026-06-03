<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header('Location: login.php');
    exit();
}

require_once 'conexao.php';

$user = $_SESSION['usuario'];

// Pega os dados do formulário
$nome = $_POST['nome'] ?? '';
$cpf = $_POST['cpf'] ?? '';
$email = $_POST['email'] ?? '';
$telefone = $_POST['telefone'] ?? '';
$data_nasc = $_POST['data_nasc'] ?? '';
$nova_senha = $_POST['nova_senha'] ?? '';
$confirma_senha = $_POST['confirma_senha'] ?? '';

// Upload da foto (se houver)
$foto_nome = null;
if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
    $extensao = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
    $foto_nome = 'fotos/' . uniqid('user_', true) . '.' . $extensao;
    move_uploaded_file($_FILES['foto']['tmp_name'], $foto_nome);
}

// Atualiza os dados no banco
$conn = new mysqli("localhost", "root", "", "gestor_tcc");
if ($conn->connect_error) {
    die("Erro na conexão: " . $conn->connect_error);
}

// Monta a query dinâmica
$sql = "UPDATE usuarios SET nome=?, cpf=?, email=?, telefone=?, data_nasc=?";
$params = [$nome, $cpf, $email, $telefone, $data_nasc];

if ($foto_nome) {
    $sql .= ", foto=?";
    $params[] = $foto_nome;
}

if (!empty($nova_senha)) {
    if ($nova_senha === $confirma_senha) {
        $senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);
        $sql .= ", senha=?";
        $params[] = $senha_hash;
    } else {
        header("Location: perfil_usuario.php?erro=senha");
        exit();
    }
}

$sql .= " WHERE user=?";
$params[] = $user;

// Prepara e executa
$tipos = str_repeat("s", count($params));
$stmt = $conn->prepare($sql);
$stmt->bind_param($tipos, ...$params);

if ($stmt->execute()) {
    header("Location: perfil_usuario.php?sucesso=1");
    exit();
} else {
    header("Location: perfil_usuario.php?erro=atualizacao");
    exit();
}

$conn->close();
?>
