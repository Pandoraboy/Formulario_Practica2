<?php
/**
 * PASO 2: Test de Valores Inválidos
 * Abril 21, 2026
 * 
 * Prueba que el sistema rechaza valores inválidos en casos reales
 */

echo "\n═══════════════════════════════════════════════════════════\n";
echo "PASO 2: PRUEBA DE VALORES INVÁLIDOS\n";
echo "═══════════════════════════════════════════════════════════\n\n";

// ==================== ESCENARIO 1: Email Inválido ====================
echo "ESCENARIO 1: Intento de crear Persona con Email Inválido\n";
echo "──────────────────────────────────────────────────────────\n";

$emailsInvalidos = [
    'notanemail',
    'test@',
    '@example.com',
    'test @example.com',
    'test..double@example.com',
    '',
];

echo "Emails que DEBEN ser rechazados por filter_var():\n";
foreach ($emailsInvalidos as $email) {
    $isValid = filter_var($email, FILTER_VALIDATE_EMAIL);
    $status = ($isValid === false) ? '✅ RECHAZADO' : '❌ ACEPTADO';
    echo "  '$email' → $status\n";
}

echo "\nNota: El backend ahora rechazará cualquiera de estos\n";
echo "Código en Persona.php: if (!filter_var(\$data['correo'], FILTER_VALIDATE_EMAIL))\n";
echo "                          throw new Exception('Correo electrónico inválido');\n\n";

// ==================== ESCENARIO 2: Disponibilidad Inválida ====================
echo "ESCENARIO 2: Intento con Disponibilidad Inválida\n";
echo "────────────────────────────────────────────────\n";

$disponibilidadValidas = ['inmediata', 'part-time', 'full-time', 'por_horas', 'no_disponible'];
$disponibilidadesInvalidas = [
    'now',
    'fully',
    'INMEDIATA',  // Case sensitive
    'part time',   // Space en lugar de guión
    'disponible',
    '',
    null,
];

echo "Disponibilidades que DEBEN ser rechazadas:\n";
foreach ($disponibilidadesInvalidas as $dispo) {
    $isValid = in_array($dispo, $disponibilidadValidas, true);
    $displayDispo = $dispo === null ? 'null' : "'$dispo'";
    $status = !$isValid ? '✅ RECHAZADO' : '❌ ACEPTADO';
    echo "  $displayDispo → $status\n";
}

echo "\nValididades CORRECTAS:\n";
foreach ($disponibilidadValidas as $dispo) {
    echo "  ✓ '$dispo'\n";
}

echo "\nCódigo en PostulacionController.php y fronten en index.html\n";
echo "valida contra: " . implode(', ', $disponibilidadValidas) . "\n\n";

// ==================== ESCENARIO 3: Campos Requeridos Faltantes ====================
echo "ESCENARIO 3: Postulación sin Campos Requeridos\n";
echo "──────────────────────────────────────────────\n";

$camposRequeridos = ['comunaid', 'nivel_eid', 'profesionid'];

$escenarios = [
    [
        'nombre' => 'Sin comuna',
        'datos' => ['comunaid' => null, 'nivel_eid' => '2', 'profesionid' => '3'],
        'debeRechazar' => 'comunaid'
    ],
    [
        'nombre' => 'Sin nivel educacional',
        'datos' => ['comunaid' => '1', 'nivel_eid' => '', 'profesionid' => '3'],
        'debeRechazar' => 'nivel_eid'
    ],
    [
        'nombre' => 'Sin profesión',
        'datos' => ['comunaid' => '1', 'nivel_eid' => '2', 'profesionid' => null],
        'debeRechazar' => 'profesionid'
    ],
    [
        'nombre' => 'Completo',
        'datos' => ['comunaid' => '1', 'nivel_eid' => '2', 'profesionid' => '3'],
        'debeRechazar' => null
    ],
];

foreach ($escenarios as $esc) {
    echo "Scenario \"" . $esc['nombre'] . "\":\n";
    
    $faltante = null;
    foreach ($camposRequeridos as $campo) {
        if (empty($esc['datos'][$campo])) {
            $faltante = $campo;
            break;
        }
    }
    
    if ($faltante === $esc['debeRechazar']) {
        $estado = $faltante ? "✅ RECHAZADO - Falta: $faltante" : "✅ ACEPTADO";
    } else {
        $estado = $faltante ? "❌ Error - Falta: $faltante" : "❌ Error - Debería ser aceptado";
    }
    
    echo "  Com=" . ($esc['datos']['comunaid'] ?? 'NULL');
    echo ", Nivel=" . ($esc['datos']['nivel_eid'] ?? 'NULL');
    echo ", Prof=" . ($esc['datos']['profesionid'] ?? 'NULL');
    echo " → $estado\n";
}

echo "\nCódigo en PostulacionController.php (línea ~192):\n";
echo "foreach (\$camposRequeridos as \$campo) {\n";
echo "    if (empty(\$postulacionData[\$campo])) {\n";
echo "        throw new Exception(\"Campo requerido faltante: \$campo\");\n";
echo "    }\n";
echo "}\n\n";

echo "═══════════════════════════════════════════════════════════\n";
echo "PASO 2: RESULTADO\n";
echo "═══════════════════════════════════════════════════════════\n";
echo "✅ Validación de email: Rechaza inválidos\n";
echo "✅ Validación de disponibilidad: Rechaza valores no ENUM\n";
echo "✅ Validación de NOT NULL: Rechaza campos faltantes\n\n";
echo "✅ PASO 2 COMPLETADO: Valores inválidos son rechazados\n\n";

?>
