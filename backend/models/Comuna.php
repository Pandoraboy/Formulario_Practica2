<?php
require_once '../config/configDB.php';

class Comuna {

    /**
     * GET ALL (solo registros activos - excluye eliminados)
     */
    public function getAll() {
        global $conn;

        $result = $conn->query("
            SELECT * 
            FROM comuna 
            WHERE deleted_at IS NULL
            ORDER BY comunaid DESC
        ");

        if (!$result) {
            throw new Exception("Error al obtener comunas");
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
            FROM comuna 
            WHERE comunaid = ? AND deleted_at IS NULL
        ");

        if (!$stmt) {
            throw new Exception("Error en consulta getById");
        }

        $stmt->bind_param("i", $id);
        $stmt->execute();

        $result = $stmt->get_result();
        $comuna = $result->fetch_assoc();

        $stmt->close();

        return $comuna;
    }

    /**
     * GET BY PROVINCIA (todas las comunas de una provincia activa)
     */
    public function getByProvincia($provinciaid) {
        global $conn;

        $stmt = $conn->prepare("
            SELECT * 
            FROM comuna 
            WHERE provinciaid = ? AND deleted_at IS NULL
            ORDER BY nombre ASC
        ");

        if (!$stmt) {
            throw new Exception("Error en consulta getByProvincia");
        }

        $stmt->bind_param("i", $provinciaid);
        $stmt->execute();

        $result = $stmt->get_result();
        $comunas = $result->fetch_all(MYSQLI_ASSOC);

        $stmt->close();

        return $comunas ?? [];
    }

    /**
     * CREATE
     */
    public function create($data) {
        global $conn;

        if (empty($data['nombre'])) {
            throw new Exception("Nombre de comuna es requerido");
        }

        if (empty($data['provinciaid'])) {
            throw new Exception("Provincia ID es requerido");
        }

        // Validar que la provincia existe y está activa
        $stmt = $conn->prepare("
            SELECT provinciaid FROM provincia 
            WHERE provinciaid = ? AND deleted_at IS NULL
        ");

        if (!$stmt) {
            throw new Exception("Error al validar provincia");
        }

        $stmt->bind_param("i", $data['provinciaid']);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            throw new Exception("La provincia especificada no existe o está eliminada");
        }

        $stmt->close();

        // Insertar comuna
        $stmt = $conn->prepare("
            INSERT INTO comuna (nombre, provinciaid) 
            VALUES (?, ?)
        ");

        if (!$stmt) {
            throw new Exception("Error en la consulta");
        }

        $stmt->bind_param("si", $data['nombre'], $data['provinciaid']);

        if (!$stmt->execute()) {
            throw new Exception("Error al crear comuna");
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
            throw new Exception("Nombre de comuna es requerido");
        }

        if (empty($data['provinciaid'])) {
            throw new Exception("Provincia ID es requerido");
        }

        // Validar que la provincia existe y está activa
        $stmt = $conn->prepare("
            SELECT provinciaid FROM provincia 
            WHERE provinciaid = ? AND deleted_at IS NULL
        ");

        if (!$stmt) {
            throw new Exception("Error al validar provincia");
        }

        $stmt->bind_param("i", $data['provinciaid']);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            throw new Exception("La provincia especificada no existe o está eliminada");
        }

        $stmt->close();

        // Actualizar comuna
        $stmt = $conn->prepare("
            UPDATE comuna 
            SET nombre = ?, provinciaid = ?, updated_at = NOW() 
            WHERE comunaid = ?
        ");

        if (!$stmt) {
            throw new Exception("Error en la consulta");
        }

        $stmt->bind_param("sii", $data['nombre'], $data['provinciaid'], $id);

        if (!$stmt->execute()) {
            throw new Exception("Error al actualizar comuna");
        }

        $stmt->close();

        return true;
    }

    /**
     * DELETE (SOFT DELETE)
     */
    public function delete($id) {
        global $conn;

        $stmt = $conn->prepare("
            UPDATE comuna 
            SET deleted_at = NOW() 
            WHERE comunaid = ?
        ");

        if (!$stmt) {
            throw new Exception("Error en la consulta");
        }

        $stmt->bind_param("i", $id);

        if (!$stmt->execute()) {
            throw new Exception("Error al eliminar comuna");
        }

        $stmt->close();

        return true;
    }
}
