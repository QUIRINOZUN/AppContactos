<?php
// crear_tablas.php - EJECUTAR UNA SOLA VEZ desde el navegador
require_once 'config.php';

echo "<h2>Creando tablas en AwardSpace...</h2>";
echo "<pre>";

// Tabla de usuarios
$sql_usuarios = "
CREATE TABLE IF NOT EXISTS usuarios (
    usuario VARCHAR(50) PRIMARY KEY,
    password VARCHAR(255) NOT NULL,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_fecha_registro (fecha_registro)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";

// Tabla de contactos
$sql_contactos = "
CREATE TABLE IF NOT EXISTS contactos (
    codigo INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    direccion VARCHAR(200),
    telefono VARCHAR(20) NOT NULL,
    correo VARCHAR(100),
    imagen TEXT,
    usuario VARCHAR(50) NOT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario) REFERENCES usuarios(usuario) ON DELETE CASCADE,
    INDEX idx_usuario (usuario),
    INDEX idx_nombre (nombre),
    INDEX idx_telefono (telefono(10))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
";

try {
    // Crear tabla usuarios
    if ($conexion->query($sql_usuarios) === TRUE) {
        echo "✅ Tabla 'usuarios' creada exitosamente\n";
    } else {
        echo "❌ Error al crear tabla usuarios: " . $conexion->error . "\n";
    }
    
    // Crear tabla contactos
    if ($conexion->query($sql_contactos) === TRUE) {
        echo "✅ Tabla 'contactos' creada exitosamente\n";
    } else {
        echo "❌ Error al crear tabla contactos: " . $conexion->error . "\n";
    }
    
    // Verificar tablas creadas
    $result = $conexion->query("SHOW TABLES");
    echo "\n📊 Tablas existentes en la base de datos:\n";
    while ($row = $result->fetch_array()) {
        echo "   - " . $row[0] . "\n";
    }
    
    echo "\n✨ ¡Proceso completado! Las tablas están listas.\n";
    echo "\n⚠️  IMPORTANTE: Elimina o renombra este archivo después de usarlo.\n";
    echo "   Puedes renombrarlo a: crear_tablas.php.bak\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}

$conexion->close();
echo "</pre>";
?>