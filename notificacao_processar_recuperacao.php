<?php
include($_SERVER['DOCUMENT_ROOT']."/gestor-de-contas/conexao.php");

$usuario = $_POST['usuario'] ?? '';
$nome = $_POST['nome'] ?? '';
$cpf = $_POST['cpf'] ?? '';
$email = $_POST['email'] ?? '';

if ($usuario && $nome && $cpf && $email) {
    // Verifica se o usuário existe
    $sql = "SELECT * FROM usuarios WHERE user = ? AND nome = ? AND cpf = ? AND email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssss", $usuario, $nome, $cpf, $email);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows > 0) {
        // Grava solicitação (certifique-se de que essa tabela existe)
        $inserirSql = "INSERT INTO recuperacao_senha (usuario, nome, cpf, email, data_solicitacao) VALUES (?, ?, ?, ?, NOW())";
        $stmtInsert = $conn->prepare($inserirSql);
        $stmtInsert->bind_param("ssss", $usuario, $nome, $cpf, $email);
        if ($stmtInsert->execute()) {
            echo "Solicitação enviada!";
        } else {
            echo "Erro ao registrar solicitação.";
        }
    } else {
        echo "Dados não encontrados.";
    }

    $stmt->close();
    $conn->close();
} else {
    echo "Todos os campos são obrigatórios.";
}
exit;
?>
