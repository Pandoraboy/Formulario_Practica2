<?php
require_once 'backend/config/configDB.php';

echo "Agregando niveles educacionales...\n";
$niveles = ['Media', 'Técnica', 'Universitaria', 'Postgrado', 'Otro'];

foreach ($niveles as $nivel) {
    $result = $conn->query("SELECT * FROM nivel_educacional WHERE nombre = '$nivel'");
    if ($result->num_rows == 0) {
        $conn->query("INSERT INTO nivel_educacional (nombre) VALUES ('$nivel')");
        echo "✓ Agregado: $nivel\n";
    }
}

echo "\nAgregando profesiones...\n";
$profesiones = [
    'Ingeniero de Software',
    'Desarrollador Web',
    'Abogado',
    'Contador',
    'Administrador',
    'Técnico',
    'Educador',
    'Consultor',
    'Gerente',
    'Otro'
];

foreach ($profesiones as $prof) {
    $result = $conn->query("SELECT * FROM profesion WHERE nombre = '$prof'");
    if ($result->num_rows == 0) {
        $conn->query("INSERT INTO profesion (nombre) VALUES ('$prof')");
        echo "✓ Agregado: $prof\n";
    } else {
        echo "→ Ya existe: $prof\n";
    }
}

echo "\n✅ Datos completados\n";

// Mostrar datos finales
echo "\nNiveles finales:\n";
$result = $conn->query("SELECT COUNT(*) as count FROM nivel_educacional");
$row = $result->fetch_assoc();
echo "Total: " . $row['count'] . "\n";

echo "\nProfesiones finales:\n";
$result = $conn->query("SELECT COUNT(*) as count FROM profesion");
$row = $result->fetch_assoc();
echo "Total: " . $row['count'] . "\n";

$conn->close();
?>
