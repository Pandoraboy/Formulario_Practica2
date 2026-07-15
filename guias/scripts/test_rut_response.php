<?php
// Test con persona real de la BD
$rut = '1234567891';

require_once __DIR__ . '/backend/config/configDB.php';
require_once __DIR__ . '/backend/models/Persona.php';

$model = new Persona();
$persona = $model->getByRut($rut);

echo "=== Respuesta de getByRut() ===" . PHP_EOL;
echo json_encode($persona, JSON_PRETTY_PRINT) . PHP_EOL;
echo PHP_EOL;

// Simular respuesta completa
$response = [
  'status' => 'success',
  'data' => $persona ?? [],
  'count' => count($persona ?? [])
];

echo "=== Respuesta completa del API ===" . PHP_EOL;
echo json_encode($response, JSON_PRETTY_PRINT) . PHP_EOL;
