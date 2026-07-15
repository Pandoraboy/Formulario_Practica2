<?php
/**
 * Script para ejecutar la migración de profesiones
 * Agrega el campo nivel_eid a la tabla profesion
 * y repuebla los datos con profesiones por nivel educacional
 */

require_once 'backend/config/configDB.php';

try {
    // Deshabilitar temporalmente las restricciones de clave foránea
    $conn->query("SET FOREIGN_KEY_CHECKS = 0");
    echo "✓ Restricciones de clave foránea deshabilitadas.\n";
    
    // 1. Verificar si la columna ya existe
    $result = $conn->query("SHOW COLUMNS FROM profesion LIKE 'nivel_eid'");
    
    if ($result->num_rows === 0) {
        echo "Agregando columna nivel_eid a la tabla profesion...\n";
        
        // Agregar columna
        $conn->query("ALTER TABLE profesion ADD COLUMN nivel_eid INT AFTER nombre");
        
        // Agregar restricción de clave foránea
        $conn->query("ALTER TABLE profesion ADD CONSTRAINT fk_profesion_nivel 
                    FOREIGN KEY (nivel_eid) REFERENCES nivel_educacional(nivel_eid)");
        
        echo "✓ Columna agregada exitosamente.\n";
    } else {
        echo "✓ Columna nivel_eid ya existe.\n";
    }
    
    // 2. Limpiar datos de profesiones
    echo "Limpiando profesiones anteriores...\n";
    $conn->query("TRUNCATE TABLE profesion");
    echo "✓ Profesiones anteriores eliminadas.\n";
    
    // 3. Repoblar con nuevas profesiones
    echo "Poblando nuevas profesiones por nivel educacional...\n";
    
    $profesiones = [
        // Nivel Media (1)
        ['nombre' => 'Auxiliar', 'nivel_eid' => 1],
        ['nombre' => 'Administrativo', 'nivel_eid' => 1],
        ['nombre' => 'Conductor', 'nivel_eid' => 1],
        ['nombre' => 'Obrero', 'nivel_eid' => 1],
        ['nombre' => 'Vendedor', 'nivel_eid' => 1],
        ['nombre' => 'Recepcionista', 'nivel_eid' => 1],
        
        // Nivel Técnica (2)
        ['nombre' => 'Técnico Electricista', 'nivel_eid' => 2],
        ['nombre' => 'Técnico Mecánico', 'nivel_eid' => 2],
        ['nombre' => 'Técnico en Sistemas', 'nivel_eid' => 2],
        ['nombre' => 'Técnico en Refrigeración', 'nivel_eid' => 2],
        ['nombre' => 'Técnico en Telecomunicaciones', 'nivel_eid' => 2],
        ['nombre' => 'Técnico Agrícola', 'nivel_eid' => 2],
        
        // Nivel Universitaria (3)
        ['nombre' => 'Ingeniero Civil', 'nivel_eid' => 3],
        ['nombre' => 'Ingeniero en Sistemas', 'nivel_eid' => 3],
        ['nombre' => 'Ingeniero Comercial', 'nivel_eid' => 3],
        ['nombre' => 'Abogado', 'nivel_eid' => 3],
        ['nombre' => 'Contador', 'nivel_eid' => 3],
        ['nombre' => 'Enfermero', 'nivel_eid' => 3],
        ['nombre' => 'Educador', 'nivel_eid' => 3],
        ['nombre' => 'Administrador de Empresas', 'nivel_eid' => 3],
        ['nombre' => 'Psicólogo', 'nivel_eid' => 3],
        ['nombre' => 'Diseñador Gráfico', 'nivel_eid' => 3],
        
        // Nivel Postgrado (4)
        ['nombre' => 'Especialista', 'nivel_eid' => 4],
        ['nombre' => 'Magíster', 'nivel_eid' => 4],
        ['nombre' => 'Doctor', 'nivel_eid' => 4],
        
        // Nivel Otro (5)
        ['nombre' => 'Otro', 'nivel_eid' => 5],
    ];
    
    $stmt = $conn->prepare("INSERT INTO profesion (nombre, nivel_eid) VALUES (?, ?)");
    
    foreach ($profesiones as $prof) {
        $stmt->bind_param("si", $prof['nombre'], $prof['nivel_eid']);
        if (!$stmt->execute()) {
            throw new Exception("Error al insertar profesión: " . $prof['nombre']);
        }
    }
    
    $stmt->close();
    echo "✓ " . count($profesiones) . " profesiones insertadas exitosamente.\n";
    
    // Reabilitar las restricciones de clave foránea
    $conn->query("SET FOREIGN_KEY_CHECKS = 1");
    echo "✓ Restricciones de clave foránea rehabilitadas.\n";
    
    echo "\n✓ Migración completada exitosamente.\n";
    
} catch (Exception $e) {
    // Reabilitar restricciones en caso de error
    $conn->query("SET FOREIGN_KEY_CHECKS = 1");
    echo "✗ Error durante la migración: " . $e->getMessage() . "\n";
    exit(1);
}
?>
