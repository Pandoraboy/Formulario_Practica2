<?php
/**
 * TEST SCRIPT: Simular envío de formulario
 * Prueba el flujo completo: Persona → Postulación
 */

require_once '../config/configDB.php';
require_once '../models/Persona.php';
require_once '../models/Postulacion.php';

$personaModel = new Persona();
$postModel = new Postulacion();

// Datos de test (simulando lo que envía el formulario)
$testData = [
    'rut' => '17.123.456-5',  // RUT válido con dígito verificador correcto
    'nombre' => 'Juan',
    'apellidoP' => 'González',
    'apellidoM' => 'López',
    'fechaNacimiento' => '1990-01-15',
    'sexo' => 'Masculino',
    'nacionalidad' => 'Chilena',
    'email' => 'juan@example.com',
    'telefono' => '+56912345678',
    'direccion' => 'Calle Principal 123',
    'comunaid' => 1,  // ID de comuna válida
    'nivel_id' => 1,  // ID de nivel educacional válida
    'profesion_id' => 1,  // ID de profesión válida
    'anioEgreso' => 2020,
    'disponibilidad' => 'inmediata'
];

echo "=== TEST DE FLUJO COMPLETO ===\n\n";
echo "Datos a enviar:\n";
echo json_encode($testData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n\n";

try {
    // 1. Validar que RUT sea único
    echo "1️⃣ Validando RUT...\n";
    $personaExistente = $personaModel->getByRut($testData['rut']);
    if ($personaExistente) {
        echo "El RUT ya existe en BD. Usando persona existente.\n";
        $personaid = $personaExistente['personaid'];
    } else {
        // 2. Crear Persona
        echo "2️⃣ Creando persona...\n";
        $personaid = $personaModel->create($testData);
        echo "✓ Persona creada con ID: $personaid\n";
    }

    // 3. Verificar que tienen los datos necesarios para postulación
    echo "\n3️⃣ Validando datos para postulación...\n";
    
    // Verificar commune
    $result = $conn->query("SELECT * FROM comuna WHERE comunaid = {$testData['comunaid']}");
    if ($result->num_rows > 0) {
        echo "✓ Comuna válida: " . $result->fetch_assoc()['nombre'] . "\n";
    } else {
        throw new Exception("Comuna inválida");
    }

    // Verificar nivel educacional  
    $result = $conn->query("SELECT * FROM nivel_educacional WHERE nivel_eid = {$testData['nivel_id']}");
    if ($result->num_rows > 0) {
        echo "✓ Nivel educacional válido: " . $result->fetch_assoc()['nombre'] . "\n";
    } else {
        throw new Exception("Nivel educacional inválido");
    }

    // Verificar profesión
    $result = $conn->query("SELECT * FROM profesion WHERE profesionid = {$testData['profesion_id']}");
    if ($result->num_rows > 0) {
        echo "✓ Profesión válida: " . $result->fetch_assoc()['nombre'] . "\n";
    } else {
        throw new Exception("Profesión inválida");
    }

    // 4. Crear postulación si no existe
    echo "\n4️⃣ Verificando postulaciones previas...\n";
    $postulacionExistente = $postModel->getByPersona($personaid);
    
    if (!empty($postulacionExistente)) {
        echo "Persona ya tiene postulación registrada.\n";
        echo "Postulaciones: " . count($postulacionExistente) . "\n";
    } else {
        echo "5️⃣ Creando postulación...\n";
        $postulacionid = $postModel->create($personaid,  $testData);
        echo "✓ Postulación creada con ID: $postulacionid\n";
    }

    echo "\n✅ TEST COMPLETADO EXITOSAMENTE\n";

} catch (Exception $e) {
    echo "\n❌ ERROR ENCONTRADO:\n";
    echo $e->getMessage() . "\n\n";
    echo "Verificar que:\n";
    echo "- RUT tenga formato válido\n";
    echo "- Los IDs de comuna, nivel y profesión existan\n";
    echo "- No haya errores en los campos requeridos\n";
}

$conn->close();
?>
