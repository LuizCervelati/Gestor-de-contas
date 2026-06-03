<?php

// Definição da classe Database
class Database
{
    // Propriedades privadas para armazenar as conexões com os bancos de dados Oracle e MySQL
    private $oracleConn;
    private $mysqlConn;

    // Método construtor da classe. Ele é chamado automaticamente quando um objeto da classe é criado
    public function __construct($config)
    {
        // Chama o método privado connectOracle para conectar ao banco de dados Oracle usando as configurações fornecidas
        $this->oracleConn = $this->connectOracle($config['oracle']);
        
        // Chama o método privado connectMySQL para conectar ao banco de dados MySQL usando as configurações fornecidas
        $this->mysqlConn = $this->connectMySQL($config['mysql']);
    }

    // Método privado para conectar ao banco de dados Oracle
    private function connectOracle($config)
    {
        // Usa a função oci_connect para estabelecer a conexão com o Oracle
        $conn = oci_connect($config['username'], $config['password'], $config['connection_string']);
        
        // Verifica se a conexão falhou
        if (!$conn) {
            // Se a conexão falhou, obtém o erro e lança uma exceção com a mensagem de erro
            $e = oci_error();
            throw new Exception("Erro ao conectar ao Oracle: " . $e['message']);
        }
        
        // Retorna a conexão bem-sucedida
        return $conn;
    }

    // Método privado para conectar ao banco de dados MySQL
    private function connectMySQL($config)
    {
        // Usa a classe mysqli para estabelecer a conexão com o MySQL
        $conn = new mysqli($config['host'], $config['username'], $config['password'], $config['dbname']);
        
        // Verifica se a conexão falhou
        if ($conn->connect_error) {
            // Se a conexão falhou, lança uma exceção com a mensagem de erro
            throw new Exception("Erro ao conectar ao MySQL: " . $conn->connect_error);
        }
        
        // Retorna a conexão bem-sucedida
        return $conn;
    }

    // Método público para obter a conexão com o Oracle
    public function getOracleConn()
    {
        return $this->oracleConn;
    }

    // Método público para obter a conexão com o MySQL
    public function getMySQLConn()
    {
        return $this->mysqlConn;
    }

    // Método destrutor da classe. Ele é chamado automaticamente quando um objeto da classe é destruído
    public function __destruct()
    {
        // Se a conexão com o Oracle estiver ativa, fecha a conexão
        if ($this->oracleConn) {
            oci_close($this->oracleConn);
        }
        
        // Se a conexão com o MySQL estiver ativa, fecha a conexão
        if ($this->mysqlConn) {
            $this->mysqlConn->close();
        }
    }
}
?>
