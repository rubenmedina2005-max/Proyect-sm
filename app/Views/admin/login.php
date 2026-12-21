<?php

/**
 * app/Views/admin/login.php
 *
 * Formulario de inicio de sesión para el personal
 * del supermercado.
 *
 * Incluye protección CSRF y mensajes de error.
 */

// Evitamos que aparezcan avisos si no hay ningún error
$error = $error ?? '';
$csrfToken = $csrfToken ?? '';

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Iniciar sesión - SuperMaps</title>

    <link rel="stylesheet" href="assets/css/base.css">
    <link rel="stylesheet" href="assets/css/admin.css">
</head>

<body>

    <main class="login-container">

        <section class="login-card">

            <h1>SuperMaps</h1>

            <h2>Iniciar sesión</h2>

            <p>Accede al panel de gestión de tu supermercado.</p>

            <?php if ($error !== ''): ?>
                <div class="mensaje-error" role="alert">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="index.php?r=login">

                <!-- Token de seguridad CSRF -->
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
                >

                <div class="form-group">

                    <label for="email">Correo electrónico</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        required
                        autocomplete="username"
                    >

                </div>

                <div class="form-group">

                    <label for="password">Contraseña</label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                        autocomplete="current-password"
                    >

                </div>

                <button type="submit">
                    Iniciar sesión
                </button>

            </form>

        </section>

    </main>

</body>
</html>