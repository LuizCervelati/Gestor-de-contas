<?php
session_start();
require_once 'conexao.php';

if (!isset($conn) || !($conn instanceof mysqli)) {
    http_response_code(500);
    echo json_encode(['error' => 'Conexão inválida']);
    exit;
}

$conn->set_charset('utf8mb4');

/**
 * Retorna array [1..12] com quantidade de fechadas por mês (tabela fechadas).
 */
function getMonthlyFechadas(mysqli $conn): array {
    // dt_fechamento existe na tabela `fechadas`
    $sql = "
        SELECT MONTH(dt_fechamento) AS mes, COUNT(*) AS qtd
        FROM fechadas
        GROUP BY MONTH(dt_fechamento)
    ";
    $res = $conn->query($sql);
    $dados = array_fill(1, 12, 0);

    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $m = (int)$row['mes'];
            if ($m >= 1 && $m <= 12) {
                $dados[$m] = (int)$row['qtd'];
            }
        }
        $res->free();
    }

    return $dados;
}

/**
 * Helper genérico para atrasadas/vencidas.
 * $tipo = 'atrasadas' ou 'vencidas'
 */
function getMonthlyPrazo(mysqli $conn, string $tipo): array {
    // Condição de horas conforme regra
    if ($tipo === 'atrasadas') {
        $cond = "TIMESTAMPDIFF(HOUR, dt_inicio_fluxo, NOW()) > 72
                 AND TIMESTAMPDIFF(HOUR, dt_inicio_fluxo, NOW()) <= 144";
    } elseif ($tipo === 'vencidas') {
        $cond = "TIMESTAMPDIFF(HOUR, dt_inicio_fluxo, NOW()) > 144";
    } else {
        return array_fill(1, 12, 0);
    }

    // Vamos agrupar por mês de dt_inicio_fluxo, somando as 4 tabelas
    $sql = "
        SELECT mes, SUM(qtd) AS total_mes
        FROM (
            SELECT MONTH(dt_inicio_fluxo) AS mes, COUNT(*) AS qtd
            FROM contas
            WHERE dt_inicio_fluxo IS NOT NULL
              AND dt_inicio_fluxo <> '0000-00-00 00:00:00'
              AND {$cond}
            GROUP BY MONTH(dt_inicio_fluxo)

            UNION ALL

            SELECT MONTH(dt_inicio_fluxo) AS mes, COUNT(*) AS qtd
            FROM auditoria
            WHERE dt_inicio_fluxo IS NOT NULL
              AND dt_inicio_fluxo <> '0000-00-00 00:00:00'
              AND {$cond}
            GROUP BY MONTH(dt_inicio_fluxo)

            UNION ALL

            SELECT MONTH(dt_inicio_fluxo) AS mes, COUNT(*) AS qtd
            FROM faturamento
            WHERE dt_inicio_fluxo IS NOT NULL
              AND dt_inicio_fluxo <> '0000-00-00 00:00:00'
              AND {$cond}
            GROUP BY MONTH(dt_inicio_fluxo)

            UNION ALL

            SELECT MONTH(dt_inicio_fluxo) AS mes, COUNT(*) AS qtd
            FROM same
            WHERE dt_inicio_fluxo IS NOT NULL
              AND dt_inicio_fluxo <> '0000-00-00 00:00:00'
              AND {$cond}
            GROUP BY MONTH(dt_inicio_fluxo)
        ) AS t
        GROUP BY mes
    ";

    $res = $conn->query($sql);
    $dados = array_fill(1, 12, 0);

    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $m = (int)$row['mes'];
            if ($m >= 1 && $m <= 12) {
                $dados[$m] = (int)$row['total_mes'];
            }
        }
        $res->free();
    }

    return $dados;
}

$fechadas  = getMonthlyFechadas($conn);
$atrasadas = getMonthlyPrazo($conn, 'atrasadas');
$vencidas  = getMonthlyPrazo($conn, 'vencidas');

echo json_encode([
    'fechadas'  => $fechadas,
    'atrasadas' => $atrasadas,
    'vencidas'  => $vencidas,
], JSON_UNESCAPED_UNICODE);
