<?php
/**
 * SCRIPT DE SEED DATA EXTENDIDO
 * Crea múltiples personas y postulaciones para dar volumen a la BD
 */

require_once 'backend/config/configDB.php';

echo "=== INSERCIÓN DE DATOS EXTENDIDOS ===\n\n";

try {
    // Datos de personas para crear
    $personas = [
        [
            'rut' => '18.456.789-3',
            'nombre' => 'María',
            'apellido_p' => 'García',
            'apellido_m' => 'Rodríguez',
            'fecha_nac' => '1995-03-20',
            'sexo' => 'Femenino',
            'nacionalidad' => 'Chilena'
        ],
        [
            'rut' => '19.123.456-7',
            'nombre' => 'Carlos',
            'apellido_p' => 'López',
            'apellido_m' => 'Martínez',
            'fecha_nac' => '1988-07-10',
            'sexo' => 'Masculino',
            'nacionalidad' => 'Chilena'
        ],
        [
            'rut' => '20.789.012-5',
            'nombre' => 'Ana',
            'apellido_p' => 'Fernández',
            'apellido_m' => 'Silva',
            'fecha_nac' => '2000-11-25',
            'sexo' => 'Femenino',
            'nacionalidad' => 'Chilena'
        ],
        [
            'rut' => '21.345.678-9',
            'nombre' => 'Roberto',
            'apellido_p' => 'Díaz',
            'apellido_m' => 'Gómez',
            'fecha_nac' => '1992-05-12',
            'sexo' => 'Masculino',
            'nacionalidad' => 'Chilena'
        ],
        [
            'rut' => '22.901.234-1',
            'nombre' => 'Patricia',
            'apellido_p' => 'Torres',
            'apellido_m' => 'Vega',
            'fecha_nac' => '1993-09-08',
            'sexo' => 'Femenino',
            'nacionalidad' => 'Chilena'
        ]
    ];

    // Datos para postulaciones (combinaciones de datos)
    $postulacionDatos = [
        ['comunaid' => 1, 'nivel_id' => 1, 'profesion_id' => 1, 'disponibilidad' => 'part-time'],
        ['comunaid' => 2, 'nivel_id' => 2, 'profesion_id' => 2, 'disponibilidad' => 'full-time'],
        ['comunaid' => 3, 'nivel_id' => 3, 'profesion_id' => 3, 'disponibilidad' => 'inmediata'],
        ['comunaid' => 4, 'nivel_id' => 4, 'profesion_id' => 4, 'disponibilidad' => 'por_horas'],
        ['comunaid' => 5, 'nivel_id' => 5, 'profesion_id' => 5, 'disponibilidad' => 'full-time']
    ];

    // Insertar personas
    echo "Insertando personas...\n";
    $personasCreadas = [];

    foreach ($personas as $i => $persona) {
        // Verificar si ya existe
        $result = $conn->query("SELECT personaid FROM persona WHERE rut = '{$persona['rut']}'");
        
        if ($result->num_rows == 0) {
            $nombre = $persona['nombre'];
            $apellido_p = $persona['apellido_p'];
            $apellido_m = $persona['apellido_m'];
            $fecha_nac = $persona['fecha_nac'];
            $sexo = $persona['sexo'];
            $nacionalidad = $persona['nacionalidad'];
            $rut = $persona['rut'];
            
            $sql = "INSERT INTO persona (rut, nombre, apellido_p, apellido_m, fecha_nac, sexo, nacionalidad) 
                    VALUES ('$rut', '$nombre', '$apellido_p', '$apellido_m', '$fecha_nac', '$sexo', '$nacionalidad')";
            
            if ($conn->query($sql)) {
                $personaid = $conn->insert_id;
                $personasCreadas[$i] = $personaid;
                echo "✓ Persona $i creada: $nombre $apellido_p (ID: $personaid)\n";
            } else {
                echo "✗ Error creando persona $i: " . $conn->error . "\n";
            }
        } else {
            $row = $result->fetch_assoc();
            $personasCreadas[$i] = $row['personaid'];
            echo "→ Persona $i ya existe (ID: {$row['personaid']})\n";
        }
    }

    // Insertar postulaciones
    echo "\nInsertando postulaciones...\n";
    
    foreach ($personasCreadas as $idx => $personaid) {
        // Verificar que no tiene postulación
        $result = $conn->query("SELECT postulacionid FROM postulacion WHERE personaid = $personaid");
        
        if ($result->num_rows == 0) {
            $datos = $postulacionDatos[$idx];
            $comunaid = $datos['comunaid'];
            $nivel_id = $datos['nivel_id'];
            $profesion_id = $datos['profesion_id'];
            $disponibilidad = $datos['disponibilidad'];
            
            // Obtener datos de la persona para email y teléfono
            $persona_result = $conn->query("SELECT nombre, apellido_p FROM persona WHERE personaid = $personaid");
            $persona_row = $persona_result->fetch_assoc();
            $nombre = strtolower($persona_row['nombre']);
            $apellido = strtolower($persona_row['apellido_p']);
            
            $email = "{$nombre}.{$apellido}@example.com";
            $telefono = "+569" . str_pad(rand(10000000, 99999999), 8, '0', STR_PAD_LEFT);
            $direccion = "Calle Principal " . (($idx * 100) + 123);
            $anioEgreso = 2020 + $idx;
            
            $sql = "INSERT INTO postulacion (personaid, comunaid, nivel_eid, profesionid, correo, telefono, direccion, ano_egreso, disponibilidad) 
                    VALUES ($personaid, $comunaid, $nivel_id, $profesion_id, '$email', '$telefono', '$direccion', $anioEgreso, '$disponibilidad')";
            
            if ($conn->query($sql)) {
                $postulacionid = $conn->insert_id;
                echo "✓ Postulación creada para persona $idx (ID: $postulacionid)\n";
            } else {
                echo "✗ Error creando postulación para persona $idx: " . $conn->error . "\n";
            }
        } else {
            echo "→ Persona $idx ya tiene postulación\n";
        }
    }

    // Insertar documentos para las nuevas personas
    echo "\nInsertando documentos...\n";
    
    foreach ($personasCreadas as $idx => $personaid) {
        // Verificar documentos existentes
        $result = $conn->query("SELECT COUNT(*) as count FROM documento WHERE personaid = $personaid");
        $row = $result->fetch_assoc();
        
        if ($row['count'] == 0) {
            // Insertar CV
            $nombre_archivo = "cv_persona_{$idx}.pdf";
            $ruta_archivo = "uploads/" . $nombre_archivo;
            $nota = "CV de candidato " . ($idx + 1);
            
            $sql = "INSERT INTO documento (personaid, cat_id, nombre_archivo, ruta_archivo, nota) 
                    VALUES ($personaid, 1, '$nombre_archivo', '$ruta_archivo', '$nota')";
            
            if ($conn->query($sql)) {
                echo "✓ CV insertado para persona $idx\n";
            }
        }
    }

    // Resumen final
    echo "\n=== RESUMEN FINAL ===\n";
    
    $counts = [
        'persona' => "SELECT COUNT(*) FROM persona WHERE deleted_at IS NULL",
        'postulacion' => "SELECT COUNT(*) FROM postulacion WHERE deleted_at IS NULL",
        'documento' => "SELECT COUNT(*) FROM documento WHERE deleted_at IS NULL"
    ];

    foreach ($counts as $table => $query) {
        $result = $conn->query($query);
        $row = $result->fetch_row();
        echo "✓ Total en $table: " . $row[0] . "\n";
    }

    echo "\n✅ DATOS EXTENDIDOS INSERTADOS CORRECTAMENTE\n";

} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}

$conn->close();
?>
