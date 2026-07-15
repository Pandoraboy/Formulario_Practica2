<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/configDB.php';
require_once __DIR__ . '/../services/DescargaService.php';

$servicio = new DescargaService(
    conn: $conn,
    tokenEsperado: 'quesucede',
    raizProyecto: dirname(__DIR__, 2)
);

$servicio->ejecutar();
