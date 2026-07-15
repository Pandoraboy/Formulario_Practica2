<?php
/**
 * 🧪 API TESTING SCRIPT
 * Prueba todos los endpoints REST de la API
 * Usa cURL para simular requests HTTP
 */

class APITester {
    private $baseUrl = "http://localhost:8080/formulario_1/backend/routes";
    private $testsPassed = 0;
    private $testsFailed = 0;
    private $results = [];

    public function __construct() {
        echo "╔════════════════════════════════════════════════════════════════════════╗\n";
        echo "║                     🧪 API TESTING SUITE                              ║\n";
        echo "║         Sistema de Postulación - Pruebas de Endpoints REST             ║\n";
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

        // Headers
        $headers = ['Content-Type: application/json'];
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        // Datos
        if ($data) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return [
            'code' => $httpCode,
            'body' => json_decode($response, true),
            'raw' => $response
        ];
    }

    /**
     * Prueba una request y registra resultado
     */
    private function test($name, $method, $endpoint, $data = null, $expectedCode = 200) {
        echo "\n🧪 TEST: $name\n";
        echo "   " . str_repeat("─", 70) . "\n";
        echo "   $method $endpoint\n";

        $result = $this->request($method, $endpoint, $data);
        
        $passed = in_array($result['code'], (array)$expectedCode);

        if ($passed) {
            echo "   ✅ HTTP {$result['code']} - OK\n";
            $this->testsPassed++;
        } else {
            echo "   ❌ HTTP {$result['code']} - FALLÓ (esperado: " . implode('/', (array)$expectedCode) . ")\n";
            $this->testsFailed++;
        }

        // Mostrar respuesta
        if (!empty($result['body'])) {
            echo "   📋 Response:\n";
            $json = json_encode($result['body'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            foreach (explode("\n", $json) as $line) {
                echo "      $line\n";
            }
        }

        $this->results[] = [
            'name' => $name,
            'method' => $method,
            'endpoint' => $endpoint,
            'passed' => $passed,
            'code' => $result['code'],
            'response' => $result['body']
        ];

        return $result;
    }

    /**
     * TESTS: NIVEL EDUCACIONAL
     */
    public function testNivelEducacional() {
        echo "\n\n╔════════════════════════════════════════════════════════════════════════╗\n";
        echo "║                  📚 TESTS: NIVEL EDUCACIONAL                           ║\n";
        echo "╚════════════════════════════════════════════════════════════════════════╝\n";

        // GET All
        $this->test("GET Todos los Niveles Educacionales", "GET", "nivelEducacional.php", null, 200);

        // GET By ID
        $this->test("GET Nivel Educacional ID 1", "GET", "nivelEducacional.php?id=1", null, 200);

        // POST - Crear
        $this->test("POST Crear Nivel Educacional", "POST", "nivelEducacional.php", [
            'nombre' => 'Superior'
        ], [200, 201]);

        // GET All después de crear
        $this->test("GET Niveles después de crear", "GET", "nivelEducacional.php", null, 200);
    }

    /**
     * TESTS: PROFESIÓN
     */
    public function testProfesion() {
        echo "\n\n╔════════════════════════════════════════════════════════════════════════╗\n";
        echo "║                     💼 TESTS: PROFESIÓN                                ║\n";
        echo "╚════════════════════════════════════════════════════════════════════════╝\n";

        // GET All
        $this->test("GET Todas las Profesiones", "GET", "profesion.php", null, 200);

        // GET By ID
        $this->test("GET Profesión ID 1", "GET", "profesion.php?id=1", null, 200);

        // POST - Crear
        $this->test("POST Crear Profesión", "POST", "profesion.php", [
            'nombre' => 'Especialista en DevOps'
        ], [200, 201]);
    }

    /**
     * TESTS: REGIÓN
     */
    public function testRegion() {
        echo "\n\n╔════════════════════════════════════════════════════════════════════════╗\n";
        echo "║                      🗺️  TESTS: REGIÓN                                 ║\n";
        echo "╚════════════════════════════════════════════════════════════════════════╝\n";

        // GET All
        $this->test("GET Todas las Regiones", "GET", "region.php", null, 200);

        // GET By ID
        $this->test("GET Región ID 1", "GET", "region.php?id=1", null, 200);
    }

    /**
     * TESTS: PROVINCIA
     */
    public function testProvincia() {
        echo "\n\n╔════════════════════════════════════════════════════════════════════════╗\n";
        echo "║                    🏙️  TESTS: PROVINCIA                                ║\n";
        echo "╚════════════════════════════════════════════════════════════════════════╝\n";

        // GET All
        $this->test("GET Todas las Provincias", "GET", "provincia.php", null, 200);

        // GET By Region
        $this->test("GET Provincias de Región 1", "GET", "provincia.php?regionid=1", null, 200);
    }

    /**
     * TESTS: COMUNA
     */
    public function testComuna() {
        echo "\n\n╔════════════════════════════════════════════════════════════════════════╗\n";
        echo "║                     🏘️  TESTS: COMUNA                                  ║\n";
        echo "╚════════════════════════════════════════════════════════════════════════╝\n";

        // GET All
        $this->test("GET Todas las Comunas", "GET", "comuna.php", null, 200);

        // GET By Province
        $this->test("GET Comunas de Provincia 1", "GET", "comuna.php?provinciaid=1", null, 200);
    }

    /**
     * TESTS: PERSONA
     */
    public function testPersona() {
        echo "\n\n╔════════════════════════════════════════════════════════════════════════╗\n";
        echo "║                     👤 TESTS: PERSONA                                  ║\n";
        echo "╚════════════════════════════════════════════════════════════════════════╝\n";

        // GET All
        $result = $this->test("GET Todas las Personas", "GET", "persona.php", null, 200);
        $personaid = $result['body']['data'][0]['personaid'] ?? 1;

        // GET By ID
        $this->test("GET Persona por ID", "GET", "persona.php?id=$personaid", null, 200);

        // GET By RUT
        $this->test("GET Persona por RUT", "GET", "persona.php?rut=171234565", null, 200);

        // POST - Crear nueva persona (esto fallará porque el RUT ya existe)
        $this->test(
            "POST Crear Persona (validación de RUT duplicado)",
            "POST",
            "persona.php",
            [
                'rut' => '23.456.789-0',
                'nombre' => 'Alejandro',
                'apellidoP' => 'Sánchez',
                'sexo' => 'Masculino',
                'nacionalidad' => 'Chilena'
            ],
            [200, 201]
        );
    }

    /**
     * TESTS: POSTULACIÓN
     */
    public function testPostulacion() {
        echo "\n\n╔════════════════════════════════════════════════════════════════════════╗\n";
        echo "║                   📋 TESTS: POSTULACIÓN                                ║\n";
        echo "╚════════════════════════════════════════════════════════════════════════╝\n";

        // GET All
        $result = $this->test("GET Todas las Postulaciones", "GET", "postulacion.php", null, 200);
        $postulacionid = $result['body']['data'][0]['postulacionid'] ?? 1;

        // GET By ID
        $this->test("GET Postulación por ID", "GET", "postulacion.php?id=$postulacionid", null, 200);

        // GET By Persona ID
        $this->test("GET Postulaciones de Persona", "GET", "postulacion.php?personaid=1", null, 200);
    }

    /**
     * TESTS: DOCUMENTO
     */
    public function testDocumento() {
        echo "\n\n╔════════════════════════════════════════════════════════════════════════╗\n";
        echo "║                    📄 TESTS: DOCUMENTO                                 ║\n";
        echo "╚════════════════════════════════════════════════════════════════════════╝\n";

        // GET All
        $result = $this->test("GET Todos los Documentos", "GET", "documento.php", null, 200);
        $documentoid = $result['body']['data'][0]['documentoid'] ?? 1;

        // GET By ID
        $this->test("GET Documento por ID", "GET", "documento.php?id=$documentoid", null, 200);

        // GET By Persona
        $this->test("GET Documentos de Persona", "GET", "documento.php?personaid=1", null, 200);
    }

    /**
     * TESTS: CATEGORÍA DOCUMENTO
     */
    public function testCategoriaDocumento() {
        echo "\n\n╔════════════════════════════════════════════════════════════════════════╗\n";
        echo "║                📋 TESTS: CATEGORÍA DOCUMENTO                           ║\n";
        echo "╚════════════════════════════════════════════════════════════════════════╝\n";

        // GET All
        $this->test("GET Todas las Categorías", "GET", "categoriaDocumento.php", null, 200);

        // GET By ID
        $this->test("GET Categoría por ID", "GET", "categoriaDocumento.php?id=1", null, 200);
    }

    /**
     * RESUMEN FINAL
     */
    public function printSummary() {
        echo "\n\n╔════════════════════════════════════════════════════════════════════════╗\n";
        echo "║                       📊 RESUMEN DE PRUEBAS                            ║\n";
        echo "╚════════════════════════════════════════════════════════════════════════╝\n\n";

        echo "✅ PASADAS:  {$this->testsPassed}\n";
        echo "❌ FALLIDAS: {$this->testsFailed}\n";
        echo "📊 TOTAL:    " . ($this->testsPassed + $this->testsFailed) . "\n";

        $percentage = ($this->testsPassed / ($this->testsPassed + $this->testsFailed)) * 100;
        echo "📈 Tasa de Éxito: " . round($percentage, 1) . "%\n";

        if ($this->testsFailed === 0) {
            echo "\n🎉 ¡TODOS LOS TESTS PASARON!\n";
        } else {
            echo "\n⚠️  Revisa los tests fallidos arriba\n";
        }

        echo "\n" . str_repeat("═", 76) . "\n";
    }

    /**
     * Ejecuta todas las pruebas
     */
    public function runAllTests() {
        $this->testNivelEducacional();
        $this->testProfesion();
        $this->testRegion();
        $this->testProvincia();
        $this->testComuna();
        $this->testPersona();
        $this->testPostulacion();
        $this->testDocumento();
        $this->testCategoriaDocumento();
        $this->printSummary();
    }
}

// Ejecutar tests
$tester = new APITester();
$tester->runAllTests();
?>
