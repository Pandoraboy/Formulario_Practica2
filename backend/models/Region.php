<?php
require_once '../config/configDB.php';

class Region {

    /**
     * GET ALL (solo registros activos - excluye eliminados)
     */
    public function getAll() {
        global $conn;

        $result = $conn->query("
            SELECT * 
            FROM region 
            WHERE deleted_at IS NULL
            ORDER BY regionid DESC
        ");

        if (!$result) {
            throw new Exception("Error al obtener regiones");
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
            FROM region 
            WHERE regionid = ? AND deleted_at IS NULL
        ");

        if (!$stmt) {
            throw new Exception("Error en consulta getById");
        }

        $stmt->bind_param("i", $id);
        $stmt->execute();

        $result = $stmt->get_result();
        $region = $result->fetch_assoc();

        $stmt->close();

        return $region;
    }

    /**
     * CREATE
     */
    public function create($data) {
        global $conn;

        if (empty($data['nombre'])) {
            throw new Exception("Nombre de región es requerido");
        }

        $stmt = $conn->prepare("
            INSERT INTO region (nombre) 
            VALUES (?)
        ");

        if (!$stmt) {
            throw new Exception("Error en la consulta");
        }

        $stmt->bind_param("s", $data['nombre']);

        if (!$stmt->execute()) {
            throw new Exception("Error al crear región");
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
            throw new Exception("Nombre de región es requerido");
        }

        $stmt = $conn->prepare("
            UPDATE region 
            SET nombre = ?, updated_at = NOW() 
            WHERE regionid = ?
        ");

        if (!$stmt) {
            throw new Exception("Error en la consulta");
        }

        $stmt->bind_param("si", $data['nombre'], $id);

        if (!$stmt->execute()) {
            throw new Exception("Error al actualizar región");
        }

        $stmt->close();

        return true;
    }

    /**
     * DELETE (SOFT DELETE - marca como eliminado sin borrar)
     * Verifica que no haya provincias asociadas activas
     */
    public function delete($id) {
        global $conn;

        // Verificar que no haya provincias activas asociadas
        $stmt = $conn->prepare("
            SELECT COUNT(*) as count 
            FROM provincia 
            WHERE regionid = ? AND deleted_at IS NULL
        ");

        if (!$stmt) {
            throw new Exception("Error al verificar provincias");
        }

        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();

        if ($row['count'] > 0) {
            throw new Exception("No se puede eliminar la región porque tiene provincias asociadas");
        }

        // Realizar soft delete
        $stmt = $conn->prepare("
            UPDATE region 
            SET deleted_at = NOW() 
            WHERE regionid = ?
        ");

        if (!$stmt) {
            throw new Exception("Error en la consulta");
        }

        $stmt->bind_param("i", $id);

        if (!$stmt->execute()) {
            throw new Exception("Error al eliminar región");
        }

        $stmt->close();

        return true;
    }
}
