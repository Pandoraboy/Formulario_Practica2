<?php

require_once '../controllers/PersonaController.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$controller = new PersonaController();
$method = $_SERVER['REQUEST_METHOD'];

try {

    switch ($method) {

        /**
         * CREATE
         */
        case 'POST':
            $input = json_decode(file_get_contents("php://input"), true);

            if (!$input) {
                $input = $_POST;
            }

            $response = $controller->store($input);
            http_response_code(201);
            echo json_encode($response);
            break;

        /**
         * READ
         */
        case 'GET':

            if (isset($_GET['id'])) {
                $response = $controller->show($_GET['id']);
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
    error_log($e->getMessage());
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ]);
}

?>