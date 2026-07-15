<?php
require_once 'backend/config/configDB.php';

// Revivir todos los registros
$result = $conn->query('UPDATE postulacion SET deleted_at = NULL WHERE deleted_at IS NOT NULL;');

if ($result) {
    echo "✅ Registros revividos exitosamente!" . PHP_EOL;
    
    // Verificar
    $check = $conn->query('SELECT COUNT(*) as activos FROM postulacion WHERE deleted_at IS NULL;');
    $data = $check->fetch_assoc();
    echo "📊 Ahora hay " . $data['activos'] . " postulaciones activas" . PHP_EOL;
} else {
    echo "❌ Error: " . $conn->error . PHP_EOL;
}
