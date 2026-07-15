<?php
require_once '../config/configDB.php';
require_once '../models/Provincia.php';

class ProvinciaController {

    /**
     * LISTAR TODAS LAS PROVINCIAS
     */
    public function index() {
        try {
            $model = new Provincia();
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
     * VER UNA PROVINCIA POR ID
     */
    public function show($id) {
        try {
            if (!$id) {
                throw new Exception("ID de provincia requerido");
            }

            $model = new Provincia();
            $data = $model->getById($id);
            
            if (!$data) {
                throw new Exception("Provincia no encontrada");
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
     * VER PROVINCIAS POR REGIÓN
     */
    public function getByRegion($regionid) {
        try {
            if (!$regionid) {
                throw new Exception("ID de región requerido");
            }

            $model = new Provincia();
            $data = $model->getByRegion($regionid);
            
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
     * CREAR PROVINCIA
     */
    public function store($data) {
        global $conn;

        try {
            if (empty($data)) {
                throw new Exception("Datos vacíos");
            }

            $model = new Provincia();
            $id = $model->create($data);

            return [
                "status" => "success",
                "message" => "Provincia creada correctamente",
                "provinciaid" => $id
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
     * ACTUALIZAR PROVINCIA
     */
    public function update($id, $data) {
        global $conn;

        try {
            if (!$id) {
                throw new Exception("ID de provincia requerido");
            }

            if (empty($data)) {
                throw new Exception("Datos vacíos");
            }

            $conn->begin_transaction();

            $model = new Provincia();
            $model->update($id, $data);

            $conn->commit();

            return [
                "status" => "success",
                "message" => "Provincia actualizada correctamente",
                "provinciaid" => $id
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
     * ELIMINAR PROVINCIA (SOFT DELETE)
     */
    public function delete($id) {
        global $conn;

        try {
            if (!$id) {
                throw new Exception("ID de provincia requerido");
            }

            $conn->begin_transaction();

            $model = new Provincia();
            $model->delete($id);

            $conn->commit();

            return [
                "status" => "success",
                "message" => "Provincia eliminada correctamente"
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