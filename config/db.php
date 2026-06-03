<?php
// /gestor-de-contas/config/db.php

function db(): mysqli
{
    static $conn = null;

    if ($conn === null) {
        $config = require __DIR__ . '/config.php';
        $dbConf = $config['mysql'];

        $conn = new mysqli(
            $dbConf['host'],
            $dbConf['username'],
            $dbConf['password'],
            $dbConf['dbname']
        );

        if ($conn->connect_error) {
            // Em produção: gravar log em vez de exibir erro
            die('Erro de conexão com o banco de dados.');
        }

        $conn->set_charset('utf8mb4');
    }

    return $conn;
}
