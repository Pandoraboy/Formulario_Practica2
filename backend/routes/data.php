<?php

require_once '../controllers/dataController.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$controller = new DataController();

try {
    
    // Parse action from query string
    $action = $_GET['action'] ?? null;
    
    switch ($action) {
        
        /**
         * GET REGIONES
         * Endpoint: GET /api/data?action=regiones
         */
        case 'regiones':
            $controller->getRegiones();
            break;
        
        /**
         * GET PROVINCIAS BY REGION
         * Endpoint: GET /api/data?action=provincias&regionid=1
         */
        case 'provincias':
            $regionid = $_GET['regionid'] ?? null;
            if (!$regionid) {
                http_response_code(400);
                echo json_encode([
                    "status" => "error",
                    "message" => "Region ID requerido"
                ]);
                exit();
            }
            $controller->getProvincias($regionid);
            break;
        
        /**
         * GET COMUNAS BY PROVINCIA
         * Endpoint: GET /api/data?action=comunas&provinciaid=1
         */
        case 'comunas':
            $provinciaid = $_GET['provinciaid'] ?? null;
            if (!$provinciaid) {
                http_response_code(400);
                echo json_encode([
                    "status" => "error",
                    "message" => "Provincia ID requerido"
                ]);
                exit();
            }
            $controller->getComunas($provinciaid);
            break;
        
        /**
         * GET NIVELES EDUCACIONALES
         * Endpoint: GET /api/data?action=niveles
         */
        case 'niveles':
            $controller->getNiveles();
            break;
        
        /**
         * GET PROFESIONES
         * Endpoint: GET /api/data?action=profesiones
         */
        case 'profesiones':
            $controller->getProfesiones();
            break;
        
        /**
         * GET CATEGORIAS DOCUMENTO
         * Endpoint: GET /api/data?action=categorias
         */
        case 'categorias':
            $controller->getCategorias();
            break;
        
        default:
            http_response_code(400);
            echo json_encode([
                "status" => "error",
                "message" => "Acción no válida. Opciones: regiones, provincias, comunas, niveles, profesiones, categorias"
            ]);
            break;
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
    error_log("[DATA ROUTE ERROR] " . $e->getMessage());
}
