<?php
require_once 'backend/config/configDB.php';

echo "Niveles Educacionales:\n";
$result = $conn->query("SELECT * FROM nivel_educacional ORDER BY nivel_eid");
while ($row = $result->fetch_assoc()) {
    echo "- " . $row['nombre'] . "\n";
}

echo "\nProfesiones:\n";
$result = $conn->query("SELECT * FROM profesion ORDER BY profesionid");
while ($row = $result->fetch_assoc()) {
    echo "- " . $row['nombre'] . "\n";
}

$conn->close();
?>