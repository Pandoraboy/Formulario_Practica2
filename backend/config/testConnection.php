<?php

/**
 * Test de Conexión a Base de Datos
 * 
 * Verifica que la conexión MySQL funciona correctamente
 * Accede desde: http://localhost/formulario_1/backend/config/testConnection.php
 */

require_once 'env.php';
require_once 'configDB.php';

echo "=== TEST DE CONEXIÓN A BASE DE DATOS ===\n\n";

// Mostrar configuración
$db_config = getDatabaseConfig();
echo "Host: " . $db_config['host'] . "\n";
echo "Puerto: " . $db_config['port'] . "\n";
echo "Base de Datos: " . $db_config['database'] . "\n";
echo "Usuario: " . $db_config['username'] . "\n";
echo "Charset: " . $db_config['charset'] . "\n\n";

// Verificar conexión
if ($conn->connect_error) {
    echo "❌ ERROR DE CONEXIÓN: " . $conn->connect_error . "\n";
    http_response_code(500);
    exit(1);
}

echo "✅ CONEXIÓN EXITOSA\n";
echo "Servidor MySQL conectado en: " . $db_config['host'] . ":" . $db_config['port'] . "\n\n";

// Verificar que la BDD existe
$result = $conn->query("SELECT DATABASE()");
$db_name = $result->fetch_row()[0];
echo "✅ Base de Datos Seleccionada: " . $db_name . "\n\n";

// Listar tablas
echo "=== TABLAS DISPONIBLES ===\n";
$result = $conn->query("SHOW TABLES");
$tables = [];
while ($row = $result->fetch_row()) {
    $tables[] = $row[0];
    echo "  ✓ " . $row[0] . "\n";
}

if (count($tables) === 0) {
    echo "  ⚠️  No hay tablas. Importa el script.sql\n";
} else {
    echo "\n✅ Total de tablas: " . count($tables) . "\n";
}

echo "\n✅ ESTADO: Base de datos lista para usar\n";

$conn->close();
?>
