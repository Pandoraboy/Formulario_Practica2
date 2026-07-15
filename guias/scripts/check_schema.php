<?php
require 'backend/config/configDB.php';

echo "=== COLUMNAS DE TABLA postulacion ===" . PHP_EOL;
$result = $conn->query("DESCRIBE postulacion");
while($row = $result->fetch_assoc()) {
    echo $row['Field'] . " (" . $row['Type'] . ") - " . ($row['Null'] === 'YES' ? 'nullable' : 'not null') . PHP_EOL;
}

echo PHP_EOL . "=== TODAS LAS TABLAS ===" . PHP_EOL;
$result = $conn->query("SHOW TABLES");
while($row = $result->fetch_assoc()) {
    echo $row[key($row)] . PHP_EOL;
}
