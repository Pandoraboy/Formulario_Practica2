<?php
require_once 'backend/config/configDB.php';

try {
    // Verificar que no exista ya
    $checkQuery = "SHOW COLUMNS FROM postulacion WHERE Field = 'nivel_eid'";
    $result = $conn->query($checkQuery);
    
    if ($result->num_rows > 0) {
        echo "ℹ Campo nivel_eid ya existe\n";
    } else {
        // Agregar la columna
        $query = "ALTER TABLE postulacion 
                  ADD COLUMN nivel_eid INT NOT NULL AFTER profesionid,
                  ADD CONSTRAINT fk_postulacion_nivel FOREIGN KEY (nivel_eid) REFERENCES nivel_educacional(nivel_eid)";
        
        if ($conn->query($query)) {
            echo "✓ Campo nivel_eid agregado exitosamente a tabla postulacion\n";
        } else {
            echo "✗ Error: " . $conn->error . "\n";
        }
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
