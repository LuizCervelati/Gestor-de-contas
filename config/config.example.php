<?php
// Copie este arquivo para config/config.php e preencha os valores
return [
    'oracle' => [
        'username'          => $_ENV['ORACLE_USER']    ?? 'seu_usuario_oracle',
        'password'          => $_ENV['ORACLE_PASS']    ?? 'sua_senha_oracle',
        'connection_string' => $_ENV['ORACLE_CONN']    ?? '(DESCRIPTION=(ADDRESS_LIST=(ADDRESS=(PROTOCOL=TCP)(HOST=seu_host)(PORT=1521)))(CONNECT_DATA=(SERVICE_NAME=seu_service)))',
    ],
    'mysql' => [
        'host'     => $_ENV['DB_HOST'] ?? 'localhost',
        'username' => $_ENV['DB_USER'] ?? 'root',
        'password' => $_ENV['DB_PASS'] ?? '',
        'dbname'   => $_ENV['DB_NAME'] ?? 'gestor_tcc',
    ],
];
