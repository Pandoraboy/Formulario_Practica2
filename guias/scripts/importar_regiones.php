<?php

/**
 * Script para importar Regiones, Provincias y Comunas desde JSON
 * Ejecutar: php importar_regiones.php
 */

require_once '../config/configDB.php';

// Verificar que la conexión existe
if (!$conn) {
    die("❌ Error: No se pudo conectar a la base de datos\n");
}

// Leer JSON
$json_path = '../../public/assets/data/regiones.json';

if (!file_exists($json_path)) {
    die("❌ Error: Archivo JSON no encontrado en: $json_path\n");
}

$json = file_get_contents($json_path);
$data = json_decode($json, true);

if (!$data) {
    die("❌ Error al decodificar el JSON\n");
}

echo "📦 Iniciando importación de datos geográficos...\n";
echo "Leyendo de: $json_path\n\n";

$regionesInsertadas = 0;
$regionesExistentes = 0;
$provinciasInsertadas = 0;
$provinciasExistentes = 0;
$comunasInsertadas = 0;
$comunasExistentes = 0;

foreach ($data as $region) {

    // Verificar si región ya existe
    $stmt = $conn->prepare("SELECT regionid FROM region WHERE LOWER(nombre) = LOWER(?)");
    if (!$stmt) {
        echo "❌ Error en consulta de región\n";
        continue;
    }
    
    $stmt->bind_param("s", $region['region']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $regionid = $row['regionid'];
        $regionesExistentes++;
    } else {
        // Insertar región
        $stmt = $conn->prepare("INSERT INTO region (nombre) VALUES (?)");
        $stmt->bind_param("s", $region['region']);
        
        if ($stmt->execute()) {
            $regionid = $stmt->insert_id;
            $regionesInsertadas++;
            echo "✅ Región insertada: {$region['region']}\n";
        } else {
            echo "❌ Error al insertar región: {$region['region']}\n";
            continue;
        }
    }

    foreach ($region['provincias'] as $provincia) {

        // Verificar si provincia ya existe
        $stmt = $conn->prepare("SELECT provinciaid FROM provincia WHERE LOWER(nombre) = LOWER(?) AND regionid = ?");
        $stmt->bind_param("si", $provincia['name'], $regionid);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $provinciaid = $row['provinciaid'];
            $provinciasExistentes++;
        } else {
            // Insertar provincia
            $stmt = $conn->prepare("INSERT INTO provincia (nombre, regionid) VALUES (?, ?)");
            $stmt->bind_param("si", $provincia['name'], $regionid);
            
            if ($stmt->execute()) {
                $provinciaid = $stmt->insert_id;
                $provinciasInsertadas++;
            } else {
                echo "❌ Error al insertar provincia: {$provincia['name']}\n";
                continue;
            }
        }

        foreach ($provincia['comunas'] as $comuna) {

            // Verificar si comuna ya existe
            $stmt = $conn->prepare("SELECT comunaid FROM comuna WHERE LOWER(nombre) = LOWER(?) AND provinciaid = ?");
            $stmt->bind_param("si", $comuna, $provinciaid);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 0) {
                // Insertar comuna
                $stmt = $conn->prepare("INSERT INTO comuna (nombre, provinciaid) VALUES (?, ?)");
                $stmt->bind_param("si", $comuna, $provinciaid);
                
                if ($stmt->execute()) {
                    $comunasInsertadas++;
                } else {
                    echo "❌ Error al insertar comuna: $comuna\n";
                }
            } else {
                $comunasExistentes++;
            }
        }
    }
}

echo "\n";
echo "════════════════════════════════════════\n";
echo "✅ IMPORTACIÓN COMPLETADA\n";
echo "════════════════════════════════════════\n";
echo "Regiones insertadas:  $regionesInsertadas\n";
echo "Regiones existentes:  $regionesExistentes\n";
echo "Provincias insertadas: $provinciasInsertadas\n";
echo "Provincias existentes: $provinciasExistentes\n";
echo "Comunas insertadas:   $comunasInsertadas\n";
echo "Comunas existentes:   $comunasExistentes\n";
echo "════════════════════════════════════════\n";

$conn->close();
?>
