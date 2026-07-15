<?php
require 'backend/config/configDB.php';

// Eliminar la vista antigua
$conn->query("DROP VIEW IF EXISTS v_postulaciones_activas");

// Crear la vista actualizada con la columna horario
$createView = "CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_postulaciones_activas` AS
SELECT 
    `p`.`postulacionid` AS `postulacionid`,
    `p`.`personaid` AS `personaid`,
    CONCAT(`pe`.`nombre`,' ',`pe`.`apellido_p`,' ',COALESCE(`pe`.`apellido_m`,'')) AS `nombre_completo`,
    `pe`.`rut` AS `rut`,
    `p`.`correo` AS `correo`,
    `p`.`telefono` AS `telefono`,
    CASE WHEN `p`.`direccion` IS NULL OR `p`.`direccion` = '' THEN NULL ELSE `p`.`direccion` END AS `direccion`,
    `ne`.`nombre` AS `nivel_educacional`,
    `pr`.`nombre` AS `profesion`,
    `r`.`nombre` AS `region`,
    `pv`.`nombre` AS `provincia`,
    `c`.`nombre` AS `comuna`,
    `p`.`disponibilidad` AS `disponibilidad`,
    `p`.`horario` AS `horario`,
    `p`.`fecha_postulacion` AS `fecha_postulacion`,
    `p`.`ano_egreso` AS `ano_egreso`
FROM 
    ((((((`postulacion` `p`
    JOIN `persona` `pe` ON (`p`.`personaid` = `pe`.`personaid` AND `pe`.`deleted_at` IS NULL))
    LEFT JOIN `nivel_educacional` `ne` ON (`p`.`nivel_eid` = `ne`.`nivel_eid` AND `ne`.`deleted_at` IS NULL))
    LEFT JOIN `profesion` `pr` ON (`p`.`profesionid` = `pr`.`profesionid` AND `pr`.`deleted_at` IS NULL))
    LEFT JOIN `comuna` `c` ON (`p`.`comunaid` = `c`.`comunaid` AND `c`.`deleted_at` IS NULL))
    LEFT JOIN `provincia` `pv` ON (`c`.`provinciaid` = `pv`.`provinciaid` AND `pv`.`deleted_at` IS NULL))
    LEFT JOIN `region` `r` ON (`pv`.`regionid` = `r`.`regionid` AND `r`.`deleted_at` IS NULL))
WHERE `p`.`deleted_at` IS NULL
ORDER BY `p`.`fecha_postulacion` DESC";

if ($conn->query($createView) === TRUE) {
    echo "✓ Vista v_postulaciones_activas recreada correctamente con la columna horario" . PHP_EOL;
} else {
    echo "❌ Error al crear vista: " . $conn->error . PHP_EOL;
}

// Verificar que funciona
echo PHP_EOL . "=== VERIFICANDO VISTA ===" . PHP_EOL;
$test = $conn->query("SELECT postulacionid, rut, horario FROM v_postulaciones_activas LIMIT 1");
if ($test && $row = $test->fetch_assoc()) {
    echo "✓ Vista funciona correctamente" . PHP_EOL;
    echo "  RUT: " . $row['rut'] . " | Horario: " . $row['horario'] . PHP_EOL;
} else {
    echo "❌ Error: " . $conn->error . PHP_EOL;
}
