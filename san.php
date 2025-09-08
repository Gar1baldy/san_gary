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

// Variables
$error = '';
$success = '';
$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? '';
$san = [];
$search = $_GET['search'] ?? '';

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['crear_san'])) {
        $result = crearSan($_POST);
        if ($result['success']) {
            $success = $result['message'];
        } else {
            $error = $result['message'];
        }
    } elseif (isset($_POST['editar_san'])) {
        $result = editarSan($_POST);
        if ($result['success']) {
            $success = $result['message'];
        } else {
            $error = $result['message'];
        }
    } elseif (isset($_POST['agregar_participante'])) {
        $result = agregarParticipanteSan($_POST);
        if ($result['success']) {
            $success = $result['message'];
        } else {
            $error = $result['message'];
        }
    }
}

// Obtener san para editar
if ($action === 'editar' && $id) {
    $san = obtenerSan($id);
    if (!$san) {
        $error = 'San no encontrado';
        $action = '';
    }
}

// Obtener detalles si es necesario
if ($action === 'ver' && $id) {
    $san = obtenerSanCompleto($id);
    if (!$san) {
        $error = 'San no encontrado';
        $action = '';
    }
}

// Obtener lista de san
$sanes = obtenerSanes($search);
$participantes = obtenerParticipantesActivos();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de San - <?php echo APP_NAME; ?></title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>💵</text></svg>" type="image/svg+xml">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@sweetalert2/theme-bootstrap-4/bootstrap-4.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        .san-card { transition: transform 0.2s; }
        .san-card:hover { transform: translateY(-2px); }
        .progress { height: 25px; }
        .badge-estado { font-size: 0.9rem; }
        .participante-list { max-height: 400px; overflow-y: auto; }
        .ronda-badge { font-size: 0.8rem; }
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
                        <i class="bi bi-wallet2"></i> Gestión de San
                    </h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalSan">
                            <i class="bi bi-plus-circle"></i> Nuevo San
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

                <!-- Barra de búsqueda -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <form method="GET" action="">
                            <div class="input-group search-box">
                                <input type="text" class="form-control" name="search" placeholder="Buscar san..." value="<?php echo htmlspecialchars($search); ?>">
                                <button class="btn btn-outline-secondary" type="submit">
                                    <i class="bi bi-search"></i>
                                </button>
                                <?php if ($search): ?>
                                <a href="san.php" class="btn btn-outline-danger">
                                    <i class="bi bi-x"></i>
                                </a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                    <div class="col-md-6 text-end">
                        <span class="badge bg-primary">
                            Total: <?php echo count($sanes); ?> sanes
                        </span>
                    </div>
                </div>

                <!-- Cards de San -->
                <div class="row">
                    <?php if (empty($sanes)): ?>
                    <div class="col-12">
                        <div class="card text-center py-5">
                            <div class="card-body">
                                <i class="bi bi-wallet2 display-4 text-muted"></i>
                                <h5 class="card-title text-muted">No hay sanes registrados</h5>
                                <p class="text-muted">Comienza creando tu primer san</p>
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalSan">
                                    <i class="bi bi-plus-circle"></i> Crear Primer San
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php else: ?>
                        <?php foreach ($sanes as $sanItem): ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card san-card h-100">
                                <div class="card-header bg-<?php echo getColorEstado($sanItem['estado']); ?>">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <h6 class="card-title mb-0 text-white"><?php echo htmlspecialchars($sanItem['codigo']); ?></h6>
                                        <span class="badge-estado badge bg-light text-dark">
                                            <?php echo ucfirst($sanItem['estado']); ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo htmlspecialchars($sanItem['nombre']); ?></h5>
                                    <p class="card-text">
                                        <i class="bi bi-currency-dollar"></i> 
                                        <strong>$<?php echo number_format($sanItem['monto_aporte'], 2); ?></strong> 
                                        por <?php echo $sanItem['frecuencia']; ?>
                                    </p>
                                    
                                    <div class="mb-3">
                                        <small class="text-muted">Participantes: </small>
                                        <span class="badge bg-info">
                                            <?php 
                                            $participantesCount = obtenerCantidadParticipantesSan($sanItem['id']);
                                            echo $participantesCount . ' / ' . $sanItem['total_participantes']; 
                                            ?>
                                        </span>
                                        <?php if ($participantesCount < $sanItem['total_participantes']): ?>
                                        <br>
                                        <small class="text-warning">
                                            <i class="bi bi-exclamation-triangle"></i> Faltan <?php echo $sanItem['total_participantes'] - $participantesCount; ?> participantes
                                        </small>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <small class="text-muted">Progreso: </small>
                                        <div class="progress">
                                            <?php $porcentaje = calcularPorcentajeCompletado($sanItem['id']); ?>
                                            <div class="progress-bar bg-success" style="width: <?php echo $porcentaje; ?>%">
                                                <?php echo $porcentaje; ?>%
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <small class="text-muted">Inicio: </small>
                                        <br>
                                        <strong><?php echo date('d/m/Y', strtotime($sanItem['fecha_inicio'])); ?></strong>
                                    </div>
                                </div>
                                <div class="card-footer">
                                    <div class="btn-group w-100">
                                        <button class="btn btn-sm btn-outline-primary" 
                                                onclick="verSan(<?php echo $sanItem['id']; ?>)">
                                            <i class="bi bi-eye"></i> Ver
                                        </button>
                                        <button class="btn btn-sm btn-outline-warning" 
                                                onclick="editarSan(<?php echo $sanItem['id']; ?>)">
                                            <i class="bi bi-pencil"></i> Editar
                                        </button>
                                        <button class="btn btn-sm btn-outline-<?php echo $sanItem['estado'] === 'activo' ? 'danger' : 'success'; ?>" 
                                                onclick="cambiarEstadoSan(<?php echo $sanItem['id']; ?>, '<?php echo $sanItem['estado']; ?>')">
                                            <i class="bi bi-<?php echo $sanItem['estado'] === 'activo' ? 'x' : 'check'; ?>"></i>
                                        </button>
                                        <!-- Botón de eliminar -->
                                        <button class="btn btn-sm btn-outline-danger" 
                                                onclick="eliminarSan(<?php echo $sanItem['id']; ?>, '<?php echo htmlspecialchars($sanItem['nombre']); ?>')">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

    <!-- Modal para crear/editar san -->
    <!-- Modal para crear/editar san -->
    <div class="modal fade" id="modalSan" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-wallet2"></i> 
                        <?php echo $action === 'editar' ? 'Editar' : 'Nuevo'; ?> San
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="" id="formSan">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <!-- Campos existentes del san -->
                                <div class="mb-3">
                                    <label class="form-label">Código del San *</label>
                                    <input type="text" class="form-control" name="codigo" 
                                        value="<?php echo $san['codigo'] ?? generarCodigoSan(); ?>" 
                                        required readonly>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Nombre del San *</label>
                                    <input type="text" class="form-control" name="nombre" 
                                        value="<?php echo $san['nombre'] ?? ''; ?>" 
                                        required oninput="this.value = this.value.toUpperCase()">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Monto de Aporte *</label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" class="form-control" name="monto_aporte" 
                                            value="<?php echo $san['monto_aporte'] ?? ''; ?>" 
                                            required min="1" step="0.01">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Frecuencia de Pago *</label>
                                    <select class="form-select" name="frecuencia" required>
                                        <option value="">Seleccionar frecuencia...</option>
                                        <option value="semanal" <?php echo ($san['frecuencia'] ?? '') === 'semanal' ? 'selected' : ''; ?>>Semanal</option>
                                        <option value="quincenal" <?php echo ($san['frecuencia'] ?? '') === 'quincenal' ? 'selected' : ''; ?>>Quincenal</option>
                                        <option value="mensual" <?php echo ($san['frecuencia'] ?? '') === 'mensual' ? 'selected' : ''; ?>>Mensual</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Número de Participantes *</label>
                                    <input type="number" class="form-control" name="total_participantes" 
                                        value="<?php echo $san['total_participantes'] ?? ''; ?>" 
                                        required min="5" max="50" onchange="calcularRondas(this.value)">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Total de Rondas</label>
                                    <input type="text" class="form-control" id="total_rondas" 
                                        value="<?php echo ($san['total_participantes'] ?? 0) + 1; ?>" readonly>
                                    <div class="form-text">Participantes + 1 (para el sanero)</div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Fecha de Inicio *</label>
                                    <input type="date" class="form-control" name="fecha_inicio" 
                                        value="<?php echo $san['fecha_inicio'] ?? date('Y-m-d'); ?>" 
                                        required min="<?php echo date('Y-m-d'); ?>">
                                </div>
                            </div>
                        </div>

                        <!-- Nueva sección para seleccionar participantes -->
                        <div class="row mt-3">
                            <div class="col-12">
                                <h6 class="border-bottom pb-2">
                                    <i class="bi bi-people"></i> Seleccionar Participantes
                                </h6>
                                
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle"></i> 
                                    Selecciona los participantes que formarán parte de este san. 
                                    Debes seleccionar exactamente <span id="numero-participantes-requerido"><?php echo $san['total_participantes'] ?? 0; ?></span> participantes.
                                </div>

                                <div class="table-responsive" style="max-height: 300px;">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th width="50px">
                                                    <input type="checkbox" id="select-all-participantes">
                                                </th>
                                                <th>Nombre</th>
                                                <th>Cédula</th>
                                                <th>Teléfono</th>
                                                <th>Rondas</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($participantes as $participante): ?>
                                            <tr>
                                                <td>
                                                    <input type="checkbox" name="participantes[]" 
                                                        value="<?php echo $participante['id']; ?>"
                                                        class="participante-checkbox"
                                                        <?php echo isset($san['id']) && estaParticipanteEnSan($participante['id'], $san['id']) ? 'checked' : ''; ?>>
                                                </td>
                                                <td>
                                                    <?php echo htmlspecialchars($participante['primer_nombre'] . ' ' . $participante['primer_apellido']); ?>
                                                </td>
                                                <td><?php echo $participante['nacionalidad'] . '-' . $participante['cedula']; ?></td>
                                                <td><?php echo $participante['telefono'] ?: 'N/A'; ?></td>
                                                <td>
                                                    <input type="number" name="rondas[<?php echo $participante['id']; ?>]" 
                                                        min="1" max="3" value="1" class="form-control form-control-sm"
                                                        style="width: 60px;" 
                                                        onchange="validarRondas(this)">
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>

                                <div id="contador-participantes" class="text-end mt-2">
                                    <span class="badge bg-info">0</span> participantes seleccionados de 
                                    <span class="badge bg-secondary" id="total-participantes"><?php echo count($participantes); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <input type="hidden" name="id" value="<?php echo $san['id'] ?? ''; ?>">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary" name="<?php echo $action === 'editar' ? 'editar_san' : 'crear_san'; ?>" id="btn-submit-san">
                            <i class="bi bi-check-circle"></i> 
                            <?php echo $action === 'editar' ? 'Actualizar' : 'Crear'; ?> San
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.js"></script>
    <script>
    // Función para generar código de san
    function generarCodigoSan() {
        const timestamp = new Date().getTime().toString().slice(-4);
        const random = Math.random().toString(36).substr(2, 4).toUpperCase();
        return `gs-${timestamp}-${random}`;
    }

    // Calcular total de rondas
    function calcularRondas(participantes) {
        document.getElementById('total_rondas').value = parseInt(participantes) + 1;
    }

    // Funciones para CRUD
    function verSan(id) {
        window.location.href = `san.php?action=ver&id=${id}`;
    }

    function editarSan(id) {
        window.location.href = `san.php?action=editar&id=${id}`;
    }

    function cambiarEstadoSan(id, estadoActual) {
        const nuevoEstado = estadoActual === 'activo' ? 'inactivo' : 'activo';
        const texto = estadoActual === 'activo' ? 'desactivar' : 'activar';
        
        Swal.fire({
            title: '¿Estás seguro?',
            text: `¿Deseas ${texto} este san?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, continuar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `acciones/san.php?action=cambiar_estado&id=${id}&estado=${nuevoEstado}`;
            }
        });
    }

    // Función para manejar la selección de participantes
    function actualizarContadorParticipantes() {
        const checkboxes = document.querySelectorAll('.participante-checkbox:checked');
        const totalSeleccionados = checkboxes.length;
        const totalRequerido = parseInt(document.getElementById('numero-participantes-requerido').textContent);
        
        document.getElementById('contador-participantes').querySelector('span:first-child').textContent = totalSeleccionados;
        
        // Validar que se seleccionen exactamente los participantes requeridos
        const btnSubmit = document.getElementById('btn-submit-san');
        if (totalSeleccionados === totalRequerido) {
            btnSubmit.disabled = false;
            document.getElementById('contador-participantes').classList.remove('text-danger');
            document.getElementById('contador-participantes').classList.add('text-success');
        } else {
            btnSubmit.disabled = true;
            document.getElementById('contador-participantes').classList.remove('text-success');
            document.getElementById('contador-participantes').classList.add('text-danger');
        }
    }

    // Seleccionar/deseleccionar todos
    document.getElementById('select-all-participantes').addEventListener('change', function() {
        const checkboxes = document.querySelectorAll('.participante-checkbox');
        checkboxes.forEach(checkbox => {
            checkbox.checked = this.checked;
        });
        actualizarContadorParticipantes();
    });

    // Actualizar contador cuando cambia la cantidad de participantes requeridos
    document.querySelector('input[name="total_participantes"]').addEventListener('change', function() {
        document.getElementById('numero-participantes-requerido').textContent = this.value;
        actualizarContadorParticipantes();
    });

    // Validar checkboxes individuales
    document.querySelectorAll('.participante-checkbox').forEach(checkbox => {
        checkbox.addEventListener('change', actualizarContadorParticipantes);
    });

    // Validar número de rondas por participante
    function validarRondas(input) {
        if (input.value < 1) input.value = 1;
        if (input.value > 3) input.value = 3;
    }

    function cambiarEstadoSan(id, estadoActual) {
        const nuevoEstado = estadoActual === 'activo' ? 'inactivo' : 'activo';
        const texto = estadoActual === 'activo' ? 'desactivar' : 'activar';
        
        Swal.fire({
            title: '¿Estás seguro?',
            text: `¿Deseas ${texto} este san?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Sí, continuar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#198754',
            cancelButtonColor: '#dc3545'
        }).then((result) => {
            if (result.isConfirmed) {
                // Redirigir a la acción con el nuevo nombre de archivo
                window.location.href = `acciones/acciones-san.php?action=cambiar_estado&id=${id}&estado=${nuevoEstado}`;
            }
        });
    }

    function eliminarSan(id, nombre) {
        Swal.fire({
            title: '¿Eliminar San?',
            html: `¿Estás seguro de que deseas eliminar el san: <strong>${nombre}</strong>?<br><br>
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
                // Redirigir a la acción de eliminar con el nuevo nombre
                window.location.href = `acciones/acciones-san.php?action=eliminar&id=${id}`;
            }
        });
    }

    // Inicializar contador
    document.addEventListener('DOMContentLoaded', function() {
        actualizarContadorParticipantes();
        
        // Si es edición, cargar participantes existentes
        <?php if (isset($san['id'])): ?>
        const participantesSan = <?php echo json_encode(obtenerParticipantesDelSan($san['id'])); ?>;
        participantesSan.forEach(participante => {
            const checkbox = document.querySelector(`.participante-checkbox[value="${participante.id}"]`);
            if (checkbox) {
                checkbox.checked = true;
                const inputRondas = document.querySelector(`input[name="rondas[${participante.id}]"]`);
                if (inputRondas) {
                    inputRondas.value = participante.rondas_adquiridas;
                }
            }
        });
        actualizarContadorParticipantes();
        <?php endif; ?>
    });

    // Auto-abrir modal si hay acción de editar
    <?php if ($action === 'editar'): ?>
    document.addEventListener('DOMContentLoaded', function() {
        const modal = new bootstrap.Modal(document.getElementById('modalSan'));
        modal.show();
    });
    <?php endif; ?>

    // Validación del formulario
    document.getElementById('formSan').addEventListener('submit', function(e) {
        const monto = document.querySelector('input[name="monto_aporte"]');
        const participantes = document.querySelector('input[name="total_participantes"]');
        
        if (parseFloat(monto.value) <= 0) {
            e.preventDefault();
            Swal.fire('Error', 'El monto de aporte debe ser mayor a 0', 'error');
            monto.focus();
        }
        
        if (parseInt(participantes.value) < 5) {
            e.preventDefault();
            Swal.fire('Error', 'El número mínimo de participantes es 5', 'error');
            participantes.focus();
        }
    });
    </script>
</body>
</html>