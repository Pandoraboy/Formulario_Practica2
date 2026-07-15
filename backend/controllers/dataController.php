<?php

/**
 * DataController
 * Controlador de datos de referencia para poblar dropdowns y combos
 * 
 * Proporciona métodos para obtener datos de tablas de referencia:
 * - Regiones y estructura geográfica (provincia, comuna)
 * - Niveles educacionales
 * - Profesiones
 * - Categorías de documentos
 */

require_once '../config/configDB.php';
require_once '../models/Region.php';
require_once '../models/Provincia.php';
require_once '../models/Comuna.php';
require_once '../models/NivelEducacional.php';
require_once '../models/Profesion.php';
require_once '../models/CategoriaDocumento.php';

class DataController {

    /**
     * GET REGIONES
     * Retorna lista de todas las regiones activas
     * 
     * @return array {status, data:[regiones]}
     */
    public function getRegiones() {
        try {
            $model = new Region();
            $regiones = $model->getAll();
            
            if (!$regiones) {
                $regiones = [];
            }
            
            http_response_code(200);
            echo json_encode([
                "status" => "success",
                "count" => count($regiones),
                "data" => $regiones
            ]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode([
                "status" => "error",
                "message" => $e->getMessage()
            ]);
            error_log("[DataController] getRegiones Error: " . $e->getMessage());
        }
    }

    /**
     * GET PROVINCIAS BY REGION
     * Retorna provincias de una región específica
     * 
     * @param int $regionid ID de región
     * @return array {status, data:[provincias]}
     */
    public function getProvincias($regionid) {
        try {
            if (!$regionid || !is_numeric($regionid)) {
                throw new Exception("Region ID requerido y debe ser numérico");
            }
            
            $model = new Provincia();
            $provincias = $model->getByRegion($regionid);
            
            if (!$provincias) {
                $provincias = [];
            }
            
            http_response_code(200);
            echo json_encode([
                "status" => "success",
                "count" => count($provincias),
                "data" => $provincias
            ]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode([
                "status" => "error",
                "message" => $e->getMessage()
            ]);
            error_log("[DataController] getProvincias Error: " . $e->getMessage());
        }
    }

    /**
     * GET COMUNAS BY PROVINCIA
     * Retorna comunas de una provincia específica
     * 
     * @param int $provinciaid ID de provincia
     * @return array {status, data:[comunas]}
     */
    public function getComunas($provinciaid) {
        try {
            if (!$provinciaid || !is_numeric($provinciaid)) {
                throw new Exception("Provincia ID requerido y debe ser numérico");
            }
            
            $model = new Comuna();
            $comunas = $model->getByProvincia($provinciaid);
            
            if (!$comunas) {
                $comunas = [];
            }
            
            http_response_code(200);
            echo json_encode([
                "status" => "success",
                "count" => count($comunas),
                "data" => $comunas
            ]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode([
                "status" => "error",
                "message" => $e->getMessage()
            ]);
            error_log("[DataController] getComunas Error: " . $e->getMessage());
        }
    }

    /**
     * GET NIVELES EDUCACIONALES
     * Retorna lista de todos los niveles educacionales activos
     * 
     * @return array {status, data:[niveles]}
     */
    public function getNiveles() {
        try {
            $model = new NivelEducacional();
            $niveles = $model->getAll();
            
            if (!$niveles) {
                $niveles = [];
            }
            
            http_response_code(200);
            echo json_encode([
                "status" => "success",
                "count" => count($niveles),
                "data" => $niveles
            ]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode([
                "status" => "error",
                "message" => $e->getMessage()
            ]);
            error_log("[DataController] getNiveles Error: " . $e->getMessage());
        }
    }

    /**
     * GET PROFESIONES
     * Retorna lista de todas las profesiones activas
     * 
     * @return array {status, data:[profesiones]}
     */
    public function getProfesiones() {
        try {
            $model = new Profesion();
            $profesiones = $model->getAll();
            
            if (!$profesiones) {
                $profesiones = [];
            }
            
            http_response_code(200);
            echo json_encode([
                "status" => "success",
                "count" => count($profesiones),
                "data" => $profesiones
            ]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode([
                "status" => "error",
                "message" => $e->getMessage()
            ]);
            error_log("[DataController] getProfesiones Error: " . $e->getMessage());
        }
    }

    /**
     * GET CATEGORIAS DOCUMENTO
     * Retorna lista de todas las categorías de documentos activas
     * 
     * @return array {status, data:[categorias]}
     */
    public function getCategorias() {
        try {
            $model = new CategoriaDocumento();
            $categorias = $model->getAll();
            
            if (!$categorias) {
                $categorias = [];
            }
            
            http_response_code(200);
            echo json_encode([
                "status" => "success",
                "count" => count($categorias),
                "data" => $categorias
            ]);
        } catch (Exception $e) {
            http_response_code(400);
            echo json_encode([
                "status" => "error",
                "message" => $e->getMessage()
            ]);
            error_log("[DataController] getCategorias Error: " . $e->getMessage());
        }
    }
}

$controller = new DataController();

$action = $_GET['action'] ?? null;

if ($action === 'regiones') {
    $controller->getRegiones();
} elseif ($action === 'provincias') {
    $regionid = $_GET['regionid'] ?? null;
    $controller->getProvincias($regionid);
} elseif ($action === 'comunas') {
    $provinciaid = $_GET['provinciaid'] ?? null;
    $controller->getComunas($provinciaid);
} elseif ($action === 'niveles') {
    $controller->getNiveles();
} elseif ($action === 'profesiones') {
    $controller->getProfesiones();
} elseif ($action === 'categorias') {
    $controller->getCategorias();
} else {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "Acción no válida"
    ]);
}
