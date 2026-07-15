<?php

/**
 * API Central Router
 * Centraliza la lógica común de CORS, content-type y manejo de métodos HTTP
 * 
 * Uso: Este archivo es la puerta de entrada para todas las solicitudes API
 */

// Headers CORS
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With');
header('Content-Type: application/json; charset=utf-8');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Logging básico
error_log("[API REQUEST] " . $_SERVER['REQUEST_METHOD'] . " " . $_SERVER['REQUEST_URI']);
