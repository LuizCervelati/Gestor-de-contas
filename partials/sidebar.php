<?php
// /gestor-de-contas/partials/sidebar.php

// Garante que a sessão exista
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Garante que $notificacoes_pendentes exista para o badge
$notificacoes_pendentes = $notificacoes_pendentes ?? 0;

// Nível de acesso do usuário logado
$nivelAcesso = $_SESSION['nivel_acesso'] ?? 'usuario';
?>
<style>
/* ===== SIDEBAR (isolado) ===== */

.sidebar{
    width: 70px;                 /* fechado: só ícones */
    background: #0f172a;
    height: 100vh;
    position: fixed;
    top: 0;
    left: 0;
    padding-top: 60px;           /* altura aproximada do header */
    transition: width .3s;
    overflow-x: hidden;
    z-index: 950;
}

.sidebar:hover{
    width: 220px;                /* aberto: mostra texto */
}

.sidebar ul{
    list-style: none;
    padding: 0;
    margin: 0;
}

.sidebar ul li{
    position: relative;
}

.sidebar ul li a{
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 18px;
    color: #e5e7eb;
    text-decoration: none;
    font-size: 14px;
    transition: background .2s;
}

.sidebar ul li a:hover{
    background: #1e293b;
}

.sidebar ul li i{
    width: 22px;
    text-align: center;
}

/* Só ícone quando NÃO está em hover */
.sidebar:not(:hover) ul li a span,
.sidebar:not(:hover) .submenu .arrow{
    display: none;
}

.sidebar:not(:hover) ul li a{
    justify-content: center;
    padding: 12px 0;
}

/* Quando abre (hover), volta texto e padding normal */
.sidebar:hover ul li a{
    justify-content: flex-start;
    padding: 12px 18px;
}


/* Submenu "Contas" */
.submenu .arrow{
    margin-left: auto;
    transition: transform .3s;
    cursor: pointer;
}

.submenu .arrow.rotate{
    transform: rotate(-90deg);
}

.submenu-contas{
    display: none;
    flex-direction: column;
    background: #020617;
}

.submenu-contas.visible{
    display: flex;
}

.submenu-contas li a{
    padding-left: 45px;
    font-size: 14px;
    background: #111827;
}

.submenu-contas li a:hover{
    background: #020617;
}
</style>

<aside class="sidebar">
    <ul>
        <!-- HOME -->
        <li>
            <a href="/gestor-de-contas/index.php">
                <i class="fas fa-home"></i>
                <span>Home</span>
            </a>
        </li>

        <!-- CONTAS (submenu) -->
        <li class="submenu">
            <a href="/gestor-de-contas/todas_contas.php">
                <i class="fas fa-folder-open"></i>
                <span>Contas</span>
                <!-- seta que abre/fecha o submenu -->
                <i class="fas fa-chevron-down arrow"></i>
            </a>

            <ul class="submenu-contas">
                <li><a href="/gestor-de-contas/todas_contas.php">Todas as Contas</a></li>
                <li><a href="/gestor-de-contas/setores/auditoria.php">Auditoria</a></li>
                <li><a href="/gestor-de-contas/setores/faturamento.php">Faturamento</a></li>
                <li><a href="/gestor-de-contas/setores/same.php">SAME</a></li>
<?php if (in_array($nivelAcesso, ['admin', 'gestor'], true)): ?>
                <li><a href="/gestor-de-contas/setores/fechadas.php">Contas Fechadas</a></li>
<?php endif; ?>
            </ul>
        </li>

        <!-- USUÁRIOS + LOGS (somente ADMIN) -->
<?php if ($nivelAcesso === 'admin'): ?>
        <li>
            <a href="/gestor-de-contas/usuarios.php">
                <i class="fas fa-users"></i>
                <span>Usuários</span>
            </a>
        </li>

        <li>
            <a href="/gestor-de-contas/log.php">
                <i class="fas fa-history"></i>
                <span>Logs</span>
            </a>
        </li>
<?php endif; ?>

        <!-- MEU PERFIL -->
        <li>
            <a href="/gestor-de-contas/perfil_usuario.php">
                <i class="fas fa-user"></i>
                <span>Meu Perfil</span>
            </a>
        </li>

        <!-- SAIR -->
        <li>
            <a href="/gestor-de-contas/logout.php">
                <i class="fas fa-sign-out-alt"></i>
                <span>Sair</span>
            </a>
        </li>
    </ul>
</aside>

<script>
// JS do menu lateral (submenu "Contas")
(function(){
    function initSidebarMenus() {
        // Só a setinha abre/fecha submenu, o texto "Contas" navega normal
        document.querySelectorAll("aside .submenu .arrow").forEach(function(arrow) {
            arrow.addEventListener("click", function(e){
                e.preventDefault();
                e.stopPropagation(); // não deixa o clique ir pro link

                const li  = this.closest(".submenu");
                const sub = li ? li.querySelector(".submenu-contas") : null;

                if (sub) sub.classList.toggle("visible");
                this.classList.toggle("rotate");
            });
        });
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", initSidebarMenus);
    } else {
        initSidebarMenus();
    }
})();
</script>
