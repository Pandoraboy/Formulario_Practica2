<?php

declare(strict_types=1);

final class DescargaHttpException extends RuntimeException
{
    /** @param array<string, mixed> $extra */
    public function __construct(
        public readonly int $status,
        string $message,
        public readonly array $extra = []
    ) {
        parent::__construct($message);
    }
}

final class DescargaService
{
    private const INDIVIDUAL = 'individual';
    private const RANGO = 'rango';
    private const COMPLETO = 'completo';
    private const LIMITE_RANGO = 200;
    private const CHUNK = 8192;

    /** @var array<string, string> */
    private array $mimeTypes = [
        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'bmp' => 'image/bmp',
    ];

    private string $raizProyecto;
    private string $uploadsPath;

    public function __construct(
        private mysqli $conn,
        private string $tokenEsperado = 'quesucede',
        ?string $raizProyecto = null
    ) {
        $this->raizProyecto = rtrim(
            $raizProyecto ?? dirname(__DIR__, 2),
            DIRECTORY_SEPARATOR
        );
        $this->uploadsPath = $this->raizProyecto . DIRECTORY_SEPARATOR . 'uploads';
    }

    public function ejecutar(): void
    {
        $modo = null;

        try {
            $this->cors();

            if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
                http_response_code(200);
                return;
            }

            if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
                $this->fallar(405, 'Método no permitido. Use GET.');
            }

            $this->autenticar();
            $modo = $this->detectarModo($_GET);
            $parametros = $this->validarParametros($modo, $_GET);
            $documentos = $this->consultarDocumentos($modo, $parametros);

            if ($modo === self::INDIVIDUAL) {
                if ($documentos === []) {
                    $this->fallar(404, 'Documento no encontrado.');
                }

                $archivo = $this->validarArchivoIndividual($documentos[0]);
                $this->registrar(
                    'DESCARGA',
                    ['documentoid' => $archivo['id'], 'archivo' => $archivo['nombre']]
                );
                $this->enviarArchivo(
                    $archivo['ruta'],
                    $archivo['nombre'],
                    $archivo['mime']
                );
                return;
            }

            [$archivos, $omitidos] = $this->validarArchivosMultiples($documentos, $modo);

            if ($modo === self::RANGO && $archivos === []) {
                $this->fallar(
                    404,
                    'Ningún archivo del rango está disponible para descarga.',
                    ['omitidos' => $omitidos]
                );
            }

            $nombreZip = $this->nombreZip($modo, $parametros);
            $zipTemporal = $this->crearZip($modo, $archivos, $omitidos, $parametros);

            try {
                $this->registrar('EXPORT ZIP', [
                    'modo' => $modo,
                    'incluidos' => count($archivos),
                    'omitidos' => count($omitidos),
                    'zip' => $nombreZip,
                ]);
                $this->enviarArchivo($zipTemporal, $nombreZip, 'application/zip');
            } finally {
                if (is_file($zipTemporal)) {
                    @unlink($zipTemporal);
                }
            }
        } catch (DescargaHttpException $exception) {
            $this->responderJson(
                $exception->status,
                $exception->getMessage(),
                $exception->extra
            );
        } catch (Throwable $exception) {
            error_log('[ERROR DESCARGA FINAL] ' . $exception->getMessage());
            $this->responderJson(
                500,
                $modo === self::COMPLETO
                    ? 'Error interno del servidor.'
                    : 'Error del servidor.'
            );
        }
    }

    private function cors(): void
    {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, OPTIONS');
        header(
            'Access-Control-Allow-Headers: Content-Type, Authorization, '
            . 'X-Export-Token, X-Sync-Token, X-Sync-Run-ID, X-Requested-With'
        );
    }

    private function autenticar(): void
    {
        $recibido = (string) (
            $_GET['token']
            ?? $_SERVER['HTTP_X_EXPORT_TOKEN']
            ?? $_SERVER['HTTP_X_SYNC_TOKEN']
            ?? ''
        );

        if ($recibido === '') {
            $this->fallar(
                401,
                'Token requerido. Envíelo en X-Export-Token o como parámetro token.'
            );
        }

        if (!hash_equals($this->tokenEsperado, $recibido)) {
            $this->registrar('TOKEN INVALIDO');
            $this->fallar(403, 'Token inválido.');
        }
    }

    /** @param array<string, mixed> $query */
    private function detectarModo(array $query): string
    {
        if (array_key_exists('doc_id', $query)) {
            return self::INDIVIDUAL;
        }

        if (array_key_exists('doc_desde', $query) || array_key_exists('doc_hasta', $query)) {
            return self::RANGO;
        }

        return self::COMPLETO;
    }

    /**
     * @param array<string, mixed> $query
     * @return array<string, mixed>
     */
    private function validarParametros(string $modo, array $query): array
    {
        if ($modo === self::INDIVIDUAL) {
            $id = (int) ($query['doc_id'] ?? 0);

            if ($id <= 0) {
                $this->fallar(400, 'doc_id debe ser un número válido.');
            }

            return ['doc_id' => $id];
        }

        if ($modo === self::RANGO) {
            $desde = (int) ($query['doc_desde'] ?? 0);
            $hasta = (int) ($query['doc_hasta'] ?? 0);

            if ($desde <= 0 || $hasta <= 0) {
                $this->fallar(400, 'doc_desde y doc_hasta deben ser mayores que cero.');
            }

            if ($desde > $hasta) {
                $this->fallar(400, 'doc_desde no puede ser mayor que doc_hasta.');
            }

            if (($hasta - $desde + 1) > self::LIMITE_RANGO) {
                $this->fallar(
                    400,
                    'El rango no puede superar ' . self::LIMITE_RANGO . ' documentos.'
                );
            }

            return [
                'doc_desde' => $desde,
                'doc_hasta' => $hasta,
                'zip_base' => $this->sanitizarNombre(
                    (string) ($query['nombre_zip'] ?? 'documentos')
                ),
            ];
        }

        $categoria = null;

        if (isset($query['cat_id']) && $query['cat_id'] !== '') {
            $categoria = (int) $query['cat_id'];

            if (!in_array($categoria, [1, 2, 3], true)) {
                $this->fallar(400, 'cat_id inválido.');
            }
        }

        $desdeId = null;

        if (isset($query['desde_id']) && $query['desde_id'] !== '') {
            if (!is_numeric($query['desde_id'])) {
                $this->fallar(400, 'desde_id debe ser numérico.');
            }

            $desdeId = (int) $query['desde_id'];

            if ($desdeId < 0) {
                $this->fallar(400, 'desde_id debe ser mayor o igual a cero.');
            }
        }

        $hastaId = null;

        if (isset($query['hasta_id']) && $query['hasta_id'] !== '') {
            if (!is_numeric($query['hasta_id'])) {
                $this->fallar(400, 'hasta_id debe ser numérico.');
            }

            $hastaId = (int) $query['hasta_id'];

            if ($hastaId < 0 || ($desdeId !== null && $hastaId < $desdeId)) {
                $this->fallar(400, 'hasta_id no es válido.');
            }
        }

        return [
            'cat_id' => $categoria,
            'desde_id' => $desdeId,
            'hasta_id' => $hastaId,
            'zip_base' => $this->sanitizarNombre(
                (string) ($query['nombre_zip'] ?? 'backup_documentos')
            ),
        ];
    }

    /**
     * @param array<string, mixed> $parametros
     * @return list<array<string, mixed>>
     */
    private function consultarDocumentos(string $modo, array $parametros): array
    {
        $where = ['1 = 1'];
        $tipos = '';
        $valores = [];

        if ($modo === self::INDIVIDUAL) {
            $where[] = 'documentoid = ?';
            $tipos = 'i';
            $valores[] = $parametros['doc_id'];
        } elseif ($modo === self::RANGO) {
            $where[] = 'documentoid BETWEEN ? AND ?';
            $tipos = 'ii';
            $valores[] = $parametros['doc_desde'];
            $valores[] = $parametros['doc_hasta'];
        } else {
            if ($parametros['cat_id'] !== null) {
                $where[] = 'cat_id = ?';
                $tipos .= 'i';
                $valores[] = $parametros['cat_id'];
            }

            if ($parametros['desde_id'] !== null) {
                $where[] = 'documentoid > ?';
                $tipos .= 'i';
                $valores[] = $parametros['desde_id'];
            }

            if ($parametros['hasta_id'] !== null) {
                $where[] = 'documentoid <= ?';
                $tipos .= 'i';
                $valores[] = $parametros['hasta_id'];
            }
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
                tipo_documento,
                descripcion
            FROM v_documentos_para_descargar
            WHERE " . implode(' AND ', $where) . "
            ORDER BY documentoid ASC
        ";

        if ($modo === self::INDIVIDUAL) {
            $sql .= ' LIMIT 1';
        }

        $stmt = $this->conn->prepare($sql);

        if ($stmt === false) {
            throw new RuntimeException('No fue posible preparar la consulta.');
        }

        try {
            if ($tipos !== '') {
                $stmt->bind_param($tipos, ...$valores);
            }

            if (!$stmt->execute()) {
                throw new RuntimeException('No fue posible ejecutar la consulta.');
            }

            $resultado = $stmt->get_result();
            $filas = $resultado->fetch_all(MYSQLI_ASSOC);
            $resultado->free();
        } finally {
            $stmt->close();
        }

        if ($filas === [] && $modo !== self::COMPLETO) {
            $this->fallar(404, 'No se encontraron documentos para la solicitud.');
        }

        return $filas;
    }

    /**
     * @param array<string, mixed> $documento
     * @return array{id:int,ruta:string,nombre:string,mime:string}
     */
    private function validarArchivoIndividual(array $documento): array
    {
        $ruta = $this->resolverRuta((string) ($documento['ruta_archivo'] ?? ''));

        if (!is_file($ruta) || !is_readable($ruta)) {
            $this->fallar(404, 'Archivo no encontrado en el servidor.');
        }

        $nombre = $this->nombreDocumento($documento);
        $extension = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));

        if (!isset($this->mimeTypes[$extension])) {
            $this->fallar(403, 'Tipo de archivo no permitido.');
        }

        return [
            'id' => (int) $documento['documentoid'],
            'ruta' => $ruta,
            'nombre' => $nombre,
            'mime' => $this->mimeTypes[$extension],
        ];
    }

    /**
     * @param list<array<string, mixed>> $documentos
     * @return array{
     *   0:list<array{id:int,ruta:string,nombre:string,tipo:string,candidato:string,rut:string,zip_path?:string}>,
     *   1:list<array{id:int,motivo:string}>
     * }
     */
    private function validarArchivosMultiples(array $documentos, string $modo): array
    {
        $archivos = [];
        $omitidos = [];

        foreach ($documentos as $documento) {
            $id = (int) ($documento['documentoid'] ?? 0);

            try {
                $ruta = $this->resolverRuta((string) ($documento['ruta_archivo'] ?? ''));
            } catch (DescargaHttpException $exception) {
                $motivo = (string) ($exception->extra['motivo'] ?? 'ruta_invalida');
                $omitidos[] = ['id' => $id, 'motivo' => $motivo];
                continue;
            }

            if (!is_file($ruta)) {
                $omitidos[] = ['id' => $id, 'motivo' => 'archivo_no_encontrado'];
                continue;
            }

            if (!is_readable($ruta)) {
                $omitidos[] = ['id' => $id, 'motivo' => 'archivo_no_legible'];
                continue;
            }

            $nombre = $this->nombreDocumento($documento);
            $extension = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));

            if (!isset($this->mimeTypes[$extension])) {
                $omitidos[] = ['id' => $id, 'motivo' => 'tipo_no_permitido'];
                continue;
            }

            $archivo = [
                'id' => $id,
                'ruta' => $ruta,
                'nombre' => $nombre,
                'tipo' => (string) ($documento['tipo_documento'] ?? 'documento'),
                'candidato' => (string) ($documento['nombre_candidato'] ?? ''),
                'rut' => (string) ($documento['rut'] ?? ''),
            ];

            if ($modo === self::COMPLETO) {
                $archivo['zip_path'] = $this->rutaZipSegura($ruta);
            }

            $archivos[] = $archivo;
        }

        return [$archivos, $omitidos];
    }

    private function resolverRuta(string $rutaBaseDatos): string
    {
        $original = trim($rutaBaseDatos);

        if ($original === '') {
            $this->fallar(403, 'Ruta de archivo vacía.', ['motivo' => 'ruta_vacia']);
        }

        $normalizada = str_replace('\\', '/', $original);

        if (str_starts_with($normalizada, '/')
            || preg_match('/^[A-Za-z]:\//', $normalizada) === 1) {
            $this->fallar(
                403,
                'La ruta absoluta no está permitida.',
                ['motivo' => 'ruta_absoluta_no_permitida']
            );
        }

        $segmentos = explode('/', $normalizada);
        if (in_array('..', $segmentos, true)) {
            $this->fallar(
                403,
                'La ruta contiene navegación hacia carpetas superiores.',
                ['motivo' => 'ruta_con_parent_traversal']
            );
        }

        $relativa = ltrim(
            str_replace('/', DIRECTORY_SEPARATOR, $normalizada),
            DIRECTORY_SEPARATOR
        );

        $uploads = realpath($this->uploadsPath);
        if ($uploads === false) {
            throw new RuntimeException('No existe la carpeta uploads del Proyecto 1.');
        }

        $candidata = $this->raizProyecto . DIRECTORY_SEPARATOR . $relativa;
        $real = realpath($candidata);

        if ($real === false) {
            $this->fallar(
                404,
                'Archivo no encontrado.',
                ['motivo' => 'archivo_no_encontrado']
            );
        }

        $realNormalizada = str_replace('\\', '/', $real);
        $uploadsNormalizada = rtrim(str_replace('\\', '/', $uploads), '/');

        if (!str_starts_with($realNormalizada, $uploadsNormalizada . '/')) {
            $this->fallar(
                403,
                'Ruta fuera de uploads.',
                ['motivo' => 'ruta_fuera_de_uploads']
            );
        }

        return $real;
    }

    private function rutaZipSegura(string $rutaReal): string
    {
        $uploads = realpath($this->uploadsPath);

        if ($uploads === false) {
            throw new RuntimeException('No existe la carpeta uploads.');
        }

        $archivo = str_replace('\\', '/', $rutaReal);
        $base = rtrim(str_replace('\\', '/', $uploads), '/');

        if (!str_starts_with($archivo, $base . '/')) {
            throw new RuntimeException('Archivo fuera de uploads.');
        }

        return 'uploads/' . ltrim(substr($archivo, strlen($base)), '/');
    }

    /**
     * @param list<array<string, mixed>> $archivos
     * @param list<array<string, mixed>> $omitidos
     * @param array<string, mixed> $parametros
     */
    private function crearZip(
        string $modo,
        array $archivos,
        array $omitidos,
        array $parametros
    ): string {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('La extensión PHP zip no está habilitada.');
        }

        $temporal = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . ($modo === self::RANGO ? 'descarga_' : 'export_')
            . bin2hex(random_bytes(8))
            . '.zip';

        $zip = new ZipArchive();
        $resultado = $zip->open($temporal, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        if ($resultado !== true) {
            throw new RuntimeException('No fue posible crear el ZIP.');
        }

        $empaquetados = [];
        $rutasUsadas = [];

        try {
            foreach ($archivos as $archivo) {
                $rutaZip = $modo === self::RANGO
                    ? $archivo['nombre']
                    : $archivo['zip_path'];

                $rutaZip = str_replace('\\', '/', (string) $rutaZip);

                $archivoCompartido = false;

                if (isset($rutasUsadas[$rutaZip])) {
                    if ($modo === self::COMPLETO) {
                        // Varios registros de documento pueden apuntar al mismo archivo físico.
                        // El archivo se agrega una sola vez al ZIP, pero cada documentoid se
                        // conserva como una referencia independiente en _manifest.json.
                        $archivoCompartido = true;
                        $size = (int) $rutasUsadas[$rutaZip]['size'];
                        $hash = (string) $rutasUsadas[$rutaZip]['sha256'];
                    } else {
                        $info = pathinfo($rutaZip);
                        $directorio = ($info['dirname'] ?? '.') !== '.'
                            ? $info['dirname'] . '/'
                            : '';
                        $extension = empty($info['extension'])
                            ? ''
                            : '.' . $info['extension'];
                        $rutaZip = $directorio
                            . ($info['filename'] ?? 'archivo')
                            . '_' . $archivo['id']
                            . $extension;
                    }
                }

                if (!$archivoCompartido) {
                    if (!$zip->addFile($archivo['ruta'], $rutaZip)) {
                        throw new RuntimeException(
                            'No fue posible agregar el documento ' . $archivo['id'] . ' al ZIP.'
                        );
                    }

                    $size = filesize($archivo['ruta']);
                    $hash = hash_file('sha256', $archivo['ruta']);

                    if ($size === false || !is_string($hash)) {
                        throw new RuntimeException(
                            'No fue posible calcular la integridad del documento ' . $archivo['id'] . '.'
                        );
                    }

                    $rutasUsadas[$rutaZip] = [
                        'size' => $size,
                        'sha256' => $hash,
                    ];
                }

                $archivo['zip_path'] = $rutaZip;
                $archivo['size'] = $size;
                $archivo['sha256'] = $hash;
                $empaquetados[] = $archivo;
            }

            $texto = $modo === self::RANGO
                ? $this->manifiestoRango($empaquetados, $omitidos, $parametros)
                : $this->manifiestoTexto($empaquetados, $omitidos, $parametros);

            $nombreTexto = $modo === self::RANGO
                ? '_contenido.txt'
                : '_manifiesto.txt';

            if (!$zip->addFromString($nombreTexto, $texto)) {
                throw new RuntimeException('No fue posible agregar el manifiesto de texto.');
            }

            if ($modo === self::COMPLETO) {
                $json = $this->manifiestoJson($empaquetados, $omitidos);

                if (!$zip->addFromString('_manifest.json', $json)) {
                    throw new RuntimeException('No fue posible agregar _manifest.json.');
                }
            }
        } catch (Throwable $exception) {
            $zip->close();
            @unlink($temporal);
            throw $exception;
        }

        if (!$zip->close()) {
            @unlink($temporal);
            throw new RuntimeException('No fue posible cerrar el ZIP.');
        }

        return $temporal;
    }

    /**
     * @param list<array<string, mixed>> $archivos
     * @param list<array<string, mixed>> $omitidos
     * @param array<string, mixed> $parametros
     */
    private function manifiestoTexto(
        array $archivos,
        array $omitidos,
        array $parametros
    ): string {
        $texto = "===============================================\n";
        $texto .= "  BACKUP DE DOCUMENTOS\n";
        $texto .= "===============================================\n";
        $texto .= 'Generado:          ' . date('Y-m-d H:i:s') . "\n";
        $texto .= 'Total referencias:  ' . count($archivos) . "\n";
        $texto .= 'Archivos únicos:    ' . count(array_unique(array_column($archivos, 'zip_path'))) . "\n";
        $texto .= 'Total omitidos:    ' . count($omitidos) . "\n";

        if ($parametros['cat_id'] !== null) {
            $texto .= 'Filtro categoría:  ' . $parametros['cat_id'] . "\n";
        }

        if ($parametros['desde_id'] !== null) {
            $texto .= 'Desde ID:          ' . $parametros['desde_id'] . "\n";
        }

        if ($parametros['hasta_id'] !== null) {
            $texto .= 'Hasta ID:          ' . $parametros['hasta_id'] . "\n";
        }

        $texto .= "\n--- ARCHIVOS INCLUIDOS ---\n";

        foreach ($archivos as $archivo) {
            $texto .= '[' . $archivo['id'] . '] ' . $archivo['zip_path']
                . ' | ' . $archivo['candidato']
                . ' (' . $archivo['tipo'] . ")\n";
        }

        if ($omitidos !== []) {
            $texto .= "\n--- ARCHIVOS OMITIDOS ---\n";

            foreach ($omitidos as $omitido) {
                $texto .= 'ID ' . $omitido['id'] . ': ' . $omitido['motivo'] . "\n";
            }
        }

        return $texto;
    }

    /**
     * @param list<array<string, mixed>> $archivos
     * @param list<array<string, mixed>> $omitidos
     */
    private function manifiestoJson(array $archivos, array $omitidos): string
    {
        $files = [];

        foreach ($archivos as $archivo) {
            $files[] = [
                'document_id' => (int) $archivo['id'],
                'path' => (string) $archivo['zip_path'],
                'size' => (int) $archivo['size'],
                'sha256' => (string) $archivo['sha256'],
            ];
        }

        $payload = [
            'format_version' => 1,
            'generated_at' => date(DATE_ATOM),
            'run_id' => $this->runId(),
            'total_included' => count($files),
            'total_unique_files' => count(array_unique(array_column($files, 'path'))),
            'total_omitted' => count($omitidos),
            'files' => $files,
            'omitted' => array_values($omitidos),
        ];

        return json_encode(
            $payload,
            JSON_PRETTY_PRINT
            | JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES
            | JSON_THROW_ON_ERROR
        ) . "\n";
    }

    /**
     * @param list<array<string, mixed>> $archivos
     * @param list<array<string, mixed>> $omitidos
     * @param array<string, mixed> $parametros
     */
    private function manifiestoRango(
        array $archivos,
        array $omitidos,
        array $parametros
    ): string {
        $texto = "Documentos incluidos en este ZIP\n";
        $texto .= 'Rango: ID ' . $parametros['doc_desde']
            . ' a ' . $parametros['doc_hasta'] . "\n";
        $texto .= 'Generado: ' . date('Y-m-d H:i:s') . "\n\n";

        foreach ($archivos as $archivo) {
            $texto .= '- [' . $archivo['id'] . '] '
                . $archivo['nombre']
                . ' (' . $archivo['tipo'] . ")\n";
        }

        if ($omitidos !== []) {
            $texto .= "\nDocumentos omitidos:\n";

            foreach ($omitidos as $omitido) {
                $texto .= '- ID ' . $omitido['id'] . ': '
                    . $omitido['motivo'] . "\n";
            }
        }

        return $texto;
    }

    /**
     * @param array<string, mixed> $documento
     */
    private function nombreDocumento(array $documento): string
    {
        return $this->sanitizarNombre(
            (string) (
                $documento['nombre_original']
                ?? $documento['nombre_archivo']
                ?? 'documento'
            )
        );
    }

    private function sanitizarNombre(string $nombre): string
    {
        $limpio = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($nombre));

        return is_string($limpio) && $limpio !== ''
            ? $limpio
            : 'archivo';
    }

    /**
     * @param array<string, mixed> $parametros
     */
    private function nombreZip(string $modo, array $parametros): string
    {
        if ($modo === self::RANGO) {
            return $parametros['zip_base']
                . '_' . $parametros['doc_desde']
                . '_' . $parametros['doc_hasta']
                . '.zip';
        }

        return $parametros['zip_base'] . '_' . date('Y-m-d') . '.zip';
    }

    private function enviarArchivo(string $ruta, string $nombre, string $mime): void
    {
        if (!is_file($ruta)) {
            throw new RuntimeException('El archivo a enviar no existe.');
        }

        $size = filesize($ruta);
        $handle = fopen($ruta, 'rb');

        if ($size === false || $handle === false) {
            throw new RuntimeException('No fue posible abrir el archivo para descarga.');
        }

        try {
            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            header('Content-Type: ' . $mime);
            header('Content-Disposition: attachment; filename="' . $nombre . '"');
            header('Content-Length: ' . (string) $size);
            header('Content-Transfer-Encoding: binary');
            header('Cache-Control: no-cache, no-store, must-revalidate');
            header('Pragma: no-cache');
            header('Expires: 0');

            while (!feof($handle)) {
                $chunk = fread($handle, self::CHUNK);

                if ($chunk === false) {
                    throw new RuntimeException('Error leyendo el archivo.');
                }

                echo $chunk;
            }
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param array<string, mixed> $extra
     */
    private function responderJson(int $status, string $mensaje, array $extra = []): void
    {
        if (headers_sent()) {
            error_log('[ERROR RESPUESTA] ' . $mensaje);
            return;
        }

        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode(
            array_merge(
                ['status' => 'error', 'message' => $mensaje],
                $extra
            ),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
    }

    /**
     * @param array<string, mixed> $extra
     */
    private function fallar(int $status, string $mensaje, array $extra = []): never
    {
        throw new DescargaHttpException($status, $mensaje, $extra);
    }

    /**
     * @param array<string, mixed> $contexto
     */
    private function registrar(string $evento, array $contexto = []): void
    {
        $contexto['ip'] = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $contexto['run_id'] = $this->runId();

        error_log(
            '[' . $evento . '] '
            . json_encode(
                $contexto,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            )
        );
    }

    private function runId(): ?string
    {
        $runId = trim((string) ($_SERVER['HTTP_X_SYNC_RUN_ID'] ?? ''));

        return $runId !== '' ? $runId : null;
    }
}
