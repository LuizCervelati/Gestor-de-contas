<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Usuário</title>
    <link rel="stylesheet" href="../gestor-de-contas/style/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
    <header>
        <h1>Gerenciar Usuário</h1>
    </header>
    <main>
        <section class="form-section">
            <h2>Pesquisar e Atualizar Usuário</h2>
            <form action="processa_formulario.php" method="POST">
                <div class="form-group">
                    <label for="user">Usuário:</label>
                    <input type="text" id="user" name="user" required placeholder="Digite o login do usuário">
                    <button type="submit" formaction="buscar_usuario.php">Buscar</button>
                </div>
                <div class="form-group">
                    <label for="nova_senha">Nova Senha:</label>
                    <input type="password" id="nova_senha" name="nova_senha" placeholder="Nova senha do usuário">
                </div>
                <div class="form-group">
                    <label for="setor">Setor:</label>
                    <input type="text" id="setor" name="setor" required>
                </div>
                <div class="form-group">
                    <label for="cargo">Cargo:</label>
                    <select id="cargo" name="cargo" required onchange="atualizarNivelAcesso()">
                        <option value="">Selecione o cargo</option>
                        <option value="Escriturária">Escriturária</option>
                        <option value="Aux Administrativo">Aux Administrativo</option>
                        <option value="Secretaria">Secretaria</option>
                        <option value="Gestor">Gestor</option>
                        <option value="Administrador">Administrador</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="nivel_acesso">Nível de Acesso:</label>
                    <input type="text" id="nivel_acesso" name="nivel_acesso" readonly>
                </div>
                <button type="submit">Atualizar Usuário</button>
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
