<?php
/**
 * SEED DATA IMPORT SCRIPT
 * Importa datos iniciales en las tablas
 */

require_once '../config/configDB.php';

try {
    // Verificar si ya existen datos
    $checkNiveles = $conn->query("SELECT COUNT(*) as count FROM nivel_educacional");
    $rowNiveles = $checkNiveles->fetch_assoc();
    
    if ($rowNiveles['count'] > 0) {
        echo "✓ Nivel Educacional ya contiene datos\n";
    } else {
        // Insertar Niveles Educacionales
        $niveles = ['Media', 'Técnica', 'Universitaria', 'Postgrado', 'Otro'];
        foreach ($niveles as $nivel) {
            $conn->query("INSERT INTO nivel_educacional (nombre) VALUES ('$nivel')");
        }
        echo "✓ Niveles Educacionales importados\n";
    }

    // Verificar Profesiones
    $checkProfesiones = $conn->query("SELECT COUNT(*) as count FROM profesion");
    $rowProfesiones = $checkProfesiones->fetch_assoc();
    
    if ($rowProfesiones['count'] > 0) {
        echo "✓ Profesiones ya contiene datos\n";
    } else {
        // Insertar Profesiones
        $profesiones = [
            'Ingeniero',
            'Técnico',
            'Abogado',
            'Contador',
            'Administrador',
            'Enfermero',
            'Educador',
            'Consultor',
            'Gerente',
            'Otro'
        ];
        foreach ($profesiones as $profesion) {
            $conn->query("INSERT INTO profesion (nombre) VALUES ('$profesion')");
        }
        echo "✓ Profesiones importadas\n";
    }

    // Verificar Categorías de Documento
    $checkCategorias = $conn->query("SELECT COUNT(*) as count FROM categoria_doc");
    $rowCategorias = $checkCategorias->fetch_assoc();
    
    if ($rowCategorias['count'] > 0) {
        echo "✓ Categorías de Documento ya contiene datos\n";
    } else {
        // Insertar Categorías
        $categorias = ['CV', 'Certificados de Cursos', 'Otros Documentos'];
        foreach ($categorias as $categoria) {
            $conn->query("INSERT INTO categoria_doc (nombre) VALUES ('$categoria')");
        }
        echo "✓ Categorías de Documento importadas\n";
    }

    echo "\n✅ SEED DATA IMPORTADO CORRECTAMENTE\n";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}

$conn->close();
?>
