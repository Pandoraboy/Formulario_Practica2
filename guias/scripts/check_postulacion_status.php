<?php
require_once 'backend/config/configDB.php';

$result = $conn->query('SELECT COUNT(*) as total, COUNT(CASE WHEN deleted_at IS NULL THEN 1 END) as activos, COUNT(CASE WHEN deleted_at IS NOT NULL THEN 1 END) as eliminados FROM postulacion;');
$data = $result->fetch_assoc();

echo "=== ESTADO DE POSTULACIONES ===" . PHP_EOL;
echo "Total: " . $data['total'] . PHP_EOL;
echo "Activos (deleted_at IS NULL): " . $data['activos'] . PHP_EOL;
echo "Eliminados (deleted_at IS NOT NULL): " . $data['eliminados'] . PHP_EOL;

// Ver algunos ejemplos
echo PHP_EOL . "=== PRIMEROS 5 REGISTROS ===" . PHP_EOL;
$result = $conn->query('SELECT postulacionid, deleted_at FROM postulacion LIMIT 5;');
while ($row = $result->fetch_assoc()) {
    echo "ID: " . $row['postulacionid'] . " | deleted_at: " . ($row['deleted_at'] ?? 'NULL') . PHP_EOL;
}
