<?php
require 'backend/config/configDB.php';

$rut = '209539756';
$stmt = $conn->prepare('SELECT * FROM persona WHERE REPLACE(REPLACE(REPLACE(rut, ".", ""), "-", ""), " ", "") = ? AND deleted_at IS NULL');
$stmt->bind_param('s', $rut);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

if($data) {
    echo "✓ Encontrado: " . $data['nombre'] . " " . $data['apellido_p'] . PHP_EOL;
    echo "RUT en BD: " . $data['rut'] . PHP_EOL;
} else {
    echo "❌ RUT 209539756 no encontrado en la BD";
}
