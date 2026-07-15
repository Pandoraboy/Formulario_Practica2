<?php
require_once '../config/configDB.php';

class NivelEducacional {

    /**
     * GET ALL (solo registros activos - excluye eliminados)
     */
    public function getAll() {
        global $conn;

        $result = $conn->query("
            SELECT * 
            FROM nivel_educacional 
            WHERE deleted_at IS NULL
            ORDER BY nivel_eid DESC
        ");

        if (!$result) {
            throw new Exception("Error al obtener niveles educacionales");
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
            FROM nivel_educacional 
            WHERE nivel_eid = ? AND deleted_at IS NULL
        ");

        if (!$stmt) {
            throw new Exception("Error en consulta getById");
        }

        $stmt->bind_param("i", $id);
        $stmt->execute();

        $result = $stmt->get_result();
        $nivel = $result->fetch_assoc();

        $stmt->close();

        return $nivel;
    }

    /**
     * CREATE
     */
    public function create($data) {
        global $conn;

        if (empty($data['nombre'])) {
            throw new Exception("Nombre de nivel educacional es requerido");
        }

        $stmt = $conn->prepare("
            INSERT INTO nivel_educacional (nombre) 
            VALUES (?)
        ");

        if (!$stmt) {
            throw new Exception("Error en la consulta");
        }

        $stmt->bind_param("s", $data['nombre']);

        if (!$stmt->execute()) {
            throw new Exception("Error al crear nivel educacional");
        }

        $id = $stmt->insert_id;
        $stmt->close();

        return $id;
    }

    /**
     * UPDATE
     */
    public function update($id, $data) {
        global $conn;

        if (empty($data['nombre'])) {
            throw new Exception("Nombre de nivel educacional es requerido");
        }

        $stmt = $conn->prepare("
            UPDATE nivel_educacional 
            SET nombre = ?, updated_at = NOW() 
            WHERE nivel_eid = ?
        ");

        if (!$stmt) {
            throw new Exception("Error en la consulta");
        }

        $stmt->bind_param("si", $data['nombre'], $id);

        if (!$stmt->execute()) {
            throw new Exception("Error al actualizar nivel educacional");
        }

        $stmt->close();

        return true;
    }

    /**
     * DELETE (SOFT DELETE - marca como eliminado sin borrar)
     */
    public function delete($id) {
        global $conn;

        $stmt = $conn->prepare("
            UPDATE nivel_educacional 
            SET deleted_at = NOW() 
            WHERE nivel_eid = ?
        ");

        if (!$stmt) {
            throw new Exception("Error en la consulta");
        }

        $stmt->bind_param("i", $id);

        if (!$stmt->execute()) {
            throw new Exception("Error al eliminar nivel educacional");
        }

        $stmt->close();

        return true;
    }
}
