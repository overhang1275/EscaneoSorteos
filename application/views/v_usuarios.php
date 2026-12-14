<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuarios</title>
    <?php include APPPATH . 'views/elementos/header.php'; ?>
    <link rel="stylesheet" href="<?= html_escape(app_url('assets/css/app-redesign.css')) ?>">
</head>
<body class="app-screen screen-users">
    <main class="container scan-container">
        <?php $active_nav = 'users'; include APPPATH . 'views/elementos/navbar_operacion.php'; ?>

        <header class="report-heading users-heading">
            <div>
                <p class="eyebrow">ADMINISTRACIÓN</p>
                <h1>Usuarios</h1>
                <p>Crea accesos para el equipo de operación.</p>
            </div>
            <span class="database-count"><strong><?= number_format(count($users)) ?></strong> usuarios</span>
        </header>

        <?php if (!empty($message)): ?>
            <div class="notification is-<?= html_escape($message_type) ?> database-notice" role="status"><?= html_escape($message) ?></div>
        <?php endif; ?>

        <section class="database-card user-create-card">
            <div class="database-step-number">+</div>
            <div class="database-card-content">
                <h2>Crear usuario</h2>
                <p>El identificador se asigna automáticamente desde <code>0001</code>. <code>0000 / no_scan</code> es la cuenta reservada para boletos sin operador.</p>

                <form method="post" action="<?= html_escape(app_url('C_Usuarios/create')) ?>" class="user-create-form" autocomplete="off">
                    <input type="hidden" name="csrf_token" value="<?= html_escape($csrf_token) ?>">
                    <div class="field">
                        <label class="label" for="user">Nombre de usuario</label>
                        <div class="control">
                            <input class="input" id="user" name="user" type="text" minlength="3" maxlength="50" pattern="[A-Za-z0-9._-]{3,50}" autocomplete="username" required>
                        </div>
                        <small>De 3 a 50 caracteres; usa letras, números, punto, guion o guion bajo.</small>
                    </div>
                    <div class="field">
                        <label class="label" for="password">Contraseña inicial</label>
                        <div class="control">
                            <input class="input" id="password" name="password" type="password" minlength="8" maxlength="100" autocomplete="new-password" required>
                        </div>
                        <small>Mínimo 8 caracteres.</small>
                    </div>
                    <div class="field">
                        <label class="label" for="role">Rol</label>
                        <div class="control select is-fullwidth">
                            <select id="role" name="role" required>
                                <option value="Escaneo">Escaneo</option>
                                <option value="supervisor">Supervisor</option>
                                <option value="no_scan">Sin escaneo</option>
                                <option value="Admin">Administrador</option>
                            </select>
                        </div>
                        <small>Define qué secciones y acciones tendrá disponibles.</small>
                    </div>
                    <button class="button is-primary" type="submit">Crear usuario</button>
                </form>
            </div>
        </section>

        <section class="database-card users-list-card">
            <div class="database-step-number"><i class="fas fa-users"></i></div>
            <div class="database-card-content">
                <h2>Usuarios registrados</h2>
                <div class="users-table-wrap">
                    <table class="table">
                        <thead><tr><th>ID</th><th>Usuario</th><th>Rol</th></tr></thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?= html_escape(str_pad((string) $user->id_usuario, 4, '0', STR_PAD_LEFT)) ?></td>
                                    <td><?= html_escape($user->user) ?></td>
                                    <td><?= html_escape($user->role) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>
    <?php include APPPATH . 'views/elementos/footer.php'; ?>
</body>
</html>
