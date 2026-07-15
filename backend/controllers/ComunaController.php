<?php
require_once '../config/configDB.php';
require_once '../models/Comuna.php';

class ComunaController {

    /**
     * LISTAR TODAS LAS COMUNAS
     */
    public function index() {
        try {
            $model = new Comuna();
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
     * VER UNA COMUNA POR ID
     */
    public function show($id) {
        try {
            if (!$id) {
                throw new Exception("ID de comuna requerido");
            }

            $model = new Comuna();
            $data = $model->getById($id);
            
            if (!$data) {
                throw new Exception("Comuna no encontrada");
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
     * VER COMUNAS POR PROVINCIA
     */
    public function getByProvincia($provinciaid) {
        try {
            if (!$provinciaid) {
                throw new Exception("ID de provincia requerido");
            }

            $model = new Comuna();
            $data = $model->getByProvincia($provinciaid);
            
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
     * CREAR COMUNA
     */
    public function store($data) {
        global $conn;

        try {
            if (empty($data)) {
                throw new Exception("Datos vacíos");
            }

            $model = new Comuna();
            $id = $model->create($data);

            return [
                "status" => "success",
                "message" => "Comuna creada correctamente",
                "comunaid" => $id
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
     * ACTUALIZAR COMUNA
     */
    public function update($id, $data) {
        global $conn;

        try {
            if (!$id) {
                throw new Exception("ID de comuna requerido");
            }

            if (empty($data)) {
                throw new Exception("Datos vacíos");
            }

            $conn->begin_transaction();

            $model = new Comuna();
            $model->update($id, $data);

            $conn->commit();

            return [
                "status" => "success",
                "message" => "Comuna actualizada correctamente",
                "comunaid" => $id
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
     * ELIMINAR COMUNA (SOFT DELETE)
     */
    public function delete($id) {
        global $conn;

        try {
            if (!$id) {
                throw new Exception("ID de comuna requerido");
            }

            $conn->begin_transaction();

            $model = new Comuna();
            $model->delete($id);

            $conn->commit();

            return [
                "status" => "success",
                "message" => "Comuna eliminada correctamente"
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