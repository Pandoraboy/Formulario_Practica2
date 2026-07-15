<?php
require_once '../config/configDB.php';
require_once '../models/Documento.php';

class DocumentoController {

    /**
     * LISTAR TODOS LOS DOCUMENTOS
     */
    public function index() {
        try {
            $model = new Documento();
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
     * VER UN DOCUMENTO POR ID
     */
    public function show($id) {
        try {
            if (!$id) {
                throw new Exception("ID de documento requerido");
            }

            $model = new Documento();
            $data = $model->getById($id);
            
            if (!$data) {
                throw new Exception("Documento no encontrado");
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
     * VER DOCUMENTOS POR PERSONA
     */
    public function getByPersona($personaid) {
        try {
            if (!$personaid) {
                throw new Exception("ID de persona requerido");
            }

            $model = new Documento();
            $data = $model->getByPersona($personaid);
            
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
     * VER CURSOS POR PERSONA (solo cat_id=2)
     */
    public function getCursosByPersona($personaid) {
        try {
            if (!$personaid) {
                throw new Exception("ID de persona requerido");
            }

            $model = new Documento();
            $data = $model->getCursosByPersona($personaid);
            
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
     * SUBIR DOCUMENTO (CREATE)
     */
    public function store($data, $file = null) {
        global $conn;

        try {
            if (empty($data)) {
                throw new Exception("Datos vacíos");
            }

            if (!$file || !isset($file['tmp_name'])) {
                throw new Exception("Archivo requerido");
            }

            $conn->begin_transaction();

            $model = new Documento();
            $id = $model->create($data, $file);

            $conn->commit();

            return [
                "status" => "success",
                "message" => "Documento subido correctamente",
                "documentoid" => $id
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
     * ACTUALIZAR DOCUMENTO (metadatos solo para cursos)
     */
    public function update($id, $data) {
        global $conn;

        try {
            if (!$id) {
                throw new Exception("ID de documento requerido");
            }

            if (empty($data)) {
                throw new Exception("Datos vacíos");
            }

            $conn->begin_transaction();

            $model = new Documento();
            $model->update($id, $data);

            $conn->commit();

            return [
                "status" => "success",
                "message" => "Documento actualizado correctamente",
                "documentoid" => $id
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
     * ELIMINAR DOCUMENTO (SOFT DELETE + archivo físico)
     */
    public function delete($id) {
        global $conn;

        try {
            if (!$id) {
                throw new Exception("ID de documento requerido");
            }

            $conn->begin_transaction();

            $model = new Documento();
            $model->delete($id);

            $conn->commit();

            return [
                "status" => "success",
                "message" => "Documento eliminado correctamente"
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