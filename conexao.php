<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "gestor_tcc"; // banco de demonstração/TCC

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Falha na conexão: " . $conn->connect_error);
}
?>
