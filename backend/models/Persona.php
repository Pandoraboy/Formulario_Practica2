<?php
require_once '../config/configDB.php';

class Persona {

    /**
     * CREAR PERSONA
     * Valida RUT formato y dígito verificador
     */
    public function create($data) {
        global $conn;

        $camposRequeridos = [
            'rut',
            'nombre',
            'apellidoP',
            'sexo',
            'nacionalidad'
        ];

        // Validar campos requeridos
        foreach ($camposRequeridos as $campo) {
            if (empty($data[$campo])) {
                throw new Exception("Campo requerido faltante: $campo");
            }
        }

        // Validar RUT
        if (!$this->validarRUT($data['rut'])) {
            throw new Exception("Formato de RUT inválido o dígito verificador incorrecto");
        }

        // Normalizar RUT (sin puntos ni guión)
        $rutNormalizado = str_replace(['.', '-'], '', $data['rut']);

        // Validar nombres (no vacíos, sin números)
        if (!preg_match('/^[a-záéíóúñA-ZÁÉÍÓÚÑ\s]+$/', $data['nombre'])) {
            throw new Exception("Nombre contiene caracteres inválidos");
        }

        if (!preg_match('/^[a-záéíóúñA-ZÁÉÍÓÚÑ\s]+$/', $data['apellidoP'])) {
            throw new Exception("Apellido paterno contiene caracteres inválidos");
        }

        if (!empty($data['apellidoM']) && !preg_match('/^[a-záéíóúñA-ZÁÉÍÓÚÑ\s]+$/', $data['apellidoM'])) {
            throw new Exception("Apellido materno contiene caracteres inválidos");
        }

        // Validar sexo (si está presente)
        if (!empty($data['sexo'])) {
            $sexosValidos = ['M', 'F', 'N', 'Masculino', 'Femenino', 'Prefiero no decirlo'];
            if (!in_array($data['sexo'], $sexosValidos)) {
                throw new Exception("Sexo inválido");
            }
        }

        // Validar correo (si está presente)
        if (!empty($data['correo'])) {
            if (!filter_var($data['correo'], FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Correo electrónico inválido");
            }
        }

        // Preparar variables para bind_param (no se puede usar ?? directamente)
        $apellidoM = $data['apellidoM'] ?? null;
        $fechaNac = $data['fechaNacimiento'] ?? null;

        $stmt = $conn->prepare("
            INSERT INTO persona (
                rut,
                nombre,
                apellido_p,
                apellido_m,
                fecha_nac,
                sexo,
                nacionalidad
            ) VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        if (!$stmt) {
            throw new Exception("Error en la consulta: " . $conn->error);
        }

        $stmt->bind_param(
            "sssssss",
            $rutNormalizado,
            $data['nombre'],
            $data['apellidoP'],
            $apellidoM,
            $fechaNac,
            $data['sexo'],
            $data['nacionalidad']
        );

        if (!$stmt->execute()) {
            if ($conn->errno === 1062) {
                throw new Exception("El RUT ya está registrado");
            }
            throw new Exception("Error al guardar persona: " . $stmt->error);
        }

        $id = $stmt->insert_id;
        $stmt->close();

        return $id;
    }

    /**
     * GET BY RUT (solo registros activos - excluye eliminados)
     */
    public function getByRut($rut) {
        global $conn;

        // Normalizar RUT: remover puntos y guiones, convertir a mayúsculas
        $rutNormalizado = preg_replace('/[^0-9kK]/i', '', $rut);
        $rutNormalizado = strtoupper($rutNormalizado);

        // Buscar primero por RUT normalizado (sin puntos ni guiones)
        $stmt = $conn->prepare("
            SELECT *
            FROM persona
            WHERE REPLACE(REPLACE(REPLACE(rut, '.', ''), '-', ''), ' ', '') = ? AND deleted_at IS NULL
            LIMIT 1
        ");

        if (!$stmt) {
            throw new Exception("Error en consulta getByRut");
        }

        $stmt->bind_param("s", $rutNormalizado);
        $stmt->execute();

        $result = $stmt->get_result();
        $persona = $result->fetch_assoc();

        $stmt->close();

        return $persona ?: null;
    }

    /**
     * GET ALL (solo registros activos - excluye eliminados)
     */
    public function getAll() {
        global $conn;

        $result = $conn->query("
            SELECT * 
            FROM persona 
            WHERE deleted_at IS NULL
            ORDER BY personaid DESC
        ");

        if (!$result) {
            throw new Exception("Error al obtener personas");
        }

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * GET BY ID (solo registros activos - excluye eliminados)
     */
    public function getById($id) {
        global $conn;

        $stmt = $conn->prepare("
            SELECT * 
            FROM persona 
            WHERE personaid = ? AND deleted_at IS NULL
        ");

        if (!$stmt) {
            throw new Exception("Error en consulta getById");
        }

        $stmt->bind_param("i", $id);
        $stmt->execute();

        $result = $stmt->get_result();
        $persona = $result->fetch_assoc();

        $stmt->close();

        return $persona;
    }

    /**
     * UPDATE - Actualizar datos de la persona
     */
    public function update($id, $data) {
        global $conn;

        if (!$id) {
            throw new Exception("ID de persona requerido");
        }

        // Verificar que existe
        $persona = $this->getById($id);
        if (!$persona) {
            throw new Exception("Persona no encontrada");
        }

        // Validar nombres si están presentes
        if (!empty($data['nombre']) && !preg_match('/^[a-záéíóúñA-ZÁÉÍÓÚÑ\s]+$/', $data['nombre'])) {
            throw new Exception("Nombre contiene caracteres inválidos");
        }

        if (!empty($data['apellidoP']) && !preg_match('/^[a-záéíóúñA-ZÁÉÍÓÚÑ\s]+$/', $data['apellidoP'])) {
            throw new Exception("Apellido paterno contiene caracteres inválidos");
        }

        if (!empty($data['apellidoM']) && !preg_match('/^[a-záéíóúñA-ZÁÉÍÓÚÑ\s]+$/', $data['apellidoM'])) {
            throw new Exception("Apellido materno contiene caracteres inválidos");
        }

        $stmt = $conn->prepare("
            UPDATE persona 
            SET nombre = ?,
                apellido_p = ?,
                apellido_m = ?,
                sexo = ?,
                nacionalidad = ?,
                updated_at = NOW()
            WHERE personaid = ?
        ");

        if (!$stmt) {
            throw new Exception("Error en consulta update: " . $conn->error);
        }

        $stmt->bind_param(
            "sssssi",
            $data['nombre'],
            $data['apellidoP'],
            $data['apellidoM'],
            $data['sexo'],
            $data['nacionalidad'],
            $id
        );

        if (!$stmt->execute()) {
            throw new Exception("Error al actualizar persona: " . $stmt->error);
        }

        $stmt->close();

        return true;
    }

    /**
     * DELETE (SOFT DELETE - marca como eliminado sin borrar físicamente)
     */
    public function delete($id) {
        global $conn;

        if (!$id) {
            throw new Exception("ID de persona requerido");
        }

        // Verificar que existe
        $persona = $this->getById($id);
        if (!$persona) {
            throw new Exception("Persona no encontrada");
        }

        $stmt = $conn->prepare("
            UPDATE persona 
            SET deleted_at = NOW() 
            WHERE personaid = ?
        ");

        if (!$stmt) {
            throw new Exception("Error en consulta delete: " . $conn->error);
        }

        $stmt->bind_param("i", $id);

        if (!$stmt->execute()) {
            throw new Exception("Error al eliminar persona: " . $stmt->error);
        }

        $stmt->close();

        return true;
    }

    /**
     * VALIDACIÓN RUT (incluyendo dígito verificador)
     */
    private function validarRUT($rut) {
        $rut = str_replace(['.', '-'], '', $rut);

        if (strlen($rut) < 8 || strlen($rut) > 9) {
            return false;
        }

        if (!is_numeric(substr($rut, 0, -1))) {
            return false;
        }

        // Validar dígito verificador
        $num = (int)substr($rut, 0, -1);
        $dvCorrecto = $this->dvCalc($num);
        $dvIngresado = strtoupper(substr($rut, -1));

        if ($dvCorrecto !== $dvIngresado) {
            return false;
        }

        return true;
    }

    /**
     * CALCULAR DÍGITO VERIFICADOR (algoritmo chileno)
     */
    private function dvCalc($n) {
        $M = 0;
        $S = 1;
        while ($n) {
            $S = ($S + $n % 10 * (9 - $M++ % 6)) % 11;
            $n = intdiv($n, 10);
        }
        return $S ? (string)($S - 1) : 'K';
    }
}