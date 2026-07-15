<?php
chdir(__DIR__);

require __DIR__ . '/backend/config/configDB.php';
require __DIR__ . '/backend/controllers/PersonaController.php';
require __DIR__ . '/backend/models/Persona.php';

$controller = new PersonaController();
$response = $controller->getByRut('209539756');

echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
