<?php
session_start();

if (!isset($_SESSION['nivel_acesso']) || !in_array($_SESSION['nivel_acesso'], ['admin', 'gestor'])) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Usuário</title>
    <link rel="stylesheet" href="../gestor-de-contas/style/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <script>
        window.addEventListener('DOMContentLoaded', (event) => {
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('success')) {
                const messageBox = document.getElementById('message-box');
                messageBox.style.display = 'block';
                messageBox.textContent = 'Atualizado com sucesso';
                setTimeout(() => {
                    messageBox.style.display = 'none';
                }, 3000); // Esconde a mensagem após 3 segundos (3000 milissegundos)
            }
        });
    </script>
</head>
<body>
    <header>
        <h1>Editar Usuário</h1>
    </header>
    
    <aside id="sidebar">
        <nav>
            <ul>
                <li><a href="index.php"><i class="fas fa-home"></i> <span>Home</span></a></li>
                <li><a href="#"><i class="fas fa-file-contract"></i> <span>Contas</span></a></li>
                <li><a href="#"><i class="fas fa-sitemap"></i> <span>Setores</span></a></li>
                <li><a href="usuarios.php"><i class="fas fa-users"></i> <span>Usuários</span></a></li>
                <li><a href="#"><i class="fas fa-file-alt"></i> <span>Logs</span></a></li>
                <li><a href="#"><i class="fas fa-bell"></i> <span>Notificações</span></a></li>
                <li><a href="#"><i class="fas fa-key"></i> <span>Alterar Senha</span></a></li>
                <li><a href="#"><i class="fas fa-sign-out-alt"></i> <span>Sair</span></a></li>
            </ul>
        </nav>
    </aside>
    
    <main>
        <?php
        require_once 'conexao.php';

        $id = (int)($_GET['id'] ?? 0);

        if ($id <= 0) {
            echo '<p class="erro">ID de usuário inválido.</p>';
            $conn->close();
            exit;
        }

        $stmt = $conn->prepare("SELECT * FROM usuarios WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $usuario = $result->fetch_assoc();
        $stmt->close();
        $conn->close();

        if (!$usuario) {
            echo '<p class="erro">Usuário não encontrado.</p>';
            exit;
        }
        ?>
        <section class="form-section">
            <h2>Editar dados do usuário</h2>
            <div id="message-box"></div>
            <form action="processa_editar_usuario.php" method="POST">
                <input type="hidden" name="id" value="<?php echo $usuario['id']; ?>">
                <div class="form-group">
                    <label for="nome">Nome:</label>
                    <input type="text" id="nome" name="nome" value="<?php echo $usuario['nome']; ?>" required>
                </div>
                <div class="form-group">
                    <label for="telefone">Telefone:</label>
                    <input type="text" id="telefone" name="telefone" value="<?php echo $usuario['telefone']; ?>" required>
                </div>
                <div class="form-group">
                    <label for="setor">Setor:</label>
                    <input type="text" id="setor" name="setor" value="<?php echo $usuario['setor']; ?>" required>
                </div>
                <div class="form-group">
                    <label for="cargo">Cargo:</label>
                    <input type="text" id="cargo" name="cargo" value="<?php echo $usuario['cargo']; ?>" required>
                </div>
                <div class="form-group">
                    <label for="status">Status:</label>
                    <select id="status" name="status" required>
                        <option value="Ativado" <?php if ($usuario['status'] == 'Ativado') echo 'selected'; ?>>Ativado</option>
                        <option value="Desativado" <?php if ($usuario['status'] == 'Desativado') echo 'selected'; ?>>Desativado</option>
                    </select>
                </div>
                <button type="submit">Atualizar</button>
            </form>
        </section>
    </main>
    

</body>
</html>
