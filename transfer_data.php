<?php

// Inclui o arquivo de configuração
require_once 'config/config.php';
// Inclui a classe Database
require_once 'src/Database.php';
// Inclui a classe TransferData
require_once 'src/TransferData.php';

// Carrega as configurações do banco de dados do arquivo de configuração
$config = require 'config/config.php';

try {
    // Cria uma nova instância da classe Database, passando as configurações
    $db = new Database($config);

    // Cria uma nova instância da classe TransferData, passando as conexões com Oracle e MySQL
    $transferData = new TransferData($db->getOracleConn(), $db->getMySQLConn());

    // Executa a transferência de dados
    $transferData->transfer();

    // Exibe uma mensagem de sucesso se a transferência for concluída sem erros
    echo "Dados transferidos com sucesso!";
} catch (Exception $e) {
    // Se ocorrer uma exceção, exibe a mensagem de erro
    echo $e->getMessage();
}
?>
