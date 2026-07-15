<?php
require_once 'backend/config/configDB.php';

try {
    $query = "ALTER TABLE postulacion 
              ADD COLUMN horario ENUM('diurno', 'c_turno', 'nocturno') NOT NULL DEFAULT 'diurno' 
              AFTER disponibilidad";
    
    if ($conn->query($query)) {
        echo "✓ Campo horario agregado exitosamente a tabla postulacion\n";
    } else {
        echo "✗ Error: " . $conn->error . "\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
