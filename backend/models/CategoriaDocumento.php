<?php
require_once '../config/configDB.php';

class CategoriaDocumento {

    /**
     * GET ALL - Obtener todas las categorías
     */
    public function getAll() {
        global $conn;

        $result = $conn->query("SELECT cat_id, nombre FROM categoria_doc ORDER BY nombre");
        
        if (!$result) {
            throw new Exception("Error al obtener categorías: " . $conn->error);
        }

        $categorias = [];
        while ($row = $result->fetch_assoc()) {
            $categorias[] = $row;
        }

        return $categorias;
    }

    /**
     * GET BY ID - Obtener una categoría por ID
     */
    public function getById($catId) {
        global $conn;

        $stmt = $conn->prepare("SELECT cat_id, nombre FROM categoria_doc WHERE cat_id = ?");
        
        if (!$stmt) {
            throw new Exception("Error en la consulta: " . $conn->error);
        }

        $stmt->bind_param("i", $catId);
        $stmt->execute();
        $result = $stmt->get_result();
        $categoria = $result->fetch_assoc();
        $stmt->close();

        return $categoria;
    }

    /**
     * CREATE - Crear una nueva categoría
     */
    public function create($data) {
        global $conn;

        if (empty($data['nombre'])) {
            throw new Exception("Nombre de categoría es requerido");
        }

        $nombre = trim($data['nombre']);

        if (strlen($nombre) < 3) {
            throw new Exception("El nombre debe tener al menos 3 caracteres");
        }

        if (strlen($nombre) > 100) {
            throw new Exception("El nombre no puede exceder 100 caracteres");
        }

        // Verificar que no exista duplicada
        $stmt = $conn->prepare("SELECT cat_id FROM categoria_doc WHERE LOWER(nombre) = LOWER(?)");
        $stmt->bind_param("s", $nombre);
        $stmt->execute();

        if ($stmt->get_result()->num_rows > 0) {
            throw new Exception("La categoría ya existe");
        }
        $stmt->close();

        $stmt = $conn->prepare("INSERT INTO categoria_doc (nombre) VALUES (?)");
        
        if (!$stmt) {
            throw new Exception("Error en la consulta: " . $conn->error);
        }

        $stmt->bind_param("s", $nombre);
        
        if (!$stmt->execute()) {
            throw new Exception("Error al crear categoría: " . $stmt->error);
        }

        $id = $stmt->insert_id;
        $stmt->close();

        return $id;
    }

    /**
     * UPDATE - Actualizar una categoría
     */
    public function update($id, $data) {
        global $conn;

        if (!$id) {
            throw new Exception("ID de categoría requerido");
        }

        if (empty($data['nombre'])) {
            throw new Exception("Nombre de categoría es requerido");
        }

        $nombre = trim($data['nombre']);

        if (strlen($nombre) < 3) {
            throw new Exception("El nombre debe tener al menos 3 caracteres");
        }

        if (strlen($nombre) > 100) {
            throw new Exception("El nombre no puede exceder 100 caracteres");
        }

        // Verificar que existe
        $categoria = $this->getById($id);
        if (!$categoria) {
            throw new Exception("Categoría no encontrada");
        }

        // Verificar que no hay duplicada (excepto la actual)
        $stmt = $conn->prepare("SELECT cat_id FROM categoria_doc WHERE LOWER(nombre) = LOWER(?) AND cat_id != ?");
        $stmt->bind_param("si", $nombre, $id);
        $stmt->execute();

        if ($stmt->get_result()->num_rows > 0) {
            throw new Exception("Ya existe otra categoría con ese nombre");
        }
        $stmt->close();

        $stmt = $conn->prepare("UPDATE categoria_doc SET nombre = ? WHERE cat_id = ?");
        
        if (!$stmt) {
            throw new Exception("Error en la consulta: " . $conn->error);
        }

        $stmt->bind_param("si", $nombre, $id);
        
        if (!$stmt->execute()) {
            throw new Exception("Error al actualizar categoría: " . $stmt->error);
        }

        $stmt->close();
        return true;
    }

    /**
     * DELETE - Eliminar una categoría (si no tiene documentos asociados)
     */
    public function delete($id) {
        global $conn;

        if (!$id) {
            throw new Exception("ID de categoría requerido");
        }

        // Verificar que existe
        $categoria = $this->getById($id);
        if (!$categoria) {
            throw new Exception("Categoría no encontrada");
        }

        // Verificar que no tiene documentos asociados
        $stmt = $conn->prepare("SELECT documentoid FROM documento WHERE cat_id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();

        if ($stmt->get_result()->num_rows > 0) {
            throw new Exception("No se puede eliminar la categoría porque tiene documentos asociados");
        }
        $stmt->close();

        $stmt = $conn->prepare("DELETE FROM categoria_doc WHERE cat_id = ?");
        
        if (!$stmt) {
            throw new Exception("Error en la consulta: " . $conn->error);
        }

        $stmt->bind_param("i", $id);
        
        if (!$stmt->execute()) {
            throw new Exception("Error al eliminar categoría: " . $stmt->error);
        }

        $stmt->close();
        return true;
    }
}
