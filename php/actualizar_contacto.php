<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Método no permitido');
}

$data = json_decode(file_get_contents('php://input'), true);

// Validar campos obligatorios
$campos_requeridos = ['codigo', 'nombre', 'telefono', 'usuario'];
foreach ($campos_requeridos as $campo) {
    if (!isset($data[$campo]) || empty(trim($data[$campo]))) {
        sendResponse(false, "El campo '$campo' es requerido");
    }
}

$codigo = (int)$data['codigo'];
$nombre = sanitize($conexion, $data['nombre']);
$direccion = isset($data['direccion']) ? sanitize($conexion, $data['direccion']) : '';
$telefono = sanitize($conexion, $data['telefono']);
$correo = isset($data['correo']) ? sanitize($conexion, $data['correo']) : '';
$imagen = isset($data['imagen']) ? sanitize($conexion, $data['imagen']) : '';
$usuario = sanitize($conexion, $data['usuario']);

// Verificar propiedad del contacto
$sql_check = "SELECT codigo FROM contactos WHERE codigo = ? AND usuario = ?";
$stmt_check = $conexion->prepare($sql_check);
$stmt_check->bind_param('is', $codigo, $usuario);
$stmt_check->execute();
$stmt_check->store_result();

if ($stmt_check->num_rows === 0) {
    $stmt_check->close();
    sendResponse(false, 'Contacto no encontrado o no autorizado');
}
$stmt_check->close();

// Actualizar
$sql = "UPDATE contactos 
        SET nombre = ?, direccion = ?, telefono = ?, correo = ?, imagen = ?
        WHERE codigo = ? AND usuario = ?";
$stmt = $conexion->prepare($sql);

if (!$stmt) {
    sendResponse(false, 'Error del sistema');
}

$stmt->bind_param('sssssis', $nombre, $direccion, $telefono, $correo, $imagen, $codigo, $usuario);

if ($stmt->execute()) {
    $filas_afectadas = $stmt->affected_rows;
    if ($filas_afectadas > 0) {
        sendResponse(true, 'Contacto actualizado correctamente', [
            'codigo' => $codigo,
            'actualizado' => true
        ]);
    } else {
        sendResponse(false, 'No se realizaron cambios (los datos son idénticos)');
    }
} else {
    sendResponse(false, 'Error al actualizar: ' . $stmt->error);
}

$stmt->close();
$conexion->close();
?>