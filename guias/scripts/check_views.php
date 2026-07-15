<?php
require 'backend/config/configDB.php';

echo "=== TABLAS Y VISTAS CON 'postulacion' ===" . PHP_EOL;
$result = $conn->query("SELECT TABLE_NAME, TABLE_TYPE FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE '%postulacion%'");

while($row = $result->fetch_assoc()) {
    echo $row['TABLE_NAME'] . " (" . $row['TABLE_TYPE'] . ")" . PHP_EOL;
}

echo PHP_EOL . "=== INTENTAR CONSULTAR v_postulaciones_activas ===" . PHP_EOL;
$test = $conn->query("SELECT * FROM v_postulaciones_activas LIMIT 1");
if ($test) {
    echo "Vista funciona correctamente" . PHP_EOL;
} else {
    echo "Error: " . $conn->error . PHP_EOL;
}
