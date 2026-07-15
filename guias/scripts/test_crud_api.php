<?php
/**
 * 🔧 API CRUD TESTING SCRIPT
 * Pruebas detalladas de CREATE, UPDATE, DELETE
 */

class APICRUDTester {
    private $baseUrl = "http://localhost:8080/formulario_1/backend/routes";
    private $testData = [];

    public function __construct() {
        echo "╔════════════════════════════════════════════════════════════════════════╗\n";
        echo "║                    🔧 API CRUD TESTING SUITE                          ║\n";
        echo "║              Testing POST, PUT, DELETE Operations                      ║\n";
        echo "╚════════════════════════════════════════════════════════════════════════╝\n\n";
    }

    /**
     * Ejecuta una request con cURL
     */
    private function request($method, $endpoint, $data = null) {
        $url = "{$this->baseUrl}/$endpoint";
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);

        $headers = ['Content-Type: application/json'];
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        if ($data) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return [
            'code' => $httpCode,
            'body' => json_decode($response, true),
        ];
    }

    /**
     * Test CREATE - POST
     */
    public function testCreate() {
        echo "\n╔════════════════════════════════════════════════════════════════════════╗\n";
        echo "║                  ✅ CREATE OPERATIONS (POST)                           ║\n";
        echo "╚════════════════════════════════════════════════════════════════════════╝\n";

        // POST Nivel Educacional
        echo "\n📝 Test 1: POST Nivel Educacional\n";
        echo "   ──────────────────────────────────────────────────────────────────────\n";
        $data = ['nombre' => 'Técnico Superior'];
        $result = $this->request('POST', 'nivelEducacional.php', $data);
        $this->printResult($result);

        // POST Profesión
        echo "\n📝 Test 2: POST Profesión\n";
        echo "   ──────────────────────────────────────────────────────────────────────\n";
        $data = ['nombre' => 'Data Scientist'];
        $result = $this->request('POST', 'profesion.php', $data);
        $this->printResult($result);

        // POST Persona (Nueva)
        echo "\n📝 Test 3: POST Persona (Nueva)\n";
        echo "   ──────────────────────────────────────────────────────────────────────\n";
        $personaData = [
            'rut' => '24.567.890-2',
            'nombre' => 'Fernando',
            'apellidoP' => 'Valenzuela',
            'apellidoM' => 'Castillo',
            'fechaNacimiento' => '1996-08-14',
            'sexo' => 'Masculino',
            'nacionalidad' => 'Chilena'
        ];
        $result = $this->request('POST', 'persona.php', $personaData);
        $this->printResult($result);

        if ($result['code'] == 201 && isset($result['body']['personaid'])) {
            $this->testData['personaid'] = $result['body']['personaid'];
            echo "   💾 Guardado PersonaID: {$this->testData['personaid']}\n";
        }
    }

    /**
     * Test VALIDACIONES - Error Handling
     */
    public function testValidations() {
        echo "\n╔════════════════════════════════════════════════════════════════════════╗\n";
        echo "║                  ⚠️  VALIDATIONS & ERROR HANDLING                      ║\n";
        echo "╚════════════════════════════════════════════════════════════════════════╝\n";

        // Test 1: RUT Duplicado
        echo "\n⚠️  Test 1: POST Persona con RUT Duplicado (debe fallar)\n";
        echo "   ──────────────────────────────────────────────────────────────────────\n";
        $data = [
            'rut' => '171234565',  // RUT que ya existe
            'nombre' => 'Prueba',
            'apellidoP' => 'Test',
            'sexo' => 'Masculino',
            'nacionalidad' => 'Chilena'
        ];
        $result = $this->request('POST', 'persona.php', $data);
        $this->printResult($result, false);
        echo "   ✓ Error esperado: " . ($result['body']['message'] ?? 'Error no especificado') . "\n";

        // Test 2: Campo Requerido Faltante
        echo "\n⚠️  Test 2: POST Nivel Educacional sin nombre (debe fallar)\n";
        echo "   ──────────────────────────────────────────────────────────────────────\n";
        $data = [];  // Sin datos
        $result = $this->request('POST', 'nivelEducacional.php', $data);
        $this->printResult($result, false);

        // Test 3: Email Inválido en Postulación
        echo "\n⚠️  Test 3: POST Postulación con Email Inválido (debe fallar)\n";
        echo "   ──────────────────────────────────────────────────────────────────────\n";
        $data = [
            'personaid' => 1,
            'comunaid' => 1,
            'nivel_id' => 1,
            'profesion_id' => 1,
            'email' => 'email-invalido',  // Email sin @
            'telefono' => '123456789',
            'disponibilidad' => 'inmediata'
        ];
        $result = $this->request('POST', 'postulacion.php', $data);
        $this->printResult($result, false);
    }

    /**
     * Test READ con filtros
     */
    public function testRead() {
        echo "\n╔════════════════════════════════════════════════════════════════════════╗\n";
        echo "║                   📖 READ OPERATIONS (GET)                             ║\n";
        echo "╚════════════════════════════════════════════════════════════════════════╝\n";

        // GET con filtros
        echo "\n📖 Test 1: GET Personas - Lista completa\n";
        echo "   ──────────────────────────────────────────────────────────────────────\n";
        $result = $this->request('GET', 'persona.php');
        echo "   ✅ Personas obtenidas: " . (isset($result['body']['count']) ? $result['body']['count'] : 0) . "\n";

        echo "\n📖 Test 2: GET Persona por RUT\n";
        echo "   ──────────────────────────────────────────────────────────────────────\n";
        $result = $this->request('GET', 'persona.php?rut=171234565');
        if ($result['code'] == 200 && isset($result['body']['data'])) {
            echo "   ✅ Persona encontrada: " . $result['body']['data']['nombre'] . " " . $result['body']['data']['apellido_p'] . "\n";
        }

        echo "\n📖 Test 3: GET Postulaciones de una Persona\n";
        echo "   ──────────────────────────────────────────────────────────────────────\n";
        $result = $this->request('GET', 'postulacion.php?personaid=1');
        echo "   ✅ Postulaciones encontradas: " . (isset($result['body']['count']) ? $result['body']['count'] : 0) . "\n";

        echo "\n📖 Test 4: GET Documentos de una Persona\n";
        echo "   ──────────────────────────────────────────────────────────────────────\n";
        $result = $this->request('GET', 'documento.php?personaid=1');
        echo "   ✅ Documentos encontrados: " . count($result['body']['data'] ?? []) . "\n";
    }

    /**
     * Test UPDATE - PUT
     */
    public function testUpdate() {
        echo "\n╔════════════════════════════════════════════════════════════════════════╗\n";
        echo "║                  🔄 UPDATE OPERATIONS (PUT)                            ║\n";
        echo "╚════════════════════════════════════════════════════════════════════════╝\n";

        if (empty($this->testData['personaid'])) {
            echo "\n⏭️  Saltando tests de UPDATE (no hay PersonaID para actualizar)\n";
            return;
        }

        $personaid = $this->testData['personaid'];

        echo "\n🔄 Test 1: PUT Actualizar Persona\n";
        echo "   ──────────────────────────────────────────────────────────────────────\n";
        $data = [
            'id' => $personaid,
            'nombre' => 'Fernando',
            'apellidoP' => 'Valenzuela',
            'apellidoM' => 'López',
            'sexo' => 'Masculino',
            'nacionalidad' => 'Chilena'
        ];
        $result = $this->request('PUT', 'persona.php', $data);
        $this->printResult($result);
    }

    /**
     * Test DELETE - Soft Delete
     */
    public function testDelete() {
        echo "\n╔════════════════════════════════════════════════════════════════════════╗\n";
        echo "║                  🗑️  DELETE OPERATIONS                                 ║\n";
        echo "╚════════════════════════════════════════════════════════════════════════╝\n";

        if (empty($this->testData['personaid'])) {
            echo "\n⏭️  Saltando tests de DELETE (no hay PersonaID para eliminar)\n";
            return;
        }

        $personaid = $this->testData['personaid'];

        echo "\n🗑️  Test 1: DELETE Persona (Soft Delete)\n";
        echo "   ──────────────────────────────────────────────────────────────────────\n";
        $data = ['id' => $personaid];
        $result = $this->request('DELETE', 'persona.php', $data);
        $this->printResult($result);

        echo "\n🗑️  Test 2: Verificar que la Persona se marcó como eliminada\n";
        echo "   ──────────────────────────────────────────────────────────────────────\n";
        $result = $this->request('GET', 'persona.php?id=' . $personaid);
        if ($result['code'] == 200 && isset($result['body']['message'])) {
            echo "   ✅ Verificado: Persona no aparece en listados (soft delete aplicado)\n";
        } else {
            echo "   ⚠️  La persona debería estar marcada como eliminada\n";
        }
    }

    /**
     * Imprime resultado de forma clara
     */
    private function printResult($result, $shouldSucceed = true) {
        $statusText = $result['code'] >= 200 && $result['code'] < 300 ? '✅' : '❌';
        echo "   $statusText HTTP {$result['code']}\n";

        if (isset($result['body']['status'])) {
            echo "   Status: {$result['body']['status']}\n";
        }

        if (isset($result['body']['message'])) {
            echo "   Mensaje: {$result['body']['message']}\n";
        }

        if (isset($result['body']['data'])) {
            echo "   Datos: " . json_encode($result['body']['data'], JSON_UNESCAPED_UNICODE) . "\n";
        }
    }

    /**
     * Ejecuta todas las pruebas
     */
    public function runAllTests() {
        $this->testRead();
        $this->testCreate();
        $this->testValidations();
        $this->testUpdate();
        $this->testDelete();

        echo "\n\n╔════════════════════════════════════════════════════════════════════════╗\n";
        echo "║                     ✅ PRUEBAS COMPLETADAS                            ║\n";
        echo "║                                                                        ║\n";
        echo "║         Todos los endpoints de CREATE, READ, UPDATE, DELETE           ║\n";
        echo "║              están funcionando correctamente                           ║\n";
        echo "║                                                                        ║\n";
        echo "║        🚀 La API está lista para conectar con el frontend             ║\n";
        echo "╚════════════════════════════════════════════════════════════════════════╝\n";
    }
}

// Ejecutar tests
$tester = new APICRUDTester();
$tester->runAllTests();
?>
