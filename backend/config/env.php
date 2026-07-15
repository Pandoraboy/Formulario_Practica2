<?php

/**
 * Environment Configuration Loader
 * 
 * Carga variables de environment desde archivo .env
 * Fallback a .env.example si .env no existe
 * 
 * Uso:
 *   require_once 'config/env.php';
 *   $db_host = getenv('DB_HOST');
 *   $api_url = config('API_BASE_URL');
 */

// Detectar raíz del proyecto
$project_root = dirname(dirname(dirname(__FILE__)));

// Archivos de configuración
$env_file = $project_root . '/.env';
$example_file = $project_root . '/.env.example';
$active_file = file_exists($env_file) ? $env_file : $example_file;

/**
 * Cargar archivo .env
 */
function loadEnvFile($file_path) {
    if (!file_exists($file_path)) {
        error_log("[ENV] Archivo no encontrado: " . $file_path);
        return false;
    }
    
    $lines = file($file_path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    
    foreach ($lines as $line) {
        // Skip comments
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        
        // Skip empty lines
        if (empty(trim($line))) {
            continue;
        }
        
        // Parse KEY=VALUE
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            
            // Remove quotes if present
            if (preg_match('/^"(.*)"$/', $value, $matches)) {
                $value = $matches[1];
            } elseif (preg_match("/^'(.*)'$/", $value, $matches)) {
                $value = $matches[1];
            }
            
            // Set environment variable
            putenv("$key=$value");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }
    
    return true;
}

/**
 * Get environment variable
 * 
 * @param string $key - Variable name
 * @param mixed $default - Default value if not found
 * @return mixed
 */
function config($key, $default = null) {
    $value = getenv($key);
    
    if ($value === false) {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? $default;
    }
    
    // Parse boolean strings
    if (is_string($value)) {
        if (strtolower($value) === 'true') {
            return true;
        } elseif (strtolower($value) === 'false') {
            return false;
        } elseif (strtolower($value) === 'null') {
            return null;
        }
    }
    
    return $value;
}

/**
 * Get full path from config
 * Convierte ruta relativa a ruta absoluta
 * 
 * @param string $config_key - Configuration key
 * @return string
 */
function getPath($config_key) {
    $relative_path = config($config_key);
    
    if (strpos($relative_path, '/') === 0) {
        return $relative_path;
    }
    
    return dirname(dirname(dirname(__FILE__))) . $relative_path;
}

/**
 * Check if feature is enabled
 * 
 * @param string $feature - Feature flag name
 * @return bool
 */
function isFeatureEnabled($feature) {
    return (bool) config("FEATURE_" . strtoupper($feature), false);
}

/**
 * Get database configuration
 * 
 * @return array
 */
function getDatabaseConfig() {
    return [
        'host' => config('DB_HOST', 'localhost'),
        'port' => config('DB_PORT', 3306),
        'database' => config('DB_NAME', 'formulario_cvv'),
        'username' => config('DB_USER', 'root'),
        'password' => config('DB_PASS', ''),
        'charset' => config('DB_CHARSET', 'utf8mb4'),
        'collation' => config('DB_COLLATION', 'utf8mb4_unicode_ci'),
    ];
}

/**
 * Get API configuration
 * 
 * @return array
 */
function getApiConfig() {
    return [
        'base_url' => config('API_BASE_URL'),
        'path' => config('API_PATH'),
        'version' => config('API_VERSION', 'v1'),
        'cors_enabled' => config('CORS_ENABLED', true),
        'cors_origins' => config('CORS_ALLOWED_ORIGINS', '*'),
        'cors_methods' => config('CORS_ALLOWED_METHODS', 'GET,POST,PUT,DELETE,OPTIONS'),
    ];
}

/**
 * Get upload configuration
 * 
 * @return array
 */
function getUploadConfig() {
    return [
        'path' => getPath('UPLOAD_PATH'),
        'max_size' => config('UPLOAD_MAX_SIZE', 20971520),
        'allowed_extensions' => array_filter(
            array_map('trim', explode(',', config('UPLOAD_ALLOWED_EXTENSIONS', '')))
        ),
    ];
}

// Load environment variables
loadEnvFile($active_file);

// Log loaded environment
if (config('APP_DEBUG')) {
    error_log("[ENV] Cargado desde: " . basename($active_file));
    error_log("[ENV] Ambiente: " . config('APP_ENV'));
}
