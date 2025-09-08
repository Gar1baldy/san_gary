<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/functions-san.php';

// Verificar que el usuario esté logueado
if (!Auth::isLoggedIn()) {
    header('Location: login.php');
    exit;
}

// Obtener estadísticas para el dashboard
try {
    $estadisticas = obtenerEstadisticasDashboard();
    $proximosPagos = obtenerProximosPagos(5);
    $sanesActivos = obtenerSanesActivosRecientes(5);
} catch (Exception $e) {
    error_log("Error cargando dashboard: " . $e->getMessage());
    // Valores por defecto en caso de error
    $estadisticas = [
        'total_participantes' => 0,
        'total_sanes_activos' => 0,
        'total_pagos_pendientes' => 0,
        'total_multas_pendientes' => 0
    ];
    $proximosPagos = [];
    $sanesActivos = [];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo APP_NAME; ?></title>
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
                        <i class="bi bi-speedometer2"></i> Dashboard
                    </h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <span class="badge bg-primary">
                            <i class="bi bi-person"></i> <?php echo $_SESSION['nombre_completo']; ?>
                        </span>
                    </div>
                </div>

                <!-- Estadísticas -->
                <div class="row">
                    <div class="col-md-3">
                        <div class="card text-white bg-primary mb-3">
                            <div class="card-body">
                                <h5 class="card-title"><i class="bi bi-people"></i> Participantes</h5>
                                <p class="card-text display-4"><?php echo $estadisticas['total_participantes']; ?></p>
                                <a href="participantes.php" class="text-white">Ver detalles</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-success mb-3">
                            <div class="card-body">
                                <h5 class="card-title"><i class="bi bi-wallet2"></i> San Activos</h5>
                                <p class="card-text display-4"><?php echo $estadisticas['total_sanes_activos']; ?></p>
                                <a href="san.php" class="text-white">Ver detalles</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-warning mb-3">
                            <div class="card-body">
                                <h5 class="card-title"><i class="bi bi-cash-coin"></i> Pagos Pendientes</h5>
                                <p class="card-text display-4"><?php echo $estadisticas['total_pagos_pendientes']; ?></p>
                                <a href="pagos.php" class="text-white">Ver detalles</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-danger mb-3">
                            <div class="card-body">
                                <h5 class="card-title"><i class="bi bi-exclamation-triangle"></i> Multas Pendientes</h5>
                                <p class="card-text display-4"><?php echo $estadisticas['total_multas_pendientes']; ?></p>
                                <a href="pagos.php?estado=pendiente" class="text-white">Ver detalles</a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Próximos pagos -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="bi bi-calendar-check"></i> Próximos Pagos</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($proximosPagos)): ?>
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle"></i> No hay pagos pendientes para los próximos días.
                                </div>
                                <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Participante</th>
                                                <th>San</th>
                                                <th>Ronda</th>
                                                <th>Fecha Límite</th>
                                                <th>Días Restantes</th>
                                                <th>Monto</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($proximosPagos as $pago): ?>
                                            <tr>
                                                <td>
                                                    <?php echo htmlspecialchars($pago['primer_nombre'] . ' ' . $pago['primer_apellido']); ?>
                                                    <br>
                                                    <small class="text-muted"><?php echo $pago['cedula']; ?></small>
                                                </td>
                                                <td><?php echo htmlspecialchars($pago['san_nombre']); ?></td>
                                                <td>
                                                    <span class="badge bg-info">Ronda <?php echo $pago['numero_ronda']; ?></span>
                                                </td>
                                                <td><?php echo date('d/m/Y', strtotime($pago['fecha_limite_pago'])); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php echo $pago['dias_restantes'] <= 3 ? 'warning' : 'success'; ?>">
                                                        <?php echo $pago['dias_restantes']; ?> días
                                                    </span>
                                                </td>
                                                <td>
                                                    <strong>$<?php echo number_format($pago['monto_aporte'], 2); ?></strong>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="text-end">
                                    <a href="pagos.php" class="btn btn-sm btn-outline-primary">Ver todos los pagos</a>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- San activos -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="bi bi-wallet2"></i> San Activos Recientes</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($sanesActivos)): ?>
                                <div class="alert alert-warning">
                                    <i class="bi bi-exclamation-triangle"></i> No hay San activos en este momento.
                                </div>
                                <?php else: ?>
                                <div class="row">
                                    <?php foreach ($sanesActivos as $san): ?>
                                    <div class="col-md-6 mb-3">
                                        <div class="card san-card h-100">
                                            <div class="card-body">
                                                <h6 class="card-title"><?php echo htmlspecialchars($san['nombre']); ?></h6>
                                                <p class="card-text">
                                                    <small class="text-muted">Código: <?php echo $san['codigo']; ?></small><br>
                                                    <i class="bi bi-currency-dollar"></i> 
                                                    <strong>$<?php echo number_format($san['monto_aporte'], 2); ?></strong> 
                                                    <?php echo $san['frecuencia']; ?>
                                                </p>
                                                <div class="progress mb-2" style="height: 20px;">
                                                    <?php 
                                                    $porcentaje = $san['total_participantes'] > 0 ? 
                                                        round(($san['participantes_inscritos'] / $san['total_participantes']) * 100) : 0;
                                                    ?>
                                                    <div class="progress-bar" role="progressbar" 
                                                         style="width: <?php echo $porcentaje; ?>%"
                                                         aria-valuenow="<?php echo $porcentaje; ?>" 
                                                         aria-valuemin="0" aria-valuemax="100">
                                                        <?php echo $porcentaje; ?>%
                                                    </div>
                                                </div>
                                                <small>
                                                    Participantes: <?php echo $san['participantes_inscritos']; ?> / <?php echo $san['total_participantes']; ?>
                                                    <?php if ($san['participantes_inscritos'] < $san['total_participantes']): ?>
                                                    <span class="text-danger">
                                                        (Faltan <?php echo $san['total_participantes'] - $san['participantes_inscritos']; ?>)
                                                    </span>
                                                    <?php endif; ?>
                                                </small>
                                            </div>
                                            <div class="card-footer">
                                                <small class="text-muted">
                                                    Creado por: <?php echo htmlspecialchars($san['creador']); ?><br>
                                                    Inicio: <?php echo date('d/m/Y', strtotime($san['fecha_inicio'])); ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="text-end mt-3">
                                    <a href="san.php" class="btn btn-sm btn-outline-primary">Ver todos los sanes</a>
                                </div>
                                <?php endif; ?>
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