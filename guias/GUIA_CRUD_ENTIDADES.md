# 🏗️ GUÍA: Replicar CRUD de Persona en otras entidades

Ahora que Persona está completo y estandarizado, puedes replicar el patrón en:
- Region
- Provincia  
- Comuna
- Profesion
- NivelEducacional
- Documento (más complejo por archivos)

---

## 📋 CHECKLIST POR ENTIDAD

### **REGION** 
Tabla: `region` (regionid, nombre)

```
✅ Models/Region.php
   - getAll() → SELECT * WHERE deleted_at IS NULL
   - getById($id) → SELECT WHERE id = ? AND deleted_at IS NULL
   - create($data) → INSERT
   - update($id, $data) → UPDATE
   - delete($id) → SOFT DELETE (UPDATE SET deleted_at = NOW())

✅ Controllers/RegionController.php
   - index() → getAll()
   - show($id) → getById($id)
   - store($data) → create()
   - update($id, $data) → update()
   - delete($id) → delete()

✅ Routes/region.php
   - GET /region → index
   - GET /region?id=5 → show(5)
   - POST /region → store(data)
   - PUT /region?id=5 → update(5, data)
   - DELETE /region?id=5 → delete(5)
```

---

### **PROVINCIA**
Tabla: `provincia` (provinciaid, nombre, regionid)

**DIFERENCIA**: Tiene FK a region

```php
// En Models/Provincia.php - Validación adicional
private function existeRegion($regionId) {
    global $conn;
    
    $stmt = $conn->prepare("
        SELECT regionid FROM region WHERE regionid = ?
    ");
    $stmt->bind_param("i", $regionId);
    $stmt->execute();
    
    if (!$stmt->get_result()->fetch_assoc()) {
        throw new Exception("Región no existe");
    }
}

// En create() y update()
public function create($data) {
    // ... validar requeridos ...
    
    // ADICIONAL: Validar que región existe
    $this->existeRegion($data['regionid']);
    
    // ... INSERT ...
}

// En getByRegion() - método especial
public function getByRegion($regionId) {
    global $conn;
    
    $stmt = $conn->prepare("
        SELECT * FROM provincia 
        WHERE regionid = ? AND deleted_at IS NULL
    ");
    
    $stmt->bind_param("i", $regionId);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
```

---

### **COMUNA**
Tabla: `comuna` (comunaid, nombre, provinciaid)

**DIFERENCIA**: Tiene FK a provincia

```php
// Similar a Provincia pero con relación a provincia
public function getByProvincia($provinciaId) {
    global $conn;
    
    $stmt = $conn->prepare("
        SELECT * FROM comuna 
        WHERE provinciaid = ? AND deleted_at IS NULL
    ");
    
    $stmt->bind_param("i", $provinciaId);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
```

---

### **PROFESION**
Tabla: `profesion` (profesionid, nombre)

**SIMILAR A REGION** (simple, sin FKs)

```
✅ Models/Profesion.php
✅ Controllers/ProfesionController.php
✅ Routes/profesion.php
```

---

### **NIVEL_E (NivelEducacional)**
Tabla: `nivel_e` (nivel_eid, nombre)

**SIMILAR A REGION** (simple, sin FKs)

```
✅ Models/NivelEducacional.php
✅ Controllers/NivelEducacionalController.php
✅ Routes/nivelEducacional.php
```

---

### **DOCUMENTO** (Más complejo)
Tabla: `documento` (documentoid, personaid, cat_id, nombre_archivo, ruta_archivo, ...)

**DIFERENCIAS**:
- FK a persona y categoria_doc
- Maneja archivos (uploadDir, validações)
- No es editable (una vez creado, no se actualiza)

```php
// Models/Documento.php
public function getByPersona($personaid) {
    global $conn;
    
    $stmt = $conn->prepare("
        SELECT * FROM documento 
        WHERE personaid = ? AND deleted_at IS NULL
        ORDER BY documentoid DESC
    ");
    
    $stmt->bind_param("i", $personaid);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

public function getByCategoriaAndPersona($personaid, $catId) {
    global $conn;
    
    $stmt = $conn->prepare("
        SELECT * FROM documento 
        WHERE personaid = ? AND cat_id = ? AND deleted_at IS NULL
    ");
    
    $stmt->bind_param("ii", $personaid, $catId);
    $stmt->execute();
    
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Sin update() - los documentos se crean y se eliminan
// Solo create() y delete()
```

---

## 🎯 PATRÓN ESTÁNDAR PARA ENTIDADES SIMPLES

### **1️⃣ Model (Models/NombreEntidad.php)**

```php
<?php
require_once '../config/configDB.php';

class NombreEntidad {

    public function getAll() {
        global $conn;
        $result = $conn->query("
            SELECT * FROM tabla_nombre 
            WHERE deleted_at IS NULL 
            ORDER BY id_nombre DESC
        ");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getById($id) {
        global $conn;
        $stmt = $conn->prepare("
            SELECT * FROM tabla_nombre 
            WHERE id_nombre = ? AND deleted_at IS NULL
        ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function create($data) {
        global $conn;
        
        // Validar campos requeridos
        if (empty($data['nombre'])) {
            throw new Exception("Nombre es requerido");
        }

        $stmt = $conn->prepare("
            INSERT INTO tabla_nombre (nombre) 
            VALUES (?)
        ");
        $stmt->bind_param("s", $data['nombre']);
        
        if (!$stmt->execute()) {
            throw new Exception("Error al crear registro");
        }
        
        return $stmt->insert_id;
    }

    public function update($id, $data) {
        global $conn;
        
        if (empty($data['nombre'])) {
            throw new Exception("Nombre es requerido");
        }

        $stmt = $conn->prepare("
            UPDATE tabla_nombre 
            SET nombre = ?, updated_at = NOW() 
            WHERE id_nombre = ?
        ");
        $stmt->bind_param("si", $data['nombre'], $id);
        
        if (!$stmt->execute()) {
            throw new Exception("Error al actualizar");
        }
    }

    public function delete($id) {
        global $conn;
        
        $stmt = $conn->prepare("
            UPDATE tabla_nombre 
            SET deleted_at = NOW() 
            WHERE id_nombre = ?
        ");
        $stmt->bind_param("i", $id);
        
        if (!$stmt->execute()) {
            throw new Exception("Error al eliminar");
        }
    }
}
?>
```

---

### **2️⃣ Controller (Controllers/NombreEntidadController.php)**

```php
<?php
require_once '../config/configDB.php';
require_once '../models/NombreEntidad.php';

class NombreEntidadController {

    public function index() {
        try {
            $model = new NombreEntidad();
            $data = $model->getAll();
            
            return [
                'status' => 'success',
                'data' => $data ?? [],
                'count' => count($data ?? [])
            ];
        } catch (Exception $e) {
            error_log($e->getMessage());
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    public function show($id) {
        try {
            if (!$id) throw new Exception("ID requerido");
            
            $model = new NombreEntidad();
            $data = $model->getById($id);
            
            if (!$data) throw new Exception("Registro no encontrado");
            
            return ['status' => 'success', 'data' => $data];
        } catch (Exception $e) {
            error_log($e->getMessage());
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    public function store($data) {
        global $conn;

        try {
            if (empty($data)) throw new Exception("Datos vacíos");
            
            $model = new NombreEntidad();
            $id = $model->create($data);
            
            return [
                "status" => "success",
                "message" => "Registro creado",
                "id" => $id
            ];
        } catch (Exception $e) {
            error_log($e->getMessage());
            return ["status" => "error", "message" => $e->getMessage()];
        }
    }

    public function update($id, $data) {
        global $conn;

        try {
            if (!$id) throw new Exception("ID requerido");
            if (empty($data)) throw new Exception("Datos vacíos");
            
            $conn->begin_transaction();
            
            $model = new NombreEntidad();
            $model->update($id, $data);
            
            $conn->commit();
            
            return [
                "status" => "success",
                "message" => "Registro actualizado"
            ];
        } catch (Exception $e) {
            $conn->rollback();
            error_log($e->getMessage());
            return ["status" => "error", "message" => $e->getMessage()];
        }
    }

    public function delete($id) {
        global $conn;

        try {
            if (!$id) throw new Exception("ID requerido");
            
            $conn->begin_transaction();
            
            $model = new NombreEntidad();
            $model->delete($id);
            
            $conn->commit();
            
            return ["status" => "success", "message" => "Eliminado"];
        } catch (Exception $e) {
            $conn->rollback();
            error_log($e->getMessage());
            return ["status" => "error", "message" => $e->getMessage()];
        }
    }
}
?>
```

---

### **3️⃣ Routes (routes/nombreentidad.php)**

```php
<?php
require_once '../controllers/NombreEntidadController.php';

header('Content-Type: application/json; charset=utf-8');

$controller = new NombreEntidadController();
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'POST':
            $response = $controller->store($_POST);
            http_response_code(201);
            echo json_encode($response);
            break;

        case 'GET':
            if (isset($_GET['id'])) {
                $response = $controller->show($_GET['id']);
            } else {
                $response = $controller->index();
            }
            http_response_code(200);
            echo json_encode($response);
            break;

        case 'PUT':
            $input = json_decode(file_get_contents("php://input"), true) 
                   ?? (parse_str(file_get_contents("php://input"), $arr) ? $arr : []);
            $id = $input['id'] ?? $_GET['id'] ?? null;
            
            if (!$id) throw new Exception("ID requerido");
            
            $response = $controller->update($id, $input);
            echo json_encode($response);
            break;

        case 'DELETE':
            $input = json_decode(file_get_contents("php://input"), true) 
                   ?? (parse_str(file_get_contents("php://input"), $arr) ? $arr : []);
            $id = $input['id'] ?? $_GET['id'] ?? null;
            
            if (!$id) throw new Exception("ID requerido");
            
            $response = $controller->delete($id);
            echo json_encode($response);
            break;

        default:
            http_response_code(405);
            echo json_encode(["status" => "error", "message" => "Método no permitido"]);
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
?>
```

---

## 🚀 PRÓXIM PASOS

1. **Region.php** - Copia el patrón estándar (sin FKs)
2. **Provincia.php** - Patrón + validar FK a region + getByRegion()
3. **Comuna.php** - Patrón + validar FK a provincia + get ByProvincia()
4. **Profesion.php** - Patrón estándar
5. **NivelEducacional.php** - Patrón estándar
6. **Documento.php** - Patrón + archivos (crear/eliminar, no actualizar)

Cada uno sigue la misma estructura:
```
Models/NombreEntidad.php
Controllers/NombreEntidadController.php
Routes/nombreentidad.php
```

¿Necesitas que implemente alguno de estos?
