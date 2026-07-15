<?php
require 'backend/config/configDB.php';

$result = $conn->query("SHOW CREATE VIEW v_postulaciones_activas");
if($result) {
    $row = $result->fetch_assoc();
    echo $row['Create View'];
} else {
    echo "Error: " . $conn->error;
}
