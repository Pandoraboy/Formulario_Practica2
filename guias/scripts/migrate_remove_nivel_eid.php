<?php
/**
 * Migration: Remover nivel_eid de postulacion
 * Safe case - no inconsistencias detectadas
 */

require_once 'backend/config/configDB.php';

try {
    $conn->query("SET FOREIGN_KEY_CHECKS = 0");
    echo "✓ Restricciones de clave foránea deshabilitadas\n";
    
    // Step 1: Identificar el nombre exacto de la FK
    $fkQuery = "
    SELECT CONSTRAINT_NAME
    FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
    WHERE TABLE_NAME = 'postulacion' 
      AND COLUMN_NAME = 'nivel_eid'
      AND REFERENCED_TABLE_NAME IS NOT NULL;
    ";
    
    $result = $conn->query($fkQuery);
    $fkRow = $result->fetch_assoc();
    $fkName = $fkRow['CONSTRAINT_NAME'] ?? 'postulacion_ibfk_3';
    
    echo "FK Name detected: $fkName\n";
    
    // Step 2: Drop foreign key
    echo "\nDropping foreign key: $fkName...\n";
    $dropFkQuery = "ALTER TABLE postulacion DROP FOREIGN KEY $fkName";
    if (!$conn->query($dropFkQuery)) {
        throw new Exception("Error dropping FK: " . $conn->error);
    }
    echo "✓ Foreign key dropped\n";
    
    // Step 3: Drop column
    echo "Dropping column nivel_eid...\n";
    $dropColQuery = "ALTER TABLE postulacion DROP COLUMN nivel_eid";
    if (!$conn->query($dropColQuery)) {
        throw new Exception("Error dropping column: " . $conn->error);
    }
    echo "✓ Column dropped\n";
    
    // Step 4: Verify
    $verifyQuery = "DESCRIBE postulacion";
    $verifyResult = $conn->query($verifyQuery);
    
    $hasNivelEid = false;
    while ($row = $verifyResult->fetch_assoc()) {
        if ($row['Field'] === 'nivel_eid') {
            $hasNivelEid = true;
            break;
        }
    }
    
    if ($hasNivelEid) {
        throw new Exception("Verification failed: nivel_eid still exists");
    }
    
    echo "\n✓ Verification passed: nivel_eid no longer exists in postulacion\n";
    
    // Re-enable constraints
    $conn->query("SET FOREIGN_KEY_CHECKS = 1");
    echo "✓ Restricciones de clave foránea rehabilitadas\n";
    
    echo "\n✅ Migration completed successfully!\n";
    
} catch (Exception $e) {
    $conn->query("SET FOREIGN_KEY_CHECKS = 1");
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
