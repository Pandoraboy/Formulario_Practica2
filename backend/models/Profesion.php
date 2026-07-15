<?php
require_once '../config/configDB.php';

class Profesion {

    /**
     * GET ALL (solo registros activos - excluye eliminados)
     */
    public function getAll() {
        global $conn;

        $result = $conn->query("
            SELECT * 
            FROM profesion 
            WHERE deleted_at IS NULL
            ORDER BY profesionid DESC
        ");

        if (!$result) {
            throw new Exception("Error al obtener profesiones");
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
            FROM profesion 
            WHERE profesionid = ? AND deleted_at IS NULL
        ");

        if (!$stmt) {
            throw new Exception("Error en consulta getById");
        }

        $stmt->bind_param("i", $id);
        $stmt->execute();

        $result = $stmt->get_result();
        $profesion = $result->fetch_assoc();

        $stmt->close();

        return $profesion;
    }

    /**
     * GET BY NIVEL EDUCACIONAL (obtiene profesiones de un nivel específico)
     */
    public function getByNivel($nivel_eid) {
        global $conn;

        $stmt = $conn->prepare("
            SELECT * 
            FROM profesion 
            WHERE nivel_eid = ? AND deleted_at IS NULL
            ORDER BY nombre ASC
        ");

        if (!$stmt) {
            throw new Exception("Error en consulta getByNivel");
        }

        $stmt->bind_param("i", $nivel_eid);
        $stmt->execute();

        $result = $stmt->get_result();
        $profesiones = $result->fetch_all(MYSQLI_ASSOC);

        $stmt->close();

        return $profesiones;
    }

    /**
     * CREATE
     */
    public function create($data) {
        global $conn;

        if (empty($data['nombre'])) {
            throw new Exception("Nombre de profesión es requerido");
        }

        $stmt = $conn->prepare("
            INSERT INTO profesion (nombre) 
            VALUES (?)
        ");

        if (!$stmt) {
            throw new Exception("Error en la consulta");
        }

        $stmt->bind_param("s", $data['nombre']);

        if (!$stmt->execute()) {
            throw new Exception("Error al crear profesión");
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
            throw new Exception("Nombre de profesión es requerido");
        }

        $stmt = $conn->prepare("
            UPDATE profesion 
            SET nombre = ?, updated_at = NOW() 
            WHERE profesionid = ?
        ");

        if (!$stmt) {
            throw new Exception("Error en la consulta");
        }

        $stmt->bind_param("si", $data['nombre'], $id);

        if (!$stmt->execute()) {
            throw new Exception("Error al actualizar profesión");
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
            UPDATE profesion 
            SET deleted_at = NOW() 
            WHERE profesionid = ?
        ");

        if (!$stmt) {
            throw new Exception("Error en la consulta");
        }

        $stmt->bind_param("i", $id);

        if (!$stmt->execute()) {
            throw new Exception("Error al eliminar profesión");
        }

        $stmt->close();

        return true;
    }
}
