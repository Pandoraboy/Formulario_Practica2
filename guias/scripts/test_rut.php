<?php
require_once 'c:\\xampp\\htdocs\\formulario_1\\backend\\config\\configDB.php';

// Buscar personas con postulaciones
$result = $conn->query("
  SELECT p.personaid, p.rut, p.nombre, COUNT(po.postulacionid) as postulaciones 
  FROM persona p 
  LEFT JOIN postulacion po ON p.personaid = po.personaid 
  GROUP BY p.personaid 
  HAVING postulaciones > 0 
  LIMIT 3
");

if ($result && $result->num_rows > 0) {
  while ($row = $result->fetch_assoc()) {
    echo "RUT: " . $row['rut'] . ", Nombre: " . $row['nombre'] . ", Postulaciones: " . $row['postulaciones'] . "\n";
  }
} else {
  echo "No se encontraron personas con postulaciones\n";
}
?>
