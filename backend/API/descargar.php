<?php

/**
 * ENDPOINT: /API/descargar.php
 * Método: GET
 * Parámetros: doc_id (ID del documento desde v_documentos_para_descargar)
 * 
 * Funcionalidad:
 * - Descarga segura de archivos (CV, cursos, otros)
 * - Valida que el documento existe en BD
 * - Verifica que el archivo existe en filesystem
 * - Sirve el archivo con headers correctos
 * 
 * Uso:
 * GET /API/descargar.php?doc_id=123
 * 
 * Respuestas:
 * - 200: Archivo descargado exitosamente
 * - 400: Parámetros inválidos
 * - 404: Documento o archivo no encontrado
 * - 500: Error del servidor
 */

require_once '../config/configDB.php';

// Headers CORS
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Solo permitir GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'status' => 'error',
        'message' => 'Método no permitido. Use GET.'
    ]);
    exit();
}

try {
    // ========================================
    // 1. VALIDAR PARÁMETROS
    // ========================================
    
    if (empty($_GET['doc_id'])) {
        http_response_code(400);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status' => 'error',
            'message' => 'Parámetro requerido: doc_id'
        ]);
        exit();
    }

    $doc_id = (int)$_GET['doc_id'];

    if ($doc_id <= 0) {
        http_response_code(400);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status' => 'error',
            'message' => 'doc_id debe ser un número válido'
        ]);
        exit();
    }

    // ========================================
    // 2. CONSULTAR DOCUMENTO EN BD
    // ========================================
    
    $stmt = $conn->prepare("
        SELECT 
            documentoid,
            personaid,
            nombre_candidato,
            rut,
            nombre_original,
            nombre_archivo,
            ruta_archivo,
            cat_id,
            tipo_documento,
            descripcion
        FROM v_documentos_para_descargar
        WHERE documentoid = ?
        LIMIT 1
    ");

    if (!$stmt) {
        throw new Exception("Error en consulta: " . $conn->error);
    }

    $stmt->bind_param("i", $doc_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $documento = $result->fetch_assoc();
    $stmt->close();

    // ========================================
    // 3. VALIDAR QUE DOCUMENTO EXISTE
    // ========================================
    
    if (!$documento) {
        http_response_code(404);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status' => 'error',
            'message' => 'Documento no encontrado'
        ]);
        exit();
    }

    // ========================================
    // 4. CONSTRUIR RUTA SEGURA DEL ARCHIVO
    // ========================================
    
    // La ruta en BD es relativa: "uploads/doc_XXXX.pdf"
    // Ruta absoluta en servidor será: ../../uploads/doc_XXXX.pdf
    $rutaAbsoluta = dirname(__DIR__, 2) . '/' . $documento['ruta_archivo'];

    // Validar que la ruta está dentro del directorio permitido
    $rutaRealizada = realpath($rutaAbsoluta);
    $directorioPermitido = realpath(dirname(__DIR__, 2) . '/uploads');

    if ($rutaRealizada === false || strpos($rutaRealizada, $directorioPermitido) !== 0) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status' => 'error',
            'message' => 'Acceso denegado: Ruta de archivo inválida'
        ]);
        error_log("[SECURITY] Intento de acceso a ruta inválida: $rutaAbsoluta");
        exit();
    }

    // ========================================
    // 5. VALIDAR QUE ARCHIVO EXISTE
    // ========================================
    
    if (!is_file($rutaRealizada)) {
        http_response_code(404);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status' => 'error',
            'message' => 'Archivo no encontrado en servidor'
        ]);
        error_log("[DESCARGA] Archivo no existe: $rutaRealizada");
        exit();
    }

    // ========================================
    // 6. VALIDAR QUE ARCHIVO ES LEGIBLE
    // ========================================
    
    if (!is_readable($rutaRealizada)) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status' => 'error',
            'message' => 'Sin permisos para leer el archivo'
        ]);
        error_log("[SEGURIDAD] Archivo no es legible: $rutaRealizada");
        exit();
    }

    // ========================================
    // 7. OBTENER INFORMACIÓN DEL ARCHIVO
    // ========================================
    
    $tamano = filesize($rutaRealizada);
    $nombreDescarga = $documento['nombre_original'] ?? $documento['nombre_archivo'];
    
    // Sanitizar nombre de descarga
    $nombreDescarga = basename($nombreDescarga);
    $nombreDescarga = preg_replace('/[^a-zA-Z0-9._-]/', '_', $nombreDescarga);

    // ========================================
    // 8. DETECTAR TIPO DE CONTENIDO
    // ========================================
    
    $tiposPermitidos = [
        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'bmp' => 'image/bmp'
    ];

    $extension = strtolower(pathinfo($nombreDescarga, PATHINFO_EXTENSION));
    $tipoContenido = $tiposPermitidos[$extension] ?? 'application/octet-stream';

    // ========================================
    // 9. VALIDAR EXTENSIÓN (SEGURIDAD)
    // ========================================
    
    if (!in_array($extension, array_keys($tiposPermitidos))) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status' => 'error',
            'message' => 'Tipo de archivo no permitido'
        ]);
        error_log("[SEGURIDAD] Intento de descargar archivo no permitido: $extension");
        exit();
    }

    // ========================================
    // 10. LOGS Y AUDITORÍA
    // ========================================
    
    error_log("[DESCARGA] Documento: $doc_id | Usuario: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . 
              " | Archivo: $nombreDescarga | Tamaño: " . round($tamano / 1024 / 1024, 2) . " MB");

    // Registrar en BD si es necesario (opcional)
    // $stmt = $conn->prepare("INSERT INTO descarga_log (documentoid, ip, fecha) VALUES (?, ?, NOW())");
    // if ($stmt) {
    //     $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    //     $stmt->bind_param("is", $doc_id, $ip);
    //     $stmt->execute();
    //     $stmt->close();
    // }

    // ========================================
    // 11. SERVIR ARCHIVO
    // ========================================
    
    // Limpiar output buffer
    if (ob_get_level()) {
        ob_end_clean();
    }

    // Headers para descarga
    header('Content-Type: ' . $tipoContenido);
    header('Content-Disposition: attachment; filename="' . $nombreDescarga . '"');
    header('Content-Length: ' . $tamano);
    header('Content-Transfer-Encoding: binary');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');

    // Servir archivo en chunks (eficiente para archivos grandes)
    $handle = fopen($rutaRealizada, 'rb');
    
    if ($handle === false) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status' => 'error',
            'message' => 'Error al abrir archivo'
        ]);
        exit();
    }

    // Leer y enviar en chunks de 8KB
    while (!feof($handle)) {
        $chunk = fread($handle, 8192);
        if ($chunk !== false) {
            echo $chunk;
        }
    }

    fclose($handle);
    exit();

} catch (Exception $e) {
    // Error no controlado
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'status' => 'error',
        'message' => 'Error del servidor'
    ]);
    error_log("[ERROR DESCARGA] " . $e->getMessage());
    exit();
}

?>
