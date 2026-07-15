<?php
require_once 'backend/config/configDB.php';

try {
    // Primero verificar que la columna nivel_eid existe
    $query1 = "SHOW COLUMNS FROM postulacion WHERE Field = 'nivel_eid'";
    $result1 = $conn->query($query1);
    
    if ($result1->num_rows > 0) {
        echo "✓ Campo nivel_eid existe en postulacion\n";
    } else {
        echo "✗ Campo nivel_eid NO existe en postulacion\n";
    }
    
    // Verificar que el campo horario existe
    $query2 = "SHOW COLUMNS FROM postulacion WHERE Field = 'horario'";
    $result2 = $conn->query($query2);
    
    if ($result2->num_rows > 0) {
        echo "✓ Campo horario existe en postulacion\n";
    } else {
        echo "✗ Campo horario NO existe en postulacion\n";
    }
    
    // Listar todos los campos de postulacion
    echo "\nCampos en tabla postulacion:\n";
    $queryAll = "SHOW COLUMNS FROM postulacion";
    $resultAll = $conn->query($queryAll);
    
    while ($row = $resultAll->fetch_assoc()) {
        echo "  - " . $row['Field'] . " (" . $row['Type'] . ")\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
