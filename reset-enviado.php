<?php
require_once 'includes/config.php';

// Si el usuario ya está logueado, redirigir al dashboard
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in']) {
    header('Location: dashboard.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enlace Enviado - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="login-page">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="login-card p-5 fade-in text-center">
                    <div class="logo mb-4">
                        <i class="bi bi-check-circle-fill text-success" style="font-size: 4rem;"></i>
                        <h2 class="mt-3 text-success">¡Enlace Enviado!</h2>
                        <p class="text-muted">Hemos enviado un enlace de recuperación a tu correo electrónico</p>
                    </div>

                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i> 
                        Revisa tu bandeja de entrada y sigue las instrucciones para restablecer tu contraseña.
                    </div>

                    <div class="mt-4">
                        <p>¿No recibiste el email?</p>
                        <ul class="list-unstyled">
                            <li>✓ Revisa la carpeta de spam</li>
                            <li>✓ Verifica que escribiste correctamente tu email</li>
                            <li>✓ Espera unos minutos y intenta nuevamente</li>
                        </ul>
                    </div>

                    <div class="d-grid gap-2 mb-3">
                        <a href="solicitar-reset.php" class="btn btn-outline-primary">
                            <i class="bi bi-arrow-repeat"></i> Reenviar Enlace
                        </a>
                    </div>

                    <div class="text-center">
                        <a href="login.php" class="btn btn-link">
                            <i class="bi bi-arrow-left"></i> Volver al Inicio de Sesión
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>