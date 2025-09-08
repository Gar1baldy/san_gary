<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/functions-san.php';

// Verificar que el usuario esté logueado
if (!Auth::isLoggedIn()) {
    header('Location: ../login.php');
    exit;
}

// Verificar que sea una solicitud POST o GET con acción
$action = $_GET['action'] ?? $_POST['action'] ?? '';
$id = $_GET['id'] ?? $_POST['id'] ?? '';
$estado = $_GET['estado'] ?? $_POST['estado'] ?? '';

if (empty($action) || empty($id)) {
    header('Location: ../san.php?error=Acción no válida');
    exit;
}

// Procesar la acción
switch ($action) {
    case 'cambiar_estado':
        cambiarEstadoSan($id, $estado);
        break;
    
    case 'eliminar':
        eliminarSan($id);
        break;
    
    case 'agregar_participante':
        agregarParticipanteSan($_POST);
        break;
    
    case 'remover_participante':
        removerParticipanteSan($id, $_POST['participante_id'] ?? '');
        break;
    
    default:
        header('Location: ../san.php?error=Acción no reconocida');
        exit;
}

/**
 * Cambiar estado de un san (activo/inactivo/completado)
 */
function cambiarEstadoSan($sanId, $nuevoEstado) {
    $db = getDB();
    
    try {
        $estadosPermitidos = ['activo', 'inactivo', 'completado', 'cancelado'];
        
        if (!in_array($nuevoEstado, $estadosPermitidos)) {
            header('Location: ../san.php?error=Estado no válido&id=' . $sanId);
            exit;
        }
        
        $stmt = $db->prepare("UPDATE san SET estado = ? WHERE id = ?");
        $stmt->execute([$nuevoEstado, $sanId]);
        
        // Registrar en log de seguridad
        logSecurityEvent($_SESSION['user_id'], 'san_estado', "Cambió estado del san $sanId a $nuevoEstado");
        
        header('Location: ../san.php?success=Estado actualizado correctamente&id=' . $sanId);
        exit;
        
    } catch (Exception $e) {
        error_log("Error cambiando estado de san: " . $e->getMessage());
        header('Location: ../san.php?error=Error al cambiar el estado&id=' . $sanId);
        exit;
    }
}

/**
 * Eliminar un san (eliminación lógica)
 */
function eliminarSan($sanId) {
    $db = getDB();
    
    try {
        // Verificar que el san existe
        $stmt = $db->prepare("SELECT * FROM san WHERE id = ?");
        $stmt->execute([$sanId]);
        $san = $stmt->fetch();
        
        if (!$san) {
            header('Location: ../san.php?error=San no encontrado');
            exit;
        }
        
        // Realizar eliminación lógica (cambiar estado a 'cancelado')
        $stmt = $db->prepare("UPDATE san SET estado = 'cancelado' WHERE id = ?");
        $stmt->execute([$sanId]);
        
        // Registrar en log de seguridad
        logSecurityEvent($_SESSION['user_id'], 'san_eliminar', "Eliminó el san $sanId - " . $san['nombre']);
        
        header('Location: ../san.php?success=San eliminado correctamente');
        exit;
        
    } catch (Exception $e) {
        error_log("Error eliminando san: " . $e->getMessage());
        header('Location: ../san.php?error=Error al eliminar el san&id=' . $sanId);
        exit;
    }
}

/**
 * Agregar participante a un san
 */
function agregarParticipanteSan($data) {
    // Implementación posterior
    header('Location: ../san.php?error=Función en desarrollo&id=' . ($data['san_id'] ?? ''));
    exit;
}

/**
 * Remover participante de un san
 */
function removerParticipanteSan($sanId, $participanteId) {
    // Implementación posterior
    header('Location: ../san.php?error=Función en desarrollo&id=' . $sanId);
    exit;
}

// Si se llega aquí sin redirección, hay un error
header('Location: ../san.php?error=Error en el procesamiento');
exit;