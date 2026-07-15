# 📋 Patrón de Arquitectura - Guía Completa

## 📊 ANÁLISIS DE TU ESTRUCTURA ACTUAL

### ✅ Qué está bien:
1. **Separación de responsabilidades** - Modelo, Controller, Routes separados
2. **Transacciones** - Begin/commit/rollback para integridad
3. **Prepared statements** - Previene SQL injection
4. **Manejo de errores** - Try/catch con excepciones
5. **Validaciones** - Campos requeridos, formatos

### ⚠️ Oportunidades de mejora:

#### 1. **Falta patrón base/trait reutilizable**
```php
// Ahora escribes validación en cada modelo
// Mejor: trait compartido
trait ValidacionTrait {
    protected function validarCamposRequeridos($data, $campos) { ... }
    protected function validarEnum($valor, $valores) { ... }
    protected function validarEmail($email) { ... }
}
```

#### 2. **Solo tienes método CREATE**
```php
// Necesitas también:
- getAll() → para listados en combos
- getById($id) → para consultas específicas
- update($id, $data) → para ediciones
- delete($id) → para eliminación
```

#### 3. **Respuestas inconsistentes**
```php
// A veces devuelves solo $id
// A veces lanzas Exception
// Mejor: método standardizado
protected function response($status, $message, $data = []) { ... }
```

#### 4. **Sin auditoría (timestamps)**
```php
// Los registros no tienen created_at, updated_at
// Mucho problema para reportes
```

#### 5. **Sin soft deletes**
```php
// Si eliminas un registro, se pierde todo
// Mejor: columna deleted_at con NULL = activo
```

---

## 🏗️ PATRÓN RECOMENDADO

### **Estructura de carpetas:**
```
backend/
├── models/
│   ├── Model.php              ← Clase base reutilizable
│   ├── Persona.php            ← Extiende Model
│   ├── Postulacion.php        ← Extiende Model
│   ├── Documento.php          ← Extiende Model
│   ├── Region.php             ← Extiende Model
│   ├── Provincia.php          ← Extiende Model
│   └── ...
├── controllers/
│   ├── Controller.php         ← Clase base
│   ├── PersonaController.php
│   ├── PostulacionController.php
│   └── ...
├── routes/
│   ├── api.php                ← Router centralizado
│   └── postulacion.php
└── traits/
    ├── ValidacionTrait.php    ← Validaciones reutilizables
    ├── ResponseTrait.php      ← Respuestas standardizadas
    └── TimestampTrait.php     ← Auditoría
```

---

## 💡 IMPLEMENTACIÓN PASO A PASO

### **PASO 1: Crear clase base Model**

```php
<?php
// backend/models/Model.php
require_once '../config/configDB.php';

abstract class Model {
    protected $table;
    protected $conn;

    public function __construct() {
        global $conn;
        $this->conn = $conn;
    }

    /**
     * Obtener todos los registros
     */
    public function getAll() {
        $query = "SELECT * FROM {$this->table} WHERE deleted_at IS NULL";
        $result = $this->conn->query($query);
        
        if (!$result) {
            throw new Exception("Error en consulta: " . $this->conn->error);
        }
        
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Obtener por ID
     */
    public function getById($id) {
        $stmt = $this->conn->prepare(
            "SELECT * FROM {$this->table} WHERE id = ? AND deleted_at IS NULL"
        );
        
        if (!$stmt) {
            throw new Exception("Error en preparación: " . $this->conn->error);
        }
        
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();
        
        return $result->fetch_assoc();
    }

    /**
     * Crear registro
     */
    protected function create($data, $campos, $tipos) {
        $placeholders = implode(',', array_fill(0, count($campos), '?'));
        $fieldList = implode(',', $campos);
        
        $query = "INSERT INTO {$this->table} ({$fieldList}) VALUES ({$placeholders})";
        $stmt = $this->conn->prepare($query);
        
        if (!$stmt) {
            throw new Exception("Error en preparación: " . $this->conn->error);
        }
        
        $values = [];
        foreach ($campos as $campo) {
            $values[] = $data[$campo] ?? null;
        }
        
        $stmt->bind_param($tipos, ...$values);
        
        if (!$stmt->execute()) {
            throw new Exception("Error al crear registro: " . $stmt->error);
        }
        
        $id = $stmt->insert_id;
        $stmt->close();
        
        return $id;
    }

    /**
     * Actualizar registro
     */
    protected function update($id, $data, $campos, $tipos) {
        $setClause = implode(' = ?, ', $campos) . ' = ?, updated_at = NOW()';
        
        $query = "UPDATE {$this->table} SET {$setClause} WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        
        if (!$stmt) {
            throw new Exception("Error en preparación: " . $this->conn->error);
        }
        
        $values = [];
        foreach ($campos as $campo) {
            $values[] = $data[$campo] ?? null;
        }
        $values[] = $id;
        
        $fullTipos = $tipos . "i";
        $stmt->bind_param($fullTipos, ...$values);
        
        if (!$stmt->execute()) {
            throw new Exception("Error al actualizar: " . $stmt->error);
        }
        
        $stmt->close();
        return true;
    }

    /**
     * Soft delete (marca como eliminado sin borrar)
     */
    public function delete($id) {
        $stmt = $this->conn->prepare(
            "UPDATE {$this->table} SET deleted_at = NOW() WHERE id = ?"
        );
        
        if (!$stmt) {
            throw new Exception("Error en preparación: " . $this->conn->error);
        }
        
        $stmt->bind_param("i", $id);
        
        if (!$stmt->execute()) {
            throw new Exception("Error al eliminar: " . $stmt->error);
        }
        
        $stmt->close();
        return true;
    }

    /**
     * Restaurar registro soft-deleted
     */
    public function restore($id) {
        $stmt = $this->conn->prepare(
            "UPDATE {$this->table} SET deleted_at = NULL WHERE id = ?"
        );
        
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        
        return true;
    }
}
?>
```

---

### **PASO 2: Crear Trait de Validaciones**

```php
<?php
// backend/traits/ValidacionTrait.php

trait ValidacionTrait {
    
    /**
     * Validar que campos requeridos existan
     */
    protected function validarCamposRequeridos($data, $campos) {
        foreach ($campos as $campo) {
            if (empty($data[$campo])) {
                throw new Exception("Campo requerido faltante: {$campo}");
            }
        }
    }

    /**
     * Validar enum (valores permitidos)
     */
    protected function validarEnum($valor, $valoresPermitidos, $nombreCampo) {
        if (!in_array($valor, $valoresPermitidos)) {
            $validos = implode(', ', $valoresPermitidos);
            throw new Exception(
                "{$nombreCampo} inválido. Valores permitidos: {$validos}"
            );
        }
    }

    /**
     * Validar email
     */
    protected function validarEmail($email) {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Email inválido: {$email}");
        }
    }

    /**
     * Validar RUT (Chile)
     */
    protected function validarRUT($rut) {
        $rut = str_replace(['.', '-'], '', $rut);
        
        if (strlen($rut) < 8 || strlen($rut) > 9) {
            throw new Exception("RUT debe tener 8 o 9 dígitos");
        }
        
        if (!is_numeric(substr($rut, 0, -1))) {
            throw new Exception("RUT debe contener solo dígitos (excepto DV)");
        }
        
        return true;
    }

    /**
     * Validar rango numérico
     */
    protected function validarRango($valor, $min, $max, $nombreCampo) {
        if ($valor < $min || $valor > $max) {
            throw new Exception(
                "{$nombreCampo} debe estar entre {$min} y {$max}"
            );
        }
    }

    /**
     * Validar longitud de string
     */
    protected function validarLongitud($valor, $minLen, $maxLen = null, $nombreCampo) {
        $len = strlen($valor);
        
        if ($len < $minLen) {
            throw new Exception(
                "{$nombreCampo} debe tener mínimo {$minLen} caracteres"
            );
        }
        
        if ($maxLen && $len > $maxLen) {
            throw new Exception(
                "{$nombreCampo} debe tener máximo {$maxLen} caracteres"
            );
        }
    }
}
?>
```

---

### **PASO 3: Refactorizar Persona.php**

```php
<?php
// backend/models/Persona.php
require_once 'Model.php';
require_once '../traits/ValidacionTrait.php';

class Persona extends Model {
    use ValidacionTrait;
    
    protected $table = 'persona';

    public function create($data) {
        // Validar campos requeridos
        $this->validarCamposRequeridos($data, [
            'rut', 'nombre', 'apellidoP', 'sexo', 'nacionalidad'
        ]);

        // Validar RUT
        $this->validarRUT($data['rut']);

        // Validar de longitudes
        $this->validarLongitud($data['nombre'], 2, 100, 'Nombre');
        $this->validarLongitud($data['apellidoP'], 2, 100, 'Apellido Paterno');

        // Validar sexo
        $this->validarEnum($data['sexo'], ['M', 'F', 'N'], 'Sexo');

        try {
            return parent::create(
                $data,
                ['rut', 'nombre', 'apellido_p', 'apellido_m', 'fecha_nac', 'sexo', 'nacionalidad'],
                'sssssss'
            );
        } catch (Exception $e) {
            if ($this->conn->errno === 1062) {
                throw new Exception("El RUT ya está registrado");
            }
            throw $e;
        }
    }

    /**
     * Obtener persona por RUT
     */
    public function getByRut($rut) {
        $rut = str_replace(['.', '-'], '', $rut);
        
        $stmt = $this->conn->prepare(
            "SELECT * FROM {$this->table} WHERE rut = ? AND deleted_at IS NULL"
        );
        
        $stmt->bind_param("s", $rut);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();
        
        return $result->fetch_assoc();
    }
}
?>
```

---

### **PASO 4: Nuevos Modelos (Region, Provincia, etc)**

#### **Region.php**
```php
<?php
require_once 'Model.php';
require_once '../traits/ValidacionTrait.php';

class Region extends Model {
    use ValidacionTrait;
    
    protected $table = 'region';

    /**
     * Obtener todas las regiones para dropdown
     */
    public function getAllForDropdown() {
        return $this->getAll();
    }

    /**
     * Crear región
     */
    public function create($data) {
        $this->validarCamposRequeridos($data, ['nombre']);
        
        return parent::create(
            $data,
            ['nombre'],
            's'
        );
    }

    /**
     * Actualizar región
     */
    public function update($id, $data) {
        return parent::update($id, $data, ['nombre'], 's');
    }
}
?>
```

#### **Provincia.php**
```php
<?php
require_once 'Model.php';

class Provincia extends Model {
    protected $table = 'provincia';

    /**
     * Obtener provincias por región
     */
    public function getByRegion($regionId) {
        $stmt = $this->conn->prepare(
            "SELECT * FROM {$this->table} WHERE region_id = ? AND deleted_at IS NULL"
        );
        
        $stmt->bind_param("i", $regionId);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();
        
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Crear provincia
     */
    public function create($data) {
        return parent::create(
            $data,
            ['region_id', 'nombre'],
            'is'
        );
    }
}
?>
```

#### **Comuna.php**
```php
<?php
require_once 'Model.php';

class Comuna extends Model {
    protected $table = 'comuna';

    /**
     * Obtener comunas por provincia
     */
    public function getByProvincia($provinciaId) {
        $stmt = $this->conn->prepare(
            "SELECT * FROM {$this->table} WHERE provincia_id = ? AND deleted_at IS NULL"
        );
        
        $stmt->bind_param("i", $provinciaId);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();
        
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Crear comuna
     */
    public function create($data) {
        return parent::create(
            $data,
            ['provincia_id', 'nombre'],
            'is'
        );
    }
}
?>
```

---

### **PASO 5: Controller Base y Standardizado**

```php
<?php
// backend/controllers/Controller.php

abstract class Controller {
    
    /**
     * Respuesta standardizada de éxito
     */
    protected static function successResponse($data, $message = 'Éxito', $code = 200) {
        http_response_code($code);
        return json_encode([
            'status' => 'success',
            'message' => $message,
            'data' => $data
        ]);
    }

    /**
     * Respuesta standardizada de error
     */
    protected static function errorResponse($message, $code = 400, $details = []) {
        http_response_code($code);
        return json_encode([
            'status' => 'error',
            'message' => $message,
            'details' => $details
        ]);
    }

    /**
     * Validar método HTTP
     */
    protected static function validarMetodo($metodoPermitido) {
        if ($_SERVER['REQUEST_METHOD'] !== $metodoPermitido) {
            echo self::errorResponse(
                "Método {$_SERVER['REQUEST_METHOD']} no permitido",
                405
            );
            exit;
        }
    }
}
?>
```

---

### **PASO 6: API Centralizado (Router)**

```php
<?php
// backend/routes/api.php
require_once '../controllers/PersonaController.php';
require_once '../controllers/RegionController.php';
require_once '../controllers/PostulacionController.php';

header('Content-Type: application/json');

$request = $_GET['route'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($request) {
        // Personas
        case 'personas':
            if ($method === 'GET') {
                $controller = new PersonaController();
                echo $controller->index();
            } elseif ($method === 'POST') {
                $controller = new PersonaController();
                echo $controller->store($_POST);
            }
            break;

        case 'personas.show':
            $id = $_GET['id'] ?? null;
            $controller = new PersonaController();
            echo $controller->show($id);
            break;

        // Regiones
        case 'regiones':
            $controller = new RegionController();
            echo $controller->index();
            break;

        case 'provincias':
            $regionId = $_GET['region_id'] ?? null;
            $controller = new ProvinciaController();
            echo $controller->getByRegion($regionId);
            break;

        case 'comunas':
            $provinciaId = $_GET['provincia_id'] ?? null;
            $controller = new ComunaController();
            echo $controller->getByProvincia($provinciaId);
            break;

        // Postulaciones
        case 'postulaciones':
            if ($method === 'POST') {
                $controller = new PostulacionController();
                echo $controller->store($_POST, $_FILES);
            }
            break;

        default:
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Ruta no encontrada']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
?>
```

---

## 🎯 RESUMEN DE CAMBIOS

### **Antes (Tu estructura actual):**
```
❌ Código duplicado en validaciones
❌ Solo método CREATE en modelos
❌ Respuestas inconsistentes
❌ Sin auditoría (timestamps)
❌ Sin soft deletes
❌ Routes específicas para cada entidad
```

### **Después (Patrón recomendado):**
```
✅ Validaciones en Trait reutilizable
✅ Métodos CREATE, READ, UPDATE, DELETE heredados
✅ Respuestas standardizadas en Controller base
✅ created_at, updated_at automáticos
✅ Soft deletes + restore
✅ API Router centralizado
✅ Código DRY (Don't Repeat Yourself)
```

---

## 🚀 PRÓXIMOS PASOS

1. **Crear Model.php** (clase base)
2. **Crear ValidacionTrait.php**
3. **Crear Controller.php** (clase base)
4. **Refactorizar Persona.php** para heredar de Model
5. **Crear Region.php, Provincia.php, Comuna.php**
6. **Crear Controllers correspondientes**
7. **Unificar en api.php router centralizado**

¿Quieres que implemente estos cambios en tu proyecto?
