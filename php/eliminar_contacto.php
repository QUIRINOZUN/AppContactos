<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Método no permitido');
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['codigo']) || !isset($data['usuario'])) {
    sendResponse(false, 'Datos incompletos');
}

$codigo = (int)$data['codigo'];
$usuario = sanitize($conexion, $data['usuario']);

// Verificar que existe y pertenece al usuario
$sql_check = "SELECT nombre FROM contactos WHERE codigo = ? AND usuario = ?";
$stmt_check = $conexion->prepare($sql_check);
$stmt_check->bind_param('is', $codigo, $usuario);
$stmt_check->execute();
$stmt_check->store_result();
$stmt_check->bind_result($nombre_contacto);
$stmt_check->fetch();

if ($stmt_check->num_rows === 0) {
    $stmt_check->close();
    sendResponse(false, 'Contacto no encontrado');
}
$stmt_check->close();

// Eliminar
$sql = "DELETE FROM contactos WHERE codigo = ? AND usuario = ?";
$stmt = $conexion->prepare($sql);

if (!$stmt) {
    sendResponse(false, 'Error del sistema');
}

$stmt->bind_param('is', $codigo, $usuario);

if ($stmt->execute()) {
    $filas_eliminadas = $stmt->affected_rows;
    if ($filas_eliminadas > 0) {
        sendResponse(true, "Contacto '$nombre_contacto' eliminado correctamente", [
            'eliminado' => true,
            'codigo' => $codigo
        ]);
    } else {
        sendResponse(false, 'No se pudo eliminar el contacto');
    }
} else {
    sendResponse(false, 'Error al eliminar: ' . $stmt->error);
}

$stmt->close();
$conexion->close();
?>
