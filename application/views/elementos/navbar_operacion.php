<?php $current_role = $this->session->userdata('tipo'); ?>
<nav class="navbar" role="navigation" aria-label="main navigation">
    <div class="navbar-brand">
        <a class="navbar-item" href="<?= html_escape(app_url('Dashboard')) ?>">
            <span class="brand-lockup">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 40 40" focusable="false"><path d="M7 9h26v22H7zM12 14v12m4-12v12m4-12v12m4-12v12m4-12v12" /></svg>
                </span>
                <span class="brand-name">EscaneoSorteos</span>
            </span>
        </a>

        <a id="navbarBurger" role="button" class="navbar-burger" data-target="navMenu" aria-label="menu" aria-expanded="false">
            <span aria-hidden="true"></span>
            <span aria-hidden="true"></span>
            <span aria-hidden="true"></span>
        </a>
    </div>

    <div id="navMenu" class="navbar-menu">
        <div class="navbar-start">
            <?php if (in_array($current_role, array('Escaneo', 'Admin'), true)): ?>
                <a class="navbar-item <?= $active_nav === 'scan' ? 'is-active' : '' ?>" href="<?= html_escape(app_url('Dashboard')) ?>">
                    <span class="icon"><i class="fas fa-qrcode"></i></span>
                    <span>Escanear</span>
                </a>
            <?php endif; ?>
            <?php if (in_array($current_role, array('supervisor', 'Admin'), true)): ?>
                <a class="navbar-item <?= $active_nav === 'reports' ? 'is-active' : '' ?>" href="<?= html_escape(app_url('Reportes')) ?>">
                    <span class="icon"><i class="fas fa-bug"></i></span>
                    <span>Reportes</span>
                </a>
            <?php endif; ?>
            <?php if ($current_role === 'Admin'): ?>
                <a class="navbar-item <?= $active_nav === 'database' ? 'is-active' : '' ?>" href="<?= html_escape(app_url('BaseDatos')) ?>">
                    <span class="icon"><i class="fas fa-database"></i></span>
                    <span>Base de boletos</span>
                </a>
                <a class="navbar-item <?= $active_nav === 'users' ? 'is-active' : '' ?>" href="<?= html_escape(app_url('Usuarios')) ?>">
                    <span class="icon"><i class="fas fa-user-plus"></i></span>
                    <span>Usuarios</span>
                </a>
            <?php endif; ?>
        </div>

        <div class="navbar-end">
            <div class="navbar-item">
                <div class="buttons">
                    <a id="logout" class="button is-primary"
                        data-logout-url="<?= html_escape(app_url('logout')) ?>"
                        data-login-url="<?= html_escape(app_url()) ?>">
                        <strong>Cerrar sesión</strong>
                    </a>
                </div>
            </div>
        </div>
    </div>
</nav>
