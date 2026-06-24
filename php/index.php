<?php
// index.php - Página de verificación del servidor
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Servidor de Gestión de Contactos</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 0 auto; padding: 20px; }
        .success { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
        .info { background: #f0f0f0; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .endpoint { background: #e8f4fc; padding: 5px; margin: 5px 0; border-left: 4px solid #2196F3; }
    </style>
</head>
<body>
    <h1>✅ Servidor de Gestión de Contactos</h1>
    <p>Servidor funcionando correctamente en AwardSpace</p>
    
    <div class="info">
        <h3>📊 Información del servidor:</h3>
        <p><strong>Base de datos:</strong> <?php echo getenv('MYSQL_DATABASE') ?: '4593892_contactos'; ?></p>
        <p><strong>PHP Version:</strong> <?php echo phpversion(); ?></p>
        <p><strong>Server Time:</strong> <?php echo date('Y-m-d H:i:s'); ?></p>
    </div>
    
    <div class="info">
        <h3>🔧 Endpoints disponibles:</h3>
        <div class="endpoint"><strong>POST</strong> /registrar_usuario.php</div>
        <div class="endpoint"><strong>POST</strong> /login.php</div>
        <div class="endpoint"><strong>POST</strong> /guardar_contacto.php</div>
        <div class="endpoint"><strong>POST</strong> /obtener_contactos.php</div>
        <div class="endpoint"><strong>POST</strong> /buscar_contacto.php</div>
        <div class="endpoint"><strong>POST</strong> /actualizar_contacto.php</div>
        <div class="endpoint"><strong>POST</strong> /eliminar_contacto.php</div>
    </div>
    
    <div class="info">
        <h3>📱 Configuración para Android:</h3>
        <pre>
// En Config.kt de tu app Android
object Config {
    const val URL = "https://TU_USUARIO.awardspace.com/gestioncontactos/"
    const val IMGBB_API_KEY = "c62b2cf5484724a2f9967b0f14b1f3b1"
    const val IMGBB_UPLOAD_URL = "https://api.imgbb.com/1/upload"
}
        </pre>
    </div>
    
    <?php
    // Probar conexión a base de datos
    echo "<h3>🔌 Prueba de conexión a MySQL:</h3>";
    try {
        require_once 'config.php';
        echo "<p class='success'>✅ Conexión a MySQL exitosa</p>";
        echo "<p>Host: fdb1028.awardspace.net</p>";
        echo "<p>Base de datos: 4593892_contactos</p>";
        
        // Verificar tablas
        $result = $conexion->query("SHOW TABLES");
        $tables = [];
        while ($row = $result->fetch_array()) {
            $tables[] = $row[0];
        }
        
        if (empty($tables)) {
            echo "<p class='error'>⚠️ No hay tablas creadas. Ejecuta crear_tablas.php</p>";
        } else {
            echo "<p>✅ Tablas encontradas: " . implode(', ', $tables) . "</p>";
        }
        
        $conexion->close();
    } catch (Exception $e) {
        echo "<p class='error'>❌ Error de conexión: " . $e->getMessage() . "</p>";
    }
    ?>
    
    <hr>
    <p><strong>Nota:</strong> Este archivo es solo para verificación. Puedes eliminarlo en producción.</p>
</body>
</html>