<?php

/**
 * Database Configuration
 * 
 * Carga configuración desde .env
 * Establece conexión MySQL
 */

require_once __DIR__ . '/env.php';

// Get database configuration from .env
$db_config = getDatabaseConfig();

$host = $db_config['host'];
$user = $db_config['username'];
$pass = $db_config['password'];
$db   = $db_config['database'];
$charset = $db_config['charset'];

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    http_response_code(500);
    error_log("[BD] Error de conexión: " . $conn->connect_error);
    die(json_encode([
        "status" => "error",
        "message" => "Error de conexión a la base de datos",
        "error" => config('APP_DEBUG') ? $conn->connect_error : null
    ]));
}

$conn->set_charset($charset);

if (config('APP_DEBUG')) {
    error_log("[BD] Conectado a: " . $db);
}