<?php
// test_mysql.php
echo "<h2>Prueba de conexión MySQL</h2>";

$host = 'fdb1028.awardspace.net';
$user = '4593892_contactos';
$pass = 'weDcpm%.9kJfbzHU';  // ¡Pon tu contraseña real!
$db = '4593892_contactos';
$port = 3306;

echo "Host: $host<br>";
echo "Usuario: $user<br>";
echo "Base de datos: $db<br>";

$conn = @new mysqli($host, $user, $pass, $db, $port);

if ($conn->connect_error) {
    echo "<p style='color:red;'>❌ ERROR: " . $conn->connect_error . "</p>";
    echo "<p>Código error: " . $conn->connect_errno . "</p>";
    
    // Prueba alternativas
    echo "<h3>Probando alternativas:</h3>";
    
    // Alternativa 1: Sin base de datos
    $conn2 = @new mysqli($host, $user, $pass, '', $port);
    if ($conn2->connect_error) {
        echo "❌ Sin BD: " . $conn2->connect_error . "<br>";
    } else {
        echo "✅ Conexión OK (sin seleccionar BD)<br>";
        $conn2->close();
    }
} else {
    echo "<p style='color:green;'>✅ CONEXIÓN EXITOSA!</p>";
    
    // Verificar tablas
    $result = $conn->query("SHOW TABLES");
    if ($result->num_rows > 0) {
        echo "<h3>Tablas existentes:</h3>";
        while ($row = $result->fetch_array()) {
            echo "- " . $row[0] . "<br>";
        }
    } else {
        echo "<p>No hay tablas en la base de datos.</p>";
    }
    
    $conn->close();
}
?>