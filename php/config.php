<?php
// config.php - Configuración específica para AwardSpace
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// CONFIGURACIÓN ESPECÍFICA PARA TU CUENTA AWARDSPACE
define('DB_HOST', 'fdb1028.awardspace.net');  // Tu host específico
define('DB_USER', '4593892_contactos');       // Tu usuario de BD
define('DB_PASS', 'weDcpm%.9kJfbzHU');      // ¡CAMBIA ESTA CONTRASEÑA!
define('DB_NAME', '4593892_contactos');       // Tu nombre de BD
define('DB_PORT', 3306);                      // Puerto de MySQL

// Conexión a MySQL con puerto específico
$conexion = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);

// Verificar conexión
if ($conexion->connect_error) {
    die(json_encode([
        'success' => false,
        'message' => 'Error de conexión a la base de datos',
        'error_detail' => $conexion->connect_error,
        'host' => DB_HOST
    ], JSON_UNESCAPED_UNICODE));
}

// Configurar charset
$conexion->set_charset('utf8mb4');

// Función para respuestas JSON
function sendResponse($success, $message = '', $data = null) {
    $response = ['success' => $success];
    
    if ($message) {
        $response['message'] = $message;
    }
    
    if ($data !== null) {
        foreach ($data as $key => $value) {
            $response[$key] = $value;
        }
    }
    
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

// Función para sanitizar datos
function sanitize($conexion, $data) {
    return trim($conexion->real_escape_string($data));
}
?>