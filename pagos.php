<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/functions-pagos.php';

// Verificar que el usuario esté logueado
if (!Auth::isLoggedIn()) {
    header('Location: login.php');
    exit;
}

// Variables
$error = '';
$success = '';
$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? '';
$search = $_GET['search'] ?? '';
$filtroEstado = $_GET['estado'] ?? 'todos';
$filtroSan = $_GET['san'] ?? 'todos';

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['registrar_pago'])) {
        $result = registrarPago($_POST);
        if ($result['success']) {
            $success = $result['message'];
        } else {
            $error = $result['message'];
        }
    } elseif (isset($_POST['actualizar_estado'])) {
        $result = actualizarEstadoPago($_POST['pago_id'], $_POST['nuevo_estado']);
        if ($result['success']) {
            $success = $result['message'];
        } else {
            $error = $result['message'];
        }
    }
}

// Obtener datos
$pagos = obtenerPagos($search, $filtroEstado, $filtroSan);
$sanes = obtenerSanesActivos();
$estadisticas = obtenerEstadisticasPagos();
$pagosPendientes = obtenerPagosPendientes();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Pagos - <?php echo APP_NAME; ?></title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>💵</text></svg>" type="image/svg+xml">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@sweetalert2/theme-bootstrap-4/bootstrap-4.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        .stats-card { transition: transform 0.2s; }
        .stats-card:hover { transform: translateY(-2px); }
        .pago-atrasado { background-color: #fff3cd !important; }
        .pago-multa { background-color: #f8d7da !important; }
        .pago-pagado { background-color: #d4edda !important; }
        .badge-multa { background-color: #dc3545; }
        .badge-pendiente { background-color: #ffc107; }
        .badge-pagado { background-color: #28a745; }
        .filtros-box { background-color: #f8f9fa; border-radius: 10px; padding: 1.5rem; }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container-fluid">
        <div class="row">
            <?php include 'includes/sidebar.php'; ?>

            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">
                        <i class="bi bi-cash-coin"></i> Gestión de Pagos
                    </h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalRegistrarPago">
                            <i class="bi bi-plus-circle"></i> Registrar Pago
                        </button>
                    </div>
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
                </div>
                <?php endif; ?>

                <!-- Estadísticas -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card stats-card text-white bg-primary mb-3">
                            <div class="card-body text-center">
                                <h6 class="card-title">Total Pagos</h6>
                                <h3 class="card-text"><?php echo number_format($estadisticas['total_pagos']); ?></h3>
                                <small>Registrados</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stats-card text-white bg-success mb-3">
                            <div class="card-body text-center">
                                <h6 class="card-title">Monto Total</h6>
                                <h3 class="card-text">$<?php echo number_format($estadisticas['total_monto'], 2); ?></h3>
                                <small>Recaudado</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stats-card text-white bg-warning mb-3">
                            <div class="card-body text-center">
                                <h6 class="card-title">Multas</h6>
                                <h3 class="card-text">$<?php echo number_format($estadisticas['total_multas'], 2); ?></h3>
                                <small>Recaudadas</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card stats-card text-white bg-info mb-3">
                            <div class="card-body text-center">
                                <h6 class="card-title">Pendientes</h6>
                                <h3 class="card-text"><?php echo count($pagosPendientes); ?></h3>
                                <small>Por cobrar</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filtros -->
                <div class="card mb-4">
                    <div class="card-body filtros-box">
                        <form method="GET" action="">
                            <div class="row">
                                <div class="col-md-4">
                                    <label class="form-label">Buscar</label>
                                    <input type="text" class="form-control" name="search" placeholder="Nombre, cédula o san..." value="<?php echo htmlspecialchars($search); ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Estado</label>
                                    <select class="form-select" name="estado">
                                        <option value="todos" <?php echo $filtroEstado === 'todos' ? 'selected' : ''; ?>>Todos los estados</option>
                                        <option value="pendiente" <?php echo $filtroEstado === 'pendiente' ? 'selected' : ''; ?>>Pendiente</option>
                                        <option value="pagado" <?php echo $filtroEstado === 'pagado' ? 'selected' : ''; ?>>Pagado</option>
                                        <option value="con_multa" <?php echo $filtroEstado === 'con_multa' ? 'selected' : ''; ?>>Con Multa</option>
                                        <option value="atrasado" <?php echo $filtroEstado === 'atrasado' ? 'selected' : ''; ?>>Atrasado</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">San</label>
                                    <select class="form-select" name="san">
                                        <option value="todos" <?php echo $filtroSan === 'todos' ? 'selected' : ''; ?>>Todos los sanes</option>
                                        <?php foreach ($sanes as $san): ?>
                                        <option value="<?php echo $san['id']; ?>" <?php echo $filtroSan == $san['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($san['nombre']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">&nbsp;</label>
                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="bi bi-filter"></i> Filtrar
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Tabla de pagos -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="bi bi-list-check"></i> Lista de Pagos
                            <span class="badge bg-secondary"><?php echo count($pagos); ?> registros</span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Fecha</th>
                                        <th>Participante</th>
                                        <th>San</th>
                                        <th>Ronda</th>
                                        <th>Monto</th>
                                        <th>Multa</th>
                                        <th>Total</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($pagos)): ?>
                                    <tr>
                                        <td colspan="9" class="text-center py-4">
                                            <i class="bi bi-cash-coin display-4 text-muted"></i>
                                            <p class="text-muted">No hay pagos registrados</p>
                                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalRegistrarPago">
                                                <i class="bi bi-plus-circle"></i> Registrar Primer Pago
                                            </button>
                                        </td>
                                    </tr>
                                    <?php else: ?>
                                        <?php foreach ($pagos as $pago): ?>
                                        <tr class="<?php echo getClaseFilaPago($pago); ?>">
                                            <td>
                                                <?php if ($pago['fecha_pago']): ?>
                                                <?php echo date('d/m/Y', strtotime($pago['fecha_pago'])); ?>
                                                <?php else: ?>
                                                <span class="text-muted">N/A</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($pago['primer_nombre'] . ' ' . $pago['primer_apellido']); ?></strong>
                                                <br>
                                                <small class="text-muted"><?php echo $pago['cedula']; ?></small>
                                            </td>
                                            <td><?php echo htmlspecialchars($pago['san_nombre']); ?></td>
                                            <td>
                                                <span class="badge bg-info">Ronda <?php echo $pago['numero_ronda']; ?></span>
                                                <br>
                                                <small class="text-muted">Límite: <?php echo date('d/m/Y', strtotime($pago['fecha_limite_pago'])); ?></small>
                                            </td>
                                            <td>$<?php echo number_format($pago['monto_aporte'], 2); ?></td>
                                            <td>
                                                <?php if ($pago['monto_multa'] > 0): ?>
                                                <span class="text-danger">+$<?php echo number_format($pago['monto_multa'], 2); ?></span>
                                                <?php else: ?>
                                                <span class="text-muted">$0.00</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong>$<?php echo number_format($pago['total_pagado'], 2); ?></strong>
                                            </td>
                                            <td>
                                                <span class="badge <?php echo getBadgeClaseEstado($pago['estado']); ?>">
                                                    <?php echo ucfirst($pago['estado']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group">
                                                    <button class="btn btn-sm btn-outline-info" 
                                                            onclick="verDetallesPago(<?php echo $pago['id']; ?>)">
                                                        <i class="bi bi-eye"></i>
                                                    </button>
                                                    <?php if ($pago['estado'] === 'pendiente'): ?>
                                                    <button class="btn btn-sm btn-outline-success" 
                                                            onclick="marcarComoPagado(<?php echo $pago['id']; ?>)">
                                                        <i class="bi bi-check"></i>
                                                    </button>
                                                    <?php endif; ?>
                                                    <!-- Botón de eliminar
                                                    <button class="btn btn-sm btn-outline-danger" 
                                                            onclick="eliminarPago(<?php echo $pago['id']; ?>, '<?php echo htmlspecialchars($pago['primer_nombre'] . ' ' . $pago['primer_apellido']); ?>')">
                                                        <i class="bi bi-trash"></i>
                                                    </button> -->
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Pagos pendientes -->
                <?php if (!empty($pagosPendientes)): ?>
                <div class="card mt-4">
                    <div class="card-header bg-warning">
                        <h5 class="card-title mb-0 text-white">
                            <i class="bi bi-exclamation-triangle"></i> Pagos Atrasados
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Participante</th>
                                        <th>San</th>
                                        <th>Ronda</th>
                                        <th>Límite</th>
                                        <th>Días Retraso</th>
                                        <th>Monto + Multa</th>
                                        <th>Acción</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($pagosPendientes as $pendiente): ?>
                                    <tr class="pago-atrasado">
                                        <td><?php echo htmlspecialchars($pendiente['primer_nombre'] . ' ' . $pendiente['primer_apellido']); ?></td>
                                        <td><?php echo htmlspecialchars($pendiente['san_nombre']); ?></td>
                                        <td>Ronda <?php echo $pendiente['numero_ronda']; ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($pendiente['fecha_limite_pago'])); ?></td>
                                        <td>
                                            <span class="badge bg-danger">+<?php echo $pendiente['dias_retraso']; ?> días</span>
                                        </td>
                                        <td>
                                            <strong>$<?php echo number_format($pendiente['monto_aporte'] + MONTO_MULTA, 2); ?></strong>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-success" 
                                                    onclick="registrarPagoAtrasado(<?php echo $pendiente['id']; ?>)">
                                                <i class="bi bi-cash"></i> Cobrar
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <!-- Modal para registrar pago -->
    <div class="modal fade" id="modalRegistrarPago" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-cash-coin"></i> Registrar Nuevo Pago
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="" id="formPago">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">San *</label>
                                    <select class="form-select" name="san_id" id="selectSan" required onchange="cargarRondasYParticipantes(this.value)">
                                        <option value="">Seleccionar san...</option>
                                        <?php foreach ($sanes as $san): ?>
                                        <option value="<?php echo $san['id']; ?>"><?php echo htmlspecialchars($san['nombre']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Ronda *</label>
                                    <select class="form-select" name="ronda_id" id="selectRonda" required>
                                        <option value="">Seleccionar san primero...</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Participante *</label>
                                    <select class="form-select" name="participante_id" id="selectParticipante" required>
                                        <option value="">Seleccionar san primero...</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Monto de Aporte *</label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" class="form-control" name="monto_aporte" 
                                               required min="1" step="0.01" placeholder="100.00"
                                               onchange="calcularTotal()">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Multa</label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" class="form-control" id="monto_multa" 
                                               value="0.00" readonly>
                                    </div>
                                    <div class="form-text">Multa automática por pagos atrasados</div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Total a Pagar</label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" class="form-control" id="total_pagar" 
                                               value="0.00" readonly>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Fecha de Pago *</label>
                                    <input type="date" class="form-control" name="fecha_pago" 
                                           value="<?php echo date('Y-m-d'); ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Método de Pago</label>
                                    <select class="form-select" name="metodo_pago">
                                        <option value="efectivo">Efectivo</option>
                                        <option value="transferencia">Transferencia</option>
                                        <option value="pago_movil">Pago Móvil</option>
                                        <option value="otros">Otros</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Comprobante (opcional)</label>
                                    <input type="text" class="form-control" name="comprobante" 
                                           placeholder="Número de comprobante">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Observaciones</label>
                                    <textarea class="form-control" name="observaciones" rows="2" 
                                              placeholder="Observaciones adicionales"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary" name="registrar_pago">
                            <i class="bi bi-check-circle"></i> Registrar Pago
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.js"></script>
    <script>
    // Función para cargar rondas y participantes según el san seleccionado
    async function cargarRondasYParticipantes(sanId) {
        if (!sanId) return;
        
        try {
            // Cargar rondas
            const responseRondas = await fetch(`api/cargar-rondas.php?san_id=${sanId}`);
            const rondas = await responseRondas.json();
            
            const selectRonda = document.getElementById('selectRonda');
            selectRonda.innerHTML = '<option value="">Seleccionar ronda...</option>';
            rondas.forEach(ronda => {
                selectRonda.innerHTML += `<option value="${ronda.id}">Ronda ${ronda.numero_ronda} - ${ronda.fecha_limite_pago}</option>`;
            });
            
            // Cargar participantes
            const responseParticipantes = await fetch(`api/cargar-participantes.php?san_id=${sanId}`);
            const participantes = await responseParticipantes.json();
            
            const selectParticipante = document.getElementById('selectParticipante');
            selectParticipante.innerHTML = '<option value="">Seleccionar participante...</option>';
            participantes.forEach(part => {
                selectParticipante.innerHTML += `<option value="${part.id}">${part.primer_apellido} ${part.primer_nombre} - ${part.cedula}</option>`;
            });
            
        } catch (error) {
            console.error('Error cargando datos:', error);
        }
    }
    
    // Función para calcular total a pagar
    function calcularTotal() {
        const montoAporte = parseFloat(document.querySelector('input[name="monto_aporte"]').value) || 0;
        const montoMulta = parseFloat(document.getElementById('monto_multa').value) || 0;
        const total = montoAporte + montoMulta;
        
        document.getElementById('total_pagar').value = total.toFixed(2);
    }
    
    // Funciones para acciones
    function verDetallesPago(pagoId) {
        Swal.fire({
            title: 'Detalles de Pago',
            text: 'Funcionalidad en desarrollo...',
            icon: 'info'
        });
    }
    
    function marcarComoPagado(pagoId) {
        Swal.fire({
            title: '¿Marcar como pagado?',
            text: 'Esta acción registrará el pago con la fecha de hoy',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Sí, marcar como pagado',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                // Enviar formulario para actualizar estado
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '';
                
                const inputId = document.createElement('input');
                inputId.type = 'hidden';
                inputId.name = 'pago_id';
                inputId.value = pagoId;
                
                const inputEstado = document.createElement('input');
                inputEstado.type = 'hidden';
                inputEstado.name = 'nuevo_estado';
                inputEstado.value = 'pagado';
                
                const inputAccion = document.createElement('input');
                inputAccion.type = 'hidden';
                inputAccion.name = 'actualizar_estado';
                inputAccion.value = '1';
                
                form.appendChild(inputId);
                form.appendChild(inputEstado);
                form.appendChild(inputAccion);
                document.body.appendChild(form);
                form.submit();
            }
        });
    }
    
    function registrarPagoAtrasado(pagoId) {
        Swal.fire({
            title: 'Registrar Pago Atrasado',
            text: 'Esta acción registrará el pago con multa incluida',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, registrar con multa',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                // Similar a marcarComoPagado pero con multa
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '';
                
                const inputId = document.createElement('input');
                inputId.type = 'hidden';
                inputId.name = 'pago_id';
                inputId.value = pagoId;
                
                const inputEstado = document.createElement('input');
                inputEstado.type = 'hidden';
                inputEstado.name = 'nuevo_estado';
                inputEstado.value = 'con_multa';
                
                const inputAccion = document.createElement('input');
                inputAccion.type = 'hidden';
                inputAccion.name = 'actualizar_estado';
                inputAccion.value = '1';
                
                form.appendChild(inputId);
                form.appendChild(inputEstado);
                form.appendChild(inputAccion);
                document.body.appendChild(form);
                form.submit();
            }
        });
    }

    function eliminarPago(id, participante) {
        Swal.fire({
            title: '¿Eliminar Pago?',
            html: `¿Estás seguro de que deseas eliminar el pago de <strong>${participante}</strong>?<br><br>
                <span class="text-danger">Esta acción no se puede deshacer.</span>`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `acciones/acciones-pagos.php?action=eliminar&id=${id}`;
            }
        });
    }
    
    // Inicializar cálculos
    document.addEventListener('DOMContentLoaded', function() {
        calcularTotal();
    });
    </script>
</body>
</html>