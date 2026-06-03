<?php
session_start();
include("conexao.php");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Coleta os dados do formulário
    $nome             = $_POST['nome'] ?? '';
    $user             = $_POST['user'] ?? '';
    $telefone         = $_POST['telefone'] ?? '';
    $setor            = $_POST['setor'] ?? '';
    $cargo            = $_POST['cargo'] ?? '';
    $data_nascimento  = $_POST['data_nascimento'] ?? '';
    $senha            = $_POST['senha'] ?? '';
    $confirmar_senha  = $_POST['confirmar_senha'] ?? '';

    // Validação inicial
    if (empty($user) || empty($senha) || empty($confirmar_senha)) {
        die("Usuário, senha e confirmação de senha são obrigatórios.");
    }

    if ($senha !== $confirmar_senha) {
        die("As senhas não coincidem.");
    }

    // Verifica se o nome de usuário já existe
    $verifica = $conn->prepare("SELECT id FROM usuarios WHERE user = ?");
    $verifica->bind_param("s", $user);
    $verifica->execute();
    $verifica->store_result();

    if ($verifica->num_rows > 0) {
        die("Nome de usuário já existe. Escolha outro.");
    }

    $nivel_acesso = 'usuario';

    // Criptografa a senha
    $senha_criptografada = password_hash($senha, PASSWORD_BCRYPT);

    // Insere no banco de dados
    $sql = $conn->prepare("INSERT INTO usuarios (nome, user, telefone, setor, cargo, data_nascimento, senha, status, nivel_acesso) 
                           VALUES (?, ?, ?, ?, ?, ?, ?, 'Ativado', ?)");
    $sql->bind_param("ssssssss", $nome, $user, $telefone, $setor, $cargo, $data_nascimento, $senha_criptografada, $nivel_acesso);

    if ($sql->execute()) {
        header("Location: login.php");
        exit();
    } else {
        echo "Erro ao cadastrar: " . $conn->error;
    }

    // Fecha conexões
    $sql->close();
    $verifica->close();
    $conn->close();
} else {
    echo "Método inválido.";
}
?>
