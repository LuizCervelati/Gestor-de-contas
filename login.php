<?php
session_start();

if (isset($_SESSION['usuario'])) {
    header('Location: /gestor-de-contas/index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login</title>

  <link rel="stylesheet" href="style/styles.css">
  <style>
    .erro-login{
      background:#ffe0e0;
      color:#b30000;
      border:1px solid #ff4d4d;
      padding:10px;
      border-radius:6px;
      margin-bottom:12px
    }
    .mostrar-senha{
      display:flex;
      align-items:center;
      gap:6px;
      font-size:14px;
      margin-top:6px
    }

    /* Inputs & botões (seguindo sua paleta) */
    .input{
      width:100%;
      padding:9px 10px;
      border:1px solid #cbd5e1;
      border-radius:8px
    }
    .input:focus{
      border-color:#0b4a8f;
      outline:0;
      box-shadow:0 0 0 2px rgba(11,74,143,.12)
    }
    .form-group{margin-bottom:10px}
    .btn{
      cursor:pointer;
      border:none;
      border-radius:8px;
      padding:8px 12px;
      font-weight:600;
      background:#0b4a8f;
      color:#fff
    }
    .btn:hover{background:#093b73}
    .btn-primary{background:#114ca3}
    .btn-primary:hover{background:#0e3f88}
  </style>
</head>
<body class="login-page">
  <div class="login-container">
    <div class="login-left">
      <h2>Faça seu login</h2>

      <!-- Erros vindos por querystring -->
      <?php if (isset($_GET['erro'])): ?>
        <div class="erro-login">
          <?php
            if ($_GET['erro'] === 'usuario') echo "Usuário não encontrado.";
            elseif ($_GET['erro'] === 'senha') echo "Senha incorreta.";
            elseif ($_GET['erro'] === 'inativo') echo "Usuário inativo.";
          ?>
        </div>
      <?php endif; ?>

      <form action="/gestor-de-contas/processa_login.php" method="POST" autocomplete="off">
        <div class="form-group">
          <label for="user">Usuário:</label>
          <input type="text" id="user" name="user" placeholder="Seu usuário" required class="input">
        </div>

        <div class="form-group">
          <label for="senha">Senha:</label>
          <input type="password" id="senha" name="senha" placeholder="Sua senha" required class="input">
          <div class="mostrar-senha">
            <input type="checkbox" id="toggleSenha">
            <label for="toggleSenha">Mostrar senha</label>
          </div>
        </div>

        <button type="submit" class="btn btn-primary" style="width:100%">Entrar</button>

        <div style="margin-top: 15px; text-align: center;">
          <a href="politica.php" target="_blank" style="font-size: 13px; color: #007bff;">
            Política de Privacidade
          </a>
        </div>

        <!-- Removido o "Esqueceu a senha? Redefinir agora" para o TCC -->
      </form>
    </div>

    <div class="login-right">
      <div class="imagem-container">
        <img src="img/logo.png" alt="Logo">
      </div>
    </div>
  </div>

  <script>
    // Toggle senha do login
    const toggle = document.getElementById('toggleSenha');
    if (toggle) {
      toggle.addEventListener('change', function(){
        const campo = document.getElementById('senha');
        campo.type = this.checked ? 'text' : 'password';
      });
    }
  </script>
</body>
</html>
