<?php
require_once '../config/configDB.php';
require_once '../models/NivelEducacional.php';

class NivelEducacionalController {

    /**
     * LISTAR TODOS LOS NIVELES EDUCACIONALES
     */
    public function index() {
        try {
            $model = new NivelEducacional();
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
     * VER UN NIVEL EDUCACIONAL POR ID
     */
    public function show($id) {
        try {
            if (!$id) {
                throw new Exception("ID de nivel educacional requerido");
            }

            $model = new NivelEducacional();
            $data = $model->getById($id);
            
            if (!$data) {
                throw new Exception("Nivel educacional no encontrado");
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
     * CREAR NIVEL EDUCACIONAL
     */
    public function store($data) {
        global $conn;

        try {
            if (empty($data)) {
                throw new Exception("Datos vacíos");
            }

            $model = new NivelEducacional();
            $id = $model->create($data);

            return [
                "status" => "success",
                "message" => "Nivel educacional creado correctamente",
                "nivel_eid" => $id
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
     * ACTUALIZAR NIVEL EDUCACIONAL
     */
    public function update($id, $data) {
        global $conn;

        try {
            if (!$id) {
                throw new Exception("ID de nivel educacional requerido");
            }

            if (empty($data)) {
                throw new Exception("Datos vacíos");
            }

            $conn->begin_transaction();

            $model = new NivelEducacional();
            $model->update($id, $data);

            $conn->commit();

            return [
                "status" => "success",
                "message" => "Nivel educacional actualizado correctamente",
                "nivel_eid" => $id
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
     * ELIMINAR NIVEL EDUCACIONAL (SOFT DELETE)
     */
    public function delete($id) {
        global $conn;

        try {
            if (!$id) {
                throw new Exception("ID de nivel educacional requerido");
            }

            $conn->begin_transaction();

            $model = new NivelEducacional();
            $model->delete($id);

            $conn->commit();

            return [
                "status" => "success",
                "message" => "Nivel educacional eliminado correctamente"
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