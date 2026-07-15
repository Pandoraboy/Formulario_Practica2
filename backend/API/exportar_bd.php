<?php

/**
 * ENDPOINT: /API/exportar_bd.php
 * Método: GET
 * 
 * Descripción:
 *   Exporta todas las tablas de la BD en formato JSON para migración.
 *   Devuelve las tablas en orden respetando dependencias de FK.
 * 
 * Autenticación:
 *   Header:      X-Export-Token: <tu_token_secreto>
 *   O query param: ?token=<tu_token_secreto>
 * 
 * Parámetros opcionales:
 *   ?tablas=persona,postulacion    → exportar solo esas tablas (separadas por coma)
 *   ?pagina=1&limite=500           → paginación (default: sin paginación, todo de una vez)
 *   ?incluir_eliminados=1          → incluir filas con deleted_at NOT NULL (default: 0)
 * 
 * Ejemplos:
 *   GET /API/exportar_bd.php?token=MI_TOKEN
 *   GET /API/exportar_bd.php?token=MI_TOKEN&tablas=persona,postulacion
 *   GET /API/exportar_bd.php?token=MI_TOKEN&pagina=1&limite=200
 *   GET /API/exportar_bd.php?token=MI_TOKEN&incluir_eliminados=1
 * 
 * Respuesta exitosa:
 * {
 *   "status": "ok",
 *   "exportado_en": "2025-01-15 10:30:00",
 *   "base_datos": "formulario_cvv",
 *   "total_tablas": 8,
 *   "tablas": {
 *     "categoria_doc": { "total_filas": 4, "pagina": null, "data": [...] },
 *     "persona":        { "total_filas": 43, "pagina": null, "data": [...] },
 *     ...
 *   }
 * }
 */

require_once '../config/configDB.php';

// ============================================================
// CONFIGURACIÓN  — ajusta solo esta sección
// ============================================================

/**
 * Token secreto de exportación.
 * Cámbialo por uno largo y aleatorio antes de subir a producción.
 * Ejemplo seguro: bin2hex(random_bytes(32))  →  cadena de 64 chars hex
 */
define('EXPORT_TOKEN', 'quesucede');

/**
 * Tablas a exportar, EN ORDEN de dependencia FK.
 * Las tablas sin FK van primero; las que dependen de otras, después.
 * Esto garantiza que al importar en la BD destino no haya errores de FK.
 */
define('TABLAS_EXPORTABLES', [
    // ── Sin dependencias externas ──────────────────────────
    'categoria_doc',        // referenciada por: documento
    'nivel_educacional',    // referenciada por: profesion, postulacion
    'region',               // referenciada por: provincia

    // ── Nivel 1: dependen de las anteriores ───────────────
    'profesion',            // → nivel_educacional
    'provincia',            // → region

    // ── Nivel 2 ───────────────────────────────────────────
    'comuna',               // → provincia

    // ── Tablas principales ────────────────────────────────
    'persona',              // referenciada por: documento, postulacion

    // ── Nivel final: dependen de casi todo ────────────────
    'postulacion',          // → persona, comuna, profesion, nivel_educacional
    'documento',            // → persona, categoria_doc
]);

// Límite de filas por defecto cuando se usa paginación
define('LIMITE_DEFAULT', 500);

// ============================================================
// HEADERS
// ============================================================

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Export-Token, X-Sync-Run-ID, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// ============================================================
// HELPERS
// ============================================================

function responder(int $codigo, array $payload): void
{
    http_response_code($codigo);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit();
}

function responder_error(int $codigo, string $mensaje): void
{
    responder($codigo, ['status' => 'error', 'message' => $mensaje]);
}

function obtener_run_id_exportacion(): string
{
    $runId = trim((string) ($_SERVER['HTTP_X_SYNC_RUN_ID'] ?? ''));

    if ($runId === '') {
        return 'not-provided';
    }

    if (preg_match('/^[A-Za-z0-9._-]{1,128}$/', $runId) !== 1) {
        responder_error(400, 'X-Sync-Run-ID contiene caracteres no permitidos.');
    }

    return $runId;
}

$runIdExportacion = obtener_run_id_exportacion();

// ============================================================
// 1. MÉTODO
// ============================================================

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responder_error(405, 'Método no permitido. Use GET.');
}

// ============================================================
// 2. AUTENTICACIÓN
// ============================================================

$tokenRecibido = $_GET['token']
    ?? ($_SERVER['HTTP_X_EXPORT_TOKEN'] ?? '');

if (empty($tokenRecibido)) {
    responder_error(401, 'Token requerido. Envíelo en el header X-Export-Token o como parámetro ?token=');
}

// Comparación segura (evita timing attacks)
if (!hash_equals(EXPORT_TOKEN, $tokenRecibido)) {
    error_log(
        "[EXPORT] Intento con token inválido"
        . " | IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown')
        . " | RUN_ID: " . $runIdExportacion
    );
    responder_error(403, 'Token inválido.');
}

// ============================================================
// 3. PARÁMETROS
// ============================================================

// Filtro de tablas específicas
$tablasPermitidas = TABLAS_EXPORTABLES;

if (!empty($_GET['tablas'])) {
    $tablassolicitadas = array_map('trim', explode(',', $_GET['tablas']));
    // Solo permitir tablas que existen en la lista blanca
    $tablasPermitidas = array_values(
        array_filter(
            TABLAS_EXPORTABLES,
            fn($t) => in_array($t, $tablassolicitadas, true)
        )
    );

    if (empty($tablasPermitidas)) {
        responder_error(400, 'Ninguna de las tablas solicitadas es exportable. Tablas válidas: ' . implode(', ', TABLAS_EXPORTABLES));
    }
}

// Paginación
$usarPaginacion = isset($_GET['pagina']) || isset($_GET['limite']);
$pagina  = max(1, (int)($_GET['pagina']  ?? 1));
$limite  = max(1, (int)($_GET['limite']  ?? LIMITE_DEFAULT));
$offset  = ($pagina - 1) * $limite;

// Incluir registros eliminados (soft delete)
$incluirEliminados = !empty($_GET['incluir_eliminados']) && $_GET['incluir_eliminados'] === '1';

// ============================================================
// 4. COLUMNAS QUE TIENEN soft-delete (deleted_at)
//    Para filtrar automáticamente si incluir_eliminados = 0
// ============================================================

const TABLAS_CON_SOFT_DELETE = [
    'nivel_educacional',
    'region',
    'provincia',
    'comuna',
    'persona',
    'profesion',
    'postulacion',
    'documento',
    // categoria_doc NO tiene deleted_at
];

// ============================================================
// 5. EXPORTAR
// ============================================================

try {
    $resultado = [];
    $totalTablas = 0;

    foreach ($tablasPermitidas as $tabla) {

        // Validación extra: asegurar que el nombre de tabla sea alfanumérico
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $tabla)) {
            error_log("[EXPORT] Nombre de tabla inválido detectado: $tabla");
            continue;
        }

        // ── Contar filas totales ────────────────────────────────
        $whereClause = '';
        if (!$incluirEliminados && in_array($tabla, TABLAS_CON_SOFT_DELETE, true)) {
            $whereClause = 'WHERE deleted_at IS NULL';
        }

        $stmtCount = $conn->query("SELECT COUNT(*) AS total FROM `$tabla` $whereClause");
        if (!$stmtCount) {
            error_log("[EXPORT] Error contando filas en $tabla: " . $conn->error);
            $resultado[$tabla] = [
                'error'      => 'No se pudo consultar la tabla',
                'total_filas' => 0,
                'data'       => [],
            ];
            continue;
        }
        $totalFilas = (int)$stmtCount->fetch_assoc()['total'];

        // ── Query de datos ──────────────────────────────────────
        $limitClause = $usarPaginacion ? "LIMIT $limite OFFSET $offset" : '';
        $sql = "SELECT * FROM `$tabla` $whereClause ORDER BY 1 ASC $limitClause";

        $stmtData = $conn->query($sql);
        if (!$stmtData) {
            error_log("[EXPORT] Error consultando $tabla: " . $conn->error);
            $resultado[$tabla] = [
                'error'       => 'Error al obtener datos',
                'total_filas' => $totalFilas,
                'data'        => [],
            ];
            continue;
        }

        // ── Recolectar filas ────────────────────────────────────
        $filas = [];
        while ($fila = $stmtData->fetch_assoc()) {
            $filas[] = $fila;
        }
        $stmtData->free();

        // ── Metadata de la tabla ────────────────────────────────
        $resultado[$tabla] = [
            'total_filas'        => $totalFilas,
            'filas_exportadas'   => count($filas),
            'incluye_eliminados' => $incluirEliminados,
        ];

        if ($usarPaginacion) {
            $resultado[$tabla]['paginacion'] = [
                'pagina'        => $pagina,
                'limite'        => $limite,
                'total_paginas' => (int)ceil($totalFilas / $limite),
                'offset'        => $offset,
            ];
        }

        $resultado[$tabla]['data'] = $filas;
        $totalTablas++;
    }

    // ── Log de auditoría ────────────────────────────────────
    error_log(
        "[EXPORT] Exportación exitosa | IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown') .
        " | Tablas: " . implode(', ', $tablasPermitidas) .
        " | Eliminados: " . ($incluirEliminados ? 'sí' : 'no') .
        ($usarPaginacion ? " | Pág: $pagina (límite $limite)" : '') .
        " | RUN_ID: " . $runIdExportacion
    );

    // ── Respuesta final ─────────────────────────────────────
    responder(200, [
        'status'             => 'ok',
        'exportado_en'       => date('Y-m-d H:i:s'),
        'base_datos'         => 'formulario_cvv',
        'total_tablas'       => $totalTablas,
        'orden_importacion'  => $tablasPermitidas, // usa este orden al importar en destino
        'tablas'             => $resultado,
    ]);

} catch (Exception $e) {
    error_log("[EXPORT ERROR] " . $e->getMessage() . " | RUN_ID: " . $runIdExportacion);
    responder_error(500, 'Error interno del servidor.');
}
