<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

// Verificar que el usuario esté logueado
if (!Auth::isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$error = '';
$success = '';
$pregunta = '';
$respuesta = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pregunta = trim($_POST['pregunta']);
    $respuesta = trim($_POST['respuesta']);
    
    if (empty($pregunta) || empty($respuesta)) {
        $error = 'Ambos campos son obligatorios';
    } else {
        $db = getDB();
        $respuesta_hash = password_hash($respuesta, PASSWORD_DEFAULT);
        $stmt = $db->prepare("UPDATE usuarios SET pregunta_seguridad = ?, respuesta_seguridad = ? WHERE id = ?");
        
        if ($stmt->execute([$pregunta, $respuesta_hash, $_SESSION['user_id']])) {
            $success = 'Pregunta de seguridad configurada correctamente';
        } else {
            $error = 'Error al configurar la pregunta de seguridad';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configurar Seguridad - <?php echo APP_NAME; ?></title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>💵</text></svg>" type="image/svg+xml">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container-fluid">
        <div class="row">
            <?php include 'includes/sidebar.php'; ?>

            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">
                        <i class="bi bi-shield-lock"></i> Configurar Pregunta de Seguridad
                    </h1>
                </div>

                <div class="row justify-content-center">
                    <div class="col-md-6">
                        <div class="card shadow-sm">
                            <div class="card-header bg-primary text-white">
                                <h5 class="card-title mb-0">
                                    <i class="bi bi-question-circle"></i> Pregunta de Recuperación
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

                                <form method="POST" action="">
                                    <div class="mb-3">
                                        <label for="pregunta" class="form-label">Pregunta de Seguridad</label>
                                        <select class="form-select" id="pregunta" name="pregunta" required>
                                            <option value="">Selecciona una pregunta...</option>
                                            <option value="¿Cuál es el nombre de tu mascota favorita?">¿Cuál es el nombre de tu mascota favorita?</option>
                                            <option value="¿En qué ciudad naciste?">¿En qué ciudad naciste?</option>
                                            <option value="¿Cuál es el nombre de tu madre?">¿Cuál es el nombre de tu madre?</option>
                                            <option value="¿Cuál fue tu primer colegio?">¿Cuál fue tu primer colegio?</option>
                                            <option value="¿Cuál es tu comida favorita?">¿Cuál es tu comida favorita?</option>
                                        </select>
                                        <div class="form-text">Selecciona una pregunta que puedas recordar fácilmente</div>
                                    </div>

                                    <div class="mb-4">
                                        <label for="respuesta" class="form-label">Respuesta</label>
                                        <input type="text" class="form-control" id="respuesta" name="respuesta" 
                                               required placeholder="Tu respuesta">
                                        <div class="form-text">Esta respuesta se usará para verificar tu identidad</div>
                                    </div>

                                    <div class="d-grid gap-2">
                                        <button type="submit" class="btn btn-primary btn-lg">
                                            <i class="bi bi-shield-check"></i> Guardar Configuración
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>