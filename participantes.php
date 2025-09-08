<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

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
$participante = [];
$search = $_GET['search'] ?? '';

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['crear_participante'])) {
        $result = crearParticipante($_POST);
        if ($result['success']) {
            $success = $result['message'];
        } else {
            $error = $result['message'];
        }
    } elseif (isset($_POST['editar_participante'])) {
        $result = editarParticipante($_POST);
        if ($result['success']) {
            $success = $result['message'];
        } else {
            $error = $result['message'];
        }
    }
}

// Obtener participante para editar
if ($action === 'editar' && $id) {
    $participante = obtenerParticipante($id);
    if (!$participante) {
        $error = 'Participante no encontrado';
        $action = '';
    }
}

// Obtener lista de participantes
$participantes = obtenerParticipantes($search);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Participantes - <?php echo APP_NAME; ?></title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>💵</text></svg>" type="image/svg+xml">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@sweetalert2/theme-bootstrap-4/bootstrap-4.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        .table-responsive { max-height: 600px; }
        .participante-img { 
            width: 50px; 
            height: 50px; 
            object-fit: cover; 
            border-radius: 50%; 
        }
        .search-box { max-width: 300px; }
        .badge-active { background-color: #28a745; }
        .badge-inactive { background-color: #dc3545; }
        /* En el estilo de participantes.php, agrega: */
        input[pattern]:invalid {
            border-color: #dc3545;
        }

        input[pattern]:valid {
            border-color: #28a745;
        }

        .telefono-format {
            position: relative;
        }

        .telefono-format::after {
            content: 'XXXX-XXXXXXX';
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
            font-size: 0.8rem;
            background: white;
            padding: 0 5px;
        }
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
                        <i class="bi bi-people"></i> Gestión de Participantes
                    </h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalParticipante">
                            <i class="bi bi-plus-circle"></i> Nuevo Participante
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
                                <input type="text" class="form-control" name="search" placeholder="Buscar participantes..." value="<?php echo htmlspecialchars($search); ?>">
                                <button class="btn btn-outline-secondary" type="submit">
                                    <i class="bi bi-search"></i>
                                </button>
                                <?php if ($search): ?>
                                <a href="participantes.php" class="btn btn-outline-danger">
                                    <i class="bi bi-x"></i>
                                </a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                    <div class="col-md-6 text-end">
                        <span class="badge bg-primary">
                            Total: <?php echo count($participantes); ?> participantes
                        </span>
                    </div>
                </div>

                <!-- Tabla de participantes -->
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Foto</th>
                                        <th>Contrato</th>
                                        <th>Nombre Completo</th>
                                        <th>Cédula</th>
                                        <th>Teléfono</th>
                                        <th>Email</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($participantes)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center py-4">
                                            <i class="bi bi-people display-4 text-muted"></i>
                                            <p class="text-muted">No hay participantes registrados</p>
                                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalParticipante">
                                                <i class="bi bi-plus-circle"></i> Agregar Primer Participante
                                            </button>
                                        </td>
                                    </tr>
                                    <?php else: ?>
                                        <?php foreach ($participantes as $part): ?>
                                        <tr>
                                            <td>
                                                <?php if ($part['foto']): ?>
                                                <img src="<?php echo $part['foto']; ?>" class="participante-img" alt="Foto">
                                                <?php else: ?>
                                                <div class="participante-img bg-secondary d-flex align-items-center justify-content-center">
                                                    <i class="bi bi-person text-white"></i>
                                                </div>
                                                <?php endif; ?>
                                            </td>
                                            <td><strong><?php echo $part['contrato']; ?></strong></td>
                                            <td>
                                                <?php echo htmlspecialchars($part['primer_nombre'] . ' ' . $part['primer_apellido']); ?>
                                                <?php if ($part['segundo_nombre']): ?>
                                                <?php echo htmlspecialchars($part['segundo_nombre']); ?>
                                                <?php endif; ?>
                                                <?php if ($part['segundo_apellido']): ?>
                                                <?php echo htmlspecialchars($part['segundo_apellido']); ?>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo $part['nacionalidad'] . '-' . $part['cedula']; ?></td>
                                            <td><?php echo $part['telefono'] ?: 'N/A'; ?></td>
                                            <td><?php echo $part['email'] ?: 'N/A'; ?></td>
                                            <td>
                                                <span class="badge <?php echo $part['activo'] ? 'badge-active' : 'badge-inactive'; ?>">
                                                    <?php echo $part['activo'] ? 'Activo' : 'Inactivo'; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group">
                                                    <button class="btn btn-sm btn-outline-primary" 
                                                            onclick="editarParticipante(<?php echo $part['id']; ?>)">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-info" 
                                                            onclick="verDetalles(<?php echo $part['id']; ?>)">
                                                        <i class="bi bi-eye"></i>
                                                    </button>
                                                    <button class="btn btn-sm btn-outline-<?php echo $part['activo'] ? 'danger' : 'success'; ?>" 
                                                            onclick="cambiarEstadoParticipante(<?php echo $part['id']; ?>, <?php echo $part['activo'] ? 0 : 1; ?>)">
                                                        <i class="bi bi-<?php echo $part['activo'] ? 'x' : 'check'; ?>"></i>
                                                    </button>
                                                    <!-- Botón de eliminar -->
                                                    <button class="btn btn-sm btn-outline-danger" 
                                                            onclick="eliminarParticipante(<?php echo $part['id']; ?>, '<?php echo htmlspecialchars($part['primer_nombre'] . ' ' . $part['primer_apellido']); ?>')">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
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
            </main>
        </div>
    </div>

    <!-- Modal para crear/editar participante -->
    <div class="modal fade" id="modalParticipante" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="bi bi-person-plus"></i> 
                        <?php echo $action === 'editar' ? 'Editar' : 'Nuevo'; ?> Participante
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="" enctype="multipart/form-data" id="formParticipante">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="border-bottom pb-2">Datos de Identificación</h6>
                                
                                <div class="row mb-3">
                                    <div class="col-md-3">
                                        <label class="form-label">Nac</label>
                                        <select class="form-select" name="nacionalidad" id="nacionalidad" required>
                                            <option value="V" <?php echo ($participante['nacionalidad'] ?? 'V') === 'V' ? 'selected' : ''; ?>>V</option>
                                            <option value="E" <?php echo ($participante['nacionalidad'] ?? '') === 'E' ? 'selected' : ''; ?>>E</option>
                                        </select>
                                    </div>
                                    <div class="col-md-9">
                                        <label class="form-label">Cédula de Identidad *</label>
                                        <div class="input-group">
                                            <input type="text" class="form-control" name="cedula" id="cedula" 
                                                   value="<?php echo $participante['cedula'] ?? ''; ?>" required 
                                                   pattern="[0-9]+" title="Solo números">
                                            <button type="button" class="btn btn-outline-primary" onclick="consultarCedula()">
                                                <i class="bi bi-search"></i> Consultar
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Campos de texto en mayúsculas -->
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Primer Nombre *</label>
                                        <input type="text" class="form-control" name="primer_nombre" id="primer_nombre" 
                                            value="<?php echo $participante['primer_nombre'] ?? ''; ?>" 
                                            required 
                                            oninput="this.value = this.value.toUpperCase()"
                                            pattern="[A-ZÁÉÍÓÚÑ\s]+"
                                            title="Solo letras mayúsculas y espacios">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Segundo Nombre</label>
                                        <input type="text" class="form-control" name="segundo_nombre" id="segundo_nombre" 
                                            value="<?php echo $participante['segundo_nombre'] ?? ''; ?>"
                                            oninput="this.value = this.value.toUpperCase()"
                                            pattern="[A-ZÁÉÍÓÚÑ\s]*"
                                            title="Solo letras mayúsculas y espacios">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Primer Apellido *</label>
                                        <input type="text" class="form-control" name="primer_apellido" id="primer_apellido" 
                                            value="<?php echo $participante['primer_apellido'] ?? ''; ?>" 
                                            required
                                            oninput="this.value = this.value.toUpperCase()"
                                            pattern="[A-ZÁÉÍÓÚÑ\s]+"
                                            title="Solo letras mayúsculas y espacios">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Segundo Apellido</label>
                                        <input type="text" class="form-control" name="segundo_apellido" id="segundo_apellido" 
                                            value="<?php echo $participante['segundo_apellido'] ?? ''; ?>"
                                            oninput="this.value = this.value.toUpperCase()"
                                            pattern="[A-ZÁÉÍÓÚÑ\s]*"
                                            title="Solo letras mayúsculas y espacios">
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">RIF</label>
                                        <input type="text" class="form-control" name="rif" id="rif" 
                                            value="<?php echo $participante['rif'] ?? ''; ?>"
                                            oninput="this.value = this.value.toUpperCase()"
                                            pattern="[VEJ]\d{9}"
                                            title="Formato: V123456789 (Letra V/E/J seguida de 9 dígitos)">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Fecha Nacimiento</label>
                                        <input type="date" class="form-control" name="fecha_nacimiento" id="fecha_nacimiento" 
                                            value="<?php echo $participante['fecha_nacimiento'] ?? ''; ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <h6 class="border-bottom pb-2">Datos de Contacto</h6>
                                <!-- Campo de teléfono con patrón -->
                                <!-- Modifica el campo de teléfono -->
                                <div class="mb-3 telefono-format">
                                    <label class="form-label">Teléfono</label>
                                    <input type="tel" class="form-control" name="telefono" 
                                        pattern="[0-9]{4}-[0-9]{7}" 
                                        title="Formato: 0412-1234567 (4 dígitos, guión, 7 dígitos)"
                                        placeholder="0412-1234567"
                                        oninput="formatTelefono(this)"
                                        onkeypress="return validarNumero(event)"
                                        value="<?php echo $participante['telefono'] ?? ''; ?>">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" class="form-control" name="email" 
                                           value="<?php echo $participante['email'] ?? ''; ?>">
                                </div>

                                <!-- Dirección también en mayúsculas -->
                                <div class="mb-3">
                                    <label class="form-label">Dirección</label>
                                    <textarea class="form-control" name="direccion" rows="3"
                                            oninput="this.value = this.value.toUpperCase()"
                                            pattern="[A-ZÁÉÍÓÚÑ0-9\s\.,#-]*"
                                            title="Solo letras mayúsculas, números y caracteres especiales básicos"><?php echo $participante['direccion'] ?? ''; ?></textarea>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Foto</label>
                                    <input type="file" class="form-control" name="foto" accept="image/*">
                                    <?php if (isset($participante['foto']) && $participante['foto']): ?>
                                    <div class="mt-2">
                                        <img src="<?php echo $participante['foto']; ?>" width="50" height="50" class="rounded">
                                    </div>
                                    <?php endif; ?>
                                </div>

                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" name="activo" id="activo" 
                                           <?php echo (!isset($participante['activo']) || $participante['activo']) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="activo">Participante Activo</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <input type="hidden" name="id" value="<?php echo $participante['id'] ?? ''; ?>">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary" name="<?php echo $action === 'editar' ? 'editar_participante' : 'crear_participante'; ?>">
                            <i class="bi bi-check-circle"></i> 
                            <?php echo $action === 'editar' ? 'Actualizar' : 'Crear'; ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.js"></script>
    <script>
    // Función para consultar cédula via API
// Función para consultar cédula via API - Versión mejorada
    async function consultarCedula() {
        const nacionalidad = document.getElementById('nacionalidad').value;
        const cedula = document.getElementById('cedula').value;
        
        if (!cedula) {
            Swal.fire('Error', 'Por favor ingresa el número de cédula', 'error');
            return;
        }

        const loadingSwal = Swal.fire({
            title: 'Consultando CNE...',
            text: 'Buscando información en el registro electoral',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        try {
            const response = await fetch(`api/cedula.php?nacionalidad=${nacionalidad}&cedula=${cedula}`);
            const data = await response.json();
            
            await loadingSwal.close();
            
            if (data.success) {
                // Llenar automáticamente los campos
                document.getElementById('primer_nombre').value = data.data.primer_nombre || '';
                document.getElementById('segundo_nombre').value = data.data.segundo_nombre || '';
                document.getElementById('primer_apellido').value = data.data.primer_apellido || '';
                document.getElementById('segundo_apellido').value = data.data.segundo_apellido || '';
                document.getElementById('rif').value = data.data.rif || '';
                
                if (data.data.fecha_nacimiento) {
                    document.getElementById('fecha_nacimiento').value = data.data.fecha_nacimiento;
                }
                
                Swal.fire('¡Éxito!', 'Datos de cédula cargados correctamente', 'success');
            } else {
                Swal.fire('Información', data.message || 'No se encontraron datos para esta cédula. Complete los campos manualmente.', 'info');
            }
        } catch (error) {
            await loadingSwal.close();
            Swal.fire('Error', 'Error al consultar la API: ' + error.message, 'error');
        }
    }

    // Funciones para CRUD
    function editarParticipante(id) {
        window.location.href = `participantes.php?action=editar&id=${id}`;
    }

    function verDetalles(id) {
        // Implementar vista de detalles
        Swal.fire('Funcionalidad', 'Vista de detalles en desarrollo', 'info');
    }

    function cambiarEstado(id, nuevoEstado) {
        Swal.fire({
            title: '¿Estás seguro?',
            text: `¿Deseas ${nuevoEstado ? 'activar' : 'desactivar'} este participante?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, continuar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                // Aquí iría la llamada AJAX para cambiar el estado
                window.location.href = `acciones/participantes.php?action=cambiar_estado&id=${id}&estado=${nuevoEstado}`;
            }
        });
    }

    // Función para formatear automáticamente el teléfono
    function formatTelefono(input) {
        // Remover todo excepto números
        let value = input.value.replace(/\D/g, '');
        
        // Aplicar formato XXXX-XXXXXXX
        if (value.length > 4) {
            value = value.substring(0, 4) + '-' + value.substring(4, 11);
        }
        
        input.value = value;
    }

    // Función para validar el formulario antes de enviar
    function validarFormulario() {
        const telefono = document.querySelector('input[name="telefono"]');
        
        // Validar formato de teléfono si tiene valor
        if (telefono.value && !telefono.value.match(/^\d{4}-\d{7}$/)) {
            Swal.fire('Error', 'El formato del teléfono debe ser XXXX-XXXXXXX', 'error');
            telefono.focus();
            return false;
        }
        
        // Validar que los campos de texto solo contengan letras mayúsculas
        const camposTexto = document.querySelectorAll('input[type="text"][pattern="[A-ZÁÉÍÓÚÑ\\s]+"], input[type="text"][pattern="[A-ZÁÉÍÓÚÑ\\s]*"]');
        
        for (let campo of camposTexto) {
            if (campo.value && !campo.value.match(/^[A-ZÁÉÍÓÚÑ\s]*$/)) {
                Swal.fire('Error', `El campo ${campo.previousElementSibling.textContent} solo puede contener letras mayúsculas`, 'error');
                campo.focus();
                return false;
            }
        }
        
        return true;
    }

    // Agregar event listener al formulario
    document.getElementById('formParticipante').addEventListener('submit', function(e) {
        if (!validarFormulario()) {
            e.preventDefault();
        }
    });

    // Función para forzar mayúsculas en input
    function forzarMayusculas(input) {
        input.value = input.value.toUpperCase();
    }

    // Validación en tiempo real para el teléfono
    document.querySelector('input[name="telefono"]').addEventListener('input', function(e) {
        // Permitir solo números y guión
        this.value = this.value.replace(/[^\d-]/g, '');
        
        // Limitar a 12 caracteres (XXXX-XXXXXXX)
        if (this.value.length > 12) {
            this.value = this.value.substring(0, 12);
        }
    });

    // Auto-abrir modal si hay acción de editar
    <?php if ($action === 'editar'): ?>
    document.addEventListener('DOMContentLoaded', function() {
        const modal = new bootstrap.Modal(document.getElementById('modalParticipante'));
        modal.show();
    });

    // Función para validar solo números en teléfono
    function validarNumero(event) {
        const charCode = event.which ? event.which : event.keyCode;
        // Permitir números (0-9) y teclas de control
        if (charCode > 31 && (charCode < 48 || charCode > 57)) {
            event.preventDefault();
            return false;
        }
        return true;
    }

    // Función para auto-poner en mayúsculas al perder el foco
    function autoMayusculas(input) {
        input.value = input.value.toUpperCase();
    }

    function eliminarParticipante(id, nombre) {
        Swal.fire({
            title: '¿Eliminar Participante?',
            html: `¿Estás seguro de que deseas eliminar a: <strong>${nombre}</strong>?<br><br>
                <span class="text-danger">Esta acción marcará al participante como inactivo.</span>`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `acciones/acciones-participantes.php?action=eliminar&id=${id}`;
            }
        });
    }

    function cambiarEstadoParticipante(id, nuevoEstado) {
        const accion = nuevoEstado ? 'activar' : 'desactivar';
        
        Swal.fire({
            title: `¿${accion.charAt(0).toUpperCase() + accion.slice(1)} Participante?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: `Sí, ${accion}`,
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `acciones/acciones-participantes.php?action=cambiar_estado&id=${id}&estado=${nuevoEstado}`;
            }
        });
    }

    // Aplicar a todos los campos de texto
    document.querySelectorAll('input[type="text"], textarea').forEach(input => {
        if (!input.name.includes('cedula') && !input.name.includes('rif')) {
            input.addEventListener('blur', function() {
                this.value = this.value.toUpperCase();
            });
        }
    });
    <?php endif; ?>
    </script>
</body>
</html>