<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header('Location: /gestor-de-contas/login.php');
    exit();
}

require_once __DIR__ . '/conexao.php';

$usuario = $_SESSION['usuario'] ?? '';

$stmt = $conn->prepare("SELECT * FROM usuarios WHERE user = ? LIMIT 1");
$stmt->bind_param("s", $usuario);
$stmt->execute();
$result = $stmt->get_result();
$dados  = $result->fetch_assoc();
$stmt->close();

$notificacoes_pendentes = 0;
if ($conn instanceof mysqli) {
    $qryNotif = $conn->query("SELECT COUNT(*) AS total FROM notificacoes WHERE status = 'Pendente'");
    if ($qryNotif) {
        $row = $qryNotif->fetch_assoc();
        $notificacoes_pendentes = (int)($row['total'] ?? 0);
    }
}

$iniciais = '';
$nome = $dados['nome'] ?? $dados['user'] ?? 'U';
$partes = explode(' ', trim($nome));
$iniciais = mb_strtoupper(mb_substr($partes[0], 0, 1));
if (count($partes) > 1) $iniciais .= mb_strtoupper(mb_substr(end($partes), 0, 1));

$nivelLabel = ['admin' => 'Administrador', 'gestor' => 'Gestor', 'usuario' => 'Usuário'];
$nivelTexto = $nivelLabel[$dados['nivel_acesso'] ?? ''] ?? ($dados['nivel_acesso'] ?? '—');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Perfil — Gerenciador de Contas</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/gestor-de-contas/style/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

    <style>
    :root {
        --navy:       #0a1628;
        --navy-mid:   #0f2040;
        --navy-light: #1a3a6e;
        --accent:     #2563eb;
        --accent-glow:#3b82f6;
        --gold:       #f59e0b;
        --surface:    #ffffff;
        --surface-2:  #f8fafc;
        --border:     #e2e8f0;
        --border-focus:#2563eb;
        --text-primary:#0f172a;
        --text-secondary:#475569;
        --text-muted:  #94a3b8;
        --success:    #16a34a;
        --danger:     #dc2626;
        --radius-sm:  6px;
        --radius:     12px;
        --radius-lg:  18px;
        --shadow-card:0 4px 6px -1px rgba(0,0,0,.06), 0 10px 30px -5px rgba(0,0,0,.1);
        --shadow-deep:0 20px 60px -10px rgba(10,22,40,.25);
        --font-main:  'Sora', sans-serif;
        --font-mono:  'JetBrains Mono', monospace;
    }

    body {
        font-family: var(--font-main);
        background: #eef2f7;
        background-image:
            radial-gradient(ellipse 800px 600px at 0% 0%, rgba(37,99,235,.06) 0%, transparent 70%),
            radial-gradient(ellipse 600px 500px at 100% 100%, rgba(245,158,11,.04) 0%, transparent 70%);
        min-height: 100vh;
    }

    main {
        flex: 1;
        padding: 28px 28px 40px;
        margin-left: 70px;
        transition: margin-left .3s ease;
    }
    aside:hover + main { margin-left: 220px; }
    @media (max-width: 768px) { main { margin-left: 0; padding: 16px; } }

    /* ── PAGE WRAPPER ── */
    .perfil-page {
        max-width: 1020px;
        margin: 0 auto;
        animation: fadeUp .5s ease both;
    }

    @keyframes fadeUp {
        from { opacity: 0; transform: translateY(18px); }
        to   { opacity: 1; transform: translateY(0); }
    }

    /* ── PAGE HEADER ── */
    .perfil-page-header {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 24px;
    }
    .perfil-page-header h1 {
        font-size: 1.4rem;
        font-weight: 700;
        color: var(--navy);
        margin: 0;
    }
    .perfil-page-header p {
        font-size: .83rem;
        color: var(--text-secondary);
        margin: 2px 0 0;
    }
    .perfil-page-header-icon {
        width: 42px; height: 42px;
        border-radius: 10px;
        background: linear-gradient(135deg, var(--navy-light), var(--accent));
        display: flex; align-items: center; justify-content: center;
        color: #fff; font-size: 1rem;
        flex-shrink: 0;
        box-shadow: 0 4px 12px rgba(37,99,235,.35);
    }

    /* ── LAYOUT ── */
    .perfil-layout {
        display: grid;
        grid-template-columns: 260px 1fr;
        gap: 20px;
        align-items: start;
    }
    @media (max-width: 820px) {
        .perfil-layout { grid-template-columns: 1fr; }
    }

    /* ── IDENTITY PANEL ── */
    .identity-panel {
        background: var(--navy);
        border-radius: var(--radius-lg);
        overflow: hidden;
        box-shadow: var(--shadow-deep);
        position: relative;
    }
    .identity-panel::before {
        content: '';
        position: absolute;
        top: -60px; right: -60px;
        width: 200px; height: 200px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(37,99,235,.3), transparent 70%);
        pointer-events: none;
    }
    .identity-panel::after {
        content: '';
        position: absolute;
        bottom: 20px; left: -40px;
        width: 140px; height: 140px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(245,158,11,.12), transparent 70%);
        pointer-events: none;
    }
    .identity-banner {
        height: 80px;
        background: linear-gradient(135deg, var(--navy-mid) 0%, var(--navy-light) 100%);
        position: relative;
    }
    .identity-banner-pattern {
        position: absolute; inset: 0;
        background-image: repeating-linear-gradient(
            45deg,
            transparent,
            transparent 8px,
            rgba(255,255,255,.025) 8px,
            rgba(255,255,255,.025) 9px
        );
    }
    .identity-avatar-wrap {
        display: flex;
        justify-content: center;
        margin-top: -32px;
        position: relative;
        z-index: 1;
    }
    .identity-avatar {
        width: 64px; height: 64px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--accent-glow), var(--gold));
        display: flex; align-items: center; justify-content: center;
        font-family: var(--font-main);
        font-size: 1.35rem;
        font-weight: 700;
        color: #fff;
        border: 3px solid var(--navy);
        box-shadow: 0 0 0 2px rgba(255,255,255,.12), 0 8px 20px rgba(0,0,0,.3);
        letter-spacing: -.5px;
    }
    .identity-info {
        padding: 12px 20px 24px;
        text-align: center;
        position: relative; z-index: 1;
    }
    .identity-name {
        font-size: .95rem;
        font-weight: 600;
        color: #fff;
        margin: 0 0 3px;
        line-height: 1.3;
    }
    .identity-user {
        font-family: var(--font-mono);
        font-size: .72rem;
        color: rgba(255,255,255,.45);
        margin: 0 0 12px;
    }
    .identity-badges {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        justify-content: center;
        margin-bottom: 20px;
    }
    .identity-badge {
        padding: 3px 10px;
        border-radius: 99px;
        font-size: .72rem;
        font-weight: 600;
        letter-spacing: .3px;
    }
    .badge-nivel {
        background: rgba(37,99,235,.25);
        color: #93c5fd;
        border: 1px solid rgba(37,99,235,.35);
    }
    .badge-setor {
        background: rgba(245,158,11,.18);
        color: #fcd34d;
        border: 1px solid rgba(245,158,11,.3);
    }
    .identity-meta {
        border-top: 1px solid rgba(255,255,255,.07);
        padding-top: 16px;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .identity-meta-item {
        display: flex;
        align-items: center;
        gap: 10px;
        text-align: left;
    }
    .identity-meta-icon {
        width: 30px; height: 30px;
        border-radius: 8px;
        background: rgba(255,255,255,.06);
        display: flex; align-items: center; justify-content: center;
        color: rgba(255,255,255,.4);
        font-size: .75rem;
        flex-shrink: 0;
    }
    .identity-meta-label {
        font-size: .68rem;
        color: rgba(255,255,255,.35);
        text-transform: uppercase;
        letter-spacing: .5px;
        line-height: 1;
    }
    .identity-meta-value {
        font-size: .8rem;
        color: rgba(255,255,255,.75);
        font-weight: 500;
        margin-top: 1px;
    }

    /* ── FORM CARD ── */
    .perfil-form-card {
        background: var(--surface);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-card);
        border: 1px solid var(--border);
        overflow: hidden;
    }

    /* ── SECTION ── */
    .form-section {
        padding: 24px 28px;
    }
    .form-section + .form-section {
        border-top: 1px solid var(--border);
    }
    .form-section-header {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 20px;
    }
    .form-section-icon {
        width: 34px; height: 34px;
        border-radius: 9px;
        display: flex; align-items: center; justify-content: center;
        font-size: .8rem;
        flex-shrink: 0;
    }
    .icon-access  { background: #eff6ff; color: #2563eb; }
    .icon-person  { background: #f0fdf4; color: #16a34a; }
    .icon-lock    { background: #fefce8; color: #ca8a04; }
    .form-section-title {
        font-size: .9rem;
        font-weight: 700;
        color: var(--text-primary);
        margin: 0;
    }
    .form-section-subtitle {
        font-size: .75rem;
        color: var(--text-muted);
        margin: 1px 0 0;
    }
    .readonly-tag {
        margin-left: auto;
        font-size: .68rem;
        font-weight: 600;
        color: var(--text-muted);
        background: var(--surface-2);
        border: 1px solid var(--border);
        padding: 2px 8px;
        border-radius: 99px;
        letter-spacing: .3px;
    }

    /* ── GRID ── */
    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 14px 18px;
    }
    .form-grid.cols-1 { grid-template-columns: 1fr; }
    @media (max-width: 560px) { .form-grid { grid-template-columns: 1fr; } }

    /* ── FIELD ── */
    .form-field {
        display: flex;
        flex-direction: column;
        gap: 5px;
    }
    .form-field label {
        font-size: .75rem;
        font-weight: 600;
        color: var(--text-secondary);
        letter-spacing: .2px;
    }
    .input-wrap {
        position: relative;
    }
    .input-wrap .input-icon {
        position: absolute;
        left: 11px; top: 50%;
        transform: translateY(-50%);
        color: var(--text-muted);
        font-size: .78rem;
        pointer-events: none;
    }
    .perfil-input {
        width: 100%;
        padding: 9px 12px;
        border-radius: var(--radius-sm);
        border: 1.5px solid var(--border);
        font-size: .85rem;
        font-family: var(--font-main);
        color: var(--text-primary);
        background: var(--surface);
        transition: border-color .15s, box-shadow .15s, background .15s;
        box-sizing: border-box;
    }
    .perfil-input.has-icon { padding-left: 30px; }
    .perfil-input:focus {
        outline: none;
        border-color: var(--border-focus);
        box-shadow: 0 0 0 3px rgba(37,99,235,.12);
        background: #fafcff;
    }
    .perfil-input-readonly {
        background: var(--surface-2);
        color: var(--text-secondary);
        cursor: not-allowed;
        border-color: #e9eef5;
    }
    .perfil-input-readonly:focus {
        border-color: #e9eef5;
        box-shadow: none;
        background: var(--surface-2);
    }

    /* ── PASSWORD STRENGTH ── */
    .password-hint {
        display: flex;
        align-items: center;
        gap: 5px;
        font-size: .72rem;
        color: var(--text-muted);
        margin-top: 2px;
    }
    .password-hint i { font-size: .65rem; }
    .strength-bar {
        height: 3px;
        border-radius: 99px;
        background: var(--border);
        margin-top: 6px;
        overflow: hidden;
    }
    .strength-fill {
        height: 100%;
        border-radius: 99px;
        width: 0%;
        transition: width .3s, background .3s;
    }

    /* ── LGPD ── */
    .lgpd-block {
        padding: 16px 28px 20px;
        border-top: 1px solid var(--border);
        background: var(--surface-2);
    }
    .lgpd-inner {
        display: flex;
        align-items: flex-start;
        gap: 12px;
    }
    .lgpd-checkbox-wrap {
        position: relative;
        flex-shrink: 0;
        margin-top: 1px;
    }
    .lgpd-checkbox-wrap input[type="checkbox"] {
        appearance: none;
        -webkit-appearance: none;
        width: 18px; height: 18px;
        border: 1.5px solid var(--border);
        border-radius: 5px;
        cursor: pointer;
        background: #fff;
        transition: all .15s;
        display: block;
    }
    .lgpd-checkbox-wrap input[type="checkbox"]:checked {
        background: var(--accent);
        border-color: var(--accent);
    }
    .lgpd-checkbox-wrap input[type="checkbox"]:checked::after {
        content: '';
        position: absolute;
        top: 3px; left: 6px;
        width: 5px; height: 9px;
        border: 2px solid #fff;
        border-top: none; border-left: none;
        transform: rotate(45deg);
    }
    .lgpd-text-block {
        font-size: .79rem;
        color: var(--text-secondary);
        line-height: 1.55;
    }
    .lgpd-text-block strong { color: var(--text-primary); }
    .lgpd-link {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        margin-top: 5px;
        font-size: .73rem;
        font-weight: 600;
        color: var(--accent);
        text-decoration: none;
        padding: 3px 9px;
        border-radius: 6px;
        border: 1px solid rgba(37,99,235,.25);
        background: rgba(37,99,235,.05);
        transition: background .15s, border-color .15s;
    }
    .lgpd-link:hover {
        background: rgba(37,99,235,.1);
        border-color: var(--accent);
    }

    /* ── SUBMIT FOOTER ── */
    .form-footer {
        padding: 16px 28px;
        border-top: 1px solid var(--border);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }
    .form-footer-hint {
        font-size: .75rem;
        color: var(--text-muted);
        display: flex;
        align-items: center;
        gap: 5px;
    }
    .btn-submit {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 28px;
        border-radius: 8px;
        border: none;
        background: linear-gradient(135deg, #1d4ed8, #2563eb);
        color: #fff;
        font-family: var(--font-main);
        font-size: .88rem;
        font-weight: 600;
        cursor: pointer;
        letter-spacing: .2px;
        box-shadow: 0 4px 12px rgba(37,99,235,.35);
        transition: transform .15s, box-shadow .15s, background .15s;
        white-space: nowrap;
    }
    .btn-submit:hover {
        background: linear-gradient(135deg, #1a44c2, #1d4ed8);
        transform: translateY(-1px);
        box-shadow: 0 6px 20px rgba(37,99,235,.4);
    }
    .btn-submit:active { transform: translateY(0); }

    /* ── SUCCESS BANNER ── */
    .alert-success {
        margin: 16px 28px 0;
        padding: 10px 14px;
        border-radius: 9px;
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        color: #15803d;
        font-size: .82rem;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 8px;
        animation: slideIn .3s ease both;
    }
    @keyframes slideIn {
        from { opacity: 0; transform: translateY(-8px); }
        to   { opacity: 1; transform: translateY(0); }
    }

    /* ── VALIDATION ── */
    .is-invalid {
        border-color: var(--danger) !important;
        box-shadow: 0 0 0 3px rgba(220,38,38,.1) !important;
    }
    </style>
</head>
<body>

<?php include __DIR__ . '/partials/sidebar.php'; ?>

<main>
<div class="perfil-page">

    <!-- Page Header -->
    <div class="perfil-page-header">
        <div class="perfil-page-header-icon"><i class="fas fa-user-cog"></i></div>
        <div>
            <h1>Meu Perfil</h1>
            <p>Gerencie suas informações pessoais e configurações de acesso</p>
        </div>
    </div>

    <div class="perfil-layout">

        <!-- ── IDENTITY PANEL ── -->
        <div class="identity-panel">
            <div class="identity-banner">
                <div class="identity-banner-pattern"></div>
            </div>

            <div class="identity-avatar-wrap">
                <div class="identity-avatar"><?= htmlspecialchars($iniciais) ?></div>
            </div>

            <div class="identity-info">
                <p class="identity-name"><?= htmlspecialchars($dados['nome'] ?? $dados['user'] ?? '') ?></p>
                <p class="identity-user">@<?= htmlspecialchars($dados['user'] ?? '') ?></p>

                <div class="identity-badges">
                    <?php if (!empty($dados['nivel_acesso'])): ?>
                    <span class="identity-badge badge-nivel">
                        <i class="fas fa-shield-alt" style="margin-right:4px;font-size:.65rem;"></i>
                        <?= htmlspecialchars($nivelTexto) ?>
                    </span>
                    <?php endif; ?>
                    <?php if (!empty($dados['setor'])): ?>
                    <span class="identity-badge badge-setor">
                        <?= htmlspecialchars($dados['setor']) ?>
                    </span>
                    <?php endif; ?>
                </div>

                <div class="identity-meta">
                    <?php if (!empty($dados['cargo'])): ?>
                    <div class="identity-meta-item">
                        <div class="identity-meta-icon"><i class="fas fa-briefcase"></i></div>
                        <div>
                            <div class="identity-meta-label">Cargo</div>
                            <div class="identity-meta-value"><?= htmlspecialchars($dados['cargo']) ?></div>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($dados['email'])): ?>
                    <div class="identity-meta-item">
                        <div class="identity-meta-icon"><i class="fas fa-envelope"></i></div>
                        <div>
                            <div class="identity-meta-label">E-mail</div>
                            <div class="identity-meta-value" style="word-break:break-all;"><?= htmlspecialchars($dados['email']) ?></div>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($dados['telefone'])): ?>
                    <div class="identity-meta-item">
                        <div class="identity-meta-icon"><i class="fas fa-phone"></i></div>
                        <div>
                            <div class="identity-meta-label">Telefone</div>
                            <div class="identity-meta-value"><?= htmlspecialchars($dados['telefone']) ?></div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ── FORM CARD ── -->
        <div class="perfil-form-card">

            <?php if (isset($_GET['sucesso']) && $_GET['sucesso'] == 1): ?>
            <div class="alert-success">
                <i class="fas fa-check-circle"></i>
                Suas informações foram atualizadas com sucesso.
            </div>
            <?php endif; ?>

            <form action="processa_perfil.php" method="POST" onsubmit="return validarSenha();" id="perfilForm">

                <!-- Seção 1: Acesso -->
                <div class="form-section">
                    <div class="form-section-header">
                        <div class="form-section-icon icon-access"><i class="fas fa-id-card"></i></div>
                        <div>
                            <div class="form-section-title">Informações de acesso</div>
                            <div class="form-section-subtitle">Dados gerenciados pelo administrador</div>
                        </div>
                        <span class="readonly-tag"><i class="fas fa-lock" style="margin-right:3px;"></i>Somente leitura</span>
                    </div>

                    <div class="form-grid">
                        <div class="form-field">
                            <label>Usuário</label>
                            <div class="input-wrap">
                                <i class="fas fa-at input-icon"></i>
                                <input type="text" class="perfil-input perfil-input-readonly has-icon"
                                       value="<?= htmlspecialchars($dados['user'] ?? '') ?>" disabled>
                            </div>
                        </div>
                        <div class="form-field">
                            <label>Cargo</label>
                            <div class="input-wrap">
                                <i class="fas fa-briefcase input-icon"></i>
                                <input type="text" class="perfil-input perfil-input-readonly has-icon"
                                       value="<?= htmlspecialchars($dados['cargo'] ?? '') ?>" disabled>
                            </div>
                        </div>
                        <div class="form-field">
                            <label>Setor</label>
                            <div class="input-wrap">
                                <i class="fas fa-building input-icon"></i>
                                <input type="text" class="perfil-input perfil-input-readonly has-icon"
                                       value="<?= htmlspecialchars($dados['setor'] ?? '') ?>" disabled>
                            </div>
                        </div>
                        <div class="form-field">
                            <label>Nível de acesso</label>
                            <div class="input-wrap">
                                <i class="fas fa-shield-alt input-icon"></i>
                                <input type="text" class="perfil-input perfil-input-readonly has-icon"
                                       value="<?= htmlspecialchars($nivelTexto) ?>" disabled>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Seção 2: Dados pessoais -->
                <div class="form-section">
                    <div class="form-section-header">
                        <div class="form-section-icon icon-person"><i class="fas fa-user"></i></div>
                        <div>
                            <div class="form-section-title">Dados pessoais</div>
                            <div class="form-section-subtitle">Informações visíveis no sistema</div>
                        </div>
                    </div>

                    <div class="form-grid cols-1" style="margin-bottom:14px;">
                        <div class="form-field">
                            <label>Nome completo</label>
                            <div class="input-wrap">
                                <i class="fas fa-user input-icon"></i>
                                <input type="text" name="nome" class="perfil-input has-icon"
                                       value="<?= htmlspecialchars($dados['nome'] ?? '') ?>" required placeholder="Seu nome completo">
                            </div>
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="form-field">
                            <label>CPF</label>
                            <div class="input-wrap">
                                <i class="fas fa-id-badge input-icon"></i>
                                <input type="text" name="cpf" id="cpf" class="perfil-input has-icon"
                                       value="<?= htmlspecialchars($dados['cpf'] ?? '') ?>" placeholder="000.000.000-00" required>
                            </div>
                        </div>
                        <div class="form-field">
                            <label>Telefone</label>
                            <div class="input-wrap">
                                <i class="fas fa-phone input-icon"></i>
                                <input type="text" name="telefone" id="telefone" class="perfil-input has-icon"
                                       value="<?= htmlspecialchars($dados['telefone'] ?? '') ?>" placeholder="(00) 00000-0000">
                            </div>
                        </div>
                        <div class="form-field">
                            <label>E-mail</label>
                            <div class="input-wrap">
                                <i class="fas fa-envelope input-icon"></i>
                                <input type="email" name="email" class="perfil-input has-icon"
                                       value="<?= htmlspecialchars($dados['email'] ?? '') ?>" placeholder="seu@email.com">
                            </div>
                        </div>
                        <div class="form-field">
                            <label>Data de nascimento</label>
                            <div class="input-wrap">
                                <i class="fas fa-calendar input-icon"></i>
                                <input type="date" name="data_nasc" class="perfil-input has-icon"
                                       value="<?= htmlspecialchars($dados['data_nasc'] ?? '') ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Seção 3: Senha -->
                <div class="form-section">
                    <div class="form-section-header">
                        <div class="form-section-icon icon-lock"><i class="fas fa-key"></i></div>
                        <div>
                            <div class="form-section-title">Alterar senha</div>
                            <div class="form-section-subtitle">Deixe em branco para manter a senha atual</div>
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="form-field">
                            <label>Nova senha</label>
                            <div class="input-wrap">
                                <i class="fas fa-lock input-icon"></i>
                                <input type="password" id="nova_senha" name="nova_senha"
                                       class="perfil-input has-icon" placeholder="••••••••" autocomplete="new-password">
                            </div>
                            <div class="strength-bar"><div class="strength-fill" id="strengthFill"></div></div>
                            <div class="password-hint">
                                <i class="fas fa-info-circle"></i>
                                Mínimo 8 caracteres, maiúsculas, minúsculas e números
                            </div>
                        </div>
                        <div class="form-field">
                            <label>Confirmar nova senha</label>
                            <div class="input-wrap">
                                <i class="fas fa-lock input-icon"></i>
                                <input type="password" id="confirma_senha" name="confirma_senha"
                                       class="perfil-input has-icon" placeholder="••••••••" autocomplete="new-password">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- LGPD -->
                <div class="lgpd-block">
                    <div class="lgpd-inner">
                        <div class="lgpd-checkbox-wrap">
                            <input type="checkbox" id="aceite_lgpd">
                        </div>
                        <div class="lgpd-text-block">
                            Ao atualizar suas informações, você concorda com os termos da
                            <strong>Lei Geral de Proteção de Dados (LGPD)</strong> no uso dos seus dados pessoais.
                            <br>
                            <a href="politica.php" target="_blank" class="lgpd-link">
                                <i class="fas fa-external-link-alt"></i> Visualizar Política de Privacidade
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="form-footer">
                    <div class="form-footer-hint">
                        <i class="fas fa-shield-alt"></i>
                        Dados protegidos por criptografia
                    </div>
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-save"></i> Salvar alterações
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>
</main>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.16/jquery.mask.min.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll(".submenu > a").forEach(function (el) {
        el.addEventListener("click", function (e) {
            e.preventDefault();
            const sub = this.parentElement.querySelector(".submenu-contas");
            if (sub) sub.classList.toggle("visible");
        });
    });
});

$(function () {
    $('#telefone').mask('(00) 00000-0000');
    $('#cpf').mask('000.000.000-00');

    $('#nova_senha, #confirma_senha').on('input', function () {
        this.classList.remove('is-invalid');
    });

    // Barra de força da senha
    $('#nova_senha').on('input', function () {
        const v = this.value;
        const fill = document.getElementById('strengthFill');
        let score = 0;
        if (v.length >= 8) score++;
        if (/[A-Z]/.test(v)) score++;
        if (/[a-z]/.test(v)) score++;
        if (/\d/.test(v)) score++;
        const pcts  = ['0%', '25%', '50%', '75%', '100%'];
        const colors = ['transparent', '#dc2626', '#f59e0b', '#3b82f6', '#16a34a'];
        fill.style.width  = pcts[score];
        fill.style.background = colors[score];
    });
});

function exibirAlerta(msg) {
    alert(msg);
    return false;
}

function validarSenha() {
    const senha    = document.getElementById('nova_senha');
    const confirma = document.getElementById('confirma_senha');
    const aceite   = document.getElementById('aceite_lgpd');
    const regex    = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)[a-zA-Z\d]{8,}$/;

    senha.classList.remove('is-invalid');
    confirma.classList.remove('is-invalid');

    if (!aceite.checked) {
        aceite.style.outline = '2px solid #dc2626';
        return exibirAlerta('Você precisa aceitar os termos da LGPD para prosseguir.');
    }

    if (!senha.value && !confirma.value) return true;

    if (!regex.test(senha.value)) {
        senha.classList.add('is-invalid');
        return exibirAlerta('A nova senha não atende aos requisitos mínimos.');
    }

    if (senha.value !== confirma.value) {
        confirma.classList.add('is-invalid');
        return exibirAlerta('A confirmação de senha não confere.');
    }

    return true;
}
</script>
</body>
</html>
