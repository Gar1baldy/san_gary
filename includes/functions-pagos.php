<?php
// Prevenir acceso directo
if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
    header('HTTP/1.0 403 Forbidden');
    die('Acceso directo no permitido');
}

// Función para obtener pagos
function obtenerPagos($search = '', $filtroEstado = '', $filtroSan = '') {
    $db = getDB();
    $params = [];
    $sql = "SELECT p.*, 
                   par.primer_nombre, par.primer_apellido, par.cedula,
                   s.nombre as san_nombre, s.codigo as san_codigo,
                   r.numero_ronda, r.fecha_limite_pago,
                   u.nombre_completo as registrado_por
            FROM pagos p
            LEFT JOIN participantes par ON p.participante_id = par.id
            LEFT JOIN san s ON p.san_id = s.id
            LEFT JOIN rondas r ON p.ronda_id = r.id
            LEFT JOIN usuarios u ON p.usuario_registro = u.id
            WHERE 1=1";
    
    if (!empty($search)) {
        $sql .= " AND (par.primer_nombre LIKE ? OR par.primer_apellido LIKE ? OR par.cedula LIKE ? OR s.nombre LIKE ?)";
        $searchTerm = "%$search%";
        $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    }
    
    if (!empty($filtroEstado) && $filtroEstado !== 'todos') {
        $sql .= " AND p.estado = ?";
        $params[] = $filtroEstado;
    }
    
    if (!empty($filtroSan) && $filtroSan !== 'todos') {
        $sql .= " AND p.san_id = ?";
        $params[] = $filtroSan;
    }
    
    $sql .= " ORDER BY p.fecha_limite DESC, p.fecha_registro DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Función para obtener un pago específico
function obtenerPago($id) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT p.*, 
               par.primer_nombre, par.primer_apellido, par.cedula,
               s.nombre as san_nombre, s.codigo as san_codigo,
               r.numero_ronda, r.fecha_limite_pago
        FROM pagos p
        LEFT JOIN participantes par ON p.participante_id = par.id
        LEFT JOIN san s ON p.san_id = s.id
        LEFT JOIN rondas r ON p.ronda_id = r.id
        WHERE p.id = ?
    ");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

// Función para obtener sanes activos
function obtenerSanesActivos() {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM san WHERE estado = 'activo' ORDER BY nombre");
    $stmt->execute();
    return $stmt->fetchAll();
}

// Función para obtener rondas por san
function obtenerRondasPorSan($sanId) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT r.*, 
               par.primer_nombre, par.primer_apellido,
               COUNT(p.id) as pagos_registrados
        FROM rondas r
        LEFT JOIN san_participantes sp ON r.san_id = sp.san_id AND sp.activo = 1
        LEFT JOIN participantes par ON sp.participante_id = par.id
        LEFT JOIN pagos p ON r.id = p.ronda_id AND p.participante_id = par.id AND p.estado = 'pagado'
        WHERE r.san_id = ?
        GROUP BY r.id, par.id
        ORDER BY r.numero_ronda
    ");
    $stmt->execute([$sanId]);
    return $stmt->fetchAll();
}

// Función para obtener participantes por san
function obtenerParticipantesPorSan($sanId) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT p.*, sp.rondas_adquiridas
        FROM participantes p
        INNER JOIN san_participantes sp ON p.id = sp.participante_id
        WHERE sp.san_id = ? AND sp.activo = 1
        ORDER BY p.primer_apellido, p.primer_nombre
    ");
    $stmt->execute([$sanId]);
    return $stmt->fetchAll();
}

// Función para registrar pago
function registrarPago($data) {
    $db = getDB();
    
    // Validaciones
    if (empty($data['san_id']) || empty($data['ronda_id']) || empty($data['participante_id']) ||
        empty($data['monto_aporte']) || empty($data['fecha_pago'])) {
        return ['success' => false, 'message' => 'Todos los campos obligatorios deben ser llenados'];
    }

    // Calcular multa si aplica
    $montoMulta = calcularMulta($data['ronda_id'], $data['fecha_pago'], $data['monto_aporte']);
    $totalPagado = $data['monto_aporte'] + $montoMulta;
    
    // Determinar estado
    $estado = $montoMulta > 0 ? 'con_multa' : 'pagado';

    try {
        $sql = "INSERT INTO pagos (san_id, ronda_id, participante_id, monto_aporte, 
                monto_multa, total_pagado, fecha_pago, fecha_limite, estado, 
                metodo_pago, comprobante, observaciones, usuario_registro) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        // Obtener fecha límite de la ronda
        $fechaLimite = obtenerFechaLimiteRonda($data['ronda_id']);
        
        $stmt = $db->prepare($sql);
        $stmt->execute([
            $data['san_id'],
            $data['ronda_id'],
            $data['participante_id'],
            $data['monto_aporte'],
            $montoMulta,
            $totalPagado,
            $data['fecha_pago'],
            $fechaLimite,
            $estado,
            $data['metodo_pago'] ?? 'efectivo',
            $data['comprobante'] ?? null,
            $data['observaciones'] ?? null,
            $_SESSION['user_id']
        ]);

        // Actualizar estado de la ronda si todos han pagado
        actualizarEstadoRonda($data['ronda_id']);
        
        return ['success' => true, 'message' => 'Pago registrado correctamente'];

    } catch (Exception $e) {
        error_log("Error registrando pago: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error al registrar el pago: ' . $e->getMessage()];
    }
}

// Función para calcular multa
function calcularMulta($rondaId, $fechaPago, $montoAporte) {
    $fechaLimite = obtenerFechaLimiteRonda($rondaId);
    
    if (strtotime($fechaPago) > strtotime($fechaLimite)) {
        return MONTO_MULTA; // Multa fija de $20
    }
    
    return 0;
}

// Función para obtener fecha límite de ronda
function obtenerFechaLimiteRonda($rondaId) {
    $db = getDB();
    $stmt = $db->prepare("SELECT fecha_limite_pago FROM rondas WHERE id = ?");
    $stmt->execute([$rondaId]);
    $ronda = $stmt->fetch();
    return $ronda['fecha_limite_pago'];
}

// Función para actualizar estado de ronda
function actualizarEstadoRonda($rondaId) {
    $db = getDB();
    
    // Verificar si todos han pagado
    $stmt = $db->prepare("
        SELECT COUNT(DISTINCT sp.participante_id) as total_participantes,
               COUNT(DISTINCT p.id) as pagos_registrados
        FROM rondas r
        LEFT JOIN san_participantes sp ON r.san_id = sp.san_id AND sp.activo = 1
        LEFT JOIN pagos p ON r.id = p.ronda_id AND p.participante_id = sp.participante_id AND p.estado IN ('pagado', 'con_multa')
        WHERE r.id = ?
    ");
    $stmt->execute([$rondaId]);
    $result = $stmt->fetch();
    
    if ($result['total_participantes'] == $result['pagos_registrados']) {
        // Todos han pagado, marcar ronda como completada
        $stmt = $db->prepare("UPDATE rondas SET estado = 'completada' WHERE id = ?");
        $stmt->execute([$rondaId]);
    }
}

// Función para obtener estadísticas de pagos
function obtenerEstadisticasPagos() {
    $db = getDB();
    
    $stats = [
        'total_pagos' => 0,
        'total_monto' => 0,
        'total_multas' => 0,
        'por_estado' => [],
        'por_mes' => []
    ];
    
    // Total de pagos y montos
    $stmt = $db->query("
        SELECT COUNT(*) as total_pagos, 
               SUM(total_pagado) as total_monto,
               SUM(monto_multa) as total_multas
        FROM pagos
    ");
    $totales = $stmt->fetch();
    $stats['total_pagos'] = $totales['total_pagos'] ?? 0;
    $stats['total_monto'] = $totales['total_monto'] ?? 0;
    $stats['total_multas'] = $totales['total_multas'] ?? 0;
    
    // Pagos por estado
    $stmt = $db->query("
        SELECT estado, COUNT(*) as cantidad
        FROM pagos
        GROUP BY estado
        ORDER BY cantidad DESC
    ");
    $stats['por_estado'] = $stmt->fetchAll();
    
    // Pagos por mes
    $stmt = $db->query("
        SELECT DATE_FORMAT(fecha_pago, '%Y-%m') as mes, 
               COUNT(*) as cantidad,
               SUM(total_pagado) as monto_total
        FROM pagos
        WHERE fecha_pago IS NOT NULL
        GROUP BY DATE_FORMAT(fecha_pago, '%Y-%m')
        ORDER BY mes DESC
        LIMIT 6
    ");
    $stats['por_mes'] = $stmt->fetchAll();
    
    return $stats;
}

// Función para obtener pagos pendientes
function obtenerPagosPendientes() {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT p.*, par.primer_nombre, par.primer_apellido, par.cedula,
               s.nombre as san_nombre, r.numero_ronda, r.fecha_limite_pago,
               DATEDIFF(CURDATE(), r.fecha_limite_pago) as dias_retraso
        FROM pagos p
        LEFT JOIN participantes par ON p.participante_id = par.id
        LEFT JOIN san s ON p.san_id = s.id
        LEFT JOIN rondas r ON p.ronda_id = r.id
        WHERE p.estado = 'pendiente' AND r.fecha_limite_pago < CURDATE()
        ORDER BY r.fecha_limite_pago ASC
        LIMIT 20
    ");
    $stmt->execute();
    return $stmt->fetchAll();
}

// Función para actualizar estado de pago
function actualizarEstadoPago($pagoId, $nuevoEstado) {
    $db = getDB();
    
    try {
        $stmt = $db->prepare("UPDATE pagos SET estado = ? WHERE id = ?");
        $stmt->execute([$nuevoEstado, $pagoId]);
        
        // Si se marca como pagado, actualizar estado de la ronda
        if ($nuevoEstado === 'pagado' || $nuevoEstado === 'con_multa') {
            $stmt = $db->prepare("SELECT ronda_id FROM pagos WHERE id = ?");
            $stmt->execute([$pagoId]);
            $pago = $stmt->fetch();
            actualizarEstadoRonda($pago['ronda_id']);
        }
        
        return ['success' => true, 'message' => 'Estado actualizado correctamente'];
        
    } catch (Exception $e) {
        error_log("Error actualizando estado de pago: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error al actualizar el estado: ' . $e->getMessage()];
    }
}

// Función para obtener clase CSS según estado de pago
function getClaseFilaPago($pago) {
    switch ($pago['estado']) {
        case 'atrasado': return 'pago-atrasado';
        case 'con_multa': return 'pago-multa';
        case 'pagado': return 'pago-pagado';
        default: return '';
    }
}

// Función para obtener clase badge según estado
function getBadgeClaseEstado($estado) {
    switch ($estado) {
        case 'pendiente': return 'badge-pendiente';
        case 'pagado': return 'badge-pagado';
        case 'con_multa': return 'badge-multa';
        case 'atrasado': return 'badge-danger';
        default: return 'badge-secondary';
    }
}