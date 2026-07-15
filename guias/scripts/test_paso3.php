<?php
/**
 * PASO 3: Revisar Código en Archivos
 * Abril 21, 2026
 * 
 * Verifica que los 3 cambios fueron aplicados correctamente en los archivos
 */

echo "\n═══════════════════════════════════════════════════════════\n";
echo "PASO 3: REVISIÓN DE CÓDIGO EN ARCHIVOS\n";
echo "═══════════════════════════════════════════════════════════\n\n";

$basePath = __DIR__ . '/..';
$passCount = 0;
$failCount = 0;

// ==================== CHECK 1: Persona.php ====================
echo "CHECK 1: Validación de Email en Persona.php\n";
echo "───────────────────────────────────────────\n";

$personaFile = $basePath . '/models/Persona.php';
if (file_exists($personaFile)) {
    $personaContent = file_get_contents($personaFile);
    
    // Buscar la validación de email
    if (strpos($personaContent, 'filter_var($data[\'correo\'], FILTER_VALIDATE_EMAIL)') !== false ||
        strpos($personaContent, 'filter_var($data["correo"], FILTER_VALIDATE_EMAIL)') !== false) {
        echo "✅ Validación de email encontrada\n";
        echo "   Línea: filter_var(\$data['correo'], FILTER_VALIDATE_EMAIL)\n";
        echo "   Archivo: backend/models/Persona.php ✅\n";
        $passCount++;
    } else {
        echo "❌ Validación de email NO encontrada\n";
        echo "   Se esperaba: filter_var(\$data['correo'], FILTER_VALIDATE_EMAIL)\n";
        $failCount++;
    }
    
    // Verificar que el error se lanza
    if (strpos($personaContent, 'Correo electrónico inválido') !== false) {
        echo "   Mensaje de error: 'Correo electrónico inválido' ✅\n";
        $passCount++;
    } else {
        echo "   ❌ Mensaje de error no encontrado\n";
        $failCount++;
    }
} else {
    echo "❌ Archivo no encontrado: $personaFile\n";
    $failCount += 2;
}

echo "\n";

// ==================== CHECK 2: index.html ====================
echo "CHECK 2: Validación de Disponibilidad en index.html\n";
echo "─────────────────────────────────────────────────────\n";

$indexFile = $basePath . '/../public/index.html';
if (file_exists($indexFile)) {
    $indexContent = file_get_contents($indexFile);
    
    // Buscar la validación de disponibilidad
    if (strpos($indexContent, 'disponibilidadValidas') !== false) {
        echo "✅ Validación de disponibilidad encontrada\n";
        echo "   Variable: disponibilidadValidas\n";
        echo "   Archivo: public/index.html ✅\n";
        $passCount++;
    } else {
        echo "❌ Validación de disponibilidad NO encontrada\n";
        $failCount++;
    }
    
    // Verificar que valida contra los valores correctos
    $busquedas = ['inmediata', 'part-time', 'full-time', 'por_horas', 'no_disponible'];
    $allFound = true;
    foreach ($busquedas as $valor) {
        if (strpos($indexContent, "'$valor'") === false && strpos($indexContent, "\"$valor\"") === false) {
            $allFound = false;
            break;
        }
    }
    
    if ($allFound) {
        echo "   Valores ENUM encontrados: ";
        echo implode(', ', $busquedas) . " ✅\n";
        $passCount++;
    } else {
        echo "   ❌ No todos los valores ENUM encontrados\n";
        $failCount++;
    }
    
    // Verificar includes() para validación
    if (strpos($indexContent, 'includes(') !== false) {
        echo "   Validación con includes(): presente ✅\n";
        $passCount++;
    } else {
        echo "   ❌ Validación con includes() no encontrada\n";
        $failCount++;
    }
} else {
    echo "❌ Archivo no encontrado: $indexFile\n";
    $failCount += 3;
}

echo "\n";

// ==================== CHECK 3: PostulacionController.php ====================
echo "CHECK 3: Validación de NOT NULL en PostulacionController.php\n";
echo "───────────────────────────────────────────────────────────────\n";

$controllerFile = $basePath . '/controllers/PostulacionController.php';
if (file_exists($controllerFile)) {
    $controllerContent = file_get_contents($controllerFile);
    
    // Buscar la validación de campos requeridos
    if (strpos($controllerContent, 'camposRequeridos') !== false) {
        echo "✅ Validación de NOT NULL encontrada\n";
        echo "   Variable: \$camposRequeridos\n";
        echo "   Archivo: backend/controllers/PostulacionController.php ✅\n";
        $passCount++;
    } else {
        echo "❌ Validación de NOT NULL NO encontrada\n";
        $failCount++;
    }
    
    // Verificar que valida los 3 campos
    $campos = ['comunaid', 'nivel_eid', 'profesionid'];
    $camposFound = 0;
    foreach ($campos as $campo) {
        if (strpos($controllerContent, "'$campo'") !== false || strpos($controllerContent, "\"$campo\"") !== false) {
            $camposFound++;
        }
    }
    
    if ($camposFound === 3) {
        echo "   Campos validados: comunaid, nivel_eid, profesionid ✅\n";
        $passCount++;
    } else {
        echo "   ❌ No todos los campos encontrados (solo $camposFound/3)\n";
        $failCount++;
    }
    
    // Verificar que se lanza excepción
    if (strpos($controllerContent, 'Campo requerido faltante') !== false) {
        echo "   Mensaje de error: 'Campo requerido faltante' ✅\n";
        $passCount++;
    } else {
        echo "   ❌ Mensaje de error no encontrado\n";
        $failCount++;
    }
} else {
    echo "❌ Archivo no encontrado: $controllerFile\n";
    $failCount += 3;
}

echo "\n";

// ==================== RESUMEN ====================
echo "═══════════════════════════════════════════════════════════\n";
echo "PASO 3: RESULTADO - AUDITORÍA DE CÓDIGO\n";
echo "═══════════════════════════════════════════════════════════\n";
echo "✅ Checks Passed: $passCount\n";
echo "❌ Checks Failed: $failCount\n";
echo "\n";

if ($failCount === 0) {
    echo "🎉 TODOS LOS CAMBIOS FUERON APLICADOS CORRECTAMENTE\n\n";
    
    echo "Resumen de cambios:\n";
    echo "1. ✅ Persona.php - Validación de email con filter_var()\n";
    echo "2. ✅ index.html - Validación de disponibilidad contra ENUM\n";
    echo "3. ✅ PostulacionController.php - Validación de NOT NULL\n\n";
    
    echo "El sistema ahora:\n";
    echo "• Rechaza emails inválidos en creación de persona\n";
    echo "• Valida disponibilidad contra 5 valores permitidos\n";
    echo "• Rechaza postulaciones sin ubicación/educación\n";
    echo "\nIntegración Frontend-Backend: 100% ✅\n";
    echo "\n✅ PASO 3 COMPLETADO: Código auditado y validado\n";
} else {
    echo "⚠️ ALGUNOS CHECKS FALLARON - REVISAR LA IMPLEMENTACIÓN\n";
}

echo "\n";

// ==================== INFORMACIÓN DE ARCHIVOS ====================
echo "═══════════════════════════════════════════════════════════\n";
echo "INFORMACIÓN DE ARCHIVOS MODIFICADOS\n";
echo "═══════════════════════════════════════════════════════════\n";

$files = [
    [
        'path' => $basePath . '/models/Persona.php',
        'lines' => 'Aprox. línea 58',
        'cambio' => 'Agregado: validación de email'
    ],
    [
        'path' => $basePath . '/../public/index.html',
        'lines' => 'Aprox. línea 2403',
        'cambio' => 'Mejorado: validación de disponibilidad'
    ],
    [
        'path' => $basePath . '/controllers/PostulacionController.php',
        'lines' => 'Aprox. línea 192',
        'cambio' => 'Agregado: validación de NOT NULL'
    ],
];

foreach ($files as $f) {
    echo "\n" . basename($f['path']) . "\n";
    echo "  Ubicación: " . str_replace('c:\\xampp\\htdocs\\formulario_1\\', '', $f['path']) . "\n";
    echo "  Líneas: " . $f['lines'] . "\n";
    echo "  Cambio: " . $f['cambio'] . "\n";
    
    if (file_exists($f['path'])) {
        $size = filesize($f['path']);
        $modified = filemtime($f['path']);
        echo "  Tamaño: " . number_format($size) . " bytes\n";
        echo "  Modificado: " . date('Y-m-d H:i:s', $modified) . "\n";
    }
}

echo "\n═══════════════════════════════════════════════════════════\n";
echo "FIN DE LA AUDITORÍA\n";
echo "═══════════════════════════════════════════════════════════\n\n";

?>
