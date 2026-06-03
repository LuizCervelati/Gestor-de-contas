<?php 
include($_SERVER['DOCUMENT_ROOT']."/gestor-de-contas/conexao.php"); 
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Solicitar Recuperação de Senha</title>
  <link rel="stylesheet" href="../gestor-de-contas/style/styles.css">
  <link rel="stylesheet" href="../css/notificacao.css">
  <style>
    .modal-overlay {
      position: fixed; top: 0; left: 0; width: 100%; height: 100%;
      background-color: rgba(0, 0, 0, 0.6); display: none;
      justify-content: center; align-items: center; z-index: 9999;
    }
    .modal-content {
      background: #fff; padding: 30px; border-radius: 8px;
      max-width: 400px; text-align: center;
      box-shadow: 0 0 10px rgba(0,0,0,0.3); font-family: Arial, sans-serif;
    }
    .modal-content h3 {
      color: #007bff; margin-bottom: 15px;
    }
    .modal-content button {
      padding: 10px 20px; background-color: #007bff; color: #fff;
      border: none; border-radius: 4px; cursor: pointer;
    }
    .modal-content button:hover {
      background-color: #0056b3;
    }
  </style>
</head>
<body>

<div class="modal-overlay" id="modal">
  <div class="modal-content">
    <h3></h3>
    <button onclick="document.getElementById('modal').style.display='none'">OK</button>
  </div>
</div>

<div class="notificacao-senha-container">
  <h2 class="notificacao-senha-titulo">Solicitar Recuperação de Senha</h2>
  <form id="formRecuperacao" class="notificacao-senha-form">
    <label for="user">Nome de Usuário:</label>
    <input type="text" name="usuario" id="user" required class="notificacao-senha-input">

    <label for="nome">Nome Completo:</label>
    <input type="text" name="nome" id="nome" required class="notificacao-senha-input">

    <label for="cpf">CPF:</label>
    <input type="text" name="cpf" id="cpf" required pattern="[0-9]{3}\.[0-9]{3}\.[0-9]{3}-[0-9]{2}" class="notificacao-senha-input">

    <label for="email">Email:</label>
    <input type="email" name="email" id="email" required class="notificacao-senha-input">

    <input type="submit" value="Enviar Solicitação" class="notificacao-senha-botao">
  </form>
</div>

<script>
document.getElementById('formRecuperacao').addEventListener('submit', function(e) {
  e.preventDefault();
  const formData = new FormData(this);
  fetch('notificacao_processar_recuperacao.php', {
    method: 'POST',
    body: formData
  })
  .then(resp => resp.text())
  .then(msg => {
    document.querySelector('.modal-content h3').textContent = msg;
    document.getElementById('modal').style.display = 'flex';
  })
  .catch(() => {
    alert("Erro ao enviar solicitação.");
  });
});

// Máscara para CPF
document.getElementById('cpf').addEventListener('input', function(e) {
  let v = e.target.value.replace(/\D/g, '');
  if (v.length > 11) v = v.slice(0, 11);
  v = v.replace(/(\d{3})(\d)/, '$1.$2');
  v = v.replace(/(\d{3})(\d)/, '$1.$2');
  v = v.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
  e.target.value = v;
});
</script>

</body>
</html>
