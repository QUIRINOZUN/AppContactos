<?php
require_once 'config.php';

// Solo aceptar POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Método no permitido');
}

// Leer datos JSON
$input = file_get_contents('php://input');
if (empty($input)) {
    sendResponse(false, 'No se recibieron datos');
}

$data = json_decode($input, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    sendResponse(false, 'JSON inválido: ' . json_last_error_msg());
}

// Validar campos requeridos
if (!isset($data['usuario']) || !isset($data['password'])) {
    sendResponse(false, 'Usuario y contraseña son requeridos');
}

$usuario = sanitize($conexion, $data['usuario']);
$password = $data['password'];

// Validaciones
if (strlen($usuario) < 3 || strlen($usuario) > 50) {
    sendResponse(false, 'El usuario debe tener entre 3 y 50 caracteres');
}

if (strlen($password) < 6) {
    sendResponse(false, 'La contraseña debe tener al menos 6 caracteres');
}

// Verificar si usuario existe
$sql_check = "SELECT usuario FROM usuarios WHERE usuario = ?";
$stmt_check = $conexion->prepare($sql_check);
if (!$stmt_check) {
    sendResponse(false, 'Error en verificación: ' . $conexion->error);
}

$stmt_check->bind_param('s', $usuario);
$stmt_check->execute();
$stmt_check->store_result();

if ($stmt_check->num_rows > 0) {
    $stmt_check->close();
    sendResponse(false, 'El usuario ya está registrado');
}
$stmt_check->close();

// Hash de contraseña
$password_hash = password_hash($password, PASSWORD_BCRYPT);

// Insertar usuario
$sql = "INSERT INTO usuarios (usuario, password) VALUES (?, ?)";
$stmt = $conexion->prepare($sql);

if (!$stmt) {
    sendResponse(false, 'Error al preparar consulta: ' . $conexion->error);
}

$stmt->bind_param('ss', $usuario, $password_hash);

if ($stmt->execute()) {
    sendResponse(true, 'Usuario registrado exitosamente', [
        'usuario' => $usuario,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
} else {
    sendResponse(false, 'Error al registrar: ' . $stmt->error);
}

$stmt->close();
$conexion->close();
?>