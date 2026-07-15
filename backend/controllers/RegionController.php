<?php
require_once '../config/configDB.php';
require_once '../models/Region.php';

class RegionController {

    /**
     * LISTAR TODAS LAS REGIONES
     */
    public function index() {
        try {
            $model = new Region();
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
     * VER UNA REGIÓN POR ID
     */
    public function show($id) {
        try {
            if (!$id) {
                throw new Exception("ID de región requerido");
            }

            $model = new Region();
            $data = $model->getById($id);
            
            if (!$data) {
                throw new Exception("Región no encontrada");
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
     * CREAR REGIÓN
     */
    public function store($data) {
        global $conn;

        try {
            if (empty($data)) {
                throw new Exception("Datos vacíos");
            }

            $model = new Region();
            $id = $model->create($data);

            return [
                "status" => "success",
                "message" => "Región creada correctamente",
                "regionid" => $id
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
     * ACTUALIZAR REGIÓN
     */
    public function update($id, $data) {
        global $conn;

        try {
            if (!$id) {
                throw new Exception("ID de región requerido");
            }

            if (empty($data)) {
                throw new Exception("Datos vacíos");
            }

            $conn->begin_transaction();

            $model = new Region();
            $model->update($id, $data);

            $conn->commit();

            return [
                "status" => "success",
                "message" => "Región actualizada correctamente",
                "regionid" => $id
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
     * ELIMINAR REGIÓN (SOFT DELETE)
     */
    public function delete($id) {
        global $conn;

        try {
            if (!$id) {
                throw new Exception("ID de región requerido");
            }

            $conn->begin_transaction();

            $model = new Region();
            $model->delete($id);

            $conn->commit();

            return [
                "status" => "success",
                "message" => "Región eliminada correctamente"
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