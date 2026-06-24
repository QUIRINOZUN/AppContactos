<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Método no permitido');
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['nombre']) || !isset($data['usuario'])) {
    sendResponse(false, 'Datos incompletos');
}

$nombre = sanitize($conexion, $data['nombre']);
$usuario = sanitize($conexion, $data['usuario']);

// Búsqueda exacta o parcial
$sql = "SELECT codigo, nombre, direccion, telefono, correo, imagen, usuario
        FROM contactos 
        WHERE usuario = ? AND (nombre = ? OR nombre LIKE ?)
        ORDER BY 
          CASE WHEN nombre = ? THEN 1 ELSE 2 END,
          nombre ASC
        LIMIT 5";
$stmt = $conexion->prepare($sql);

if (!$stmt) {
    sendResponse(false, 'Error del sistema');
}

$busqueda_parcial = "%$nombre%";
$stmt->bind_param('ssss', $usuario, $nombre, $busqueda_parcial, $nombre);
$stmt->execute();
$result = $stmt->get_result();

$contactos_encontrados = [];
while ($row = $result->fetch_assoc()) {
    $contactos_encontrados[] = [
        'codigo' => (int)$row['codigo'],
        'nombre' => $row['nombre'],
        'direccion' => $row['direccion'] ?? '',
        'telefono' => $row['telefono'],
        'correo' => $row['correo'] ?? '',
        'imagen' => $row['imagen'] ?? '',
        'usuario' => $row['usuario']
    ];
}

$stmt->close();

if (!empty($contactos_encontrados)) {
    // Si hay múltiples resultados, devolver el primero como principal
    sendResponse(true, 'Contacto(s) encontrado(s)', [
        'contacto' => $contactos_encontrados[0],
        'coincidencias' => $contactos_encontrados,
        'total_coincidencias' => count($contactos_encontrados)
    ]);
} else {
    sendResponse(false, 'No se encontraron contactos con ese nombre');
}

$conexion->close();
?>