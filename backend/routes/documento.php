<?php

require_once '../controllers/DocumentoController.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$controller = new DocumentoController();
$method = $_SERVER['REQUEST_METHOD'];

try {

    switch ($method) {

        /**
         * UPLOAD (CREATE)
         */
        case 'POST':
            
            if (!isset($_FILES['archivo'])) {
                throw new Exception("Archivo requerido");
            }

            // Leer datos desde JSON o form-data
            $input = json_decode(file_get_contents("php://input"), true);
            if (!$input) {
                $input = $_POST;
            }

            // Preparar datos de formulario
            $data = [
                'personaid' => $input['personaid'] ?? null,
                'cat_id' => $input['cat_id'] ?? null,
                'fecha' => $input['fecha'] ?? null,
                'horas' => $input['horas'] ?? null,
                'nota' => $input['nota'] ?? null
            ];

            $response = $controller->store($data, $_FILES['archivo']);
            
            if ($response['status'] === 'success') {
                http_response_code(201);
            } else {
                http_response_code(400);
            }

            echo json_encode($response);
            break;

        /**
         * READ
         */
        case 'GET':

            if (isset($_GET['id'])) {
                $response = $controller->show($_GET['id']);
            } elseif (isset($_GET['personaid']) && isset($_GET['cursos'])) {
                $response = $controller->getCursosByPersona($_GET['personaid']);
            } elseif (isset($_GET['personaid'])) {
                $response = $controller->getByPersona($_GET['personaid']);
            } else {
                $response = $controller->index();
            }

            http_response_code(200);
            echo json_encode($response);
            break;

        /**
         * UPDATE (solo metadatos para cursos)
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
?>