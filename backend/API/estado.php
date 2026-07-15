<?php

declare(strict_types=1);

/**
 * ENDPOINT: /API/estado.php
 * Método: GET
 *
 * Verifica de forma liviana que el Servidor Origen y sus dependencias
 * mínimas estén disponibles. No consulta datos de negocio ni modifica
 * la base de datos o los uploads.
 *
 * Autenticación preferida:
 *   X-Sync-Token: <token>
 *
 * Compatibilidad:
 *   Authorization: Bearer <token>
 *   ?token=<token>  (solo para prueba manual)
 */

require_once '../config/configDB.php';

date_default_timezone_set('America/Santiago');

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header(
    'Access-Control-Allow-Headers: '
    . 'Content-Type, Authorization, X-Sync-Token, X-Sync-Run-ID'
);

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

/**
 * Envía una respuesta JSON y finaliza la ejecución.
 */
function responderEstado(int $codigo, array $payload): void
{
    http_response_code($codigo);

    echo json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE
        | JSON_UNESCAPED_SLASHES
        | JSON_PRETTY_PRINT
    );

    exit;
}

/**
 * Obtiene el token configurado para el endpoint.
 */
function tokenEsperadoEstado(): string
{
    $environmentToken = getenv('SYNC_TOKEN');

    if (
        $environmentToken !== false
        && trim((string) $environmentToken) !== ''
    ) {
        return trim((string) $environmentToken);
    }

    // Compatibilidad temporal con los endpoints actuales del Proyecto 1.
    return 'quesucede';
}

/**
 * Obtiene el token enviado mediante Authorization Bearer.
 */
function bearerTokenEstado(): string
{
    $authorization = $_SERVER['HTTP_AUTHORIZATION']
        ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');

    if (
        preg_match(
            '/^Bearer\s+(.+)$/i',
            trim((string) $authorization),
            $matches
        ) !== 1
    ) {
        return '';
    }

    return trim($matches[1]);
}

/**
 * Obtiene el token recibido respetando el orden de prioridad:
 *
 * 1. X-Sync-Token
 * 2. Authorization Bearer
 * 3. Query parameter token
 */
function tokenRecibidoEstado(): string
{
    $headerToken = trim(
        (string) ($_SERVER['HTTP_X_SYNC_TOKEN'] ?? '')
    );

    if ($headerToken !== '') {
        return $headerToken;
    }

    $bearerToken = bearerTokenEstado();

    if ($bearerToken !== '') {
        return $bearerToken;
    }

    return trim((string) ($_GET['token'] ?? ''));
}

/**
 * Obtiene y valida el RUN_ID enviado por el Sync Engine.
 */
function runIdEstado(): ?string
{
    $runId = trim(
        (string) ($_SERVER['HTTP_X_SYNC_RUN_ID'] ?? '')
    );

    if ($runId === '') {
        return null;
    }

    if (preg_match('/^[A-Za-z0-9._-]{1,128}$/', $runId) !== 1) {
        responderEstado(400, [
            'status' => 'error',
            'message' => 'X-Sync-Run-ID contiene caracteres no permitidos.',
        ]);
    }

    return $runId;
}

/*
|--------------------------------------------------------------------------
| Validación del método HTTP
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responderEstado(405, [
        'status' => 'error',
        'message' => 'Método no permitido. Use GET.',
    ]);
}

/*
|--------------------------------------------------------------------------
| Autenticación
|--------------------------------------------------------------------------
*/

$runId = runIdEstado();
$tokenRecibido = tokenRecibidoEstado();
$tokenEsperado = tokenEsperadoEstado();

if ($tokenRecibido === '') {
    responderEstado(401, [
        'status' => 'error',
        'message' => 'Token requerido.',
        'run_id' => $runId,
    ]);
}

if (!hash_equals($tokenEsperado, $tokenRecibido)) {
    error_log(
        '[SYNC STATUS] Autenticación rechazada'
        . ' | IP: ' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown')
        . ' | RUN_ID: ' . ($runId ?? 'not-provided')
    );

    responderEstado(403, [
        'status' => 'error',
        'message' => 'Token inválido.',
        'run_id' => $runId,
    ]);
}

/*
|--------------------------------------------------------------------------
| Verificación de la base de datos
|--------------------------------------------------------------------------
*/

$databaseAvailable = false;

try {
    $databaseAvailable = isset($conn)
        && $conn instanceof mysqli
        && @$conn->ping();
} catch (Throwable) {
    $databaseAvailable = false;
}

/*
|--------------------------------------------------------------------------
| Verificación de uploads
|--------------------------------------------------------------------------
|
| estado.php se encuentra en:
| formulario_1/backend/API/estado.php
|
| Los uploads se encuentran en:
| formulario_1/uploads
|
| dirname(__DIR__, 2) retrocede desde API hasta formulario_1.
|--------------------------------------------------------------------------
*/

$uploadsPath = dirname(__DIR__, 2)
    . DIRECTORY_SEPARATOR
    . 'uploads';

$uploadsAvailable = is_dir($uploadsPath)
    && is_readable($uploadsPath);

/*
|--------------------------------------------------------------------------
| Capacidades disponibles
|--------------------------------------------------------------------------
*/

$capabilities = [
    'database_export' => $databaseAvailable
        && is_file(__DIR__ . '/exportar_bd.php'),

    'uploads_download' => $uploadsAvailable
        && is_file(__DIR__ . '/descargafinal.php'),
];

$healthy = $databaseAvailable
    && $uploadsAvailable
    && $capabilities['database_export']
    && $capabilities['uploads_download'];

/*
|--------------------------------------------------------------------------
| Respuesta
|--------------------------------------------------------------------------
*/

$payload = [
    'status' => $healthy ? 'ok' : 'degraded',
    'service' => 'formularioRRHH',
    'api_version' => '1.0',
    'server_time' => date(DATE_ATOM),
    'run_id' => $runId,
    'checks' => [
        'database' => $databaseAvailable
            ? 'available'
            : 'unavailable',

        'uploads' => $uploadsAvailable
            ? 'available'
            : 'unavailable',
    ],
    'capabilities' => $capabilities,
];

error_log(
    '[SYNC STATUS] Verificación completada'
    . ' | Resultado: ' . ($healthy ? 'OK' : 'DEGRADED')
    . ' | RUN_ID: ' . ($runId ?? 'not-provided')
    . ' | IP: ' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown')
);

responderEstado(
    $healthy ? 200 : 503,
    $payload
);