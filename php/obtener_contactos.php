<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Método no permitido');
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['usuario'])) {
    sendResponse(false, 'Usuario requerido');
}

$usuario = sanitize($conexion, $data['usuario']);

// Obtener contactos ordenados por nombre
$sql = "SELECT codigo, nombre, direccion, telefono, correo, imagen, usuario,
               DATE_FORMAT(fecha_creacion, '%d/%m/%Y %H:%i') as fecha_formateada
        FROM contactos 
        WHERE usuario = ?
        ORDER BY nombre ASC";
$stmt = $conexion->prepare($sql);

if (!$stmt) {
    sendResponse(false, 'Error del sistema');
}

$stmt->bind_param('s', $usuario);
$stmt->execute();
$result = $stmt->get_result();

$contactos = [];
$total = 0;

while ($row = $result->fetch_assoc()) {
    $contactos[] = [
        'codigo' => (int)$row['codigo'],
        'nombre' => $row['nombre'],
        'direccion' => $row['direccion'] ?? '',
        'telefono' => $row['telefono'],
        'correo' => $row['correo'] ?? '',
        'imagen' => $row['imagen'] ?? '',
        'usuario' => $row['usuario'],
        'fecha' => $row['fecha_formateada']
    ];
    $total++;
}

$stmt->close();

if ($total > 0) {
    sendResponse(true, "Se encontraron $total contactos", [
        'contactos' => $contactos,
        'total' => $total
    ]);
} else {
    sendResponse(true, 'No hay contactos registrados', [
        'contactos' => [],
        'total' => 0
    ]);
}

$conexion->close();
?>