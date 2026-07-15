<?php

/**
 * ENDPOINT: /API/descargar_todo.php
 * Método: GET
 *
 * Descripción:
 *   Descarga documentos de la BD en un único ZIP para migración.
 *   Mantiene la estructura de carpetas uploads/ para que al descomprimir
 *   en el servidor destino todo funcione sin cambiar nada.
 *
 * Autenticación:
 *   Header:     X-Export-Token: <token>
 *   O query:    ?token=<token>
 *
 * Parámetros opcionales:
 *   ?cat_id=1          → solo una categoría (1=CV, 2=Cursos, 3=Otros)
 *   ?nombre_zip=backup → nombre del ZIP resultante (default: "backup_documentos")
 *   ?desde_id=100      → solo documentos con documentoid > 100 (migración
 *                         incremental, pensado para usarse junto con
 *                         importar_bd.php en modo "incremental": el
 *                         "ultimo_id_bd" que devuelve ese endpoint para
 *                         la tabla "documentos" es el valor que va acá)
 *
 * Ejemplos:
 *   GET /API/descargar_todo.php?token=TU_TOKEN
 *   GET /API/descargar_todo.php?token=TU_TOKEN&cat_id=1
 *   GET /API/descargar_todo.php?token=TU_TOKEN&nombre_zip=migracion_junio
 *   GET /API/descargar_todo.php?token=TU_TOKEN&desde_id=100
 *
 * Respuestas:
 *   200 → ZIP con los archivos correspondientes + _manifiesto.txt
 *   401 → Token no enviado
 *   403 → Token inválido
 *   404 → No hay archivos disponibles
 *   500 → Error del servidor
 */
require_once '../config/configDB.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

// ============================================================
// CONFIGURACIÓN
// ============================================================

/**
 * Debe coincidir con el token de exportar_bd.php
 * O define uno diferente si prefieres separar permisos.
 */
define('EXPORT_TOKEN', 'quesucede');

// ============================================================
// HEADERS
// ============================================================

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Export-Token, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// ============================================================
// HELPERS
// ============================================================

function responder_error(int $codigo, string $mensaje): void
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => 'error', 'message' => $mensaje], JSON_UNESCAPED_UNICODE);
    exit();
}

// ============================================================
// 1. MÉTODO
// ============================================================

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responder_error(405, 'Método no permitido. Use GET.');
}

// ============================================================
// 2. AUTENTICACIÓN
// ============================================================

$tokenRecibido = $_GET['token'] ?? ($_SERVER['HTTP_X_EXPORT_TOKEN'] ?? '');

if (empty($tokenRecibido)) {
    responder_error(401, 'Token requerido. Envíelo en el header X-Export-Token o como parámetro ?token=');
}

if (!hash_equals(EXPORT_TOKEN, $tokenRecibido)) {
    error_log("[EXPORT ZIP] Token inválido desde: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    responder_error(403, 'Token inválido.');
}

// ============================================================
// 3. PARÁMETROS
// ============================================================

// Filtro por categoría (opcional)
$catId = null;
if (!empty($_GET['cat_id'])) {
    $catId = (int)$_GET['cat_id'];
    if (!in_array($catId, [1, 2, 3], true)) {
        responder_error(400, 'cat_id inválido. Valores permitidos: 1 (CV), 2 (Cursos), 3 (Otros)');
    }
}

// Filtro incremental por id (opcional): solo documentos con
// documentoid > desde_id. Pensado para usarse junto con el
// "ultimo_id_bd" que reporta importar_bd.php en modo incremental
// para la tabla "documentos".
$desdeId = null;
if (isset($_GET['desde_id']) && $_GET['desde_id'] !== '') {
    if (!is_numeric($_GET['desde_id'])) {
        responder_error(400, 'desde_id debe ser un número entero.');
    }
    $desdeId = (int)$_GET['desde_id'];
    if ($desdeId < 0) {
        responder_error(400, 'desde_id debe ser mayor o igual a 0.');
    }
}

// Nombre del ZIP
$nombreZipBase = $_GET['nombre_zip'] ?? 'backup_documentos';
$nombreZipBase = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($nombreZipBase));
$nombreZip     = $nombreZipBase . '_' . date('Y-m-d') . '.zip';

// ============================================================
// 4. CONSULTAR TODOS LOS DOCUMENTOS EN BD
// ============================================================

try {
    error_log("[DESCARGAR ZIP] Iniciando descarga desde IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));

    // ------------------------------------------------------------
    // Construcción segura de la query: cat_id y desde_id ya están
    // validados/casteados a int arriba, así que es seguro
    // interpolarlos directamente (no vienen de texto libre).
    // ------------------------------------------------------------
    $whereExtra = '';
    if ($catId !== null) {
        $whereExtra .= " AND cat_id = $catId";
    }
    if ($desdeId !== null) {
        $whereExtra .= " AND documentoid > $desdeId";
    }

    $sql = "
        SELECT
            documentoid,
            personaid,
            nombre_candidato,
            rut,
            nombre_original,
            nombre_archivo,
            ruta_archivo,
            cat_id,
            tipo_documento
        FROM v_documentos_para_descargar
        WHERE 1=1 $whereExtra
        ORDER BY documentoid ASC
    ";

    error_log("[DESCARGAR ZIP] SQL Query: " . str_replace("\n", " ", $sql));
    
    $result     = $conn->query($sql);
    if (!$result) {
        error_log("[DESCARGAR ZIP] Error en BD: " . $conn->error);
        throw new Exception("Error en consulta: " . $conn->error);
    }
    
    error_log("[DESCARGAR ZIP] Consulta ejecutada exitosamente");

    $documentos = $result->fetch_all(MYSQLI_ASSOC);
    error_log("[DESCARGAR ZIP] Documentos encontrados: " . count($documentos));

    if (empty($documentos)) {
        $msg = $desdeId !== null
            ? "No hay documentos nuevos con documentoid > $desdeId" . ($catId ? " para cat_id=$catId" : '')
            : ($catId
                ? "No se encontraron documentos para cat_id=$catId"
                : 'No hay documentos disponibles en la base de datos');
        responder_error(404, $msg);
    }

    // ============================================================
    // 5. VALIDAR ARCHIVOS EN FILESYSTEM
    // ============================================================

    $tiposPermitidos = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'webp', 'bmp'];

    $directorioPermitido = realpath(dirname(__DIR__, 2) . '/uploads');
    $archivosValidos     = [];
    $omitidos            = [];

    foreach ($documentos as $doc) {
        $rutaAbsoluta  = dirname(__DIR__, 2) . '/' . $doc['ruta_archivo'];
        $rutaRealizada = realpath($rutaAbsoluta);

        // Seguridad: evitar path traversal
        if ($rutaRealizada === false || strpos($rutaRealizada, $directorioPermitido) !== 0) {
            $omitidos[] = ['id' => $doc['documentoid'], 'motivo' => 'ruta_invalida'];
            error_log("[SECURITY] Ruta inválida doc {$doc['documentoid']}: $rutaAbsoluta");
            continue;
        }

        if (!is_file($rutaRealizada) || !is_readable($rutaRealizada)) {
            $omitidos[] = ['id' => $doc['documentoid'], 'motivo' => 'archivo_no_encontrado'];
            error_log("[EXPORT ZIP] Archivo no existe doc {$doc['documentoid']}: $rutaRealizada");
            continue;
        }

        $nombreArchivo = basename($doc['nombre_original'] ?? $doc['nombre_archivo']);
        $nombreArchivo = preg_replace('/[^a-zA-Z0-9._-]/', '_', $nombreArchivo);
        $extension     = strtolower(pathinfo($nombreArchivo, PATHINFO_EXTENSION));

        if (!in_array($extension, $tiposPermitidos, true)) {
            $omitidos[] = ['id' => $doc['documentoid'], 'motivo' => 'tipo_no_permitido'];
            continue;
        }

        $archivosValidos[] = [
            'documentoid'    => $doc['documentoid'],
            'ruta'           => $rutaRealizada,
            // Guardamos con la misma ruta relativa que tiene en BD
            // para que al descomprimir quede idéntico al servidor original
            'ruta_en_zip'    => $doc['ruta_archivo'],
            'nombre_archivo' => $nombreArchivo,
            'tipo'           => $doc['tipo_documento'] ?? 'documento',
            'candidato'      => $doc['nombre_candidato'] ?? '',
            'rut'            => $doc['rut'] ?? '',
        ];
    }

    if (empty($archivosValidos)) {
        responder_error(404, 'Ningún archivo está disponible físicamente en el servidor.');
    }

    // ============================================================
    // 6. CONSTRUIR ZIP
    // ============================================================

    $rutaZipTmp = sys_get_temp_dir() . '/export_' . uniqid() . '.zip';
    error_log("[DESCARGAR ZIP] Ruta temporal del ZIP: $rutaZipTmp");
    error_log("[DESCARGAR ZIP] Directorio temporal existe: " . (is_dir(sys_get_temp_dir()) ? 'sí' : 'no'));
    
    $zip        = new ZipArchive();
    $abierto    = $zip->open($rutaZipTmp, ZipArchive::CREATE | ZipArchive::OVERWRITE);

    if ($abierto !== true) {
        error_log("[DESCARGAR ZIP] Error al abrir ZIP. Código: $abierto");
        throw new Exception("No se pudo crear el ZIP temporal. Código: $abierto");
    }
    error_log("[DESCARGAR ZIP] ZIP archivo abierto exitosamente");

    $nombresUsados = [];
    error_log("[DESCARGAR ZIP] Iniciando adición de archivos al ZIP. Total: " . count($archivosValidos));

    foreach ($archivosValidos as $archivo) {
        // Usar la ruta relativa real (ej: "uploads/doc_1234.pdf")
        // Así al descomprimir en el servidor destino queda en la carpeta correcta
        $rutaEnZip = $archivo['ruta_en_zip'];

        // Resolver colisión de nombres (caso raro pero posible)
        if (isset($nombresUsados[$rutaEnZip])) {
            $info      = pathinfo($rutaEnZip);
            $rutaEnZip = $info['dirname'] . '/' . $info['filename']
                       . '_' . $archivo['documentoid'] . '.' . ($info['extension'] ?? '');
        }
        $nombresUsados[$rutaEnZip] = true;

        $agregado = $zip->addFile($archivo['ruta'], $rutaEnZip);
        if (!$agregado) {
            error_log("[DESCARGAR ZIP] Error al agregar archivo: " . $archivo['ruta'] . " como " . $rutaEnZip);
        }
    }
    error_log("[DESCARGAR ZIP] Archivos agregados al ZIP exitosamente");

    // ── Manifiesto ──────────────────────────────────────────
    $totalIncluidos = count($archivosValidos);
    $totalOmitidos  = count($omitidos);

    $manifiesto  = "===============================================\n";
    $manifiesto .= "  BACKUP DE DOCUMENTOS\n";
    $manifiesto .= "===============================================\n";
    $manifiesto .= "Generado:          " . date('Y-m-d H:i:s') . "\n";
    $manifiesto .= "Total incluidos:   $totalIncluidos\n";
    $manifiesto .= "Total omitidos:    $totalOmitidos\n";
    if ($catId) {
        $cats = [1 => 'CV', 2 => 'Cursos', 3 => 'Otros'];
        $manifiesto .= "Filtro categoría:  " . ($cats[$catId] ?? $catId) . "\n";
    }
    if ($desdeId !== null) {
        $manifiesto .= "Filtro incremental: documentoid > $desdeId\n";
    }
    $manifiesto .= "\n--- ARCHIVOS INCLUIDOS ---\n";
    foreach ($archivosValidos as $a) {
        $manifiesto .= "[{$a['documentoid']}] {$a['ruta_en_zip']}  |  {$a['candidato']}  ({$a['tipo']})\n";
    }
    if (!empty($omitidos)) {
        $manifiesto .= "\n--- ARCHIVOS OMITIDOS ---\n";
        foreach ($omitidos as $o) {
            $manifiesto .= "ID {$o['id']}: {$o['motivo']}\n";
        }
    }
    $manifiesto .= "\n===============================================\n";
    $manifiesto .= "Para restaurar: descomprime este ZIP en la raíz\n";
    $manifiesto .= "del proyecto. La carpeta uploads/ se reconstruye\n";
    $manifiesto .= "automáticamente con las rutas originales.\n";
    $manifiesto .= "===============================================\n";

    $agregadoManifiesto = $zip->addFromString('_manifiesto.txt', $manifiesto);
    if (!$agregadoManifiesto) {
        error_log("[DESCARGAR ZIP] Error al agregar manifiesto al ZIP");
    }
    
    $cerrado = $zip->close();
    if (!$cerrado) {
        error_log("[DESCARGAR ZIP] Error al cerrar el ZIP");
    } else {
        error_log("[DESCARGAR ZIP] ZIP cerrado exitosamente");
    }

    // ============================================================
    // 7. AUDITORÍA
    // ============================================================

    error_log(
        "[EXPORT ZIP] IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown') .
        " | incluidos=$totalIncluidos | omitidos=$totalOmitidos" .
        ($catId ? " | cat_id=$catId" : '') .
        ($desdeId !== null ? " | desde_id=$desdeId" : '') .
        " | zip=$nombreZip"
    );

    // ============================================================
    // 8. SERVIR ZIP
    // ============================================================

    if (!file_exists($rutaZipTmp)) {
        error_log("[DESCARGAR ZIP] ZIP temporal no existe después de crear: $rutaZipTmp");
        throw new Exception("Archivo ZIP temporal no encontrado después de crear.");
    }

    $tamanoZip = filesize($rutaZipTmp);
    error_log("[DESCARGAR ZIP] Tamaño del ZIP: $tamanoZip bytes");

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

    error_log("[DESCARGAR ZIP] Intentando abrir ZIP para lectura: $rutaZipTmp");
    
    $handle = fopen($rutaZipTmp, 'rb');
    if ($handle === false) {
        error_log("[DESCARGAR ZIP] Error al abrir ZIP para envío");
        throw new Exception("No se pudo abrir el ZIP para envío.");
    }
    
    error_log("[DESCARGAR ZIP] Enviando ZIP al cliente...");

    while (!feof($handle)) {
        $chunk = fread($handle, 8192);
        if ($chunk !== false) {
            echo $chunk;
        }
    }

    fclose($handle);
    @unlink($rutaZipTmp);
    error_log("[DESCARGAR ZIP] Descarga completada exitosamente");
    exit();

} catch (Exception $e) {
    if (isset($rutaZipTmp) && file_exists($rutaZipTmp)) {
        @unlink($rutaZipTmp);
    }
    error_log("[ERROR EXPORT ZIP] " . $e->getMessage());
    responder_error(500, 'Error interno del servidor.');
}
?>