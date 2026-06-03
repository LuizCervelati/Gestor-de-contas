<?php
session_start();
if (!isset($_SESSION['usuario']) || $_SESSION['nivel_acesso'] !== 'admin') {
    header('Location: login.php');
    exit();
}

include($_SERVER['DOCUMENT_ROOT'] . "/gestor-de-contas/conexao.php");

// CONTAR NOTIFICAÇÕES PENDENTES
$notificacoes_pendentes = 0;
$notificacoes_query = $conn->query("SELECT COUNT(*) as total FROM notificacoes WHERE status = 'Pendente'");
if ($notificacoes_query) {
    $row = $notificacoes_query->fetch_assoc();
    $notificacoes_pendentes = $row['total'];
}

$result = $conn->query("SELECT * FROM notificacoes ORDER BY data_solicitacao DESC");
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciador de Contas - Notificações</title>

    <!-- CSS principal do sistema -->
    <link rel="stylesheet" href="/gestor-de-contas/style/styles.css">

    <!-- Font Awesome -->
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

    <style>
        .badge {
            background-color: red;
            color: white;
            border-radius: 50%;
            padding: 3px 8px;
            font-size: 12px;
            margin-left: 6px;
        }
    </style>
</head>
<body>
<header>
    <h1>Gerenciador de Contas - Notificações</h1>
</header>

<?php include __DIR__ . '/partials/sidebar.php'; ?>

<main>
    <section class="user-list">
        <h2>Solicitações de Recuperação de Senha</h2>
        <table>
            <thead>
            <tr>
                <th>ID</th>
                <th>Usuário</th>
                <th>Nome</th>
                <th>CPF</th>
                <th>Email</th>
                <th>Tipo</th>
                <th>Status</th>
                <th>Ação</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= (int)$row['id'] ?></td>
                        <td><?= htmlspecialchars($row['nome_usuario']) ?></td>
                        <td><?= htmlspecialchars($row['nome_completo']) ?></td>
                        <td><?= htmlspecialchars($row['cpf']) ?></td>
                        <td><?= htmlspecialchars($row['email']) ?></td>
                        <td><?= htmlspecialchars($row['tipo']) ?></td>
                        <td>
                            <?php if ($row['status'] === "Pendente"): ?>
                                <span style="color: orange; font-weight: bold;">Pendente</span>
                            <?php else: ?>
                                <span style="color: green; font-weight: bold;">Resolvida</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($row['status'] === "Pendente"): ?>
                                <a href="resolver_notificacao.php?id=<?= (int)$row['id'] ?>"
                                   class="button button-edit">Resolver</a>
                            <?php else: ?>
                                Resolvida
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="8">Nenhuma solicitação encontrada</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </section>
</main>

<!-- Script para abrir/fechar submenu "Contas" -->
<script>
document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll(".submenu > a").forEach(function (el) {
        el.addEventListener("click", function (e) {
            e.preventDefault();
            const sub = this.parentElement.querySelector(".submenu-contas");
            if (sub) {
                sub.classList.toggle("visible");
            }
        });
    });
});
</script>

</body>
</html>
