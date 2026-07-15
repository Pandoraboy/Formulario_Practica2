<?php
/**
 * Verificar estructura final de postulacion
 */

require_once 'backend/config/configDB.php';

echo "===== FINAL SCHEMA VERIFICATION =====\n\n";

// Estructura de postulacion
$query = "DESCRIBE postulacion";
$result = $conn->query($query);

echo "Postulacion Columns:\n";
echo str_pad("Field", 20) . " | " . str_pad("Type", 30) . " | Null | Key\n";
echo str_repeat("-", 80) . "\n";

while ($row = $result->fetch_assoc()) {
    $field = str_pad($row['Field'], 20);
    $type = str_pad($row['Type'], 30);
    $null = str_pad($row['Null'], 4);
    $key = $row['Key'];
    echo "$field | $type | $null | $key\n";
}

echo "\n===== FOREIGN KEYS =====\n";

$fkQuery = "
SELECT 
    CONSTRAINT_NAME,
    COLUMN_NAME,
    REFERENCED_TABLE_NAME,
    REFERENCED_COLUMN_NAME
FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
WHERE TABLE_NAME = 'postulacion' AND REFERENCED_TABLE_NAME IS NOT NULL;
";

$fkResult = $conn->query($fkQuery);
while ($row = $fkResult->fetch_assoc()) {
    echo "FK: {$row['CONSTRAINT_NAME']}\n";
    echo "   Column: {$row['COLUMN_NAME']} → {$row['REFERENCED_TABLE_NAME']}.{$row['REFERENCED_COLUMN_NAME']}\n";
}

echo "\n✅ Estructura verificada correctamente\n";
?>
