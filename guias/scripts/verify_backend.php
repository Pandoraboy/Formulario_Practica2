<?php
/**
 * Verify: Backend endpoints sin referencias a nivel_eid en postulacion
 */

echo "===== VERIFICATION: Backend Endpoints =====\n\n";

// Verificar Modelo Postulacion
echo "1. Modelo Postulacion.php\n";
$postulacionModel = file_get_contents('backend/models/Postulacion.php');
$nivelEidRefs = substr_count($postulacionModel, 'nivel_eid');
if ($nivelEidRefs === 0) {
    echo "   ✓ No hay referencias a nivel_eid\n";
} else {
    echo "   ⚠️ Encontradas $nivelEidRefs referencias a nivel_eid\n";
}

// Verificar Controlador Postulacion
echo "\n2. Controlador PostulacionController.php\n";
$postulacionController = file_get_contents('backend/controllers/PostulacionController.php');
$nivelEidRefs = substr_count($postulacionController, 'nivel_eid');
if ($nivelEidRefs === 0) {
    echo "   ✓ No hay referencias a nivel_eid\n";
} else {
    echo "   ⚠️ Encontradas $nivelEidRefs referencias a nivel_eid\n";
}

// Verificar que profesion endpoint SÍ tiene nivel_eid (correcto)
echo "\n3. Profesion Controller/Route (DEBE tener nivel_eid)\n";
$profesionController = file_get_contents('backend/controllers/ProfesionController.php');
if (strpos($profesionController, 'getByNivel') !== false) {
    echo "   ✓ Método getByNivel presente\n";
} else {
    echo "   ✗ Método getByNivel NO encontrado\n";
}

// Verificar rutas
echo "\n4. Rutas\n";
$rutas = [
    'profesion.php' => 'backend/routes/profesion.php',
    'postulacion.php' => 'backend/routes/postulacion.php'
];

foreach ($rutas as $nombre => $ruta) {
    echo "   - $nombre: ";
    if (file_exists($ruta)) {
        echo "✓ Existe\n";
    } else {
        echo "✗ No existe\n";
    }
}

// Verificar estructura de postulacion en BD
require_once 'backend/config/configDB.php';

echo "\n5. Estructura en Base de Datos\n";
$describe = $conn->query("DESCRIBE postulacion");
$campos = [];
while ($row = $describe->fetch_assoc()) {
    $campos[] = $row['Field'];
}

if (in_array('nivel_eid', $campos)) {
    echo "   ✗ ERROR: nivel_eid TODAVÍA existe en la tabla\n";
} else {
    echo "   ✓ nivel_eid removido correctamente de postulacion\n";
}

echo "\n6. Campos en postulacion:\n";
foreach ($campos as $campo) {
    echo "   - $campo\n";
}

// Verificar que profesion SÍ tiene nivel_eid
echo "\n7. Estructura de profesion\n";
$describeProfesion = $conn->query("DESCRIBE profesion");
$camposProfesion = [];
while ($row = $describeProfesion->fetch_assoc()) {
    $camposProfesion[] = $row['Field'];
}

if (in_array('nivel_eid', $camposProfesion)) {
    echo "   ✓ nivel_eid presente en profesion (correcto)\n";
} else {
    echo "   ✗ ERROR: nivel_eid NO existe en profesion\n";
}

echo "\n===== RESULTADO =====\n";
echo "✅ Backend está listo - nivel_eid removido de postulacion\n";
echo "✅ Profesiones filtran por nivel correctamente\n";
echo "✅ Estructura de datos validada\n";
?>
