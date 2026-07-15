<?php

/**
 * ENDPOINT: /API/descargar_rango.php
 * Método: GET
 * Parámetros:
 *   - doc_desde  : documentoid inicial del rango (requerido)
 *   - doc_hasta  : documentoid final del rango (requerido)
 *   - nombre_zip : nombre del archivo ZIP resultante (opcional, default: "documentos")
 *
 * Funcionalidad:
 * - Descarga múltiples documentos por rango de IDs en un único archivo ZIP
 * - Valida que los documentos existen en BD y sus archivos en filesystem
 * - Omite silenciosamente los IDs sin documento o sin archivo físico (los registra en log)
 * - Responde con error si ningún documento del rango es descargable
 * - Sirve el ZIP con headers correctos
 *
 * Uso:
 * GET /API/descargar_rango.php?doc_desde=15&doc_hasta=40
 * GET /API/descargar_rango.php?doc_desde=15&doc_hasta=40&nombre_zip=candidatos_enero
 *
 * Respuestas:
 * - 200: ZIP descargado exitosamente
 * - 400: Parámetros inválidos
 * - 404: Ningún documento encontrado en el rango indicado
 * - 500: Error del servidor
 */

require_once '../config/configDB.php';

// Headers CORS
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 'error', 'message' => 'Método no permitido. Use GET.']);
    exit();
}

try {
    // ========================================
    // 1. VALIDAR PARÁMETROS
    // ========================================

    if (empty($_GET['doc_desde']) || empty($_GET['doc_hasta'])) {
        http_response_code(400);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status'  => 'error',
            'message' => 'Parámetros requeridos: doc_desde, doc_hasta'
        ]);
        exit();
    }

    $docDesde = (int)$_GET['doc_desde'];
    $docHasta = (int)$_GET['doc_hasta'];

    if ($docDesde <= 0 || $docHasta <= 0) {
        http_response_code(400);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status'  => 'error',
            'message' => 'doc_desde y doc_hasta deben ser números válidos mayores a 0'
        ]);
        exit();
    }

    if ($docDesde > $docHasta) {
        http_response_code(400);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status'  => 'error',
            'message' => 'doc_desde no puede ser mayor que doc_hasta'
        ]);
        exit();
    }

    // Límite de seguridad: evitar ZIPs demasiado grandes en una sola llamada
    $limiteRango = 200;
    if (($docHasta - $docDesde + 1) > $limiteRango) {
        http_response_code(400);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status'  => 'error',
            'message' => "El rango no puede superar $limiteRango documentos por solicitud"
        ]);
        exit();
    }

    // Nombre del ZIP (sanitizado)
    $nombreZipBase = $_GET['nombre_zip'] ?? 'documentos';
    $nombreZipBase = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($nombreZipBase));
    $nombreZip     = $nombreZipBase . '_' . $docDesde . '_' . $docHasta . '.zip';

    // ========================================
    // 2. CONSULTAR DOCUMENTOS EN BD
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
            tipo_documento
        FROM v_documentos_para_descargar
        WHERE documentoid BETWEEN ? AND ?
        ORDER BY documentoid ASC
    ");

    if (!$stmt) {
        throw new Exception("Error en consulta: " . $conn->error);
    }

    $stmt->bind_param("ii", $docDesde, $docHasta);
    $stmt->execute();
    $result     = $stmt->get_result();
    $documentos = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    if (empty($documentos)) {
        http_response_code(404);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status'  => 'error',
            'message' => "No se encontraron documentos entre ID $docDesde y $docHasta"
        ]);
        exit();
    }

    // ========================================
    // 3. VALIDAR ARCHIVOS EN FILESYSTEM
    // ========================================

    $tiposPermitidos = [
        'pdf'  => true,
        'doc'  => true,
        'docx' => true,
        'jpg'  => true,
        'jpeg' => true,
        'png'  => true,
        'webp' => true,
        'bmp'  => true
    ];

    $directorioPermitido = realpath(dirname(__DIR__, 2) . '/uploads');
    $archivosValidos     = [];
    $omitidos            = [];

    foreach ($documentos as $doc) {
        $rutaAbsoluta  = dirname(__DIR__, 2) . '/' . $doc['ruta_archivo'];
        $rutaRealizada = realpath($rutaAbsoluta);

        // Verificar que la ruta está dentro del directorio permitido
        if ($rutaRealizada === false || strpos($rutaRealizada, $directorioPermitido) !== 0) {
            $omitidos[] = ['id' => $doc['documentoid'], 'motivo' => 'ruta_invalida'];
            error_log("[SECURITY] Ruta inválida para doc {$doc['documentoid']}: $rutaAbsoluta");
            continue;
        }

        if (!is_file($rutaRealizada) || !is_readable($rutaRealizada)) {
            $omitidos[] = ['id' => $doc['documentoid'], 'motivo' => 'archivo_no_encontrado'];
            error_log("[DESCARGA RANGO] Archivo no existe/legible para doc {$doc['documentoid']}: $rutaRealizada");
            continue;
        }

        $nombreDescarga = basename($doc['nombre_original'] ?? $doc['nombre_archivo']);
        $nombreDescarga = preg_replace('/[^a-zA-Z0-9._-]/', '_', $nombreDescarga);
        $extension      = strtolower(pathinfo($nombreDescarga, PATHINFO_EXTENSION));

        if (!isset($tiposPermitidos[$extension])) {
            $omitidos[] = ['id' => $doc['documentoid'], 'motivo' => 'tipo_no_permitido'];
            error_log("[SECURITY] Tipo no permitido para doc {$doc['documentoid']}: $extension");
            continue;
        }

        $archivosValidos[] = [
            'documentoid'     => $doc['documentoid'],
            'ruta'            => $rutaRealizada,
            'nombre_descarga' => $nombreDescarga,
            'tipo_documento'  => $doc['tipo_documento'] ?? 'documento',
        ];
    }

    if (empty($archivosValidos)) {
        http_response_code(404);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status'   => 'error',
            'message'  => 'Ningún archivo del rango está disponible para descarga',
            'omitidos' => $omitidos
        ]);
        exit();
    }

    // ========================================
    // 4. CONSTRUIR ZIP EN TEMPORAL
    // ========================================

    $rutaZipTmp = sys_get_temp_dir() . '/descarga_' . uniqid() . '.zip';

    $zip       = new ZipArchive();
    $resultado = $zip->open($rutaZipTmp, ZipArchive::CREATE | ZipArchive::OVERWRITE);

    if ($resultado !== true) {
        throw new Exception("No se pudo crear el archivo ZIP. Código: $resultado");
    }

    // Registrar nombres usados para evitar colisiones dentro del ZIP
    $nombresUsados = [];

    foreach ($archivosValidos as $archivo) {
        $nombreEnZip = $archivo['nombre_descarga'];

        // Resolver colisiones: si ya existe ese nombre, añadir el ID al final
        if (isset($nombresUsados[$nombreEnZip])) {
            $info        = pathinfo($nombreEnZip);
            $nombreEnZip = $info['filename'] . '_' . $archivo['documentoid'] . '.' . ($info['extension'] ?? '');
        }
        $nombresUsados[$nombreEnZip] = true;

        $zip->addFile($archivo['ruta'], $nombreEnZip);
    }

    // Manifiesto de contenido incluido en el ZIP
    $manifiesto  = "Documentos incluidos en este ZIP\n";
    $manifiesto .= "Rango: ID $docDesde a $docHasta\n";
    $manifiesto .= "Generado: " . date('Y-m-d H:i:s') . "\n\n";
    foreach ($archivosValidos as $a) {
        $manifiesto .= "- [{$a['documentoid']}] {$a['nombre_descarga']} ({$a['tipo_documento']})\n";
    }
    if (!empty($omitidos)) {
        $manifiesto .= "\nDocumentos omitidos:\n";
        foreach ($omitidos as $o) {
            $manifiesto .= "- ID {$o['id']}: {$o['motivo']}\n";
        }
    }
    $zip->addFromString('_contenido.txt', $manifiesto);

    $zip->close();

    // ========================================
    // 5. LOGS Y AUDITORÍA
    // ========================================

    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    error_log("[DESCARGA RANGO] ip=$ip | rango=$docDesde-$docHasta | "
        . "incluidos=" . count($archivosValidos) . " | omitidos=" . count($omitidos)
        . " | zip=$nombreZip");

    // ========================================
    // 6. SERVIR ZIP
    // ========================================

    $tamanoZip = filesize($rutaZipTmp);

    if (ob_get_level()) {
        ob_end_clean();
    }

    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $nombreZip . '"');
    header('Content-Length: ' . $tamanoZip);
    header('Content-Transfer-Encoding: binary');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');

    $handle = fopen($rutaZipTmp, 'rb');

    if ($handle === false) {
        throw new Exception("No se pudo abrir el ZIP temporal para envío");
    }

    while (!feof($handle)) {
        $chunk = fread($handle, 8192);
        if ($chunk !== false) {
            echo $chunk;
        }
    }

    fclose($handle);
    @unlink($rutaZipTmp);

    exit();

} catch (Exception $e) {
    if (isset($rutaZipTmp) && file_exists($rutaZipTmp)) {
        @unlink($rutaZipTmp);
    }

    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'status'  => 'error',
        'message' => 'Error del servidor'
    ]);
    error_log("[ERROR DESCARGA RANGO] " . $e->getMessage());
    exit();
}
?>
