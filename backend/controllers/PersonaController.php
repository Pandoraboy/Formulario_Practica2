<?php
require_once '../config/configDB.php';
require_once '../models/Persona.php';

class PersonaController {

    /**
     * LISTAR TODAS LAS PERSONAS
     */
    public function index() {
        try {
            $model = new Persona();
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
     * VER UNA PERSONA POR ID
     */
    public function show($id) {
        try {
            if (!$id) {
                throw new Exception("ID de persona requerido");
            }

            $model = new Persona();
            $data = $model->getById($id);
            
            if (!$data) {
                throw new Exception("Persona no encontrada");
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
     * VER UNA PERSONA POR RUT
     */
    public function getByRut($rut) {
        try {
            if (!$rut) {
                throw new Exception("RUT requerido");
            }

            $model = new Persona();
            $data = $model->getByRut($rut);
            
            if (!$data) {
                throw new Exception("Persona con ese RUT no encontrada");
            }

            return [
                'status' => 'success',
                'data' => [$data]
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
     * CREAR PERSONA
     */
    public function store($data) {
        global $conn;

        try {
            if (empty($data)) {
                throw new Exception("Datos vacíos");
            }

            $model = new Persona();

            // Validar que el RUT no exista
            $rutExistente = $model->getByRut($data['rut'] ?? '');
            if ($rutExistente) {
                throw new Exception("El RUT ya está registrado");
            }

            $id = $model->create($data);

            return [
                "status" => "success",
                "message" => "Persona creada correctamente",
                "personaid" => $id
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
     * ACTUALIZAR PERSONA
     */
    public function update($id, $data) {
        global $conn;

        try {
            if (!$id) {
                throw new Exception("ID de persona requerido");
            }

            if (empty($data)) {
                throw new Exception("Datos vacíos");
            }

            $conn->begin_transaction();

            $model = new Persona();
            $model->update($id, $data);

            $conn->commit();

            return [
                "status" => "success",
                "message" => "Persona actualizada correctamente",
                "personaid" => $id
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
     * ELIMINAR PERSONA (SOFT DELETE)
     */
    public function delete($id) {
        global $conn;

        try {
            if (!$id) {
                throw new Exception("ID de persona requerido");
            }

            $conn->begin_transaction();

            $model = new Persona();
            $model->delete($id);

            $conn->commit();

            return [
                "status" => "success",
                "message" => "Persona eliminada correctamente"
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