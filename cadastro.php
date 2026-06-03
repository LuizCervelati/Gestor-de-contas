<?php
session_start();
if (isset($_SESSION['usuario'])) {
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro</title>
    <link rel="stylesheet" href="../gestor-de-contas/style/styles.css">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-left">
            <h2>Crie sua conta</h2>
            
            <form action="processa_cadastro.php" method="POST">
                <div class="form-group">
                    <label for="nome">Nome:</label>
                    <input type="text" id="nome" name="nome" placeholder="Nome completo" required>
                </div>

                <div class="form-group">
                    <label for="user">Usuário do igual ao MV Soul:</label>
                    <input type="text" id="user" name="user" placeholder="Seu usuário" required>
                </div>

                <div class="form-group">
                    <label for="telefone">Telefone:</label>
                    <input type="text" id="telefone" name="telefone" placeholder="Telefone - ramal" required>
                </div>

                <div class="form-group">
                    <label for="setor">Setor:</label>
                    <select id="setor" name="setor" required>
                        <option value="">Selecione o setor</option>
                        <option value="Same">Same</option>
                        <option value="Faturamento">Faturamento</option>
                        <option value="Auditoria">Auditoria</option>
                        <option value="Administração">Administração</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="cargo">Cargo:</label>
                    <select id="cargo" name="cargo" required>
                        <option value="">Selecione o cargo</option>
                        <option value="Escriturária">Escriturária</option>
                        <option value="Aux Administrativo">Aux Administrativo</option>
                        <option value="Secretaria">Secretaria</option>
                        <option value="Gestor">Gestor</option>
                        <option value="Administrador">Administrador</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="data_nascimento">Data de Nascimento:</label>
                    <input type="date" id="data_nascimento" name="data_nascimento" required>
                </div>

                <div class="form-group">
                    <label for="senha">Senha:</label>
                    <input type="password" id="senha" name="senha" placeholder="Senha" required>
                </div>

                <div class="form-group">
                    <label for="confirmar_senha">Confirmar Senha:</label>
                    <input type="password" id="confirmar_senha" name="confirmar_senha" placeholder="Confirme sua senha" required>
                </div>

                <p style="font-size: 0.85rem; color: #6c757d; margin-bottom: 0.75rem;">Sua conta será criada com acesso básico. Um administrador pode alterar seu nível de acesso posteriormente.</p>

                <button type="submit">Cadastrar</button>
            </form>
        </div>

        <div class="login-right">
            <div class="imagem-container">
                <img src="../gestor-de-contas/img/logo.png" alt="Imagem de Cadastro">
                <p>Gerenciador de Contas</p>
            </div>
        </div>
    </div>
</body>
</html>
