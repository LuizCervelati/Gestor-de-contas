<?php

// Configurações de conexão com o Oracle
$oracleHost = 'prd0718.db0718.mv0718vcn.oraclevcn.com';
$oraclePort = '1521';
$oracleService = 'prd0718';
$oracleUsername = 'acessoprd';
$oraclePassword = 'peps4m';

try {
    // Conexão com o Oracle usando PDO
    $dsn = "oci:dbname=(DESCRIPTION=(ADDRESS_LIST=(ADDRESS=(PROTOCOL=TCP)(HOST=$oracleHost)(PORT=$oraclePort)))(CONNECT_DATA=(SERVICE_NAME=$oracleService)));charset=utf8";
    $oracleConn = new PDO($dsn, $oracleUsername, $oraclePassword);
    
    // Configurar PDO para lançar exceções em caso de erro
    $oracleConn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "Conexão com Oracle estabelecida com sucesso.\n";
} catch (PDOException $e) {
    echo "Erro ao conectar ao Oracle: " . $e->getMessage() . "\n";
}
?>
