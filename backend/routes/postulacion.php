<?php

require_once '../controllers/PostulacionController.php';

// ================= SECURITY HEADERS =================
// Allow requests from localhost and same origin
$allowed_origins = ['http://localhost:8080', 'http://localhost', 'http://127.0.0.1:8080'];
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

if (in_array($origin, $allowed_origins)) {
    header('Access-Control-Allow-Origin: ' . $origin);
} else {
    header('Access-Control-Allow-Origin: http://localhost:8080'); // Default fallback
}

header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With');
header('Access-Control-Allow-Credentials: true');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// ================= CSRF TOKEN VALIDATION =================
function validateCSRFToken($input) {
    // Extraer token del input (viene como _token)
    $token = $input['_token'] ?? null;
    
    if (!$token) {
        return [
            'valid' => false,
            'message' => 'CSRF Token faltante. Por favor, recarga el formulario.'
        ];
    }
    
    // Validar formato del token: csrf_[random]_[timestamp]
    if (strpos($token, 'csrf_') !== 0 || substr_count($token, '_') < 2) {
        return [
            'valid' => false,
            'message' => 'CSRF Token inválido. Por favor, recarga el formulario.'
        ];
    }
    
    // Validar que el token no sea muy antiguo (máximo 24 horas)
    $parts = explode('_', $token);
    if (count($parts) < 3) {
        return [
            'valid' => false,
            'message' => 'CSRF Token malformado. Por favor, recarga el formulario.'
        ];
    }
    
    $timestamp = (int)end($parts);
    $now = time() * 1000; // Convertir a ms
    $maxAge = 24 * 60 * 60 * 1000; // 24 horas
    
    if (($now - $timestamp) > $maxAge) {
        return [
            'valid' => false,
            'message' => 'CSRF Token expirado. Por favor, recarga el formulario.'
        ];
    }
    
    return ['valid' => true];
}

$controller = new PostulacionController();
$method = $_SERVER['REQUEST_METHOD'];

try {

    switch ($method) {

        /**
         * CREATE - POST
         */
        case 'POST':
            // DEBUG: Log el input crudo
            $rawInput = file_get_contents("php://input");
            error_log("=== RAW INPUT ===");
            error_log("Content-Type: " . ($_SERVER['CONTENT_TYPE'] ?? 'NO DEFINIDO'));
            error_log("Content-Length: " . ($_SERVER['CONTENT_LENGTH'] ?? '0'));
            error_log("Contenido: " . substr($rawInput, 0, 200));
            error_log("Largo: " . strlen($rawInput));
            error_log("=================");
            
            // Intentar JSON primero (si Content-Type es application/json)
            $input = null;
            if (strpos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
                $input = json_decode($rawInput, true);
                error_log("Intentó JSON decode: " . ($input ? "SUCCESS" : "FAILED"));
            }
            
            // Si JSON falló o no se intentó, usar $_POST (para multipart/form-data)
            if (!$input) {
                error_log("Usando \$_POST. Keys disponibles: " . implode(", ", array_keys($_POST)));
                error_log("\$_POST content: " . var_export($_POST, true));
                $input = $_POST;
            } else {
                error_log("JSON decodificado exitosamente");
            }

            // DEBUG MEJORADO: Log detallado de dirección
            $dirRecibida = $input['direccion'] ?? 'NO RECIBIDA';
            $dirLargo = strlen(trim($dirRecibida ?? ''));
            $dirTipo = gettype($dirRecibida ?? null);
            error_log("=== POST RECIBIDO ===" );
            error_log("  Dirección: [" . $dirRecibida . "]");
            error_log("  Tipo: " . $dirTipo . " | Largo: " . $dirLargo);
            error_log("  Keys en input: " . implode(", ", array_keys($input)));
            error_log("====================" );

            // ✅ VALIDAR CSRF TOKEN
            $csrfValidation = validateCSRFToken($input);
            if (!$csrfValidation['valid']) {
                http_response_code(403); // Forbidden
                echo json_encode([
                    'status' => 'error',
                    'message' => $csrfValidation['message']
                ]);
                exit();
            }

            $response = $controller->store($input, $_FILES);
            http_response_code(201);
            echo json_encode($response);
            break;

        /**
         * READ
         */
        case 'GET':

            if (isset($_GET['id'])) {
                $response = $controller->show($_GET['id']);

            } elseif (isset($_GET['personaid'])) {
                $response = $controller->getByPersona($_GET['personaid']);

            } elseif (isset($_GET['rut'])) {
                $response = $controller->getByRut($_GET['rut']);

            } else {
                $response = $controller->index();
            }

            http_response_code(200);
            echo json_encode($response);
            break;

        /**
         * UPDATE
         */
        case 'PUT':

        $input = json_decode(file_get_contents("php://input"), true);

        if (!$input) {  
            parse_str(file_get_contents("php://input"), $input);
        }

        $id = $input['id'] ?? $_GET['id'] ?? null;

        if (!$id) {
            throw new Exception("ID requerido");
        }

        $response = $controller->update($id, $input);

        if ($response['status'] === 'success') {
            http_response_code(200);
        } else {
            http_response_code(400);
        }

        echo json_encode($response);
        break;

        /**
         * DELETE
         */
        case 'DELETE':

            $input = json_decode(file_get_contents("php://input"), true);

            if (!$input) {
                parse_str(file_get_contents("php://input"), $input);
            }

            $id = $input['id'] ?? $_GET['id'] ?? null;

            if (!$id) {
                throw new Exception("ID requerido");
            }

            $response = $controller->delete($id);

            http_response_code(200);
            echo json_encode($response);
            break;

        /**
         * METHOD NOT ALLOWED
         */
        default:
            http_response_code(405);
            echo json_encode([
                "status" => "error",
                "message" => "Método no permitido"
            ]);
            break;
    }

} catch (Exception $e) {

    http_response_code(400);

    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}