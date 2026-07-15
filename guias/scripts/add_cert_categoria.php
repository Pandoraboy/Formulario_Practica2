<?php
require_once 'backend/config/configDB.php';

try {
    $query = "INSERT INTO categoria_doc (nombre) VALUES ('Certificado de Título')";
    
    if ($conn->query($query)) {
        echo "✓ Categoría 'Certificado de Título' agregada exitosamente\n";
    } else {
        if (strpos($conn->error, 'Duplicate') !== false) {
            echo "ℹ Categoría ya existe\n";
        } else {
            echo "✗ Error: " . $conn->error . "\n";
        }
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
