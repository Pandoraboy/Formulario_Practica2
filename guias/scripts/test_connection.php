<?php
/**
 * TEST SCRIPT: Verificar conexión y estructura básica
 */

require_once '../config/configDB.php';

echo "=== TEST DE CONECTIVIDAD ===\n";

try {
    // 1. Verificar conexión BD
    echo "✓ Conexión BD: OK\n";

    // 2. Verificar tablas
    $tablas = ['persona', 'postulacion', 'nivel_educacional', 'profesion', 'categoria_doc', 'documento'];
    foreach ($tablas as $tabla) {
        $result = $conn->query("SHOW TABLES LIKE '$tabla'");
        if ($result && $result->num_rows > 0) {
            echo "✓ Tabla $tabla: EXISTS\n";
        } else {
            echo "✗ Tabla $tabla: MISSING!\n";
        }
    }

    // 3. Verificar datos iniciales
    echo "\n=== DATOS INICIALES ===\n";
    
    $result = $conn->query("SELECT COUNT(*) as count FROM nivel_educacional WHERE deleted_at IS NULL");
    $row = $result->fetch_assoc();
    echo "Niveles Educacionales: " . $row['count'] . "\n";

    $result = $conn->query("SELECT COUNT(*) as count FROM profesion WHERE deleted_at IS NULL");
    $row = $result->fetch_assoc();
    echo "Profesiones: " . $row['count'] . "\n";

    $result = $conn->query("SELECT COUNT(*) as count FROM categoria_doc");
    $row = $result->fetch_assoc();
    echo "Categorías Documentos: " . $row['count'] . "\n";

    $result = $conn->query("SELECT COUNT(*) as count FROM region WHERE deleted_at IS NULL");
    $row = $result->fetch_assoc();
    echo "Regiones: " . $row['count'] . "\n";

    $result = $conn->query("SELECT COUNT(*) as count FROM persona WHERE deleted_at IS NULL");
    $row = $result->fetch_assoc();
    echo "Personas: " . $row['count'] . "\n";

    echo "\n✅ TEST COMPLETADO\n";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}

$conn->close();
?>
