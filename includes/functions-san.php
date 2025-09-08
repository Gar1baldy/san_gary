<?php
// Prevenir acceso directo
if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
    header('HTTP/1.0 403 Forbidden');
    die('Acceso directo no permitido');
}

// Función para obtener sanes
function obtenerSanes($search = '') {
    $db = getDB();
    $params = [];
    $sql = "SELECT s.*, 
                   COUNT(sp.id) as participantes_actuales,
                   u.nombre_completo as creador
            FROM san s 
            LEFT JOIN san_participantes sp ON s.id = sp.san_id AND sp.activo = 1
            LEFT JOIN usuarios u ON s.usuario_creador = u.id
            WHERE 1=1";
    
    if (!empty($search)) {
        $sql .= " AND (s.codigo LIKE ? OR s.nombre LIKE ?)";
        $searchTerm = "%$search%";
        $params = array_merge($params, [$searchTerm, $searchTerm]);
    }
    
    $sql .= " GROUP BY s.id ORDER BY s.fecha_creacion DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Función para obtener un san específico
function obtenerSan($id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM san WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

// Función para obtener san completo con detalles
function obtenerSanCompleto($id) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT s.*, u.nombre_completo as creador,
               COUNT(sp.id) as participantes_actuales
        FROM san s 
        LEFT JOIN usuarios u ON s.usuario_creador = u.id
        LEFT JOIN san_participantes sp ON s.id = sp.san_id AND sp.activo = 1
        WHERE s.id = ?
        GROUP BY s.id
    ");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

// Modificar la función crearSan para incluir participantes
function crearSan($data) {
    $db = getDB();
    
    // Validaciones
    if (empty($data['codigo']) || empty($data['nombre']) || empty($data['monto_aporte']) ||
        empty($data['frecuencia']) || empty($data['total_participantes']) || empty($data['fecha_inicio'])) {
        return ['success' => false, 'message' => 'Todos los campos obligatorios deben ser llenados'];
    }

    // Validar que se hayan seleccionado participantes
    if (empty($data['participantes']) || count($data['participantes']) != $data['total_participantes']) {
        return ['success' => false, 'message' => 'Debes seleccionar exactamente ' . $data['total_participantes'] . ' participantes'];
    }

    try {
        $total_rondas = $data['total_participantes'] + 1;
        
        $sql = "INSERT INTO san (codigo, nombre, monto_aporte, frecuencia, total_participantes, 
                total_rondas, fecha_inicio, usuario_creador) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([
            $data['codigo'],
            strtoupper($data['nombre']),
            $data['monto_aporte'],
            $data['frecuencia'],
            $data['total_participantes'],
            $total_rondas,
            $data['fecha_inicio'],
            $_SESSION['user_id']
        ]);

        $sanId = $db->lastInsertId();
        
        // Agregar participantes al san
        $rondasPorParticipante = $data['rondas'] ?? [];
        if (!agregarParticipantesAlSan($sanId, $data['participantes'], $rondasPorParticipante)) {
            throw new Exception("Error al agregar participantes al san");
        }
        
        // Crear rondas automáticamente
        crearRondasSan($sanId, $data['frecuencia'], $data['fecha_inicio'], $total_rondas);
        
        return ['success' => true, 'message' => 'San creado correctamente con ' . count($data['participantes']) . ' participantes.'];

    } catch (Exception $e) {
        error_log("Error creando san: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error al crear el san: ' . $e->getMessage()];
    }
}

/**
 * Crear rondas automáticamente para un san y pagos para participantes existentes
 */
function crearRondasSan($sanId, $frecuencia, $fechaInicio, $totalRondas) {
    $db = getDB();
    
    $fechas = calcularFechasRondas($frecuencia, $fechaInicio, $totalRondas);
    
    foreach ($fechas as $numeroRonda => $fechaLimite) {
        $montoBolso = calcularMontoBolso($sanId, $numeroRonda);
        
        // Insertar ronda
        $sql = "INSERT INTO rondas (san_id, numero_ronda, fecha_limite_pago, monto_bolso) 
                VALUES (?, ?, ?, ?)";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([$sanId, $numeroRonda, $fechaLimite, $montoBolso]);
        
        $rondaId = $db->lastInsertId();
        
        // Crear pagos pendientes para todos los participantes existentes de este san
        crearPagosParaRonda($sanId, $rondaId, $fechaLimite, $montoBolso);
    }
}

/**
 * Crear pagos para todos los participantes de un san en una ronda específica
 */
function crearPagosParaRonda($sanId, $rondaId, $fechaLimite, $montoBolso) {
    $db = getDB();
    
    try {
        // Obtener monto de aporte del san
        $stmt = $db->prepare("SELECT monto_aporte FROM san WHERE id = ?");
        $stmt->execute([$sanId]);
        $san = $stmt->fetch();
        
        if (!$san) {
            return false;
        }
        
        // Obtener todos los participantes activos del san
        $stmt = $db->prepare("
            SELECT sp.participante_id, sp.rondas_adquiridas
            FROM san_participantes sp
            WHERE sp.san_id = ? AND sp.activo = 1
        ");
        $stmt->execute([$sanId]);
        $participantes = $stmt->fetchAll();
        
        // Crear pagos para cada participante
        foreach ($participantes as $participante) {
            // Crear múltiples pagos si el participante tiene múltiples rondas
            for ($i = 0; $i < $participante['rondas_adquiridas']; $i++) {
                $stmt = $db->prepare("
                    INSERT INTO pagos (san_id, ronda_id, participante_id, monto_aporte, 
                                    monto_multa, total_pagado, fecha_limite, estado, usuario_registro)
                    VALUES (?, ?, ?, ?, 0, 0, ?, 'pendiente', ?)
                ");
                $stmt->execute([
                    $sanId,
                    $rondaId,
                    $participante['participante_id'],
                    $san['monto_aporte'],
                    $fechaLimite,
                    $_SESSION['user_id']
                ]);
            }
        }
        
        return true;
    } catch (Exception $e) {
        error_log("Error creando pagos para ronda: " . $e->getMessage());
        return false;
    }
}

// Función para calcular fechas de rondas
function calcularFechasRondas($frecuencia, $fechaInicio, $totalRondas) {
    $fechas = [];
    $fechaBase = new DateTime($fechaInicio);
    
    for ($i = 1; $i <= $totalRondas; $i++) {
        $fechaRonda = clone $fechaBase;
        
        switch ($frecuencia) {
            case 'semanal':
                $fechaRonda->modify('+' . (($i - 1) * 7) . ' days');
                break;
            case 'quincenal':
                $fechaRonda->modify('+' . (($i - 1) * 15) . ' days');
                break;
            case 'mensual':
                $fechaRonda->modify('+' . ($i - 1) . ' months');
                break;
        }
        
        // Ajustar al día 2 del mes para límite de pago
        $fechaLimite = clone $fechaRonda;
        $fechaLimite->modify('first day of this month')->modify('+1 day');
        
        $fechas[$i] = $fechaLimite->format('Y-m-d');
    }
    
    return $fechas;
}

// Función para calcular monto del bolso
function calcularMontoBolso($sanId, $numeroRonda) {
    $db = getDB();
    $stmt = $db->prepare("SELECT monto_aporte, total_participantes FROM san WHERE id = ?");
    $stmt->execute([$sanId]);
    $san = $stmt->fetch();
    
    return $san['monto_aporte'] * $san['total_participantes'];
}

// Función para obtener color según estado
function getColorEstado($estado) {
    switch ($estado) {
        case 'activo': return 'success';
        case 'completado': return 'primary';
        case 'cancelado': return 'danger';
        default: return 'secondary';
    }
}

// Función para calcular porcentaje completado
function calcularPorcentajeCompletado($sanId) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT COUNT(*) as total_rondas, 
               SUM(CASE WHEN estado = 'completada' THEN 1 ELSE 0 END) as rondas_completadas
        FROM rondas 
        WHERE san_id = ?
    ");
    $stmt->execute([$sanId]);
    $result = $stmt->fetch();
    
    if ($result['total_rondas'] > 0) {
        return round(($result['rondas_completadas'] / $result['total_rondas']) * 100);
    }
    
    return 0;
}

// Función para generar código automático de san
function generarCodigoSan() {
    $timestamp = time();
    $random = substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 4);
    return 'SAN-' . substr($timestamp, -4) . '-' . $random;
}

// Función para obtener participantes activos
function obtenerParticipantesActivos() {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM participantes WHERE activo = 1 ORDER BY primer_apellido, primer_nombre");
    $stmt->execute();
    return $stmt->fetchAll();
}

function editarSan($data) {
    $db = getDB();
    
    if (empty($data['id'])) {
        return ['success' => false, 'message' => 'ID de san no especificado'];
    }

    // Validar participantes para edición
    if (empty($data['participantes']) || count($data['participantes']) != $data['total_participantes']) {
        return ['success' => false, 'message' => 'Debes seleccionar exactamente ' . $data['total_participantes'] . ' participantes'];
    }

    try {
        $sql = "UPDATE san SET 
                nombre = ?, monto_aporte = ?, frecuencia = ?, 
                total_participantes = ?, fecha_inicio = ?, estado = ?
                WHERE id = ?";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([
            strtoupper($data['nombre']),
            $data['monto_aporte'],
            $data['frecuencia'],
            $data['total_participantes'],
            $data['fecha_inicio'],
            $data['estado'] ?? 'activo',
            $data['id']
        ]);

        // Actualizar participantes y sus pagos
        $rondasPorParticipante = $data['rondas'] ?? [];
        if (!agregarParticipantesAlSan($data['id'], $data['participantes'], $rondasPorParticipante)) {
            throw new Exception("Error al actualizar participantes del san");
        }

        return ['success' => true, 'message' => 'San actualizado correctamente con sus pagos'];

    } catch (Exception $e) {
        error_log("Error editando san: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error al actualizar el san: ' . $e->getMessage()];
    }
}

// Función para verificar si un participante está en un san
function estaParticipanteEnSan($participanteId, $sanId) {
    $db = getDB();
    $stmt = $db->prepare("SELECT id FROM san_participantes WHERE participante_id = ? AND san_id = ?");
    $stmt->execute([$participanteId, $sanId]);
    return $stmt->fetch() !== false;
}

/**
 * Agregar participantes a un san y crear sus pagos automáticamente
 */
function agregarParticipantesAlSan($sanId, $participantes, $rondasPorParticipante) {
    $db = getDB();
    
    try {
        // Primero eliminar participantes existentes (para edición)
        $stmt = $db->prepare("DELETE FROM san_participantes WHERE san_id = ?");
        $stmt->execute([$sanId]);
        
        // También eliminar pagos existentes de estos participantes para este san
        $stmt = $db->prepare("
            DELETE p FROM pagos p
            INNER JOIN rondas r ON p.ronda_id = r.id
            WHERE r.san_id = ? AND p.participante_id IN (" . implode(',', array_fill(0, count($participantes), '?')) . ")
        ");
        $stmt->execute(array_merge([$sanId], $participantes));
        
        // Agregar nuevos participantes y crear sus pagos
        foreach ($participantes as $participanteId) {
            $rondas = $rondasPorParticipante[$participanteId] ?? 1;
            
            // Insertar en san_participantes
            $stmt = $db->prepare("INSERT INTO san_participantes (san_id, participante_id, rondas_adquiridas) 
                                 VALUES (?, ?, ?)");
            $stmt->execute([$sanId, $participanteId, $rondas]);
            
            // Crear pagos pendientes para cada ronda del san
            crearPagosParticipante($sanId, $participanteId, $rondas);
        }
        
        return true;
    } catch (Exception $e) {
        error_log("Error agregando participantes al san: " . $e->getMessage());
        return false;
    }
}

/**
 * Crear pagos pendientes para un participante en todas las rondas de un san
 */
function crearPagosParticipante($sanId, $participanteId, $rondasAdquiridas = 1) {
    $db = getDB();
    
    try {
        // Obtener información del san
        $stmt = $db->prepare("SELECT monto_aporte FROM san WHERE id = ?");
        $stmt->execute([$sanId]);
        $san = $stmt->fetch();
        
        if (!$san) {
            throw new Exception("San no encontrado");
        }
        
        // Obtener todas las rondas del san
        $stmt = $db->prepare("SELECT id, numero_ronda, fecha_limite_pago FROM rondas WHERE san_id = ? ORDER BY numero_ronda");
        $stmt->execute([$sanId]);
        $rondas = $stmt->fetchAll();
        
        // Crear pagos para cada ronda
        foreach ($rondas as $ronda) {
            // Si el participante tiene múltiples rondas, crear múltiples pagos por ronda
            for ($i = 0; $i < $rondasAdquiridas; $i++) {
                $stmt = $db->prepare("
                    INSERT INTO pagos (san_id, ronda_id, participante_id, monto_aporte, 
                                    monto_multa, total_pagado, fecha_limite, estado, usuario_registro)
                    VALUES (?, ?, ?, ?, 0, 0, ?, 'pendiente', ?)
                ");
                $stmt->execute([
                    $sanId,
                    $ronda['id'],
                    $participanteId,
                    $san['monto_aporte'],
                    $ronda['fecha_limite_pago'],
                    $_SESSION['user_id']
                ]);
            }
        }
        
        return true;
    } catch (Exception $e) {
        error_log("Error creando pagos para participante: " . $e->getMessage());
        return false;
    }
}

// Función para obtener participantes de un san
function obtenerParticipantesDelSan($sanId) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT p.*, sp.rondas_adquiridas, sp.posicion_ronda
        FROM participantes p
        INNER JOIN san_participantes sp ON p.id = sp.participante_id
        WHERE sp.san_id = ? AND sp.activo = 1
        ORDER BY p.primer_apellido, p.primer_nombre
    ");
    $stmt->execute([$sanId]);
    return $stmt->fetchAll();
}

/**
 * Obtiene la cantidad de participantes inscritos en un san

function obtenerCantidadParticipantesSan($sanId) {
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) as cantidad FROM san_participantes WHERE san_id = ? AND activo = 1");
    $stmt->execute([$sanId]);
    $result = $stmt->fetch();
    return $result['cantidad'] ?? 0;
} */