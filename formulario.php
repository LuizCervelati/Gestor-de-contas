<?php
session_start();

$mensagem = "";
$dados_usuario = [
    'user' => $_GET['user'] ?? '',
    'setor' => $_GET['setor'] ?? '',
    'cargo' => $_GET['cargo'] ?? '',
    'nivel_acesso' => $_GET['nivel_acesso'] ?? '',
    'status' => $_GET['status'] ?? ''
];

$cargos = ["Escriturária", "Aux Administrativo", "Secretaria", "Gestor", "Administrador"];
$setores = ["Same", "Faturamento", "Auditoria", "Administração"];
$statuses = ["Ativado", "Desativado"];
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Gerenciar Usuário</title>
    <link rel="stylesheet" href="../gestor-de-contas/style/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
 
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


<header><h1>Cadastro / Atualização de Usuário</h1></header>
<main>
    <section class="form-section">
        <?php if (isset($_GET['success'])): ?>
            <div id="message-box" style="background: #d4edda; padding: 10px; margin-bottom: 15px;">
                Usuário atualizado com sucesso!
            </div>
        <?php endif; ?>

        <form method="POST" action="processa_formulario.php">
            <div class="form-group">
                <label for="user">Usuário:</label>
                <input type="text" id="user" name="user" required value="<?= htmlspecialchars($dados_usuario['user']) ?>">
                <button type="submit" formaction="buscar_usuario.php">Buscar</button>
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
            <div class="form-group">
                <label for="status">Status:</label>
                <select id="status" name="status" required>
                    <?php foreach ($statuses as $st): ?>
                        <option value="<?= $st ?>" <?= $st === $dados_usuario['status'] ? 'selected' : '' ?>><?= $st ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" name="atualizar">Atualizar Usuário</button>
            <button type="submit" name="excluir" style="background-color: #dc3545; color: white;" onclick="return confirm('Tem certeza que deseja excluir este usuário?')">Excluir Usuário</button>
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
