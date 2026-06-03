<?php

class TransferData
{
    private $oracleConn;
    private $mysqlConn;

    public function __construct($oracleConn, $mysqlConn)
    {
        $this->oracleConn = $oracleConn;
        $this->mysqlConn = $mysqlConn;
    }

    public function transfer()
    {
        // Consulta SQL no banco de dados Oracle
        $oracle_query = '
            SELECT p.cd_paciente, p.nm_paciente, a.cd_atendimento, l.ds_leito, l.ds_enfermaria, 
                   NVL(a.hr_alta_medica, a.dt_alta) AS data_hora_alta, 
                   DECODE(a.dt_alta, NULL, \'Médica\', \'Hospitalar\') AS status, 
                   a.cd_convenio, u.ds_unid_int, u.cd_unid_int, u.cd_setor
              FROM dbamv.reg_fat r
              JOIN dbamv.atendime a ON r.cd_atendimento = a.cd_atendimento
              JOIN dbamv.paciente p ON p.cd_paciente = a.cd_paciente
              JOIN dbamv.leito l ON l.cd_leito = a.cd_leito
              JOIN dbamv.unid_int u ON u.cd_unid_int = l.cd_unid_int
             WHERE r.dt_final IS NOT NULL
               AND r.sn_fechada = \'N\'
          ORDER BY 5 DESC';
        
        // Prepara a consulta SQL usando oci_parse
        $oracle_stmt = oci_parse($this->oracleConn, $oracle_query);
        // Executa a consulta SQL no Oracle
        oci_execute($oracle_stmt);

        // Itera sobre os resultados da consulta Oracle
        while ($row = oci_fetch_assoc($oracle_stmt)) {
            // Prepara a consulta de inserção no MySQL
            $mysql_query = "
                INSERT INTO mysql_table (cd_paciente, nm_paciente, cd_atendimento, ds_leito, ds_enfermaria, 
                                         data_hora_alta, status, cd_convenio, ds_unid_int, cd_unid_int, cd_setor)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            // Usa prepared statements para prevenir SQL injection
            $mysql_stmt = $this->mysqlConn->prepare($mysql_query);
            
            // Associa os valores das colunas do Oracle às placeholders da consulta MySQL
            $mysql_stmt->bind_param('sssssssssss', 
                $row['CD_PACIENTE'], $row['NM_PACIENTE'], $row['CD_ATENDIMENTO'], 
                $row['DS_LEITO'], $row['DS_ENFERMARIA'], $row['DATA_HORA_ALTA'], 
                $row['STATUS'], $row['CD_CONVENIO'], $row['DS_UNID_INT'], 
                $row['CD_UNID_INT'], $row['CD_SETOR']);

            // Executa a consulta no MySQL
            if (!$mysql_stmt->execute()) {
                // Se a execução falhar, lança uma exceção com a mensagem de erro
                throw new Exception("Erro ao inserir dados no MySQL: " . $mysql_stmt->error);
            }
        }

        // Libera os recursos associados à consulta Oracle
        oci_free_statement($oracle_stmt);
    }
}
?>
