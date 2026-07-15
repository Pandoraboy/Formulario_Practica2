<?php
require_once '../config/configDB.php';

class Documento {

    private $uploadDir = '../../uploads/';
    private $maxFileSize = 20 * 1024 * 1024; // 20MB en bytes
    private $allowedExtensions = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'xlsx', 'xls'];

    /**
     * GET ALL (solo registros activos - excluye eliminados)
     */
    public function getAll() {
        global $conn;

        $result = $conn->query("
            SELECT * 
            FROM documento 
            WHERE deleted_at IS NULL
            ORDER BY documentoid DESC
        ");

        if (!$result) {
            throw new Exception("Error al obtener documentos");
        }

        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * GET BY ID (solo registros activos - excluye eliminados)
     */
    public function getById($id) {
        global $conn;

        $stmt = $conn->prepare("
            SELECT * 
            FROM documento 
            WHERE documentoid = ? AND deleted_at IS NULL
        ");

        if (!$stmt) {
            throw new Exception("Error en consulta getById");
        }

        $stmt->bind_param("i", $id);
        $stmt->execute();

        $result = $stmt->get_result();
        $documento = $result->fetch_assoc();

        $stmt->close();

        return $documento;
    }

    /**
     * GET BY PERSONA (todos los documentos de una persona activa)
     */
    public function getByPersona($personaid) {
        global $conn;

        $stmt = $conn->prepare("
            SELECT * 
            FROM documento 
            WHERE personaid = ? AND deleted_at IS NULL
            ORDER BY documentoid DESC
        ");

        if (!$stmt) {
            throw new Exception("Error en consulta getByPersona");
        }

        $stmt->bind_param("i", $personaid);
        $stmt->execute();

        $result = $stmt->get_result();
        $documentos = $result->fetch_all(MYSQLI_ASSOC);

        $stmt->close();

        return $documentos ?? [];
    }

    /**
     * GET CURSOS BY PERSONA (solo cursos, cat_id=2 de una persona activa)
     */
    public function getCursosByPersona($personaid) {
        global $conn;

        $stmt = $conn->prepare("
            SELECT * 
            FROM documento 
            WHERE personaid = ? AND cat_id = 2 AND deleted_at IS NULL
            ORDER BY fecha DESC, documentoid DESC
        ");

        if (!$stmt) {
            throw new Exception("Error en consulta getCursosByPersona");
        }

        $stmt->bind_param("i", $personaid);
        $stmt->execute();

        $result = $stmt->get_result();
        $cursos = $result->fetch_all(MYSQLI_ASSOC);

        $stmt->close();

        return $cursos ?? [];
    }

    /**
     * CREATE - Subir archivo y registrar en BD
     * Soporta: CV (cat_id=1), Cursos (cat_id=2), Otros (cat_id=3)
     */
    public function create($data, $file = null) {
        global $conn;

        // Validaciones básicas
        if (empty($data['personaid'])) {
            throw new Exception("Person ID es requerido");
        }

        if (empty($data['cat_id'])) {
            throw new Exception("Categoría de documento es requerida");
        }

        $catId = (int)$data['cat_id'];

        // Validar que la persona existe y está activa
        $stmt = $conn->prepare("
            SELECT personaid FROM persona 
            WHERE personaid = ? AND deleted_at IS NULL
        ");

        if (!$stmt) {
            throw new Exception("Error al validar persona");
        }

        $stmt->bind_param("i", $data['personaid']);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            throw new Exception("La persona especificada no existe o está eliminada");
        }
        $stmt->close();

        // Validar categoría
        $stmt = $conn->prepare("
            SELECT cat_id FROM categoria_doc 
            WHERE cat_id = ?
        ");

        if (!$stmt) {
            throw new Exception("Error al validar categoría");
        }

        $stmt->bind_param("i", $catId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            throw new Exception("La categoría especificada no existe");
        }
        $stmt->close();

        $nombreArchivo = null;
        $nombreOriginal = null;
        $rutaArchivo = null;

        // Procesar archivo si se proporciona
        if ($file && isset($file['tmp_name'])) {
            if ($file['error'] !== UPLOAD_ERR_OK) {
                throw new Exception("Error en la carga del archivo");
            }

            // Guardar nombre original antes de transformarlo
            $nombreOriginal = $file['name'];

            // Validar tamaño
            if ($file['size'] > $this->maxFileSize) {
                throw new Exception("El archivo excede el límite de 20MB");
            }

            // Validar extensión
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $this->allowedExtensions)) {
                throw new Exception("Tipo de archivo no permitido. Extensiones válidas: " . implode(', ', $this->allowedExtensions));
            }

            // Generar nombre único
            $nombreArchivo = uniqid('doc_', true) . '.' . $ext;
            $rutaArchivo = 'uploads/' . $nombreArchivo;
            $rutaCompleta = $this->uploadDir . $nombreArchivo;

            // Crear directorio si no existe
            if (!is_dir($this->uploadDir)) {
                mkdir($this->uploadDir, 0755, true);
            }

            // Mover archivo
            if (!move_uploaded_file($file['tmp_name'], $rutaCompleta)) {
                throw new Exception("Error al guardar el archivo");
            }
        }

        // Preparar metadatos según categoría
        $fecha = null;
        $horas = null;
        $nota = null;

        // Categoría 2 (Cursos): usar fecha, horas, nota
        if ($catId == 2) {
            $fecha = $data['fecha'] ?? date('Y-m-d');
            $horas = isset($data['horas']) ? (int)$data['horas'] : 0;
            $nota = $data['nota'] ?? null; // En cursos guardamos el nombre en "nota"
        }

        // Insertar documento
        $stmt = $conn->prepare("
            INSERT INTO documento (personaid, cat_id, nombre_archivo, nombre_original, ruta_archivo, fecha, horas, nota) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        if (!$stmt) {
            if ($rutaCompleta ?? false) {
                unlink($rutaCompleta);
            }
            throw new Exception("Error en la consulta: " . $conn->error);
        }

        $stmt->bind_param(
            "iissssis", 
            $data['personaid'], 
            $catId, 
            $nombreArchivo, 
            $nombreOriginal,
            $rutaArchivo, 
            $fecha, 
            $horas, 
            $nota
        );

        if (!$stmt->execute()) {
            if ($rutaCompleta ?? false) {
                unlink($rutaCompleta);
            }
            throw new Exception("Error al crear documento: " . $stmt->error);
        }

        $id = $stmt->insert_id;
        $stmt->close();

        return $id;
    }

    /**
     * CREATE WITHOUT FILE - Guardar documento sin archivo (útil para cursos sin adjunto)
     */
    public function createWithoutFile($data) {
        global $conn;

        // Validaciones básicas
        if (empty($data['personaid'])) {
            throw new Exception("Person ID es requerido");
        }

        if (empty($data['cat_id'])) {
            throw new Exception("Categoría de documento es requerida");
        }

        $catId = (int)$data['cat_id'];

        // Validar que la persona existe y está activa
        $stmt = $conn->prepare("
            SELECT personaid FROM persona 
            WHERE personaid = ? AND deleted_at IS NULL
        ");

        if (!$stmt) {
            throw new Exception("Error al validar persona");
        }

        $stmt->bind_param("i", $data['personaid']);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            throw new Exception("La persona especificada no existe");
        }
        $stmt->close();

        // Validar categoría
        $stmt = $conn->prepare("
            SELECT cat_id FROM categoria_doc 
            WHERE cat_id = ?
        ");

        if (!$stmt) {
            throw new Exception("Error al validar categoría");
        }

        $stmt->bind_param("i", $catId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            throw new Exception("La categoría especificada no existe");
        }
        $stmt->close();

        // Preparar metadatos según categoría
        $fecha = null;
        $horas = null;
        $nota = null;

        if ($catId == 2) {
            $fecha = $data['fecha'] ?? date('Y-m-d');
            $horas = isset($data['horas']) ? (int)$data['horas'] : 0;
            $nota = $data['nota'] ?? null;
        }

        // Insertar documento sin archivo
        $stmt = $conn->prepare("
            INSERT INTO documento (personaid, cat_id, nombre_archivo, nombre_original, ruta_archivo, fecha, horas, nota) 
            VALUES (?, ?, NULL, NULL, NULL, ?, ?, ?)
        ");

        if (!$stmt) {
            throw new Exception("Error en la consulta: " . $conn->error);
        }

        $stmt->bind_param(
            "iisis", 
            $data['personaid'], 
            $catId, 
            $fecha, 
            $horas, 
            $nota
        );

        if (!$stmt->execute()) {
            throw new Exception("Error al crear documento: " . $stmt->error);
        }

        $id = $stmt->insert_id;
        $stmt->close();

        return $id;
    }

    /**
     * UPDATE - Actualizar metadatos (principalmente para cursos - categoría 2)
     */
    public function update($id, $data) {
        global $conn;

        if (!$id) {
            throw new Exception("ID de documento requerido");
        }

        // Obtener documento actual
        $documento = $this->getById($id);

        if (!$documento) {
            throw new Exception("Documento no encontrado");
        }

        // Solo se pueden actualizar metadatos de cursos (cat_id = 2)
        if ((int)$documento['cat_id'] !== 2) {
            throw new Exception("Solo se pueden actualizar metadatos de cursos");
        }

        // Preparar datos para actualizar
        $fecha = $data['fecha'] ?? $documento['fecha'];
        $horas = isset($data['horas']) ? (int)$data['horas'] : (int)$documento['horas'];
        $nota = $data['nota'] ?? $documento['nota'];

        // Validar horas
        if ($horas < 0) {
            throw new Exception("Las horas no pueden ser negativas");
        }

        // Actualizar
        $stmt = $conn->prepare("
            UPDATE documento 
            SET fecha = ?, horas = ?, nota = ?, updated_at = NOW() 
            WHERE documentoid = ?
        ");

        if (!$stmt) {
            throw new Exception("Error en la consulta: " . $conn->error);
        }

        $stmt->bind_param("sisi", $fecha, $horas, $nota, $id);

        if (!$stmt->execute()) {
            throw new Exception("Error al actualizar documento: " . $stmt->error);
        }

        $stmt->close();

        return true;
    }

    /**
     * DELETE (SOFT DELETE + eliminar archivo físico si existe)
     */
    public function delete($id) {
        global $conn;

        if (!$id) {
            throw new Exception("ID de documento requerido");
        }

        $documento = $this->getById($id);

        if (!$documento) {
            throw new Exception("Documento no encontrado");
        }

        // Eliminar archivo físico si existe
        if (!empty($documento['ruta_archivo'])) {
            $rutaCompleta = '../../' . $documento['ruta_archivo'];
            if (file_exists($rutaCompleta)) {
                if (!unlink($rutaCompleta)) {
                    // Log error pero continúa con el soft delete
                    error_log("No se pudo eliminar archivo: " . $rutaCompleta);
                }
            }
        }

        // Soft delete en base de datos
        $stmt = $conn->prepare("
            UPDATE documento 
            SET deleted_at = NOW() 
            WHERE documentoid = ?
        ");

        if (!$stmt) {
            throw new Exception("Error en la consulta: " . $conn->error);
        }

        $stmt->bind_param("i", $id);

        if (!$stmt->execute()) {
            throw new Exception("Error al eliminar documento: " . $stmt->error);
        }

        $stmt->close();

        return true;
    }

    /**
     * COPY DOCUMENT - Copiar documento anterior (reutilizar archivo)
     * ✅ Permite que usuario reutilice CV, otros archivos o certificados de postulación anterior
     * sin necesidad de cargar nuevamente
     */
    public function copyDocument($documentoIdAnterior, $personaidNuevo, $catIdNueva) {
        global $conn;

        if (!$documentoIdAnterior || !$personaidNuevo || !$catIdNueva) {
            throw new Exception("Parámetros requeridos para copiar documento");
        }

        // Obtener documento anterior
        $docAnterior = $this->getById($documentoIdAnterior);
        if (!$docAnterior) {
            throw new Exception("Documento anterior no encontrado");
        }

        // Validar que el nuevo personaid existe
        $stmt = $conn->prepare("
            SELECT personaid FROM persona 
            WHERE personaid = ? AND deleted_at IS NULL
        ");
        if (!$stmt) {
            throw new Exception("Error al validar persona nueva");
        }
        $stmt->bind_param("i", $personaidNuevo);
        $stmt->execute();
        if ($stmt->get_result()->num_rows === 0) {
            throw new Exception("La persona destino no existe");
        }
        $stmt->close();

        // Crear nuevo documento con los mismos datos (reutilizando el archivo)
        $stmt = $conn->prepare("
            INSERT INTO documento (personaid, cat_id, nombre_archivo, nombre_original, ruta_archivo, fecha, horas, nota) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        if (!$stmt) {
            throw new Exception("Error al crear copia del documento: " . $conn->error);
        }

        $stmt->bind_param(
            "iissssis",
            $personaidNuevo,
            $catIdNueva,
            $docAnterior['nombre_archivo'],
            $docAnterior['nombre_original'],
            $docAnterior['ruta_archivo'],
            $docAnterior['fecha'],
            $docAnterior['horas'],
            $docAnterior['nota']
        );

        if (!$stmt->execute()) {
            throw new Exception("Error al copiar documento: " . $stmt->error);
        }

        $id = $stmt->insert_id;
        $stmt->close();

        return $id;
    }
}