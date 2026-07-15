<?php
require_once '../config/configDB.php';

class Postulacion {

    private $disponibilidadesValidas = [
        'inmediata',
        'part-time',
        'full-time',
        'por_horas',
        'no_disponible'
    ];

    private $horariosValidos = [
        'diurno',
        'c_turno',
        'nocturno'
    ];

    /**
     * CREAR POSTULACIÓN
     * Valida integridad referencial y datos antes de insertar
     */
    public function create($personaid, $data) {
        global $conn;

        if (empty($personaid)) {
            throw new Exception("ID de persona requerido");
        }

        // CONVERTIR STRINGS A INTEGERS (FormData envía todo como strings)
        // y crear variables locales para bind_param (que usa referencias)
        $bind_personaid = (int)$personaid;
        $bind_comunaid = (int)$data['comunaid'];
        $bind_profesionid = (int)$data['profesionid'];
        $bind_nivel_eid = !empty($data['nivel_eid']) ? (int)$data['nivel_eid'] : null;
        $bind_correo = (string)$data['correo'];
        $bind_telefono = (string)$data['telefono'];
        $bind_direccion = (string)$data['direccion'];
        $bind_ano_egreso = (int)$data['ano_egreso'];
        $bind_disponibilidad = (string)$data['disponibilidad'];
        $bind_horario = (string)($data['horario'] ?? 'diurno');

        // DEBUG: Log qué recibe create()
        error_log("=== MODEL CREATE() RECIBE ===");
        error_log("  direccion: " . var_export($data['direccion'] ?? 'KEY NO EXISTE', true));
        error_log("  direccion tipo: " . gettype($data['direccion'] ?? null));
        error_log("  correo: " . var_export($data['correo'] ?? 'KEY NO EXISTE', true));
        error_log("  correo tipo: " . gettype($data['correo'] ?? null));
        error_log("  telefono: " . var_export($data['telefono'] ?? 'KEY NO EXISTE', true));
        error_log("  telefono tipo: " . gettype($data['telefono'] ?? null));
        error_log("  DATA KEYS: " . implode(", ", array_keys($data)));
        error_log("===========================");

        // Verificar que la persona existe
        $stmt = $conn->prepare("SELECT personaid FROM persona WHERE personaid = ? AND deleted_at IS NULL");
        $stmt->bind_param("i", $personaid);
        $stmt->execute();
        
        if ($stmt->get_result()->num_rows === 0) {
            throw new Exception("La persona especificada no existe");
        }
        $stmt->close();

        // Validar todos los datos
        $this->validarDatos($data, true);

        // Construir inserción
        $stmt = $conn->prepare("
            INSERT INTO postulacion (
                personaid,
                comunaid,
                profesionid,
                nivel_eid,
                correo,
                telefono,
                direccion,
                ano_egreso,
                disponibilidad,
                horario,
                fecha_postulacion
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");

        if (!$stmt) {
            throw new Exception("Error en la consulta de inserción: " . $conn->error);
        }

        error_log("=== ANTES DE BIND_PARAM ===");
        error_log("personaid: " . var_export($bind_personaid, true) . " (tipo: " . gettype($bind_personaid) . ")");
        error_log("comunaid: " . var_export($bind_comunaid, true) . " (tipo: " . gettype($bind_comunaid) . ")");
        error_log("profesionid: " . var_export($bind_profesionid, true) . " (tipo: " . gettype($bind_profesionid) . ")");
        error_log("correo: " . var_export($bind_correo, true) . " (tipo: " . gettype($bind_correo) . ")");
        error_log("telefono: " . var_export($bind_telefono, true) . " (tipo: " . gettype($bind_telefono) . ")");
        error_log("direccion: " . var_export($bind_direccion, true) . " (tipo: " . gettype($bind_direccion) . ")");
        error_log("ano_egreso: " . var_export($bind_ano_egreso, true) . " (tipo: " . gettype($bind_ano_egreso) . ")");
        error_log("disponibilidad: " . var_export($bind_disponibilidad, true) . " (tipo: " . gettype($bind_disponibilidad) . ")");
        error_log("Type string: 'iiiiissis' (9 chars para 9 params)");
        error_log("========================");

        $stmt->bind_param(
            "iiiisssiss",
            $bind_personaid,
            $bind_comunaid,
            $bind_profesionid,
            $bind_nivel_eid,
            $bind_correo,
            $bind_telefono,
            $bind_direccion,
            $bind_ano_egreso,
            $bind_disponibilidad,
            $bind_horario
        );

        if (!$stmt->execute()) {
            error_log("ERROR en execute: " . $stmt->error);
            throw new Exception("Error al crear postulación: " . $stmt->error);
        }

        error_log("=== DESPUÉS DE EXECUTE ===");
        error_log("Insert ID: " . $stmt->insert_id);
        error_log("Affected Rows: " . $stmt->affected_rows);
        error_log("==========================");

        $id = $stmt->insert_id;
        $stmt->close();

        return $id;
    }

    /**
     * ACTUALIZAR POSTULACIÓN
     */
    public function update($id, $data) {
        global $conn;

        if (!$id) {
            throw new Exception("ID de postulación requerido");
        }

        // Verificar que existe
        $postulacion = $this->getById($id);
        if (!$postulacion) {
            throw new Exception("Postulación no encontrada");
        }

        // Validar datos (no requiere todos en actualización)
        $this->validarDatos($data, false);

        $stmt = $conn->prepare("
            UPDATE postulacion SET
                comunaid = ?,
                profesionid = ?,
                correo = ?,
                telefono = ?,
                direccion = ?,
                ano_egreso = ?,
                disponibilidad = ?,
                horario = ?,
                updated_at = NOW()
            WHERE postulacionid = ?
        ");

        if (!$stmt) {
            throw new Exception("Error en la consulta de actualización: " . $conn->error);
        }

        $stmt->bind_param(
            "iissssis",
            $data['comunaid'],
            $data['profesionid'],
            $data['correo'],
            $data['telefono'],
            $data['direccion'],
            $data['ano_egreso'],
            $data['disponibilidad'],
            $data['horario'],
            $id
        );

        if (!$stmt->execute()) {
            throw new Exception("Error al actualizar postulación: " . $stmt->error);
        }

        $stmt->close();
        return true;
    }

    /**
     * ELIMINAR (SOFT DELETE - marca como eliminado sin borrar)
     */
    public function delete($id) {
        global $conn;

        $stmt = $conn->prepare("
            UPDATE postulacion 
            SET deleted_at = NOW() 
            WHERE postulacionid = ?
        ");
        $stmt->bind_param("i", $id);

        if (!$stmt->execute()) {
            throw new Exception("Error al eliminar postulación");
        }

        $stmt->close();
        return true;
    }

    /**
     * GET ALL (solo registros activos - excluye eliminados)
     */
    public function getAll() {
        global $conn;

        $result = $conn->query("
            SELECT * 
            FROM postulacion 
            WHERE deleted_at IS NULL
            ORDER BY postulacionid DESC
        ");

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * GET BY ID (solo registros activos - excluye eliminados)
     */
    public function getById($id) {
        global $conn;

        $stmt = $conn->prepare("
            SELECT * 
            FROM postulacion 
            WHERE postulacionid = ? AND deleted_at IS NULL
        ");

        $stmt->bind_param("i", $id);
        $stmt->execute();

        $result = $stmt->get_result();
        $stmt->close();

        return $result->fetch_assoc();
    }

    /**
     * GET BY PERSONA (solo registros activos - excluye eliminados)
     */
    public function getByPersona($personaid) {
        global $conn;

        $stmt = $conn->prepare("
            SELECT * 
            FROM postulacion 
            WHERE personaid = ? AND deleted_at IS NULL
        ");

        $stmt->bind_param("i", $personaid);
        $stmt->execute();

        $result = $stmt->get_result();
        $stmt->close();

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * VALIDACIÓN CENTRAL DE DATOS
     * @param $data array Datos a validar
     * @param $requeridos bool Si true, todos los campos deben estar presentes
     */
    private function validarDatos($data, $requeridos = true) {
        $camposRequeridos = [
            'comunaid',
            'profesionid',
            'correo',
            'disponibilidad'
        ];

        // Validar campos requeridos si aplica
        if ($requeridos) {
            foreach ($camposRequeridos as $campo) {
                if (empty($data[$campo])) {
                    throw new Exception("Campo requerido faltante: $campo");
                }
            }
        }

        // Validar correo si está presente
        if (!empty($data['correo'])) {
            if (!filter_var($data['correo'], FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Email inválido");
            }
        }

        // Validar disponibilidad si está presente
        if (!empty($data['disponibilidad'])) {
            if (!in_array($data['disponibilidad'], $this->disponibilidadesValidas)) {
                throw new Exception("Disponibilidad inválida. Valores válidos: " . implode(', ', $this->disponibilidadesValidas));
            }
        }

        // Validar horario si está presente
        if (!empty($data['horario'])) {
            if (!in_array($data['horario'], $this->horariosValidos)) {
                throw new Exception("Horario inválido. Valores válidos: " . implode(', ', $this->horariosValidos));
            }
        }

        // Validar integridad referencial
        if (!empty($data['comunaid'])) {
            $this->validarFK('comuna', 'comunaid', $data['comunaid']);
        }

        if (!empty($data['profesionid'])) {
            $this->validarFK('profesion', 'profesionid', $data['profesionid']);
        }

        if (!empty($data['nivel_eid'])) {
            $this->validarFK('nivel_educacional', 'nivel_eid', $data['nivel_eid']);
        }

        // Validar año de egreso si está presente
        if (!empty($data['ano_egreso'])) {
            $anio = (int)$data['ano_egreso'];
            $anioActual = (int)date('Y');
            
            if ($anio < 1900 || $anio > $anioActual) {
                throw new Exception("Año de egreso inválido (debe estar entre 1900 y $anioActual)");
            }
        }
    }

    /**
     * EXISTE POSTULACIÓN
     */
    private function existePostulacionPorPersona($personaid) {
        global $conn;

        $stmt = $conn->prepare("
            SELECT postulacionid 
            FROM postulacion 
            WHERE personaid = ?
        ");

        $stmt->bind_param("i", $personaid);
        $stmt->execute();

        $res = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return !empty($res);
    }

    /**
     * VALIDACIÓN DE CLAVE FORÁNEA
     * Verifica que el ID existe en la tabla referenciada
     */
    private function validarFK($tabla, $columna, $id) {
        global $conn;

        $stmt = $conn->prepare("
            SELECT $columna 
            FROM $tabla 
            WHERE $columna = ? AND deleted_at IS NULL
        ");

        if (!$stmt) {
            throw new Exception("Error al validar FK: " . $conn->error);
        }

        $stmt->bind_param("i", $id);
        $stmt->execute();

        $result = $stmt->get_result();
        $existe = $result->num_rows > 0;
        $stmt->close();

        if (!$existe) {
            throw new Exception("El ID especificado no existe en la tabla $tabla");
        }
    }
}