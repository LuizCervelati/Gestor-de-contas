<?php

// Configurações de conexão com o Oracle
$oracleHost = 'dbprd2.0718.cloudmv.com.br';
$oraclePort = '1521';
$oracleService = 'prd0718.db0718.mv0718vcn.oraclevcn.com';
$oracleUsername = 'acessoprd';
$oraclePassword = 'peps4m';

// Configurações de conexão com o MySQL
$mysqlHost = 'localhost';
$mysqlPort = '3306';
$mysqlDatabase = 'meu_banco';
$mysqlUsername = 'root';
$mysqlPassword = '';

// Função para buscar a última data_hora_alta no MySQL
function getLastUpdateTimestamp($mysqlConn) {
    $query = "SELECT MAX(data_hora_alta) AS last_update FROM contas";
    $stmt = $mysqlConn->query($query);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['last_update'];
}

function getMonthlyData($conn, $status) {
    $sql = "SELECT MONTH(data) AS month, COUNT(*) AS count 
            FROM contas 
            WHERE status = '$status' 
            GROUP BY MONTH(data)";
    $result = $conn->query($sql);
    $monthlyData = array_fill(1, 12, 0);
    while($row = $result->fetch_assoc()) {
        $monthlyData[intval($row['month'])] = $row['count'];
    }
    return $monthlyData;
}

$fechadas = getMonthlyData($conn, 'Fechada');
$atrasadas = getMonthlyData($conn, 'Atrasada');
$vencidas = getMonthlyData($conn, 'Vencida');
?>


try {
    // Conexão com o Oracle usando PDO
    $oracleConn = new PDO("oci:dbname=(DESCRIPTION=(ADDRESS_LIST=(ADDRESS=(PROTOCOL=TCP)(HOST=$oracleHost)(PORT=$oraclePort)))(CONNECT_DATA=(SERVICE_NAME=$oracleService)));charset=utf8", $oracleUsername, $oraclePassword);

    // Configurar PDO para lançar exceções em caso de erro
    $oracleConn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Conexão com o MySQL usando PDO
    $mysqlConn = new PDO("mysql:host=$mysqlHost;port=$mysqlPort;dbname=$mysqlDatabase;charset=utf8", $mysqlUsername, $mysqlPassword);

    // Configurar PDO para lançar exceções em caso de erro
    $mysqlConn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Obter a última data_hora_alta do MySQL
    $lastUpdate = getLastUpdateTimestamp($mysqlConn);

    // Query SQL para selecionar os dados do Oracle
    $oracleQuery = "SELECT p.cd_paciente, p.nm_paciente, a.cd_atendimento, l.ds_leito, 
                            NVL(a.hr_alta_medica, a.dt_alta) AS data_hora_alta, 
                            DECODE(a.dt_alta, NULL, 'Médica', 'Hospitalar') AS status, 
                            a.cd_convenio, u.ds_unid_int, u.cd_unid_int, u.cd_setor,
                            TO_DATE(a.dt_atendimento, 'dd/mm/yyyy') AS dt_internacao,
                            pp.nm_prestador
                     FROM dbamv.reg_fat r
                     JOIN dbamv.atendime a ON r.cd_atendimento = a.cd_atendimento
                     JOIN dbamv.paciente p ON p.cd_paciente = a.cd_paciente
                     JOIN dbamv.leito l ON l.cd_leito = a.cd_leito
                     JOIN dbamv.unid_int u ON u.cd_unid_int = l.cd_unid_int
                     JOIN dbamv.prestador pp ON pp.cd_prestador = a.cd_prestador
                     WHERE r.dt_final IS NOT NULL
                     AND a.dt_alta_medica IS NOT NULL
                     AND r.sn_fechada = 'N'
                     AND NVL(a.hr_alta_medica, a.dt_alta) > TO_DATE(:lastUpdate, 'YYYY-MM-DD HH24:MI:SS')
                     ORDER BY 5 DESC";

    // Preparação da declaração
    $oracleStmt = $oracleConn->prepare($oracleQuery);
    $oracleStmt->bindParam(':lastUpdate', $lastUpdate);
    $oracleStmt->execute();

    // Preparação da declaração de inserção para o MySQL
    $mysqlQuery = "INSERT INTO contas (
                        cd_paciente, nm_paciente, cd_atendimento, ds_leito, 
                        data_hora_alta, status, cd_convenio, ds_unid_int, 
                        cd_unid_int, cd_setor, dt_internacao, nm_prestador
                    ) VALUES (
                        :cd_paciente, :nm_paciente, :cd_atendimento, :ds_leito,
                        :data_hora_alta, :status, :cd_convenio, :ds_unid_int,
                        :cd_unid_int, :cd_setor, :dt_internacao, :nm_prestador
                    )";
    $mysqlStmt = $mysqlConn->prepare($mysqlQuery);

    

    // Iterar pelos resultados do Oracle e inserir no MySQL
    while ($row = $oracleStmt->fetch(PDO::FETCH_ASSOC)) {
        // Executar a inserção no MySQL
        $mysqlStmt->bindParam(':cd_paciente', $row['CD_PACIENTE']);
        $mysqlStmt->bindParam(':nm_paciente', $row['NM_PACIENTE']);
        $mysqlStmt->bindParam(':cd_atendimento', $row['CD_ATENDIMENTO']);
        $mysqlStmt->bindParam(':ds_leito', $row['DS_LEITO']);
        $mysqlStmt->bindParam(':data_hora_alta', $row['DATA_HORA_ALTA']);
        $mysqlStmt->bindParam(':status', $row['STATUS']);
        $mysqlStmt->bindParam(':cd_convenio', $row['CD_CONVENIO']);
        $mysqlStmt->bindParam(':ds_unid_int', $row['DS_UNID_INT']);
        $mysqlStmt->bindParam(':cd_unid_int', $row['CD_UNID_INT']);
        $mysqlStmt->bindParam(':cd_setor', $row['CD_SETOR']);
        $mysqlStmt->bindParam(':dt_internacao', $row['DT_INTERNACAO']);
        $mysqlStmt->bindParam(':nm_prestador', $row['NM_PRESTADOR']);
        $mysqlStmt->execute();
    }

    echo "Dados copiados com sucesso do Oracle para o MySQL.";

} catch (PDOException $e) {
    echo "Erro ao copiar os dados: " . $e->getMessage();
}

// Função para executar a cada 10 minutos
function executeEveryTenMinutes() {
    while (true) {
        // Executar a migração de dados
        main();

        // Esperar 10 minutos
        sleep(120);
    }
}

// Iniciar a execução periódica
executeEveryTenMinutes();

?>
