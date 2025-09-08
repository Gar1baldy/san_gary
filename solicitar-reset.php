<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

// Si el usuario ya está logueado, redirigir al dashboard
if (Auth::isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$success = '';
$email = '';
$pregunta = '';
$respuesta = '';
$nueva_password = '';
$confirmar_password = '';
$mostrar_formulario_password = false;
$usuario_id = null;

// Paso 1: Solicitar email
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'])) {
    $email = trim($_POST['email']);
    
    if (empty($email)) {
        $error = 'Por favor ingresa tu correo electrónico';
    } else {
        // Buscar usuario por email
        $db = getDB();
        $stmt = $db->prepare("SELECT id, username, nombre_completo, pregunta_seguridad FROM usuarios WHERE email = ? AND activo = 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Guardar ID de usuario en sesión para el siguiente paso
            $_SESSION['reset_user_id'] = $user['id'];
            $_SESSION['reset_email'] = $email;
            $pregunta = $user['pregunta_seguridad'];
            
            if (empty($pregunta)) {
                // Si no tiene pregunta de seguridad, mostrar formulario de contraseña directamente
                $mostrar_formulario_password = true;
                $usuario_id = $user['id'];
            }
        } else {
            $error = 'No se encontró ninguna cuenta asociada a este correo electrónico';
        }
    }
}

// Paso 2: Verificar respuesta de seguridad
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['respuesta'])) {
    $respuesta = trim($_POST['respuesta']);
    $usuario_id = $_SESSION['reset_user_id'] ?? null;
    
    if ($usuario_id) {
        $db = getDB();
        $stmt = $db->prepare("SELECT respuesta_seguridad, pregunta_seguridad FROM usuarios WHERE id = ?");
        $stmt->execute([$usuario_id]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($respuesta, $user['respuesta_seguridad'])) {
            $mostrar_formulario_password = true;
        } else {
            $error = 'Respuesta de seguridad incorrecta';
            $pregunta = $user['pregunta_seguridad'];
        }
    } else {
        $error = 'Sesión expirada. Por favor, intenta nuevamente.';
        header('Location: solicitar-reset.php');
        exit;
    }
}

// Paso 3: Cambiar contraseña
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nueva_password'])) {
    $nueva_password = $_POST['nueva_password'];
    $confirmar_password = $_POST['confirmar_password'];
    $usuario_id = $_SESSION['reset_user_id'] ?? null;
    
    if (!$usuario_id) {
        $error = 'Sesión expirada. Por favor, intenta nuevamente.';
        header('Location: solicitar-reset.php');
        exit;
    }
    
    if (empty($nueva_password) || empty($confirmar_password)) {
        $error = 'Ambos campos de contraseña son requeridos';
        $mostrar_formulario_password = true;
    } elseif ($nueva_password !== $confirmar_password) {
        $error = 'Las contraseñas no coinciden';
        $mostrar_formulario_password = true;
    } elseif (!Auth::isPasswordStrong($nueva_password)) {
        $error = 'La contraseña debe tener al menos 8 caracteres, incluir mayúsculas, minúsculas y números';
        $mostrar_formulario_password = true;
    } else {
        // Actualizar contraseña
        $db = getDB();
        $nueva_password_hash = Auth::hashPassword($nueva_password);
        $stmt = $db->prepare("UPDATE usuarios SET password_hash = ? WHERE id = ?");
        
        if ($stmt->execute([$nueva_password_hash, $usuario_id])) {
            $success = 'Contraseña actualizada correctamente. Ahora puedes iniciar sesión.';
            
            // Limpiar sesión de reset
            unset($_SESSION['reset_user_id']);
            unset($_SESSION['reset_email']);
            
            // Redirigir al login después de 3 segundos
            header('Refresh: 3; URL=login.php');
        } else {
            $error = 'Error al actualizar la contraseña';
            $mostrar_formulario_password = true;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Contraseña - <?php echo APP_NAME; ?></title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>💵</text></svg>" type="image/svg+xml">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        .back-to-login {
            text-decoration: none;
            color: #1a7f5c;
            font-weight: 500;
        }
        .back-to-login:hover {
            color: #146c4d;
            text-decoration: underline;
        }
        .password-strength {
            height: 5px;
            border-radius: 3px;
            margin-top: 5px;
            transition: all 0.3s ease;
        }
        .strength-weak { background-color: #e74c3c; width: 33%; }
        .strength-medium { background-color: #f39c12; width: 66%; }
        .strength-strong { background-color: #27ae60; width: 100%; }
    </style>
</head>
<body class="login-page">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="login-card p-5 fade-in">
                    <div class="logo text-center mb-4">
                        <i class="bi bi-key"></i>
                        <h2 class="mt-3">Recuperar Contraseña</h2>
                        <p class="text-muted">Sistema de recuperación de acceso</p>
                    </div>

                    <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle"></i> <?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        <div class="mt-2">
                            <small>Redirigiendo al inicio de sesión...</small>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if (!$mostrar_formulario_password && !$success): ?>
                        <!-- Paso 1: Solicitar email -->
                        <?php if (empty($pregunta)): ?>
                            <form method="POST" action="">
                                <div class="mb-4">
                                    <label for="email" class="form-label">Correo Electrónico</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               value="<?php echo htmlspecialchars($email); ?>" required 
                                               placeholder="tu@email.com" autofocus>
                                    </div>
                                    <div class="form-text">
                                        Ingresa el correo electrónico asociado a tu cuenta
                                    </div>
                                </div>

                                <div class="d-grid gap-2 mb-3">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="bi bi-arrow-right"></i> Continuar
                                    </button>
                                </div>
                            </form>
                        <?php else: ?>
                            <!-- Paso 2: Pregunta de seguridad -->
                            <form method="POST" action="">
                                <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
                                
                                <div class="mb-3">
                                    <label class="form-label">Pregunta de Seguridad</label>
                                    <div class="alert alert-info">
                                        <i class="bi bi-question-circle"></i> 
                                        <strong><?php echo htmlspecialchars($pregunta); ?></strong>
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <label for="respuesta" class="form-label">Respuesta</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-shield"></i></span>
                                        <input type="text" class="form-control" id="respuesta" name="respuesta" 
                                               required placeholder="Tu respuesta" autofocus>
                                    </div>
                                    <div class="form-text">
                                        Responde la pregunta de seguridad que configuraste
                                    </div>
                                </div>

                                <div class="d-grid gap-2 mb-3">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="bi bi-check-circle"></i> Verificar Respuesta
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>
                    <?php elseif ($mostrar_formulario_password && !$success): ?>
                        <!-- Paso 3: Cambiar contraseña -->
                        <form method="POST" action="" id="passwordForm">
                            <div class="mb-3">
                                <label for="nueva_password" class="form-label">Nueva Contraseña</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                    <input type="password" class="form-control" id="nueva_password" 
                                           name="nueva_password" required autocomplete="new-password">
                                </div>
                                <div class="password-strength" id="passwordStrength"></div>
                                <div class="form-text">
                                    Mínimo 8 caracteres, con mayúsculas, minúsculas y números
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="confirmar_password" class="form-label">Confirmar Nueva Contraseña</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                                    <input type="password" class="form-control" id="confirmar_password" 
                                           name="confirmar_password" required autocomplete="new-password">
                                </div>
                                <div class="form-text" id="passwordMatchText">Las contraseñas deben coincidir</div>
                            </div>

                            <div class="d-grid gap-2 mb-3">
                                <button type="submit" class="btn btn-success btn-lg" id="submitButton">
                                    <i class="bi bi-shield-check"></i> Actualizar Contraseña
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>

                    <div class="text-center">
                        <a href="login.php" class="back-to-login">
                            <i class="bi bi-arrow-left"></i> Volver al Inicio de Sesión
                        </a>
                    </div>

                    <div class="login-footer text-center mt-4">
                        <small class="text-muted">
                            <i class="bi bi-shield-check"></i> Sistema seguro - <?php echo date('Y'); ?>
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        <?php if ($mostrar_formulario_password): ?>
        const nuevaPassword = document.getElementById('nueva_password');
        const confirmarPassword = document.getElementById('confirmar_password');
        const passwordStrength = document.getElementById('passwordStrength');
        const submitButton = document.getElementById('submitButton');
        const passwordMatchText = document.getElementById('passwordMatchText');

        function checkPasswordStrength(password) {
            let strength = 0;
            
            if (password.length >= 8) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[a-z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            
            if (password.length === 0) {
                passwordStrength.className = 'password-strength';
                passwordStrength.style.width = '0%';
            } else if (strength <= 2) {
                passwordStrength.className = 'password-strength strength-weak';
            } else if (strength === 3) {
                passwordStrength.className = 'password-strength strength-medium';
            } else {
                passwordStrength.className = 'password-strength strength-strong';
            }
            
            return strength === 4;
        }

        function checkPasswordMatch() {
            if (nuevaPassword.value && confirmarPassword.value) {
                if (nuevaPassword.value === confirmarPassword.value) {
                    passwordMatchText.innerHTML = '<i class="bi bi-check-circle text-success"></i> Las contraseñas coinciden';
                    passwordMatchText.className = 'form-text text-success';
                    return true;
                } else {
                    passwordMatchText.innerHTML = '<i class="bi bi-x-circle text-danger"></i> Las contraseñas no coinciden';
                    passwordMatchText.className = 'form-text text-danger';
                    return false;
                }
            }
            passwordMatchText.innerHTML = 'Las contraseñas deben coincidir';
            passwordMatchText.className = 'form-text';
            return false;
        }

        function validateForm() {
            const isStrong = checkPasswordStrength(nuevaPassword.value);
            const matches = checkPasswordMatch();
            submitButton.disabled = !(isStrong && matches);
        }

        nuevaPassword.addEventListener('input', validateForm);
        confirmarPassword.addEventListener('input', validateForm);

        // Validación inicial
        validateForm();
        <?php endif; ?>
    });
    </script>
</body>
</html>