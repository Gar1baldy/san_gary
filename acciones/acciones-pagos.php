<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/functions-pagos.php';

// Verificar que el usuario esté logueado
if (!Auth::isLoggedIn()) {
    header('Location: ../login.php');
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$id = $_GET['id'] ?? $_POST['id'] ?? '';

if (empty($action) || empty($id)) {
    header('Location: ../pagos.php?error=Acción no válida');
    exit;
}

switch ($action) {
    case 'eliminar':
        eliminarPago($id);
        break;
    
    case 'actualizar_estado':
        $estado = $_GET['estado'] ?? $_POST['estado'] ?? '';
        actualizarEstadoPago($id, $estado);
        break;
    
    default:
        header('Location: ../pagos.php?error=Acción no reconocida');
        exit;
}

function eliminarPago($pagoId) {
    $db = getDB();
    
    try {
        // Verificar que el pago existe
        $stmt = $db->prepare("SELECT * FROM pagos WHERE id = ?");
        $stmt->execute([$pagoId]);
        $pago = $stmt->fetch();
        
        if (!$pago) {
            header('Location: ../pagos.php?error=Pago no encontrado');
            exit;
        }
        
        // Eliminar el pago
        $stmt = $db->prepare("DELETE FROM pagos WHERE id = ?");
        $stmt->execute([$pagoId]);
        
        // Actualizar estado de la ronda
        actualizarEstadoRonda($pago['ronda_id']);
        
        logSecurityEvent($_SESSION['user_id'], 'pago_eliminar', "Eliminó pago ID: $pagoId");
        
        header('Location: ../pagos.php?success=Pago eliminado correctamente');
        exit;
        
    } catch (Exception $e) {
        error_log("Error eliminando pago: " . $e->getMessage());
        header('Location: ../pagos.php?error=Error al eliminar el pago');
        exit;
    }
}

function actualizarEstadoPago($pagoId, $nuevoEstado) {
    $db = getDB();
    
    try {
        $estadosPermitidos = ['pendiente', 'pagado', 'con_multa', 'atrasado'];
        
        if (!in_array($nuevoEstado, $estadosPermitidos)) {
            header('Location: ../pagos.php?error=Estado no válido');
            exit;
        }
        
        $stmt = $db->prepare("UPDATE pagos SET estado = ? WHERE id = ?");
        $stmt->execute([$nuevoEstado, $pagoId]);
        
        // Actualizar estado de la ronda
        $stmt = $db->prepare("SELECT ronda_id FROM pagos WHERE id = ?");
        $stmt->execute([$pagoId]);
        $pago = $stmt->fetch();
        actualizarEstadoRonda($pago['ronda_id']);
        
        logSecurityEvent($_SESSION['user_id'], 'pago_estado', "Actualizó pago $pagoId a $nuevoEstado");
        
        header('Location: ../pagos.php?success=Estado actualizado correctamente');
        exit;
        
    } catch (Exception $e) {
        error_log("Error actualizando estado de pago: " . $e->getMessage());
        header('Location: ../pagos.php?error=Error al actualizar el estado');
        exit;
    }
}