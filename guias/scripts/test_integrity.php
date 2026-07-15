<?php
/**
 * Test: Verificar si es seguro remover nivel_eid de postulacion
 */

require_once 'backend/config/configDB.php';

echo "===== CHECK: Integridad de Datos =====\n\n";

// Query 1: Inconsistencias entre postulacion.nivel_eid y profesion.nivel_eid
echo "Query 1: Detectar inconsistencias entre nivel_eid\n";
$query1 = "
SELECT p.postulacionid, p.nivel_eid, prof.nivel_eid as prof_nivel, p.profesionid
FROM postulacion p
LEFT JOIN profesion prof ON p.profesionid = prof.profesionid
WHERE p.deleted_at IS NULL
  AND p.nivel_eid IS NOT NULL
  AND prof.nivel_eid IS NOT NULL
  AND p.nivel_eid != prof.nivel_eid
LIMIT 10;
";

$result1 = $conn->query($query1);
$inconsistencies = $result1->num_rows;
echo "Resultado: " . ($inconsistencies > 0 ? "❌ $inconsistencies INCONSISTENCIAS" : "✓ 0 inconsistencias") . "\n";
if ($inconsistencies > 0) {
    while ($row = $result1->fetch_assoc()) {
        echo "  - PostulacionID: {$row['postulacionid']}, PostNivel: {$row['nivel_eid']}, ProfNivel: {$row['prof_nivel']}\n";
    }
}
echo "\n";

// Query 2: Detectar profesionid huérfano (NULL o no existe)
echo "Query 2: Detectar profesionid huérfano/NULL\n";
$query2 = "
SELECT COUNT(*) as orphaned
FROM postulacion p
WHERE p.deleted_at IS NULL
  AND (p.profesionid IS NULL OR p.profesionid NOT IN (SELECT profesionid FROM profesion WHERE deleted_at IS NULL));
";

$result2 = $conn->query($query2);
$row2 = $result2->fetch_assoc();
$orphaned = (int)$row2['orphaned'];
echo "Resultado: " . ($orphaned > 0 ? "❌ $orphaned HUÉRFANOS" : "✓ 0 huérfanos") . "\n\n";

// Query 3: Detectar postulaciones con nivel_eid NULL pero profesion válida
echo "Query 3: Detectar nivel_eid NULL con profesion válida\n";
$query3 = "
SELECT COUNT(*) as null_nivel_eid
FROM postulacion p
LEFT JOIN profesion prof ON p.profesionid = prof.profesionid
WHERE p.deleted_at IS NULL
  AND p.nivel_eid IS NULL
  AND prof.profesionid IS NOT NULL;
";

$result3 = $conn->query($query3);
$row3 = $result3->fetch_assoc();
$null_nivel = (int)$row3['null_nivel_eid'];
echo "Resultado: " . ($null_nivel > 0 ? "⚠️ $null_nivel registros" : "✓ 0 registros") . "\n\n";

// DECISIÓN
echo "===== DECISION =====\n";
if ($inconsistencies === 0 && $orphaned === 0 && $null_nivel === 0) {
    echo "✅ SAFE CASE: No hay inconsistencias\n";
    echo "Es seguro remover nivel_eid de postulacion\n";
    $status = 'SAFE';
} else {
    echo "❌ UNSAFE CASE: Hay inconsistencias detectadas\n";
    echo "Es necesario corregir antes de remover la columna\n";
    $status = 'UNSAFE';
}

echo "\n===== ESTADÍSTICAS =====\n";
$statsQuery = "
SELECT 
    COUNT(*) as total_postulaciones,
    COUNT(CASE WHEN nivel_eid IS NULL THEN 1 END) as nivel_eid_null,
    COUNT(CASE WHEN profesionid IS NULL THEN 1 END) as profesionid_null,
    COUNT(DISTINCT nivel_eid) as distinct_niveles
FROM postulacion
WHERE deleted_at IS NULL;
";

$statsResult = $conn->query($statsQuery);
$stats = $statsResult->fetch_assoc();
echo "Total de postulaciones activas: {$stats['total_postulaciones']}\n";
echo "Registros con nivel_eid NULL: {$stats['nivel_eid_null']}\n";
echo "Registros con profesionid NULL: {$stats['profesionid_null']}\n";
echo "Niveles distintos: {$stats['distinct_niveles']}\n";

echo "\n" . ($status === 'SAFE' ? "✅ PROCEDER CON MIGRATION" : "❌ CORREGIR DATOS PRIMERO") . "\n";
?>
