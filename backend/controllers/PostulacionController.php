<?php

require_once '../config/configDB.php';
require_once '../models/Persona.php';
require_once '../models/Postulacion.php';
require_once '../models/Documento.php';

class PostulacionController {

    /**
     * INDEX - Listar todas las postulaciones activas
     */
    public function index() {
        try {
            $model = new Postulacion();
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
     * SHOW - Obtener una postulación por ID
     */
    public function show($id) {
        try {
            if (!$id) {
                throw new Exception("ID de postulación requerido");
            }

            $model = new Postulacion();
            $data = $model->getById($id);
            
            if (!$data) {
                throw new Exception("Postulación no encontrada");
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
     * GET BY PERSONA - Obtener postulaciones de una persona
     */
    public function getByPersona($personaid) {
        try {
            if (!$personaid) {
                throw new Exception("ID de persona requerido");
            }

            $model = new Postulacion();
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
     * GET BY RUT - Obtener última postulación de una persona por RUT
     * Devuelve datos completos de la vista v_postulaciones_activas (incluyendo personaid y direccion)
     */
    public function getByRut($rut) {
        global $conn;

        try {
            if (!$rut) {
                throw new Exception("RUT requerido");
            }

            // Normalizar RUT
            $rutNormalizado = preg_replace('/[^0-9kK]/i', '', $rut);
            $rutNormalizado = strtoupper($rutNormalizado);

            // Buscar ÚLTIMA postulación usando la vista
            $stmt = $conn->prepare("
                SELECT *
                FROM v_postulaciones_activas
                WHERE REPLACE(REPLACE(REPLACE(rut, '.', ''), '-', ''), ' ', '') = ? 
                ORDER BY fecha_postulacion DESC 
                LIMIT 1
            ");

            if (!$stmt) {
                throw new Exception("Error en consulta getByRut");
            }

            $stmt->bind_param("s", $rutNormalizado);
            $stmt->execute();

            $result = $stmt->get_result();
            $postulacion = $result->fetch_assoc();

            $stmt->close();

            if (!$postulacion) {
                return [
                    'status' => 'success',
                    'data' => [],
                    'message' => 'No hay postulación anterior para este RUT'
                ];
            }

            return [
                'status' => 'success',
                'data' => [$postulacion]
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
     * CREAR POSTULACIÓN COMPLETA CON DOCUMENTOS
     * Flujo: Persona → Postulación → CV → Cursos → Otros archivos
     */
    public function store($data, $files) {
        global $conn;

        try {
            $personaModel = new Persona();
            $postModel = new Postulacion();
            $docModel = new Documento();

            $conn->begin_transaction();

            // 0. NORMALIZAR RUT (remover puntos y guión)
            $rutNormalizado = preg_replace('/[^0-9kK]/i', '', $data['rut'] ?? '');
            $rutNormalizado = strtoupper($rutNormalizado);
            if (!$rutNormalizado) {
                throw new Exception("RUT requerido y válido");
            }

            // 1. PERSONA: obtener existente o crear nuevo
            $personaExistente = $personaModel->getByRut($rutNormalizado);
            
            // Actualizar el RUT en data para que sea consistente
            $data['rut'] = $rutNormalizado;
            
            $personaid = $personaExistente 
                ? $personaExistente['personaid'] 
                : $personaModel->create($data);

            // 2. POSTULACIÓN
            $postulacionData = [
                'comunaid'       => $data['comunaid'] ?? null,
                'profesionid'    => $data['profesionid'] ?? null,
                'correo'         => $data['correo'] ?? null,
                'telefono'       => $data['telefono'] ?? null,
                'direccion'      => $data['direccion'] ?? null,
                'ano_egreso'     => $data['ano_egreso'] ?? null,
                'disponibilidad' => $data['disponibilidad'] ?? 'no_disponible',
                'horario'        => $data['horario'] ?? 'diurno',
                'fecha_postulacion' => $data['fecha_postulacion'] ?? date('Y-m-d')
            ];
            
            // DEBUG CONTROLLER
            error_log("=== POSTULACIONDATA EN CONTROLLER ===");
            error_log("  direccion value: " . var_export($postulacionData['direccion'], true));
            error_log("  direccion tipo: " . gettype($postulacionData['direccion']));
            error_log("  correo value: " . var_export($postulacionData['correo'], true));
            error_log("  correo tipo: " . gettype($postulacionData['correo']));
            error_log("  telefono value: " . var_export($postulacionData['telefono'], true));
            error_log("  telefono tipo: " . gettype($postulacionData['telefono']));
            error_log("===================================");

            // Validar campos requeridos NOT NULL
            $camposRequeridos = ['comunaid', 'profesionid'];
            foreach ($camposRequeridos as $campo) {
                if (empty($postulacionData[$campo])) {
                    throw new Exception("Campo requerido faltante: $campo");
                }
            }

            $postulacionid = $postModel->create($personaid, $postulacionData);

            // 3. CV (categoría 1)
            if (!empty($files['cv']) && $files['cv']['error'] === UPLOAD_ERR_OK) {
                $docModel->create([
                    'personaid' => $personaid,
                    'cat_id' => 1
                ], $files['cv']);
            } else if (!empty($data['cv_documentoid_anterior'])) {
                // ✅ Si no hay CV nuevo pero viene ID de anterior, copiar documento anterior
                $docModel->copyDocument((int)$data['cv_documentoid_anterior'], $personaid, 1);
            }

            // 3.5. CERTIFICADO DE TÍTULO (categoría 4)
            if (!empty($files['cert']) && $files['cert']['error'] === UPLOAD_ERR_OK) {
                $docModel->create([
                    'personaid' => $personaid,
                    'cat_id' => 4
                ], $files['cert']);
            } else {
                throw new Exception("Certificado de Título es requerido");
            }

            // 4. CURSOS (categoría 2) - guardar directamente en documento
            if (!empty($data['cursos_count'])) {
                for ($i = 0; $i < (int)$data['cursos_count']; $i++) {
                    $nombreCurso = $data["curso_{$i}_nombre"] ?? null;
                    
                    if (!$nombreCurso) {
                        throw new Exception("Curso {$i}: nombre requerido");
                    }

                    // Preparar datos del curso
                    $datoCurso = [
                        'personaid' => $personaid,
                        'cat_id' => 2,
                        'fecha' => $data["curso_{$i}_fecha"] ?? date('Y-m-d'),
                        'horas' => $data["curso_{$i}_horas"] ?? 0,
                        'nota' => $nombreCurso // En documento se guarda como 'nota' el nombre del curso
                    ];

                    // Crear documento del curso sin archivo (o con archivo si lo hay)
                    $file = !empty($files["curso_{$i}_archivo"]) ? $files["curso_{$i}_archivo"] : null;
                    
                    if ($file && $file['error'] === UPLOAD_ERR_OK) {
                        $docModel->create($datoCurso, $file);
                    } else {
                        // Sin archivo, solo guardar metadatos
                        $docModel->createWithoutFile($datoCurso);
                    }
                }
            }

            // 5. OTROS ARCHIVOS (categoría 3)
            if (!empty($files['otros_archivos']) && is_array($files['otros_archivos']['tmp_name'])) {
                foreach ($files['otros_archivos']['tmp_name'] as $i => $tmp) {
                    if ($files['otros_archivos']['error'][$i] === UPLOAD_ERR_OK) {
                        // ✅ RECONSTRUIR correctamente el array del archivo para múltiples files
                        $file = [
                            'name'     => $files['otros_archivos']['name'][$i],
                            'type'     => $files['otros_archivos']['type'][$i],
                            'tmp_name' => $files['otros_archivos']['tmp_name'][$i],
                            'error'    => $files['otros_archivos']['error'][$i],
                            'size'     => $files['otros_archivos']['size'][$i]
                        ];
                        
                        error_log("=== PROCESANDO OTRO ARCHIVO ===");
                        error_log("Índice: {$i}");
                        error_log("Nombre: " . $file['name']);
                        error_log("Tamaño: " . $file['size']);
                        error_log("Temp: " . $file['tmp_name']);
                        error_log("Error: " . $file['error']);
                        error_log("==============================");
                        
                        $docModel->create([
                            'personaid' => $personaid,
                            'cat_id' => 3
                        ], $file);
                    }
                }
            } else if (!empty($data['otros_documentoid_anterior']) && is_array($data['otros_documentoid_anterior'])) {
                // ✅ Si no hay otros archivos nuevos pero vienen IDs de anteriores, copiar documentos anteriores
                foreach ($data['otros_documentoid_anterior'] as $docIdAnterior) {
                    $docModel->copyDocument((int)$docIdAnterior, $personaid, 3);
                }
            }

            $conn->commit();

            return [
                "status" => "success",
                "message" => "Postulación registrada correctamente",
                "personaid" => $personaid,
                "postulacionid" => $postulacionid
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
     * UPDATE - Actualizar una postulación existente
     */
    public function update($id, $data) {
        global $conn;

        try {
            if (!$id) {
                throw new Exception("ID de postulación requerido");
            }

            if (empty($data)) {
                throw new Exception("Datos vacíos");
            }

            $conn->begin_transaction();

            $model = new Postulacion();
            $model->update($id, $data);

            $conn->commit();

            return [
                "status" => "success",
                "message" => "Postulación actualizada correctamente",
                "postulacionid" => $id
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
     * DELETE - Eliminar una postulación (soft delete)
     */
    public function delete($id) {
        global $conn;

        try {
            if (!$id) {
                throw new Exception("ID de postulación requerido");
            }

            $conn->begin_transaction();

            $model = new Postulacion();
            $model->delete($id);

            $conn->commit();

            return [
                "status" => "success",
                "message" => "Postulación eliminada correctamente"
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