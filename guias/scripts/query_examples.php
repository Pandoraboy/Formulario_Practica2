<?php
/**
 * SCRIPT DE QUERIES DE EJEMPLO
 * Consultas útiles para explorar los datos de la BD
 */

require_once 'backend/config/configDB.php';

echo "=== CONSULTAS DE EJEMPLO ===\n\n";

// ============================================
// 1. PERSONAS CON SUS POSTULACIONES
// ============================================
echo "1️⃣  PERSONAS CON SUS POSTULACIONES:\n";
echo str_repeat("─", 80) . "\n";

$sql = "
    SELECT 
        p.personaid,
        p.nombre,
        p.apellido_p,
        p.apellido_m,
        p.rut,
        p.sexo,
        p.fecha_nac,
        post.postulacionid,
        post.fecha_postulacion,
        post.disponibilidad,
        c.nombre as comuna,
        ne.nombre as nivel_educacional,
        prof.nombre as profesion
    FROM persona p
    LEFT JOIN postulacion post ON p.personaid = post.personaid
    LEFT JOIN comuna c ON post.comunaid = c.comunaid
    LEFT JOIN nivel_educacional ne ON post.nivel_eid = ne.nivel_eid
    LEFT JOIN profesion prof ON post.profesionid = prof.profesionid
    WHERE p.deleted_at IS NULL
";

$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        echo "👤 {$row['nombre']} {$row['apellido_p']} {$row['apellido_m']}\n";
        echo "   RUT: {$row['rut']} | Sexo: {$row['sexo']} | Nac: {$row['fecha_nac']}\n";
        if ($row['postulacionid']) {
            echo "   📋 Postulación #{$row['postulacionid']}\n";
            echo "   📍 Comuna: {$row['comuna']}\n";
            echo "   🎓 Nivel: {$row['nivel_educacional']}\n";
            echo "   💼 Profesión: {$row['profesion']}\n";
            echo "   ⏰ Disponibilidad: {$row['disponibilidad']}\n";
            echo "   📅 Fecha: {$row['fecha_postulacion']}\n";
        }
        echo "\n";
    }
}

// ============================================
// 2. DOCUMENTOS POR PERSONA
// ============================================
echo "\n2️⃣  DOCUMENTOS POR PERSONA:\n";
echo str_repeat("─", 80) . "\n";

$sql = "
    SELECT 
        p.nombre,
        p.apellido_p,
        d.documentoid,
        cd.nombre as categoria,
        d.nombre_archivo,
        d.fecha,
        d.horas,
        d.nota
    FROM documento d
    JOIN persona p ON d.personaid = p.personaid
    JOIN categoria_doc cd ON d.cat_id = cd.cat_id
    WHERE d.deleted_at IS NULL
    ORDER BY p.personaid, cd.cat_id
";

$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        echo "👤 {$row['nombre']} {$row['apellido_p']}\n";
        echo "   📄 {$row['categoria']}: {$row['nombre_archivo']}\n";
        if ($row['fecha']) echo "   📅 Fecha: {$row['fecha']}\n";
        if ($row['horas']) echo "   ⏱️  Horas: {$row['horas']}\n";
        if ($row['nota']) echo "   📝 Nota: {$row['nota']}\n";
        echo "\n";
    }
}

// ============================================
// 3. RESUMEN ESTADÍSTICO
// ============================================
echo "\n3️⃣  RESUMEN ESTADÍSTICO:\n";
echo str_repeat("─", 80) . "\n";

$stats = [
    'personas' => "SELECT COUNT(*) FROM persona WHERE deleted_at IS NULL",
    'postulaciones' => "SELECT COUNT(*) FROM postulacion WHERE deleted_at IS NULL",
    'documentos' => "SELECT COUNT(*) FROM documento WHERE deleted_at IS NULL",
    'regiones' => "SELECT COUNT(*) FROM region WHERE deleted_at IS NULL",
    'provincias' => "SELECT COUNT(*) FROM provincia WHERE deleted_at IS NULL",
    'comunas' => "SELECT COUNT(*) FROM comuna WHERE deleted_at IS NULL",
    'niveles_educacionales' => "SELECT COUNT(*) FROM nivel_educacional WHERE deleted_at IS NULL",
    'profesiones' => "SELECT COUNT(*) FROM profesion WHERE deleted_at IS NULL"
];

foreach ($stats as $label => $query) {
    $result = $conn->query($query);
    $row = $result->fetch_row();
    echo "  • " . ucfirst(str_replace('_', ' ', $label)) . ": " . $row[0] . "\n";
}

// ============================================
// 4. POSTULACIONES POR DISPONIBILIDAD
// ============================================
echo "\n\n4️⃣  POSTULACIONES POR DISPONIBILIDAD:\n";
echo str_repeat("─", 80) . "\n";

$sql = "
    SELECT 
        disponibilidad,
        COUNT(*) as cantidad,
        AVG(YEAR(CURDATE()) - YEAR(p.fecha_nac)) as edad_promedio
    FROM postulacion post
    JOIN persona p ON post.personaid = p.personaid
    WHERE post.deleted_at IS NULL
    GROUP BY disponibilidad
";

$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "  • {$row['disponibilidad']}: {$row['cantidad']} postulante(s), edad promedio: " . round($row['edad_promedio'], 1) . "\n";
    }
} else {
    echo "  Sin datos de disponibilidad agregados\n";
}

// ============================================
// 5. TOPICOS POR NIVEL EDUCACIONAL
// ============================================
echo "\n\n5️⃣  POSTULACIONES POR NIVEL EDUCACIONAL:\n";
echo str_repeat("─", 80) . "\n";

$sql = "
    SELECT 
        ne.nombre,
        COUNT(post.postulacionid) as cantidad
    FROM nivel_educacional ne
    LEFT JOIN postulacion post ON ne.nivel_eid = post.nivel_eid
    WHERE ne.deleted_at IS NULL
    GROUP BY ne.nivel_eid, ne.nombre
    ORDER BY cantidad DESC
";

$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        echo "  • {$row['nombre']}: {$row['cantidad']} postulante(s)\n";
    }
}

// ============================================
// 6. TOPICOS POR PROFESIÓN
// ============================================
echo "\n\n6️⃣  POSTULACIONES POR PROFESIÓN:\n";
echo str_repeat("─", 80) . "\n";

$sql = "
    SELECT 
        prof.nombre,
        COUNT(post.postulacionid) as cantidad
    FROM profesion prof
    LEFT JOIN postulacion post ON prof.profesionid = post.profesionid
    WHERE prof.deleted_at IS NULL
    GROUP BY prof.profesionid, prof.nombre
    ORDER BY cantidad DESC
";

$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        echo "  • {$row['nombre']}: {$row['cantidad']} postulante(s)\n";
    }
}

echo "\n" . str_repeat("─", 80) . "\n";
echo "✅ FIN DE CONSULTAS\n";

$conn->close();
?>
