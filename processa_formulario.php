<?php
session_start();

// Conexão com o banco
$conn = new mysqli("localhost", "root", "", "meu_banco");
if ($conn->connect_error) {
    die("Erro na conexão: " . $conn->connect_error);
}

$mensagem = "";
$dados_usuario = [
    'user' => '',
    'setor' => '',
    'cargo' => '',
    'nivel_acesso' => ''
];

$cargos = ["Escriturária", "Aux Administrativo", "Secretaria", "Gestor", "Administrador"];
$setores = ["Same", "Faturamento", "Auditoria", "Administração"];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['buscar'])) {
        $user = $_POST['user'] ?? '';
        $stmt = $conn->prepare("SELECT user, setor, cargo, nivel_acesso FROM usuarios WHERE user = ?");
        $stmt->bind_param("s", $user);
        $stmt->execute();
        $resultado = $stmt->get_result();

        if ($resultado->num_rows > 0) {
            $dados_usuario = $resultado->fetch_assoc();
        } else {
            $mensagem = "Usuário não encontrado.";
        }

        $stmt->close();
    }

    if (isset($_POST['atualizar'])) {
        $user = $_POST['user'] ?? '';
        $nova_senha = $_POST['nova_senha'] ?? '';
        $setor = $_POST['setor'] ?? '';
        $cargo = $_POST['cargo'] ?? '';
        $nivel_acesso = $_POST['nivel_acesso'] ?? 'usuario';

        if (!empty($nova_senha)) {
            $senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE usuarios SET senha=?, setor=?, cargo=?, nivel_acesso=? WHERE user=?");
            $stmt->bind_param("sssss", $senha_hash, $setor, $cargo, $nivel_acesso, $user);
        } else {
            $stmt = $conn->prepare("UPDATE usuarios SET setor=?, cargo=?, nivel_acesso=? WHERE user=?");
            $stmt->bind_param("ssss", $setor, $cargo, $nivel_acesso, $user);
        }

        if ($stmt->execute()) {
            $mensagem = "Usuário atualizado com sucesso!";
            $dados_usuario = ['user' => $user, 'setor' => $setor, 'cargo' => $cargo, 'nivel_acesso' => $nivel_acesso];
        } else {
            $mensagem = "Erro ao atualizar: " . $stmt->error;
        }

        $stmt->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Gerenciar Usuário</title>
    <link rel="stylesheet" href="../gestor-de-contas/style/styles.css">
</head>
<body>
    <header><h1>Cadastro / Atualização de Usuário</h1></header>
    <main>
        <section class="form-section">
            <?php if (!empty($mensagem)): ?>
                <div style="background: #d4edda; padding: 10px; margin-bottom: 15px;">
                    <?= $mensagem ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="user">Usuário:</label>
                    <input type="text" id="user" name="user" required value="<?= htmlspecialchars($dados_usuario['user']) ?>">
                    <button type="submit" name="buscar">Buscar</button>
                </div>
                <div class="form-group">
                    <label for="nova_senha">Nova Senha:</label>
                    <input type="password" id="nova_senha" name="nova_senha" placeholder="Nova senha (opcional)">
                </div>
                <div class="form-group">
                    <label for="setor">Setor:</label>
                    <select id="setor" name="setor" required>
                        <option value="">Selecione o setor</option>
                        <?php foreach ($setores as $setor): ?>
                            <option value="<?= $setor ?>" <?= $setor === $dados_usuario['setor'] ? 'selected' : '' ?>><?= $setor ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="cargo">Cargo:</label>
                    <select id="cargo" name="cargo" onchange="atualizarNivelAcesso()" required>
                        <option value="">Selecione o cargo</option>
                        <?php foreach ($cargos as $cargo): ?>
                            <option value="<?= $cargo ?>" <?= $cargo === $dados_usuario['cargo'] ? 'selected' : '' ?>><?= $cargo ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="nivel_acesso">Nível de Acesso:</label>
                    <input type="text" id="nivel_acesso" name="nivel_acesso" value="<?= htmlspecialchars($dados_usuario['nivel_acesso']) ?>" readonly>
                </div>
                <button type="submit" name="atualizar">Atualizar Usuário</button>
            </form>
        </section>
    </main>

    <script>
        function atualizarNivelAcesso() {
            const cargo = document.getElementById("cargo").value;
            const nivel = document.getElementById("nivel_acesso");
            if (cargo === "Gestor" || cargo === "Administrador") {
                nivel.value = "admin";
            } else {
                nivel.value = "usuario";
            }
        }
    </script>
</body>
</html>
