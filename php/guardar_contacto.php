<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Método no permitido');
}

$data = json_decode(file_get_contents('php://input'), true);

// Validar campos
if (!isset($data['nombre']) || empty(trim($data['nombre']))) {
    sendResponse(false, 'El nombre es requerido');
}
if (!isset($data['telefono']) || empty(trim($data['telefono']))) {
    sendResponse(false, 'El teléfono es requerido');
}
if (!isset($data['usuario']) || empty(trim($data['usuario']))) {
    sendResponse(false, 'Usuario no especificado');
}

// Sanitizar
$nombre = sanitize($conexion, $data['nombre']);
$direccion = isset($data['direccion']) ? sanitize($conexion, $data['direccion']) : '';
$telefono = sanitize($conexion, $data['telefono']);
$correo = isset($data['correo']) ? sanitize($conexion, $data['correo']) : '';
$imagen = isset($data['imagen']) ? sanitize($conexion, $data['imagen']) : '';
$usuario = sanitize($conexion, $data['usuario']);

// Verificar usuario existe
$check_sql = "SELECT usuario FROM usuarios WHERE usuario = ?";
$check_stmt = $conexion->prepare($check_sql);
$check_stmt->bind_param('s', $usuario);
$check_stmt->execute();
$check_stmt->store_result();

if ($check_stmt->num_rows === 0) {
    $check_stmt->close();
    sendResponse(false, 'Usuario no válido');
}
$check_stmt->close();

// Insertar contacto
$sql = "INSERT INTO contactos (nombre, direccion, telefono, correo, imagen, usuario) 
        VALUES (?, ?, ?, ?, ?, ?)";
$stmt = $conexion->prepare($sql);

if (!$stmt) {
    sendResponse(false, 'Error del sistema: ' . $conexion->error);
}

$stmt->bind_param('ssssss', $nombre, $direccion, $telefono, $correo, $imagen, $usuario);

if ($stmt->execute()) {
    $nuevo_id = $stmt->insert_id;
    sendResponse(true, 'Contacto guardado', [
        'codigo' => $nuevo_id,
        'nombre' => $nombre,
        'telefono' => $telefono,
        'fecha' => date('Y-m-d H:i:s')
    ]);
} else {
    sendResponse(false, 'Error al guardar: ' . $stmt->error);
}

$stmt->close();
$conexion->close();
?>
