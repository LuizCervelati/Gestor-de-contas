<?php
session_start();
if (!isset($_SESSION['usuario']) || $_SESSION['nivel_acesso'] !== 'admin') {
    header('Location: login.php');
    exit();
}

include($_SERVER['DOCUMENT_ROOT']."/gestor-de-contas/conexao.php");

$id = $_GET['id'] ?? null;

if (!$id) {
    die("ID inválido.");
}

$notificacao = $conn->query("SELECT * FROM notificacoes WHERE id = $id")->fetch_assoc();

if (!$notificacao) {
    die("Notificação não encontrada.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nova_senha = password_hash($_POST['nova_senha'], PASSWORD_DEFAULT);
    $usuario_id = $_POST['usuario_id'];

    // Atualizar a senha do usuário
    $updateUser = $conn->prepare("UPDATE usuarios SET senha = ? WHERE id = ?");
    $updateUser->bind_param("si", $nova_senha, $usuario_id);
    $updateUser->execute();

    // Marcar a notificação como resolvida
    $conn->query("UPDATE notificacoes SET status = 'Resolvida' WHERE id = $id");

    echo "<script>alert('Senha alterada e notificação marcada como resolvida com sucesso!');
    window.location.href = 'notificacoes.php';</script>";
    exit;
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciador de Contas - Resolver Notificação</title>
    <link rel="stylesheet" href="../gestor-de-contas/style/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
<header>
    <h1>Gerenciador de Contas - Resolver Notificação</h1>
</header>

 <aside id="sidebar">
<h5>
<nav>
    <ul class="menu-principal"> 
        <li><a href="../gestor-de-contas/index.php"><i class="fas fa-home"></i> <span>Home</span></a></li>

        <li class="submenu">
            <a href="#"><i class="fas fa-file-contract"></i> <span>Contas</span></a>
            <ul class="submenu-contas">
                <li><a href="todas_contas.php"><span>Todas as Contas</span></a></li>
                <li><a href="setores/auditoria.php"><span>&nbsp;&nbsp;• Auditoria</span></a></li>
                <li><a href="setores/faturamento.php"><span>&nbsp;&nbsp;• Faturamento</span></a></li>
                <li><a href="setores/same.php"><span>&nbsp;&nbsp;• Same</span></a></li>
            </ul>
        </li>

        <?php if (isset($_SESSION['nivel_acesso']) && $_SESSION['nivel_acesso'] === 'admin') : ?>
            <li><a href="usuarios.php"><i class="fas fa-users"></i> <span>Usuários</span></a></li>
            <li><a href="log.php"><i class="fas fa-file-alt"></i> <span>Logs</span></a></li>
        <?php endif; ?>

        <li>
            <a href="notificacao.php"><i class="fas fa-bell"></i> <span>Notificações</span>
            <?php if ($notificacoes_pendentes > 0): ?>
                <span class="badge"><?= $notificacoes_pendentes ?></span>
            <?php endif; ?>
            </a>
        </li>

        <li class="bottom-nav">
            <a href="perfil_usuario.php"><i class="fas fa-user"></i> <span>Meu Perfil</span></a>
        </li>
        <li class="bottom-nav">
            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> <span>Sair</span></a>
        </li>
    </ul>
</nav>
</h5>
</aside>

<main>
    <section class="user-list">
        <h2>Resolver Solicitação de Senha</h2>
        <p><strong>Usuário:</strong> <?= htmlspecialchars($notificacao['nome_usuario']) ?></p>
        <p><strong>Nome Completo:</strong> <?= htmlspecialchars($notificacao['nome_completo']) ?></p>
        <p><strong>CPF:</strong> <?= htmlspecialchars($notificacao['cpf']) ?></p>
        <p><strong>Email:</strong> <?= htmlspecialchars($notificacao['email']) ?></p>

        <form method="POST">
            <input type="hidden" name="usuario_id" value="<?= $notificacao['usuario_id'] ?>">

            <label for="nova_senha">Nova Senha:</label>
            <input type="password" id="nova_senha" name="nova_senha" required style="padding: 10px; width: 300px; margin-bottom: 20px;">

            <br>
            <input type="submit" value="Alterar Senha e Marcar como Resolvida" class="button button-add">
        </form>
    </section>
</main>

</body>
</html>
