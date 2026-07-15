<?php
// Debug: Ver qué retorna el API para RUT

require_once __DIR__ . '/backend/config/configDB.php';

echo "=== PRIMERAS 3 PERSONAS EN BD ===" . PHP_EOL;
$result = $conn->query("SELECT personaid, rut, nombre, apellido_p, apellido_m FROM persona WHERE deleted_at IS NULL LIMIT 3");

if (!$result) {
    echo "Error en query: " . $conn->error . PHP_EOL;
    exit;
}

$personas = [];
while ($row = $result->fetch_assoc()) {
    $personas[] = $row;
    echo "✓ RUT: {$row['rut']}, Nombre: {$row['nombre']} {$row['apellido_p']}" . PHP_EOL;
}

if (empty($personas)) {
    echo "❌ No hay personas en la BD" . PHP_EOL;
    exit;
}

echo PHP_EOL . "=== PROBANDO BÚSQUEDA POR RUT ===" . PHP_EOL;

foreach ($personas as $p) {
    $rut = $p['rut'];
    echo "Buscando RUT: $rut" . PHP_EOL;
    
    $stmt = $conn->prepare("SELECT * FROM persona WHERE rut = ? AND deleted_at IS NULL LIMIT 1");
    $stmt->bind_param("s", $rut);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = $result->fetch_assoc();
    $stmt->close();
    
    echo "Resultado:" . PHP_EOL;
    if ($data) {
        echo json_encode(['status' => 'success', 'data' => [$data]], JSON_PRETTY_PRINT) . PHP_EOL;
    } else {
        echo "❌ No encontrado" . PHP_EOL;
    }
    echo PHP_EOL;
}

// También verificar si hay personas en la BD
echo PHP_EOL . "=== CONTEO DE PERSONAS EN BD ===" . PHP_EOL;
$result = $conn->query("SELECT COUNT(*) as total FROM persona WHERE deleted_at IS NULL");
$row = $result->fetch_assoc();
echo "Total de personas activas: " . $row['total'] . PHP_EOL;

// Mostrar primeras 3
echo PHP_EOL . "=== PRIMERAS 3 PERSONAS ===" . PHP_EOL;
$result = $conn->query("SELECT personaid, rut, nombre, apellido_p FROM persona WHERE deleted_at IS NULL LIMIT 3");
while ($row = $result->fetch_assoc()) {
    echo "ID: {$row['personaid']}, RUT: {$row['rut']}, Nombre: {$row['nombre']} {$row['apellido_p']}" . PHP_EOL;
}

// Probar con RUT sin puntos (como envía el frontend después de normalizar)
echo PHP_EOL . "=== PROBANDO BÚSQUEDA CON RUT NORMALIZADO (como frontend) ===" . PHP_EOL;
$testRuts = ['184567893', '191234567', '171234565'];

foreach ($testRuts as $rutTest) {
    echo "Buscando RUT normalizado: $rutTest" . PHP_EOL;
    
    $stmt = $conn->prepare("SELECT * FROM persona WHERE REPLACE(REPLACE(REPLACE(rut, '.', ''), '-', ''), ' ', '') = ? AND deleted_at IS NULL LIMIT 1");
    $stmt->bind_param("s", $rutTest);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = $result->fetch_assoc();
    $stmt->close();
    
    if ($data) {
        echo "✓ Encontrado: {$data['nombre']} {$data['apellido_p']} (RUT en BD: {$data['rut']})" . PHP_EOL;
    } else {
        echo "❌ No encontrado" . PHP_EOL;
    }
    echo PHP_EOL;
}
