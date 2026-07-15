<?php

/**
 * ENDPOINT: /API/importar_bd.php
 * Método: POST
 *
 * Descripción:
 *   Restaura completamente (o de forma incremental) una base de
 *   datos MySQL a partir de un archivo JSON generado por
 *   exportar_bd.php.
 *
 * Autenticación:
 *   Header: X-Import-Token: <tu_token_secreto>
 *   o
 *   POST: token=<tu_token_secreto>
 *
 * Entrada:
 *   multipart/form-data
 *
 *   backup              → archivo JSON (requerido)
 *   token               → token de autenticación (requerido)
 *   base_datos_destino  → nombre de la BD destino (opcional, default = base_datos del JSON)
 *   modo                → "completo" (default) | "incremental"
 *   columnas_id         → JSON opcional { "tabla": "columna_id", ... }
 *                          Override manual de la columna PK a usar en
 *                          modo incremental. Si no se indica, se
 *                          detecta automáticamente la PK de cada
 *                          tabla vía information_schema.
 *
 * Modo "completo":
 *   Trunca cada tabla (en orden inverso) y reimporta todos los
 *   registros del JSON.
 *
 * Modo "incremental":
 *   No trunca nada. Para cada tabla obtiene MAX(id) actual y solo
 *   inserta del JSON los registros cuyo id sea mayor. Pensado para
 *   tablas con PK autoincremental; no realiza updates de filas
 *   existentes.
 *
 * Respuesta exitosa:
 * {
 *   "status":"ok",
 *   "mensaje":"Importación completada correctamente.",
 *   "modo":"incremental",
 *   "base_datos_destino":"...",
 *   "tablas_importadas":9,
 *   "filas_importadas":684,
 *   "detalle":{ ... },
 *   "duracion_ms":123
 * }
 */

require_once '../config/configDB.php';

// ============================================================
// CONFIGURACIÓN
// ============================================================

/**
 * Token secreto de importación.
 *
 * Debe coincidir con el utilizado por el cliente
 * encargado de enviar el respaldo.
 */
define('IMPORT_TOKEN', 'quesucede');

// ============================================================
// HEADERS
// ============================================================

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Import-Token, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// ============================================================
// HELPERS
// ============================================================

/**
 * Envía una respuesta JSON y finaliza la ejecución.
 */
function responder(int $codigo, array $payload): void
{
    http_response_code($codigo);

    echo json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
    );

    exit();
}

/**
 * Envía una respuesta de error.
 */
function responder_error(int $codigo, string $mensaje): void
{
    responder($codigo, [
        'status' => 'error',
        'message' => $mensaje
    ]);
}

/**
 * Valida nombres de tablas.
 *
 * Evita SQL Injection al momento de construir
 * consultas dinámicamente.
 */
function validarNombreTabla(string $tabla): bool
{
    return preg_match('/^[a-zA-Z0-9_]+$/', $tabla) === 1;
}

/**
 * Valida nombres de bases de datos.
 *
 * Mismo criterio que validarNombreTabla: solo
 * letras, números y guion bajo. Evita SQL Injection
 * al construir el select_db()/consultas dinámicamente.
 */
function validarNombreBD(string $bd): bool
{
    return preg_match('/^[a-zA-Z0-9_]+$/', $bd) === 1;
}

/**
 * Valida nombres de columnas.
 *
 * Mismo criterio que validarNombreTabla, usado para
 * validar la columna autoincremental en modo incremental.
 */
function validarNombreColumna(string $columna): bool
{
    return preg_match('/^[a-zA-Z0-9_]+$/', $columna) === 1;
}

/**
 * Verifica que una base de datos exista en el servidor.
 */
function existeBaseDeDatos(mysqli $conn, string $bd): bool
{
    $stmt = $conn->prepare(
        "SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?"
    );

    if (!$stmt) {
        return false;
    }

    $stmt->bind_param('s', $bd);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $existe = $resultado->num_rows > 0;

    $stmt->close();

    return $existe;
}

/**
 * Obtiene automáticamente el nombre de la columna PK de una
 * tabla, consultando information_schema.
 *
 * Si la PK es compuesta (varias columnas), retorna la primera
 * según ORDINAL_POSITION. Pensado para PKs autoincrementales
 * de una sola columna, que es el caso típico.
 *
 * Retorna null si la tabla no tiene PK definida o si ocurre
 * algún error en la consulta.
 */
function obtenerColumnaPK(mysqli $conn, string $tabla): ?string
{
    if (!validarNombreTabla($tabla)) {
        return null;
    }

    $stmt = $conn->prepare(
        "SELECT COLUMN_NAME
         FROM information_schema.KEY_COLUMN_USAGE
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = ?
           AND CONSTRAINT_NAME = 'PRIMARY'
         ORDER BY ORDINAL_POSITION
         LIMIT 1"
    );

    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('s', $tabla);
    $stmt->execute();

    $resultado = $stmt->get_result();
    $fila = $resultado->fetch_assoc();

    $stmt->close();

    return $fila['COLUMN_NAME'] ?? null;
}

/**
 * Obtiene el último ID (MAX) existente en una tabla, para
 * el modo de importación incremental.
 *
 * Retorna null si la tabla está vacía, si la columna no
 * existe, o si ocurre algún error en la consulta.
 */
function obtenerUltimoId(mysqli $conn, string $tabla, string $columnaId): ?int
{
    if (!validarNombreTabla($tabla) || !validarNombreColumna($columnaId)) {
        return null;
    }

    $sql = sprintf(
        "SELECT MAX(`%s`) AS ultimo FROM `%s`",
        $columnaId,
        $tabla
    );

    $resultado = @$conn->query($sql);

    if (!$resultado) {
        // Puede fallar si la tabla no tiene esa columna; en ese
        // caso se trata como si no hubiera último id (se importa todo).
        return null;
    }

    $fila = $resultado->fetch_assoc();

    return ($fila && $fila['ultimo'] !== null) ? (int) $fila['ultimo'] : null;
}

/**
 * Calcula el último (máximo) id presente dentro de un array
 * de filas del JSON de respaldo, para una columna dada.
 *
 * Se usa para reportar hasta dónde llega el backup, de forma
 * independiente al MAX(id) real de la tabla destino.
 *
 * Retorna null si el array está vacío o ninguna fila tiene
 * la columna indicada con un valor numérico.
 */
function obtenerUltimoIdEnJson(array $filas, string $columnaId): ?int
{
    $maximo = null;

    foreach ($filas as $registro) {

        if (!is_array($registro) || !isset($registro[$columnaId])) {
            continue;
        }

        if (!is_numeric($registro[$columnaId])) {
            continue;
        }

        $valor = (int) $registro[$columnaId];

        if ($maximo === null || $valor > $maximo) {
            $maximo = $valor;
        }
    }

    return $maximo;
}

/**
 * Genera dinámicamente un INSERT preparado.
 *
 * Retorna:
 *
 * INSERT INTO tabla
 * (campo1,campo2,...)
 * VALUES (?,?,...)
 */
function construirInsert(string $tabla, array $registro): array
{
    $columnas = array_keys($registro);

    $placeholders = implode(',', array_fill(0, count($columnas), '?'));

    $sql = sprintf(
        "INSERT INTO `%s` (%s) VALUES (%s)",
        $tabla,
        implode(',', array_map(
            fn($c) => "`$c`",
            $columnas
        )),
        $placeholders
    );

    return [
        'sql' => $sql,
        'columnas' => $columnas,
        'valores' => array_values($registro)
    ];
}

/**
 * Determina automáticamente el tipo mysqli
 * para bind_param().
 */
function obtenerTipos(array $valores): string
{
    $tipos = '';

    foreach ($valores as $valor) {

        if (is_int($valor)) {
            $tipos .= 'i';
        } elseif (is_float($valor)) {
            $tipos .= 'd';
        } elseif (is_null($valor)) {
            $tipos .= 's';
        } else {
            $tipos .= 's';
        }
    }

    return $tipos;
}

// ============================================================
// VALIDACIONES
// ============================================================

// Método permitido

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder_error(
        405,
        'Método no permitido. Use POST.'
    );
}

// Archivo recibido

if (!isset($_FILES['backup'])) {
    responder_error(
        400,
        'Debe enviar un archivo JSON en el campo "backup".'
    );
}

if ($_FILES['backup']['error'] !== UPLOAD_ERR_OK) {
    responder_error(
        400,
        'Error al recibir el archivo.'
    );
}

// Extensión

$extension = strtolower(
    pathinfo(
        $_FILES['backup']['name'],
        PATHINFO_EXTENSION
    )
);

if ($extension !== 'json') {
    responder_error(
        400,
        'El archivo debe tener extensión .json.'
    );
}

// ============================================================
// AUTENTICACIÓN
// ============================================================

$tokenRecibido =
    $_POST['token']
    ?? ($_SERVER['HTTP_X_IMPORT_TOKEN'] ?? '');

if (empty($tokenRecibido)) {

    responder_error(
        401,
        'Token requerido. Envíelo mediante el header X-Import-Token o como campo POST "token".'
    );
}

// Comparación segura

if (!hash_equals(IMPORT_TOKEN, $tokenRecibido)) {

    error_log(
        "[IMPORT] Intento con token inválido desde: " .
            ($_SERVER['REMOTE_ADDR'] ?? 'unknown')
    );

    responder_error(
        403,
        'Token inválido.'
    );
}

// ============================================================
// LECTURA DEL JSON
// ============================================================

$contenido = file_get_contents(
    $_FILES['backup']['tmp_name']
);

if ($contenido === false) {

    responder_error(
        400,
        'No fue posible leer el archivo.'
    );
}

$json = json_decode($contenido, true);

if (json_last_error() !== JSON_ERROR_NONE) {

    responder_error(
        400,
        'El archivo no contiene un JSON válido.'
    );
}

if (!isset($json['status']) || $json['status'] !== 'ok') {

    responder_error(
        400,
        'El archivo de respaldo es inválido.'
    );
}

if (!isset($json['base_datos'])) {

    responder_error(
        400,
        'No existe la propiedad "base_datos".'
    );
}

if (
    !isset($json['orden_importacion']) ||
    !is_array($json['orden_importacion'])
) {

    responder_error(
        400,
        'No existe un orden de importación válido.'
    );
}

if (
    !isset($json['tablas']) ||
    !is_array($json['tablas'])
) {

    responder_error(
        400,
        'No existe la colección de tablas.'
    );
}

// Validar estructura de cada tabla

foreach ($json['orden_importacion'] as $tabla) {

    if (!validarNombreTabla($tabla)) {

        responder_error(
            400,
            "Nombre de tabla inválido: $tabla"
        );
    }

    if (!isset($json['tablas'][$tabla])) {

        responder_error(
            400,
            "No existe información para la tabla '$tabla'."
        );
    }

    if (!array_key_exists(
        'data',
        $json['tablas'][$tabla]
    )) {

        responder_error(
            400,
            "La tabla '$tabla' no contiene la propiedad data."
        );
    }

    if (!is_array($json['tablas'][$tabla]['data'])) {

        responder_error(
            400,
            "La propiedad data de '$tabla' es inválida."
        );
    }
}

// ============================================================
// BASE DE DATOS DESTINO
// ============================================================

/**
 * Nombre de la base de datos donde se importarán los datos.
 *
 * Se puede indicar explícitamente vía POST (campo
 * "base_datos_destino"). Si no se envía, se usa por
 * defecto la propiedad "base_datos" del propio JSON
 * de respaldo (comportamiento anterior, retrocompatible).
 */
$bdDestino = trim($_POST['base_datos_destino'] ?? $json['base_datos']);

if (empty($bdDestino)) {
    responder_error(
        400,
        'Debe indicar la base de datos destino en el campo POST "base_datos_destino".'
    );
}

if (!validarNombreBD($bdDestino)) {
    responder_error(
        400,
        "Nombre de base de datos inválido: $bdDestino"
    );
}

if (!existeBaseDeDatos($conn, $bdDestino)) {
    responder_error(
        400,
        "La base de datos '$bdDestino' no existe en el servidor."
    );
}

if (!$conn->select_db($bdDestino)) {
    responder_error(
        500,
        "No fue posible seleccionar la base de datos '$bdDestino'. " . $conn->error
    );
}

// ============================================================
// MODO DE IMPORTACIÓN
// ============================================================

/**
 * "completo"    → vacía cada tabla y reimporta todo (comportamiento original).
 * "incremental" → no vacía nada; solo inserta filas con id > MAX(id) actual.
 */
$modoImportacion = $_POST['modo'] ?? 'completo';

if (!in_array($modoImportacion, ['completo', 'incremental'], true)) {
    responder_error(
        400,
        'El parámetro "modo" debe ser "completo" o "incremental".'
    );
}

/**
 * Permite indicar, por tabla, el nombre de la columna
 * autoincremental si no se llama "id".
 *
 * Formato esperado (POST, campo "columnas_id"):
 * {"tabla1":"id_tabla1","tabla2":"id"}
 */
$columnasId = [];

if (!empty($_POST['columnas_id'])) {

    $decoded = json_decode($_POST['columnas_id'], true);

    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
        $columnasId = $decoded;
    } else {
        responder_error(
            400,
            'El campo "columnas_id" debe ser un JSON válido de la forma {"tabla":"columna"}.'
        );
    }
}

// ============================================================
// RESTAURACIÓN
// ============================================================

$inicio = microtime(true);

$totalTablas = 0;
$totalFilas = 0;
$detalle = [];

try {

    // Iniciar transacción
    $conn->begin_transaction();

    // Desactivar temporalmente las restricciones FK
    if (!$conn->query("SET FOREIGN_KEY_CHECKS=0")) {
        throw new Exception(
            "No fue posible desactivar FOREIGN_KEY_CHECKS. " . $conn->error
        );
    }

    // ========================================================
    // VACIAR TABLAS (solo en modo "completo")
    // Se utiliza el orden inverso del exportador para evitar
    // conflictos de claves foráneas.
    // ========================================================

    if ($modoImportacion === 'completo') {

        $ordenTruncate = array_reverse($json['orden_importacion']);

        foreach ($ordenTruncate as $tabla) {

            if (!validarNombreTabla($tabla)) {
                throw new Exception(
                    "Nombre de tabla inválido detectado: $tabla"
                );
            }

            $sqlTruncate = "TRUNCATE TABLE `$tabla`";

            if (!$conn->query($sqlTruncate)) {

                error_log(
                    "[IMPORT] Error truncando tabla $tabla: " .
                    $conn->error
                );

                throw new Exception(
                    "No fue posible vaciar la tabla '$tabla'."
                );
            }
        }
    }

    // ========================================================
    // IMPORTAR TABLAS
    // ========================================================

    foreach ($json['orden_importacion'] as $tabla) {

        if (!validarNombreTabla($tabla)) {
            throw new Exception(
                "Nombre de tabla inválido detectado: $tabla"
            );
        }

        $filas = $json['tablas'][$tabla]['data'];

        $ultimoIdPrevio = null;
        $ultimoIdEnJson = null;

        // ----------------------------------------------------
        // MODO INCREMENTAL: filtrar solo filas nuevas
        // ----------------------------------------------------
        if ($modoImportacion === 'incremental') {

            // Prioridad: 1) override manual en columnas_id,
            // 2) PK detectada automáticamente vía information_schema.
            $columnaId = $columnasId[$tabla] ?? obtenerColumnaPK($conn, $tabla);

            if ($columnaId === null) {
                throw new Exception(
                    "No fue posible determinar la columna PK de la tabla '$tabla'. " .
                    "Indíquela manualmente mediante el campo POST \"columnas_id\"."
                );
            }

            if (!validarNombreColumna($columnaId)) {
                throw new Exception(
                    "Nombre de columna id inválido para la tabla '$tabla'."
                );
            }

            // Hasta dónde llega la tabla en el servidor (antes de importar).
            $ultimoIdPrevio = obtenerUltimoId($conn, $tabla, $columnaId);

            // Hasta dónde llega el respaldo (JSON), independientemente
            // de lo que ya exista en la BD. Solo informativo/auditoría.
            $ultimoIdEnJson = obtenerUltimoIdEnJson($filas, $columnaId);

            if ($ultimoIdPrevio !== null) {

                $filas = array_values(array_filter(
                    $filas,
                    function ($registro) use ($columnaId, $ultimoIdPrevio) {
                        return isset($registro[$columnaId])
                            && is_numeric($registro[$columnaId])
                            && (int) $registro[$columnaId] > $ultimoIdPrevio;
                    }
                ));
            }
            // Si $ultimoIdPrevio es null (tabla vacía o sin datos
            // previos), se insertan todas las filas del JSON.
        }

        $detalle[$tabla] = [
            'filas_importadas' => 0
        ];

        if ($modoImportacion === 'incremental') {
            // Ej: BD llega hasta el 100, el JSON llega hasta el 150
            // → se importan del 101 al 150 (49 filas nuevas).
            $detalle[$tabla]['ultimo_id_bd'] = $ultimoIdPrevio;
            $detalle[$tabla]['ultimo_id_json'] = $ultimoIdEnJson;
            $detalle[$tabla]['filas_nuevas_detectadas'] = count($filas);
        }

        // Si la tabla no posee registros (o no hay filas nuevas
        // en modo incremental) simplemente continuar.

        if (empty($filas)) {

            $totalTablas++;

            continue;
        }

        foreach ($filas as $registro) {

            if (!is_array($registro)) {

                throw new Exception(
                    "Registro inválido encontrado en la tabla '$tabla'."
                );
            }

            $insert = construirInsert(
                $tabla,
                $registro
            );

            $stmt = $conn->prepare(
                $insert['sql']
            );

            if (!$stmt) {

                throw new Exception(
                    "Error preparando INSERT para '$tabla'. " .
                    $conn->error
                );
            }

            $tipos = obtenerTipos(
                $insert['valores']
            );

            /*
             * bind_param requiere referencias.
             */

            $parametros = [];

            $parametros[] = &$tipos;

            foreach ($insert['valores'] as $indice => $valor) {
                $parametros[] = &$insert['valores'][$indice];
            }

            if (!call_user_func_array(
                [$stmt, 'bind_param'],
                $parametros
            )) {

                $stmt->close();

                throw new Exception(
                    "Error realizando bind_param en '$tabla'."
                );
            }

            if (!$stmt->execute()) {

                $errorSql = $stmt->error;

                $stmt->close();

                throw new Exception(
                    "Error insertando en '$tabla': " .
                    $errorSql
                );
            }

            $stmt->close();

            $detalle[$tabla]['filas_importadas']++;

            $totalFilas++;
        }

        $totalTablas++;
    }

    // ========================================================
    // REACTIVAR CLAVES FORÁNEAS
    // ========================================================

    if (!$conn->query("SET FOREIGN_KEY_CHECKS=1")) {

        throw new Exception(
            "No fue posible activar FOREIGN_KEY_CHECKS."
        );
    }

    // ========================================================
    // CONFIRMAR TRANSACCIÓN
    // ========================================================

    $conn->commit();

    $duracion = round(
        (microtime(true) - $inicio) * 1000,
        2
    );

    // ========================================================
    // LOG DE AUDITORÍA
    // ========================================================

    error_log(
        "[IMPORT] Importación exitosa" .
        " | Modo: " .
        $modoImportacion .
        " | IP: " .
        ($_SERVER['REMOTE_ADDR'] ?? 'unknown') .
        " | Fecha: " .
        date('Y-m-d H:i:s') .
        " | Archivo: " .
        ($_FILES['backup']['name'] ?? 'desconocido') .
        " | Base de datos: " .
        $bdDestino .
        " | Tablas: " .
        $totalTablas .
        " | Filas: " .
        $totalFilas .
        " | Duración: " .
        $duracion .
        " ms" .
        " | Resultado: OK"
    );

    // ========================================================
    // RESPUESTA
    // ========================================================

    responder(
        200,
        [
            'status' => 'ok',
            'mensaje' => 'Importación completada correctamente.',
            'modo' => $modoImportacion,
            'base_datos_destino' => $bdDestino,
            'tablas_importadas' => $totalTablas,
            'filas_importadas' => $totalFilas,
            'detalle' => $detalle,
            'duracion_ms' => $duracion
        ]
    );

} catch (Exception $e) {

    // ========================================================
    // ROLLBACK
    // ========================================================

    if ($conn->errno === 0 || $conn->ping()) {
        @$conn->rollback();
    }

    // Intentar restaurar FK incluso si hubo error.

    @$conn->query("SET FOREIGN_KEY_CHECKS=1");

    error_log(
        "[IMPORT ERROR] " .
        $e->getMessage() .
        " | Modo: " .
        $modoImportacion .
        " | IP: " .
        ($_SERVER['REMOTE_ADDR'] ?? 'unknown') .
        " | Fecha: " .
        date('Y-m-d H:i:s') .
        " | Archivo: " .
        ($_FILES['backup']['name'] ?? 'desconocido') .
        " | Base de datos: " .
        ($bdDestino ?? 'no definida') .
        " | Resultado: ERROR"
    );

    responder_error(
        500,
        $e->getMessage()
    );
}