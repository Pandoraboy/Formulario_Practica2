<?php
require_once '../config/configDB.php';
require_once '../models/CategoriaDocumento.php';

class CategoriaDocumentoController {

    /**
     * INDEX - Listar todas las categorías
     */
    public function index() {
        try {
            $model = new CategoriaDocumento();
            $data = $model->getAll();
            
            return [
                'status' => 'success',
                'data' => $data ?? [],
                'count' => count($data ?? [])
            ];
        } catch (Exception $e) {
            error_log($e->getMessage());
            return [
                'status' => 'error',
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * SHOW - Obtener una categoría por ID
     */
    public function show($id) {
        try {
            if (!$id) {
                throw new Exception("ID de categoría requerido");
            }

            $model = new CategoriaDocumento();
            $data = $model->getById($id);
            
            if (!$data) {
                throw new Exception("Categoría no encontrada");
            }

            return [
                'status' => 'success',
                'data' => $data
            ];
        } catch (Exception $e) {
            error_log($e->getMessage());
            return [
                'status' => 'error',
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * STORE - Crear una nueva categoría
     */
    public function store($data) {
        global $conn;

        try {
            if (empty($data)) {
                throw new Exception("Datos vacíos");
            }

            $model = new CategoriaDocumento();
            $id = $model->create($data);

            return [
                "status" => "success",
                "message" => "Categoría creada correctamente",
                "cat_id" => $id
            ];

        } catch (Exception $e) {
            error_log($e->getMessage());
            return [
                "status" => "error",
                "message" => $e->getMessage()
            ];
        }
    }

    /**
     * UPDATE - Actualizar una categoría
     */
    public function update($id, $data) {
        global $conn;

        try {
            if (!$id) {
                throw new Exception("ID de categoría requerido");
            }

            if (empty($data)) {
                throw new Exception("Datos vacíos");
            }

            $conn->begin_transaction();

            $model = new CategoriaDocumento();
            $model->update($id, $data);

            $conn->commit();

            return [
                "status" => "success",
                "message" => "Categoría actualizada correctamente",
                "cat_id" => $id
            ];

        } catch (Exception $e) {
            $conn->rollback();
            error_log($e->getMessage());

            return [
                "status" => "error",
                "message" => $e->getMessage()
            ];
        }
    }

    /**
     * DELETE - Eliminar una categoría
     */
    public function delete($id) {
        global $conn;

        try {
            if (!$id) {
                throw new Exception("ID de categoría requerido");
            }

            $conn->begin_transaction();

            $model = new CategoriaDocumento();
            $model->delete($id);

            $conn->commit();

            return [
                "status" => "success",
                "message" => "Categoría eliminada correctamente"
            ];

        } catch (Exception $e) {
            $conn->rollback();
            error_log($e->getMessage());

            return [
                "status" => "error",
                "message" => $e->getMessage()
            ];
        }
    }
}
?>
