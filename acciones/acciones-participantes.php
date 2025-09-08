<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/functions-participantes.php';

// Verificar que el usuario esté logueado
if (!Auth::isLoggedIn()) {
    header('Location: ../login.php');
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$id = $_GET['id'] ?? $_POST['id'] ?? '';

if (empty($action) || empty($id)) {
    header('Location: ../participantes.php?error=Acción no válida');
    exit;
}

switch ($action) {
    case 'eliminar':
        eliminarParticipante($id);
        break;
    
    case 'cambiar_estado':
        $estado = $_GET['estado'] ?? '';
        cambiarEstadoParticipante($id, $estado);
        break;
    
    default:
        header('Location: ../participantes.php?error=Acción no reconocida');
        exit;
}

function eliminarParticipante($participanteId) {
    $db = getDB();
    
    try {
        // Verificar que el participante existe
        $stmt = $db->prepare("SELECT * FROM participantes WHERE id = ?");
        $stmt->execute([$participanteId]);
        $participante = $stmt->fetch();
        
        if (!$participante) {
            header('Location: ../participantes.php?error=Participante no encontrado');
            exit;
        }
        
        // Verificar si el participante está en algún san activo
        $stmt = $db->prepare("
            SELECT COUNT(*) as total 
            FROM san_participantes sp 
            INNER JOIN san s ON sp.san_id = s.id 
            WHERE sp.participante_id = ? AND s.estado = 'activo'
        ");
        $stmt->execute([$participanteId]);
        $result = $stmt->fetch();
        
        if ($result['total'] > 0) {
            header('Location: ../participantes.php?error=El participante está en sanes activos. No se puede eliminar');
            exit;
        }
        
        // Eliminación lógica (marcar como inactivo)
        $stmt = $db->prepare("UPDATE participantes SET activo = 0 WHERE id = ?");
        $stmt->execute([$participanteId]);
        
        // Registrar en log
        logSecurityEvent($_SESSION['user_id'], 'participante_eliminar', "Eliminó participante: " . $participante['primer_nombre'] . ' ' . $participante['primer_apellido']);
        
        header('Location: ../participantes.php?success=Participante eliminado correctamente');
        exit;
        
    } catch (Exception $e) {
        error_log("Error eliminando participante: " . $e->getMessage());
        header('Location: ../participantes.php?error=Error al eliminar el participante');
        exit;
    }
}

function cambiarEstadoParticipante($participanteId, $nuevoEstado) {
    $db = getDB();
    
    try {
        $estadosPermitidos = [0, 1];
        $nuevoEstado = (int)$nuevoEstado;
        
        if (!in_array($nuevoEstado, $estadosPermitidos)) {
            header('Location: ../participantes.php?error=Estado no válido');
            exit;
        }
        
        $stmt = $db->prepare("UPDATE participantes SET activo = ? WHERE id = ?");
        $stmt->execute([$nuevoEstado, $participanteId]);
        
        $accion = $nuevoEstado ? 'activar' : 'desactivar';
        logSecurityEvent($_SESSION['user_id'], 'participante_estado', "$accion participante ID: $participanteId");
        
        header('Location: ../participantes.php?success=Estado actualizado correctamente');
        exit;
        
    } catch (Exception $e) {
        error_log("Error cambiando estado de participante: " . $e->getMessage());
        header('Location: ../participantes.php?error=Error al cambiar el estado');
        exit;
    }
}