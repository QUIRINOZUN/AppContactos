<?php
require_once 'config.php';

// Solo POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Método no permitido');
}

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || !isset($data['usuario']) || !isset($data['password'])) {
    sendResponse(false, 'Credenciales requeridas');
}

$usuario = sanitize($conexion, $data['usuario']);
$password = $data['password'];

// Buscar usuario con prepared statement
$sql = "SELECT usuario, password FROM usuarios WHERE usuario = ?";
$stmt = $conexion->prepare($sql);

if (!$stmt) {
    sendResponse(false, 'Error del sistema');
}

$stmt->bind_param('s', $usuario);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows === 0) {
    $stmt->close();
    sendResponse(false, 'Usuario no encontrado');
}

$stmt->bind_result($db_usuario, $db_password);
$stmt->fetch();
$stmt->close();

// Verificar contraseña
if (password_verify($password, $db_password)) {
    sendResponse(true, 'Inicio de sesión exitoso', [
        'usuario' => $db_usuario,
        'session_id' => md5($db_usuario . time())
    ]);
} else {
    sendResponse(false, 'Contraseña incorrecta');
}

$conexion->close();
?>