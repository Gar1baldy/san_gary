<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

// Verificar autenticación
if (!Auth::isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

// Obtener parámetros
$nacionalidad = $_GET['nacionalidad'] ?? '';
$cedula = $_GET['cedula'] ?? '';

// Validar parámetros
if (empty($nacionalidad) || empty($cedula)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Parámetros incompletos']);
    exit;
}

// Validar que la cédula solo contenga números
if (!preg_match('/^\d+$/', $cedula)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'La cédula debe contener solo números']);
    exit;
}

// Función para consultar la API real de cédulas
function consultarApiCedulaReal($nacionalidad, $cedula) {
    // Usar las constantes de configuración
    $url = API_CEDULA_URL . 
           "?app_id=" . urlencode(API_CEDULA_APP_ID) .
           "&token=" . urlencode(API_CEDULA_TOKEN) .
           "&nacionalidad=" . urlencode($nacionalidad) .
           "&cedula=" . urlencode($cedula);
    
    // Inicializar cURL
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_USERAGENT => 'SistemaSan/1.0',
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'Content-Type: application/json'
        ]
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    // Log para debugging
    error_log("API Cédula - URL: $url");
    error_log("API Cédula - HTTP Code: $httpCode");
    error_log("API Cédula - Response: " . substr($response, 0, 200));
    
    if ($error) {
        throw new Exception("Error cURL: " . $error);
    }
    
    if ($httpCode !== 200) {
        throw new Exception("HTTP Error: $httpCode");
    }
    
    $data = json_decode($response, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception("Respuesta JSON inválida: " . json_last_error_msg());
    }
    
    return $data;
}



// Función para mapear la respuesta de la API al formato que esperamos
function mapearRespuestaApi($dataApi) {
    // Este mapeo depende de la estructura real que devuelva la API
    // Ajusta según la respuesta real de api.cedula.com.ve
    
    if (isset($dataApi['error']) && $dataApi['error'] === false && isset($dataApi['data'])) {
        $data = $dataApi['data'];
        return [
            'success' => true,
            'data' => [
                'nacionalidad' => $data['nacionalidad'] ?? '',
                'cedula' => $data['cedula'] ?? '',
                'primer_nombre' => $data['primer_nombre'] ?? $data['nombres'] ?? '',
                'segundo_nombre' => $data['segundo_nombre'] ?? '',
                'primer_apellido' => $data['primer_apellido'] ?? $data['apellidos'] ?? '',
                'segundo_apellido' => $data['segundo_apellido'] ?? '',
                'fecha_nacimiento' => $data['fecha_nac'] ?? $data['fecha_nacimiento'] ?? '',
                'rif' => $data['rif'] ?? ''
            ]
        ];
    }
    
    // Si la API tiene otro formato de error
    if (isset($dataApi['error']) && $dataApi['error'] === true) {
        return [
            'success' => false,
            'message' => $dataApi['error_str'] ?? $dataApi['mensaje'] ?? 'Error en la consulta'
        ];
    }
    
    return [
        'success' => false,
        'message' => 'Formato de respuesta desconocido de la API'
    ];
}

// Ejecutar consulta
try {
    $resultadoApi = consultarApiCedulaReal($nacionalidad, $cedula);
    $resultado = mapearRespuestaApi($resultadoApi);
    
    if ($resultado['success']) {
        echo json_encode($resultado);
    } else {
        http_response_code(404);
        echo json_encode($resultado);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error al consultar la API de cédulas: ' . $e->getMessage(),
        'debug' => 'Ver logs del servidor para más detalles'
    ]);
}