<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

// Verificar que el usuario esté logueado
if (!Auth::isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$error = '';
$success = '';
$current_password = '';
$new_password = '';
$confirm_password = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validaciones
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = 'Todos los campos son obligatorios';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Las nuevas contraseñas no coinciden';
    } elseif (!Auth::isPasswordStrong($new_password)) {
        $error = 'La nueva contraseña debe tener al menos 8 caracteres, incluir mayúsculas, minúsculas y números';
    } else {
        // Verificar contraseña actual
        $db = getDB();
        $stmt = $db->prepare("SELECT password_hash FROM usuarios WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($current_password, $user['password_hash'])) {
            // Actualizar contraseña
            $new_password_hash = Auth::hashPassword($new_password);
            $stmt = $db->prepare("UPDATE usuarios SET password_hash = ? WHERE id = ?");
            
            if ($stmt->execute([$new_password_hash, $_SESSION['user_id']])) {
                $success = 'Contraseña actualizada correctamente';
                // Limpiar campos
                $current_password = $new_password = $confirm_password = '';
                
                // Registrar en log de seguridad
                logSecurityEvent($_SESSION['user_id'], 'password_change', 'Usuario cambió su contraseña');
            } else {
                $error = 'Error al actualizar la contraseña';
            }
        } else {
            $error = 'La contraseña actual es incorrecta';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cambiar Contraseña - <?php echo APP_NAME; ?></title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>💵</text></svg>" type="image/svg+xml">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        .password-strength {
            height: 5px;
            border-radius: 3px;
            margin-top: 5px;
            transition: all 0.3s ease;
        }
        .strength-weak { background-color: #e74c3c; width: 33%; }
        .strength-medium { background-color: #f39c12; width: 66%; }
        .strength-strong { background-color: #27ae60; width: 100%; }
        
        .password-criteria {
            font-size: 0.85rem;
            color: #6c757d;
        }
        
        .password-criteria .valid {
            color: #27ae60;
        }
        
        .password-criteria .invalid {
            color: #e74c3c;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include 'includes/sidebar.php'; ?>

            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">
                        <i class="bi bi-shield-lock"></i> Cambiar Contraseña
                    </h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="dashboard.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Volver al Dashboard
                        </a>
                    </div>
                </div>

                <div class="row justify-content-center">
                    <div class="col-md-6">
                        <div class="card shadow-sm">
                            <div class="card-header bg-primary text-white">
                                <h5 class="card-title mb-0">
                                    <i class="bi bi-key"></i> Actualizar Contraseña de Seguridad
                                </h5>
                            </div>
                            <div class="card-body">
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
                                </div>
                                <?php endif; ?>

                                <form method="POST" action="" id="passwordForm">
                                    <div class="mb-3">
                                        <label for="current_password" class="form-label">
                                            <i class="bi bi-lock"></i> Contraseña Actual
                                        </label>
                                        <input type="password" class="form-control" id="current_password" 
                                               name="current_password" required autocomplete="current-password">
                                        <div class="form-text">Ingresa tu contraseña actual para verificar tu identidad</div>
                                    </div>

                                    <div class="mb-3">
                                        <label for="new_password" class="form-label">
                                            <i class="bi bi-key"></i> Nueva Contraseña
                                        </label>
                                        <input type="password" class="form-control" id="new_password" 
                                               name="new_password" required autocomplete="new-password">
                                        <div class="password-strength" id="passwordStrength"></div>
                                        
                                        <div class="password-criteria mt-2">
                                            <div id="lengthCriteria" class="invalid">
                                                <i class="bi bi-circle"></i> Mínimo 8 caracteres
                                            </div>
                                            <div id="uppercaseCriteria" class="invalid">
                                                <i class="bi bi-circle"></i> Incluir mayúsculas
                                            </div>
                                            <div id="lowercaseCriteria" class="invalid">
                                                <i class="bi bi-circle"></i> Incluir minúsculas
                                            </div>
                                            <div id="numberCriteria" class="invalid">
                                                <i class="bi bi-circle"></i> Incluir números
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mb-4">
                                        <label for="confirm_password" class="form-label">
                                            <i class="bi bi-key-fill"></i> Confirmar Nueva Contraseña
                                        </label>
                                        <input type="password" class="form-control" id="confirm_password" 
                                               name="confirm_password" required autocomplete="new-password">
                                        <div class="form-text" id="passwordMatchText">Las contraseñas deben coincidir</div>
                                    </div>

                                    <div class="d-grid gap-2">
                                        <button type="submit" class="btn btn-primary btn-lg" id="submitButton" disabled>
                                            <i class="bi bi-shield-check"></i> Actualizar Contraseña
                                        </button>
                                    </div>
                                </form>
                            </div>
                            <div class="card-footer bg-light">
                                <small class="text-muted">
                                    <i class="bi bi-info-circle"></i> Por seguridad, te recomendamos cambiar tu contraseña periódicamente.
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const newPassword = document.getElementById('new_password');
        const confirmPassword = document.getElementById('confirm_password');
        const passwordStrength = document.getElementById('passwordStrength');
        const submitButton = document.getElementById('submitButton');
        const passwordMatchText = document.getElementById('passwordMatchText');

        function checkPasswordStrength(password) {
            let strength = 0;
            
            // Longitud
            if (password.length >= 8) strength++;
            document.getElementById('lengthCriteria').className = password.length >= 8 ? 'valid' : 'invalid';
            
            // Mayúsculas
            if (/[A-Z]/.test(password)) strength++;
            document.getElementById('uppercaseCriteria').className = /[A-Z]/.test(password) ? 'valid' : 'invalid';
            
            // Minúsculas
            if (/[a-z]/.test(password)) strength++;
            document.getElementById('lowercaseCriteria').className = /[a-z]/.test(password) ? 'valid' : 'invalid';
            
            // Números
            if (/[0-9]/.test(password)) strength++;
            document.getElementById('numberCriteria').className = /[0-9]/.test(password) ? 'valid' : 'invalid';
            
            // Actualizar barra de fuerza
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
            if (newPassword.value && confirmPassword.value) {
                if (newPassword.value === confirmPassword.value) {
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
            const isStrong = checkPasswordStrength(newPassword.value);
            const matches = checkPasswordMatch();
            submitButton.disabled = !(isStrong && matches);
        }

        newPassword.addEventListener('input', validateForm);
        confirmPassword.addEventListener('input', validateForm);

        // Validación inicial
        validateForm();
    });
    </script>
</body>
</html>