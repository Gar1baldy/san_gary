<?php
// Prevenir acceso directo
if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) {
    header('HTTP/1.0 403 Forbidden');
    die('Acceso directo no permitido');
}

// Función para registrar eventos de seguridad
function logSecurityEvent($userId, $eventType, $description) {
    try {
        $db = getDB();
        $stmt = $db->prepare("INSERT INTO seguridad_log (usuario_id, tipo_evento, descripcion, ip_address, user_agent) 
                             VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            $userId,
            $eventType,
            $description,
            $_SERVER['REMOTE_ADDR'],
            $_SERVER['HTTP_USER_AGENT']
        ]);
        return true;
    } catch (Exception $e) {
        error_log("Error logging security event: " . $e->getMessage());
        return false;
    }
}

// Función para verificar fuerza de contraseña
function isPasswordStrong($password) {
    return strlen($password) >= 8 && 
           preg_match('/[A-Z]/', $password) && 
           preg_match('/[a-z]/', $password) && 
           preg_match('/[0-9]/', $password);
}

// Función para sanitizar inputs
function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Agrega estas funciones al final del archivo includes/functions.php

// Función para obtener participantes
function obtenerParticipantes($search = '') {
    $db = getDB();
    $params = [];
    $sql = "SELECT * FROM participantes WHERE 1=1";
    
    if (!empty($search)) {
        $sql .= " AND (primer_nombre LIKE ? OR primer_apellido LIKE ? OR cedula LIKE ? OR contrato LIKE ?)";
        $searchTerm = "%$search%";
        $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
    }
    
    $sql .= " ORDER BY primer_apellido, primer_nombre";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Función para obtener un participante específico
function obtenerParticipante($id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM participantes WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function validarDatosParticipante($data) {
    $errores = [];
    
    // Validar teléfono si está presente
    if (!empty($data['telefono'])) {
        if (!preg_match('/^\d{4}-\d{7}$/', $data['telefono'])) {
            $errores[] = 'El formato del teléfono debe ser XXXX-XXXXXXX';
        }
    }
    
    // Validar que los campos de texto solo contengan letras mayúsculas y espacios
    $camposTexto = [
        'primer_nombre', 'segundo_nombre', 
        'primer_apellido', 'segundo_apellido'
    ];
    
    foreach ($camposTexto as $campo) {
        if (!empty($data[$campo])) {
            if (!preg_match('/^[A-ZÁÉÍÓÚÑ\s]+$/', $data[$campo])) {
                $errores[] = "El campo " . str_replace('_', ' ', $campo) . " solo puede contener letras mayúsculas";
            }
        }
    }
    
    // Validar dirección si está presente
    if (!empty($data['direccion'])) {
        if (!preg_match('/^[A-ZÁÉÍÓÚÑ0-9\s\.,#-]*$/', $data['direccion'])) {
            $errores[] = 'La dirección contiene caracteres no permitidos';
        }
    }
    
    if (!empty($data['rif'])) {
        if (!preg_match('/^[VEJ]\d{9}$/', $data['rif'])) {
            $errores[] = 'El formato del RIF debe ser V123456789 (Letra V/E/J seguida de 9 dígitos)';
        }
    }

    return $errores;
}

// Función para crear participante
function crearParticipante($data) {
    $db = getDB();
    
    // Validaciones básicas
    $erroresValidacion = validarDatosParticipante($data);
    if (!empty($erroresValidacion)) {
        return ['success' => false, 'message' => implode(', ', $erroresValidacion)];
    }
    if (empty($data['nacionalidad']) || empty($data['cedula']) || 
        empty($data['primer_nombre']) || empty($data['primer_apellido'])) {
        return ['success' => false, 'message' => 'Todos los campos obligatorios deben ser llenados'];
    }

    // Verificar si la cédula ya existe
    $stmt = $db->prepare("SELECT id FROM participantes WHERE nacionalidad = ? AND cedula = ?");
    $stmt->execute([$data['nacionalidad'], $data['cedula']]);
    if ($stmt->fetch()) {
        return ['success' => false, 'message' => 'Ya existe un participante con esta cédula'];
    }

    try {
        // El contrato se genera automáticamente por el trigger
        $sql = "INSERT INTO participantes (nacionalidad, cedula, rif, primer_nombre, segundo_nombre, 
                primer_apellido, segundo_apellido, fecha_nacimiento, telefono, email, direccion, activo, usuario_registro) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([
            $data['nacionalidad'],
            $data['cedula'],
            $data['rif'] ?? null,
            $data['primer_nombre'],
            $data['segundo_nombre'] ?? null,
            $data['primer_apellido'],
            $data['segundo_apellido'] ?? null,
            $data['fecha_nacimiento'] ?? null,
            $data['telefono'] ?? null,
            $data['email'] ?? null,
            $data['direccion'] ?? null,
            isset($data['activo']) ? 1 : 0,
            $_SESSION['user_id']
        ]);

        // Manejar upload de foto si existe
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $participanteId = $db->lastInsertId();
            manejarUploadFoto($participanteId, $_FILES['foto']);
        }

        return ['success' => true, 'message' => 'Participante creado correctamente'];

    } catch (Exception $e) {
        error_log("Error creando participante: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error al crear el participante: ' . $e->getMessage()];
    }
}

// Función para editar participante
function editarParticipante($data) {
    $db = getDB();
    $erroresValidacion = validarDatosParticipante($data);
    if (!empty($erroresValidacion)) {
        return ['success' => false, 'message' => implode(', ', $erroresValidacion)];
    }    
    if (empty($data['id'])) {
        return ['success' => false, 'message' => 'ID de participante no especificado'];
    }

    try {
        $sql = "UPDATE participantes SET 
                nacionalidad = ?, cedula = ?, rif = ?, 
                primer_nombre = ?, segundo_nombre = ?, 
                primer_apellido = ?, segundo_apellido = ?, 
                fecha_nacimiento = ?, telefono = ?, 
                email = ?, direccion = ?, activo = ?
                WHERE id = ?";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([
            $data['nacionalidad'],
            $data['cedula'],
            $data['rif'] ?? null,
            $data['primer_nombre'],
            $data['segundo_nombre'] ?? null,
            $data['primer_apellido'],
            $data['segundo_apellido'] ?? null,
            $data['fecha_nacimiento'] ?? null,
            $data['telefono'] ?? null,
            $data['email'] ?? null,
            $data['direccion'] ?? null,
            isset($data['activo']) ? 1 : 0,
            $data['id']
        ]);

        // Manejar upload de foto si existe
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            manejarUploadFoto($data['id'], $_FILES['foto']);
        }

        return ['success' => true, 'message' => 'Participante actualizado correctamente'];

    } catch (Exception $e) {
        error_log("Error editando participante: " . $e->getMessage());
        return ['success' => false, 'message' => 'Error al actualizar el participante: ' . $e->getMessage()];
    }
}

// Función para manejar upload de fotos
function manejarUploadFoto($participanteId, $file) {
    $uploadDir = 'assets/uploads/photos/';
    
    // Crear directorio si no existe
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    // Validar tipo de archivo
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
    if (!in_array($file['type'], $allowedTypes)) {
        throw new Exception('Tipo de archivo no permitido');
    }

    // Validar tamaño (máximo 2MB)
    if ($file['size'] > 2097152) {
        throw new Exception('La imagen no debe exceder 2MB');
    }

    // Generar nombre único
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'participante_' . $participanteId . '_' . time() . '.' . $extension;
    $filepath = $uploadDir . $filename;

    // Mover archivo
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        // Actualizar en base de datos
        $db = getDB();
        $stmt = $db->prepare("UPDATE participantes SET foto = ? WHERE id = ?");
        $stmt->execute([$filepath, $participanteId]);
        return true;
    }

    return false;

}
// ==================== FUNCIONES DEL DASHBOARD ====================

/**
 * Obtiene estadísticas para el dashboard
 */
function obtenerEstadisticasDashboard() {
    $db = getDB();
    
    $estadisticas = [
        'total_participantes' => 0,
        'total_sanes_activos' => 0,
        'total_pagos_pendientes' => 0,
        'total_multas_pendientes' => 0
    ];
    
    try {
        // Total de participantes activos
        $stmt = $db->query("SELECT COUNT(*) as total FROM participantes WHERE activo = 1");
        $result = $stmt->fetch();
        $estadisticas['total_participantes'] = $result['total'] ?? 0;
        
        // Total de sanes activos
        $stmt = $db->query("SELECT COUNT(*) as total FROM san WHERE estado = 'activo'");
        $result = $stmt->fetch();
        $estadisticas['total_sanes_activos'] = $result['total'] ?? 0;
        
        // Verificar si la tabla de pagos existe antes de consultarla
        $tablaPagosExiste = $db->query("SHOW TABLES LIKE 'pagos'")->rowCount() > 0;
        
        if ($tablaPagosExiste) {
            // Total de pagos pendientes (que no han vencido)
            $stmt = $db->query("
                SELECT COUNT(*) as total 
                FROM pagos p 
                INNER JOIN rondas r ON p.ronda_id = r.id 
                WHERE p.estado = 'pendiente' AND r.fecha_limite_pago >= CURDATE()
            ");
            $result = $stmt->fetch();
            $estadisticas['total_pagos_pendientes'] = $result['total'] ?? 0;
            
            // Total de multas pendientes (pagos atrasados)
            $stmt = $db->query("
                SELECT COUNT(*) as total 
                FROM pagos p 
                INNER JOIN rondas r ON p.ronda_id = r.id 
                WHERE p.estado = 'pendiente' AND r.fecha_limite_pago < CURDATE()
            ");
            $result = $stmt->fetch();
            $estadisticas['total_multas_pendientes'] = $result['total'] ?? 0;
        }
        
    } catch (Exception $e) {
        error_log("Error obteniendo estadísticas dashboard: " . $e->getMessage());
    }
    
    return $estadisticas;
}

/**
 * Obtiene los próximos pagos pendientes
 */
function obtenerProximosPagos($limite = 5) {
    $db = getDB();
    
    // Verificar si las tablas necesarias existen
    $tablaPagosExiste = $db->query("SHOW TABLES LIKE 'pagos'")->rowCount() > 0;
    $tablaRondasExiste = $db->query("SHOW TABLES LIKE 'rondas'")->rowCount() > 0;
    
    if (!$tablaPagosExiste || !$tablaRondasExiste) {
        return [];
    }
    
    try {
        $stmt = $db->prepare("
            SELECT p.*, par.primer_nombre, par.primer_apellido, par.cedula,
                   s.nombre as san_nombre, r.numero_ronda, r.fecha_limite_pago,
                   DATEDIFF(r.fecha_limite_pago, CURDATE()) as dias_restantes
            FROM pagos p
            INNER JOIN participantes par ON p.participante_id = par.id
            INNER JOIN san s ON p.san_id = s.id
            INNER JOIN rondas r ON p.ronda_id = r.id
            WHERE p.estado = 'pendiente' AND r.fecha_limite_pago >= CURDATE()
            ORDER BY r.fecha_limite_pago ASC
            LIMIT ?
        ");
        $stmt->execute([$limite]);
        return $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Error obteniendo próximos pagos: " . $e->getMessage());
        return [];
    }
}

/**
 * Obtiene los sanes activos más recientes
 */
function obtenerSanesActivosRecientes($limite = 5) {
    $db = getDB();
    
    try {
        $stmt = $db->prepare("
            SELECT s.*, 
                   COUNT(sp.id) as participantes_inscritos,
                   u.nombre_completo as creador
            FROM san s 
            LEFT JOIN san_participantes sp ON s.id = sp.san_id AND sp.activo = 1
            LEFT JOIN usuarios u ON s.usuario_creador = u.id
            WHERE s.estado = 'activo'
            GROUP BY s.id
            ORDER BY s.fecha_creacion DESC
            LIMIT ?
        ");
        $stmt->execute([$limite]);
        return $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Error obteniendo sanes activos: " . $e->getMessage());
        return [];
    }
}

/**
 * Obtiene la cantidad de participantes inscritos en un san
 */
function obtenerCantidadParticipantesSan($sanId) {
    $db = getDB();
    
    try {
        $stmt = $db->prepare("SELECT COUNT(*) as cantidad FROM san_participantes WHERE san_id = ? AND activo = 1");
        $stmt->execute([$sanId]);
        $result = $stmt->fetch();
        return $result['cantidad'] ?? 0;
    } catch (Exception $e) {
        error_log("Error obteniendo cantidad de participantes: " . $e->getMessage());
        return 0;
    }
}