<?php
session_start();
session_destroy();
header('Location: login.php');
require_once __DIR__.'/conexao.php';
require_once __DIR__.'/funcoes.php';
registrar_login_event($conn, 'logout', 'logout manual');
exit();
?>
