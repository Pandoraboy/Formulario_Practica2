<?php
require_once 'c:\\xampp\\htdocs\\formulario_1\\backend\\config\\configDB.php';

$rut = '171234565';
$result = $conn->query("SELECT personaid FROM persona WHERE rut = '$rut'");
if ($result && $result->num_rows > 0) {
  $row = $result->fetch_assoc();
  $personaid = $row['personaid'];
  echo "PersonaID: $personaid\n";
  
  // Now test the cursos endpoint
  echo "\nTesting cursos endpoint:\n";
  $cursosResult = $conn->query("SELECT * FROM documento WHERE personaid = $personaid AND cat_id = 2");
  if ($cursosResult && $cursosResult->num_rows > 0) {
    echo "Found " . $cursosResult->num_rows . " cursos\n";
    while ($curso = $cursosResult->fetch_assoc()) {
      echo json_encode($curso) . "\n";
    }
  } else {
    echo "No cursos found\n";
  }
}
?>
