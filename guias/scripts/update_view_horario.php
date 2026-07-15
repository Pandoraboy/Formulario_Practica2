<?php
require_once 'backend/config/configDB.php';

try {
    $query = "CREATE OR REPLACE VIEW v_postulaciones_activas AS
SELECT 
    p.postulacionid,
    p.personaid,
    CONCAT(pe.nombre, ' ', pe.apellido_p, ' ', COALESCE(pe.apellido_m, '')) AS nombre_completo,
    pe.rut,
    p.correo,
    p.telefono,
    CASE 
        WHEN p.direccion IS NULL OR p.direccion = '' THEN NULL
        ELSE p.direccion
    END AS direccion,
    pr.nombre AS profesion,
    r.nombre AS region,
    pv.nombre AS provincia,
    c.nombre AS comuna,
    p.disponibilidad,
    p.horario,
    p.fecha_postulacion,
    p.ano_egreso
FROM postulacion p
JOIN persona pe ON p.personaid = pe.personaid AND pe.deleted_at IS NULL
LEFT JOIN profesion pr ON p.profesionid = pr.profesionid AND pr.deleted_at IS NULL
LEFT JOIN comuna c ON p.comunaid = c.comunaid AND c.deleted_at IS NULL
LEFT JOIN provincia pv ON c.provinciaid = pv.provinciaid AND pv.deleted_at IS NULL
LEFT JOIN region r ON pv.regionid = r.regionid AND r.deleted_at IS NULL
WHERE p.deleted_at IS NULL
ORDER BY p.fecha_postulacion DESC";
    
    if ($conn->query($query)) {
        echo "✓ Vista v_postulaciones_activas actualizada exitosamente (agregado campo horario)\n";
    } else {
        echo "✗ Error: " . $conn->error . "\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
