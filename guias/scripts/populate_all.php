<?php
/**
 * SCRIPT DE SEED DATA COMPLETO
 * Pobla todas las tablas respetando las foreign keys
 */

require_once 'backend/config/configDB.php';

echo "=== INSERCIÓN DE SEED DATA COMPLETO ===\n\n";

try {
    // ===============================================
    // 0. CATEGORIA_DOC - Asegurar que existan todas
    // ===============================================
    echo "Checking CATEGORIA_DOC...\n";
    $categorias = [
        1 => 'CV',
        2 => 'Certificados de Cursos',
        3 => 'Otros Documentos'
    ];
    
    foreach ($categorias as $id => $nombre) {
        $result = $conn->query("SELECT cat_id FROM categoria_doc WHERE cat_id = $id");
        if ($result->num_rows == 0) {
            $conn->query("INSERT INTO categoria_doc (cat_id, nombre) VALUES ($id, '$nombre')");
            echo "✓ Categoría $id insertada: $nombre\n";
        }
    }

    // ===============================================
    // 1. PERSONA - Ya existe, obtener el ID
    // ===============================================
    $result = $conn->query("SELECT personaid FROM persona LIMIT 1");
    $row = $result->fetch_assoc();
    $personaid = $row['personaid'];
    echo "✓ Persona existente (ID: $personaid)\n";

    // ===============================================
    // 2. DOCUMENTO - Insertar datos de ejemplo
    // ===============================================
    echo "\nInserting DOCUMENTO entries...\n";
    
    // Documento 1: CV
    $result = $conn->query("SELECT documentoid FROM documento WHERE cat_id = 1 LIMIT 1");
    if ($result->num_rows == 0) {
        $nombreArchivo = "cv_juan_gonzalez.pdf";
        $rutaArchivo = "uploads/cv_juan_gonzalez.pdf";
        
        $sql = "INSERT INTO documento (personaid, cat_id, nombre_archivo, ruta_archivo, nota) 
                VALUES ($personaid, 1, '$nombreArchivo', '$rutaArchivo', 'CV profesional completo')";
        $conn->query($sql);
        echo "✓ CV insertado\n";
    } else {
        echo "→ CV ya existe\n";
    }

    // Documento 2: Certificado de Curso
    $result = $conn->query("SELECT documentoid FROM documento WHERE cat_id = 2 LIMIT 1");
    if ($result->num_rows == 0) {
        $nombreArchivo = "certificado_javascript.pdf";
        $rutaArchivo = "uploads/certificado_javascript.pdf";
        $fecha = "2024-06-15";
        $horas = 40;
        
        $sql = "INSERT INTO documento (personaid, cat_id, nombre_archivo, ruta_archivo, fecha, horas, nota) 
                VALUES ($personaid, 2, '$nombreArchivo', '$rutaArchivo', '$fecha', $horas, 'Curso avanzado de JavaScript')";
        $conn->query($sql);
        echo "✓ Certificado de Curso insertado\n";
    } else {
        echo "→ Certificado de Curso ya existe\n";
    }

    // Documento 3: Otros Documentos
    $result = $conn->query("SELECT documentoid FROM documento WHERE cat_id = 3 LIMIT 1");
    if ($result->num_rows == 0) {
        $nombreArchivo = "diploma_titulo.pdf";
        $rutaArchivo = "uploads/diploma_titulo.pdf";
        
        $sql = "INSERT INTO documento (personaid, cat_id, nombre_archivo, ruta_archivo, nota) 
                VALUES ($personaid, 3, '$nombreArchivo', '$rutaArchivo', 'Diploma de Licenciatura en Ingeniería')";
        $conn->query($sql);
        echo "✓ Otros Documentos insertado\n";
    } else {
        echo "→ Otros Documentos ya existe\n";
    }

    // ===============================================
    // VERIFICACIÓN FINAL
    // ===============================================
    echo "\n=== ESTADO DE TABLAS ===\n";
    
    $tablas = [
        'persona',
        'documento',
        'categoria_doc',
        'nivel_educacional',
        'profesion',
        'postulacion',
        'region',
        'provincia',
        'comuna'
    ];

    foreach ($tablas as $tabla) {
        $result = $conn->query("SELECT COUNT(*) as count FROM $tabla");
        $row = $result->fetch_assoc();
        echo "✓ $tabla: " . $row['count'] . " registros\n";
    }

    echo "\n✅ SEED DATA COMPLETO\n";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}

$conn->close();
?>
