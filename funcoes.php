<?php


/**
 * Registra movimentações de contas no log geral.
 *
 * @param mysqli $conn
 * @param int    $usuario_id
 * @param int    $conta_id
 * @param string $setor_origem
 * @param string $setor_destino
 * @param string $acao
 * @param array|string|null $meta   Dados extras (serão salvos em JSON)
 * @param string $event_type        Tipo de evento (ex.: movimentacao, sistema, erro)
 *
 * @throws Exception
 */
function registrar_log($conn, $usuario_id, $conta_id, $setor_origem, $setor_destino, $acao, $meta = null, $event_type = 'movimentacao')
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);

    // Se vier array/objeto, converte pra JSON; se vier null, deixa null
    if ($meta !== null) {
        $metaJson = json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    } else {
        $metaJson = null;
    }

    $sql = "INSERT INTO logs (
                usuario_id,
                conta_id,
                acao,
                setor_origem,
                setor_destino,
                data_hora,
                ip_acesso,
                user_agent,
                meta,
                event_type
            )
            VALUES (?, ?, ?, ?, ?, NOW(), ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception('Erro ao preparar registrar_log: ' . $conn->error . ' | ' . $sql);
    }

    $stmt->bind_param(
        "iisssssss",
        $usuario_id,
        $conta_id,
        $acao,
        $setor_origem,
        $setor_destino,
        $ip,
        $ua,
        $metaJson,
        $event_type
    );

    $stmt->execute();
    $stmt->close();
}

/**
 * Registra eventos de login (sucesso/falha) na tabela login_logs.
 *
 * @param mysqli $conn
 * @param string $status    'sucesso' ou 'falha'
 * @param string|null $mensagem Mensagem adicional (ex.: motivo da falha)
 *
 * @throws Exception
 */
function registrar_login_event($conn, $status, $mensagem = null)
{
    // Tenta pegar o usuário pelo POST (tela de login) ou pela sessão
    $usuario_user = $_POST['usuario'] ?? ($_SESSION['usuario'] ?? null);
    $usuario_id   = $_SESSION['user_id'] ?? null;
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);

    $sql = "INSERT INTO login_logs (
                usuario_id,
                user,
                status,
                ip_acesso,
                user_agent,
                mensagem
            )
            VALUES (?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception('Erro ao preparar registrar_login_event: ' . $conn->error . ' | ' . $sql);
    }

    $stmt->bind_param(
        "isssss",
        $usuario_id,
        $usuario_user,
        $status,
        $ip,
        $ua,
        $mensagem
    );

    $stmt->execute();
    $stmt->close();
}

/**
 * Renderiza o "badge" de situação da conta com a cor padrão do sistema.
 *
 * Usar em TODAS as telas:
 *   <?= render_status_badge($row['status'] ?? '') ?>
 *
 * As classes CSS esperadas (colocar no styles.css):
 *
 * .status-badge { ... }
 * .status-badge.status-vigente   { background: #28a745; color:#fff; }
 * .status-badge.status-atrasada  { background: #ffc107; color:#212529; }
 * .status-badge.status-estourada { background: #dc3545; color:#fff; }
 * .status-badge.status-desconhecida { background:#6c757d; color:#fff; }
 */
function render_status_badge(?string $status): string
{
    $status = trim($status ?? '');
    $label  = htmlspecialchars($status, ENT_QUOTES, 'UTF-8');

    // Classe base do chip
    $classe = 'status-badge ';

    // Normaliza para comparação (minúsculo)
    $statusLower = mb_strtolower($status, 'UTF-8');

    switch ($statusLower) {
        case 'vigente':
        case 'vigentes':
            $classe .= 'status-vigente';
            break;

        case 'atrasada':
        case 'atrasadas':
        case 'atrasado':
        case 'atrasados':
            $classe .= 'status-atrasada';
            break;

        case 'estourada':
        case 'estouradas':
        case 'estourado':
        case 'estourados':
        case 'prazo estourado':
            $classe .= 'status-estourada';
            break;

        default:
            $classe .= 'status-desconhecida';
            break;
    }

    return "<span class=\"{$classe}\">{$label}</span>";
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
