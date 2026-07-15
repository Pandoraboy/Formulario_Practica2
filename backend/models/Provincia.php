<?php
require_once '../config/configDB.php';

class Provincia {

    /**
     * GET ALL (solo registros activos - excluye eliminados)
     */
    public function getAll() {
        global $conn;

        $result = $conn->query("
            SELECT * 
            FROM provincia 
            WHERE deleted_at IS NULL
            ORDER BY provinciaid DESC
        ");

        if (!$result) {
            throw new Exception("Error al obtener provincias");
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
            FROM provincia 
            WHERE provinciaid = ? AND deleted_at IS NULL
        ");

        if (!$stmt) {
            throw new Exception("Error en consulta getById");
        }

        $stmt->bind_param("i", $id);
        $stmt->execute();

        $result = $stmt->get_result();
        $provincia = $result->fetch_assoc();

        $stmt->close();

        return $provincia;
    }

    /**
     * GET BY REGION (todas las provincias de una región activa)
     */
    public function getByRegion($regionid) {
        global $conn;

        $stmt = $conn->prepare("
            SELECT * 
            FROM provincia 
            WHERE regionid = ? AND deleted_at IS NULL
            ORDER BY nombre ASC
        ");

        if (!$stmt) {
            throw new Exception("Error en consulta getByRegion");
        }

        $stmt->bind_param("i", $regionid);
        $stmt->execute();

        $result = $stmt->get_result();
        $provincias = $result->fetch_all(MYSQLI_ASSOC);

        $stmt->close();

        return $provincias ?? [];
    }

    /**
     * CREATE
     */
    public function create($data) {
        global $conn;

        if (empty($data['nombre'])) {
            throw new Exception("Nombre de provincia es requerido");
        }

        if (empty($data['regionid'])) {
            throw new Exception("Region ID es requerido");
        }

        // Validar que la región existe y está activa
        $stmt = $conn->prepare("
            SELECT regionid FROM region 
            WHERE regionid = ? AND deleted_at IS NULL
        ");

        if (!$stmt) {
            throw new Exception("Error al validar región");
        }

        $stmt->bind_param("i", $data['regionid']);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            throw new Exception("La región especificada no existe o está eliminada");
        }

        $stmt->close();

        // Insertar provincia
        $stmt = $conn->prepare("
            INSERT INTO provincia (nombre, regionid) 
            VALUES (?, ?)
        ");

        if (!$stmt) {
            throw new Exception("Error en la consulta");
        }

        $stmt->bind_param("si", $data['nombre'], $data['regionid']);

        if (!$stmt->execute()) {
            throw new Exception("Error al crear provincia");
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
            throw new Exception("Nombre de provincia es requerido");
        }

        if (empty($data['regionid'])) {
            throw new Exception("Region ID es requerido");
        }

        // Validar que la región existe y está activa
        $stmt = $conn->prepare("
            SELECT regionid FROM region 
            WHERE regionid = ? AND deleted_at IS NULL
        ");

        if (!$stmt) {
            throw new Exception("Error al validar región");
        }

        $stmt->bind_param("i", $data['regionid']);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            throw new Exception("La región especificada no existe o está eliminada");
        }

        $stmt->close();

        // Actualizar provincia
        $stmt = $conn->prepare("
            UPDATE provincia 
            SET nombre = ?, regionid = ?, updated_at = NOW() 
            WHERE provinciaid = ?
        ");

        if (!$stmt) {
            throw new Exception("Error en la consulta");
        }

        $stmt->bind_param("sii", $data['nombre'], $data['regionid'], $id);

        if (!$stmt->execute()) {
            throw new Exception("Error al actualizar provincia");
        }

        $stmt->close();

        return true;
    }

    /**
     * DELETE (SOFT DELETE - marca como eliminado sin borrar)
     * Verifica que no haya comunas asociadas activas
     */
    public function delete($id) {
        global $conn;

        // Verificar que no haya comunas activas asociadas
        $stmt = $conn->prepare("
            SELECT COUNT(*) as count 
            FROM comuna 
            WHERE provinciaid = ? AND deleted_at IS NULL
        ");

        if (!$stmt) {
            throw new Exception("Error al verificar comunas");
        }

        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();

        if ($row['count'] > 0) {
            throw new Exception("No se puede eliminar la provincia porque tiene comunas asociadas");
        }

        // Realizar soft delete
        $stmt = $conn->prepare("
            UPDATE provincia 
            SET deleted_at = NOW() 
            WHERE provinciaid = ?
        ");

        if (!$stmt) {
            throw new Exception("Error en la consulta");
        }

        $stmt->bind_param("i", $id);

        if (!$stmt->execute()) {
            throw new Exception("Error al eliminar provincia");
        }

        $stmt->close();

        return true;
    }
}
