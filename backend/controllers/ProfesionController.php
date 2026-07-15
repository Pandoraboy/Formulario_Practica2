<?php
require_once '../config/configDB.php';
require_once '../models/Profesion.php';

class ProfesionController {

    /**
     * LISTAR TODAS LAS PROFESIONES
     */
    public function index() {
        try {
            $model = new Profesion();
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
     * VER UNA PROFESIÓN POR ID
     */
    public function show($id) {
        try {
            if (!$id) {
                throw new Exception("ID de profesión requerido");
            }

            $model = new Profesion();
            $data = $model->getById($id);
            
            if (!$data) {
                throw new Exception("Profesión no encontrada");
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
     * OBTENER PROFESIONES POR NIVEL EDUCACIONAL
     */
    public function getByNivel($nivel_eid) {
        try {
            if (!$nivel_eid) {
                throw new Exception("ID de nivel educacional requerido");
            }

            $model = new Profesion();
            $data = $model->getByNivel($nivel_eid);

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
     * CREAR PROFESIÓN
     */
    public function store($data) {
        global $conn;

        try {
            if (empty($data)) {
                throw new Exception("Datos vacíos");
            }

            $model = new Profesion();
            $id = $model->create($data);

            return [
                "status" => "success",
                "message" => "Profesión creada correctamente",
                "profesionid" => $id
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
     * ACTUALIZAR PROFESIÓN
     */
    public function update($id, $data) {
        global $conn;

        try {
            if (!$id) {
                throw new Exception("ID de profesión requerido");
            }

            if (empty($data)) {
                throw new Exception("Datos vacíos");
            }

            $conn->begin_transaction();

            $model = new Profesion();
            $model->update($id, $data);

            $conn->commit();

            return [
                "status" => "success",
                "message" => "Profesión actualizada correctamente",
                "profesionid" => $id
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
     * ELIMINAR PROFESIÓN (SOFT DELETE)
     */
    public function delete($id) {
        global $conn;

        try {
            if (!$id) {
                throw new Exception("ID de profesión requerido");
            }

            $conn->begin_transaction();

            $model = new Profesion();
            $model->delete($id);

            $conn->commit();

            return [
                "status" => "success",
                "message" => "Profesión eliminada correctamente"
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