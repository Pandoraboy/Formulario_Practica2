# 📤 FLUJO DE SUBIDA DEL CERTIFICADO DE TÍTULO

**Sección:** Formación y Experiencia  
**Campo:** Certificado de Título (requerido)  
**Categoría en BD:** 4 (Certificado)

---

## 🔄 DIAGRAMA DEL FLUJO

```
FRONTEND (index.html)
    ↓
1️⃣ Usuario selecciona archivo
    ↓
2️⃣ Validación en tiempo real (event: change)
    ├─ Validar formato (PDF, JPG, PNG, GIF, WebP, BMP)
    ├─ Validar tamaño (máximo 20MB)
    └─ Mostrar estado visual
    ↓
3️⃣ Usuario hace submit del formulario
    ↓
4️⃣ Validación completa en submit
    ├─ Verificar que existe archivo
    ├─ Validar formato nuevamente
    └─ Si falla → mostrar error y NO enviar
    ↓
5️⃣ Construir FormData multipart/form-data
    ├─ Incluir datos de la postulación
    ├─ Incluir CV (file)
    ├─ Incluir Certificado (file) ← AQUÍ
    ├─ Incluir Cursos (files)
    └─ Incluir token CSRF
    ↓
6️⃣ Enviar POST a backend
    ↓
BACKEND (postulacion.php → PostulacionController)
    ↓
7️⃣ Recibir $_FILES['cert']
    ├─ Validar que existe el archivo
    ├─ Validar error === UPLOAD_ERR_OK
    └─ Si falla → lanzar excepción
    ↓
8️⃣ Llamar a DocumentoModel->create()
    ├─ Validar formato MIME
    ├─ Validar tamaño
    ├─ Generar nombre único
    ├─ Guardar archivo en /uploads
    └─ Guardar registro en BD (tabla documento)
    ↓
9️⃣ Guardar en BD
    ├─ Tabla: documento
    ├─ Campos: personaid, cat_id=4, ruta_archivo
    └─ Crear nueva fila
    ↓
✅ Retornar éxito al frontend
```

---

## 🎨 1. FRONTEND - HTML (Formulario)

**Ubicación:** [public/index.html](public/index.html#L365)

```html
<!-- Línea 365-374 -->
<div class="mb-3">
  <label class="form-label">Certificado de Título <span class="text-danger">*</span></label>
  
  <div class="file-input-wrapper">
    <input type="file" id="cert" class="form-control" 
           accept="application/pdf,image/jpeg,image/png,image/gif,image/webp,image/bmp" 
           required>
    <div id="certStatus" class="file-status" style="display: none;"></div>
  </div>
  
  <div class="mt-2">
    <button type="button" class="btn btn-sm btn-outline-secondary" id="btnLimpiarCert">
      Limpiar
    </button>
  </div>
  
  <small id="certNombre" class="text-muted"></small>
  <div class="invalid-feedback" id="certFeedback">
    El certificado debe ser PDF o imagen (JPG, PNG, WebP, BMP) de máximo 20MB.
  </div>
</div>
```

**Atributos importantes:**
- `type="file"`: Campo de archivo
- `id="cert"`: Identificador único
- `accept="..."`: Formatos aceptados por el selector de archivos
- `required`: Campo obligatorio (validación HTML5)

---

## ⚡ 2. FRONTEND - VALIDACIÓN EN TIEMPO REAL

**Ubicación:** [public/index.html](public/index.html#L1532-L1626)

### 2.1 Función: esFormatoValido()

```javascript
// Línea 1532-1538
function esFormatoValido(tipoArchivo, tipo = 'pdf_img', nombreArchivo = '') {
  if (mimeTypes[tipo].includes(tipoArchivo)) return true;
  if (!nombreArchivo) return false;
  
  const ext = nombreArchivo.split('.').pop().toLowerCase();
  const extMap = { 
    pdf_img: ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'], 
    office: ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'] 
  };
  
  return (extMap[tipo] || []).includes(ext);
}

// Línea 1542
const esFormatoValidoCertificado = (f) => esFormatoValido(f, 'pdf_img');
```

**Lógica:**
- Verifica MIME type del archivo
- Si no coincide, valida extensión del archivo
- Retorna `true` si es válido, `false` si no

---

### 2.2 Event Listener: Cambio de archivo

**Ubicación:** [public/index.html](public/index.html#L1595-L1626)

```javascript
$('#cert').on('change', function() {
  let f = this.files[0];  // ← Obtener primer archivo
  let $certNombre = $('#certNombre');
  let $certStatus = $('#certStatus');
  
  // 1. Si no hay archivo, limpiar UI
  if (!f) {
    $certNombre.text('').removeClass('text-success text-danger');
    $certStatus.hide().removeClass('success error');
    $(this).removeClass('file-input-success file-input-error');
    return;
  }
  
  // 2. VALIDAR FORMATO
  if (!esFormatoValidoCertificado(f.type)) {
    $('#resultado').html(
      '<div class="alert alert-danger">El certificado debe ser PDF o imagen (JPG, PNG, GIF, WebP, BMP)</div>'
    );
    this.value = '';  // ← Limpiar archivo
    $certStatus.addClass('error').text('Formato inválido').show();
    $(this).removeClass('file-input-success').addClass('file-input-error');
    return;
  }
  
  // 3. VALIDAR TAMAÑO (20MB = 20 * 1024 * 1024 bytes)
  if (f.size > 20 * 1024 * 1024) {
    $('#resultado').html(
      '<div class="alert alert-danger">El archivo no debe superar 20MB</div>'
    );
    this.value = '';  // ← Limpiar archivo
    $certStatus.addClass('error').text('Archivo muy grande').show();
    $(this).removeClass('file-input-success').addClass('file-input-error');
    return;
  }
  
  // 4. ÉXITO - mostrar estado visual
  $certNombre.text('(' + (f.size / 1024 / 1024).toFixed(2) + ' MB)')
    .removeClass('text-danger').addClass('text-success');
  $certStatus.removeClass('error').addClass('success').text(f.name).show();
  $(this).removeClass('file-input-error').addClass('file-input-success');
});
```

**Flujo:**
1. Usuario selecciona archivo → dispara evento `change`
2. Obtener el archivo del input
3. Validar formato MIME y extensión
4. Validar tamaño ≤ 20MB
5. Mostrar feedback visual (color verde/rojo)

### 2.3 Botón Limpiar

**Ubicación:** [public/index.html](public/index.html#L1623-1626)

```javascript
$('#btnLimpiarCert').on('click', function(e) {
  e.preventDefault();
  $('#cert').val('').removeClass('file-input-success file-input-error').trigger('change');
});
```

**Función:**
- Limpiar el valor del input
- Remover clases de validación
- Disparar evento `change` para actualizar UI

---

## 🚀 3. FRONTEND - VALIDACIÓN EN SUBMIT

**Ubicación:** [public/index.html](public/index.html#L2357-2376)

```javascript
// Validar Certificado de Título
let certNuevo = $('#cert')[0].files[0];

// 3a. ¿Existe archivo?
if (!certNuevo) {
  $('#cert').addClass('is-invalid');
  mostrarError('Debes subir tu Certificado de Título', 'cert');
  scrollAlError('cert');
  return;
}

// 3b. ¿Formato válido? (se valida nuevamente)
if (!esFormatoValidoCertificado(certNuevo)) {
  $('#cert').addClass('is-invalid');
  mostrarError('El certificado debe ser PDF o imagen (JPG, PNG, GIF, WebP, BMP) de máximo 20MB', 'cert');
  scrollAlError('cert');
  return;
}

// ✅ Todas las validaciones pasaron - continuar con submit
```

**Validaciones:**
- Verificar que existe archivo (requerido)
- Verificar formato válido
- Si falla → mostrar error y NO enviar

---

## 📦 4. FRONTEND - CONSTRUCCIÓN DE FormData

**Ubicación:** [public/index.html](public/index.html#L2420-2426)

```javascript
let formData = new FormData();

// ... (agregar datos de postulación)

// Certificado de Título: Enviar archivo (es requerido)
let certFile = $('#cert')[0].files[0];
if (certFile) {
  formData.append('cert', certFile);  // ← AQUÍ se agrega el archivo al FormData
}

// ... (agregar cursos y otros archivos)

// Agregar token CSRF
formData.append('_token', csrfToken);
```

**Propiedades de FormData:**
- Formato: `multipart/form-data`
- El archivo se copia como un Blob
- Se envía en el body de la request HTTP

---

## 🔌 5. FRONTEND - ENVÍO AL BACKEND (AJAX)

**Ubicación:** [public/index.html](public/index.html#L2485-2510)

```javascript
$.ajax({
  url: `${API_BASE}/postulacion.php`,  // ← Endpoint: postulacion.php
  type: 'POST',
  data: formData,
  dataType: 'json',
  processData: false,  // ← NO procesar FormData
  contentType: false,  // ← NO establecer content-type (lo hace automático)
  timeout: 30000,      // ← 30 segundos
  
  success: function(jsonResponse) {
    if (jsonResponse.status === 'success') {
      // Mostrar mensaje de éxito
      $('#resultado').html(
        '<div class="alert alert-success">¡Éxito! ' + jsonResponse.message + '</div>'
      );
    }
  },
  
  error: function(xhr, status, error) {
    // Mostrar error
    let mensajeError = 'Error al conectar con el servidor';
    mostrarError(mensajeError);
  }
});
```

**Headers HTTP automatizados:**
```
POST /formulario_1/backend/routes/postulacion.php HTTP/1.1
Content-Type: multipart/form-data; boundary=----WebKitFormBoundary...
Content-Length: 1048576
```

---

## 🛠️ 6. BACKEND - RECEPCIÓN DE ARCHIVO

**Ubicación:** [backend/routes/postulacion.php](backend/routes/postulacion.php#L76)

```php
case 'POST':
    // ... (validar CSRF token)
    
    $response = $controller->store($input, $_FILES);
    
    http_response_code(201);
    echo json_encode($response);
    break;
```

**Variables del servidor:**
- `$_POST`: Datos de formulario (sin archivos)
- `$_FILES`: Array con información de archivos subidos
- `$_FILES['cert']`: Información del certificado

**Estructura de $_FILES['cert']:**
```php
Array (
  'name'     => 'mi_certificado.pdf',      // Nombre original del archivo
  'type'     => 'application/pdf',         // MIME type
  'tmp_name' => '/tmp/php123abc',          // Ruta temporal
  'error'    => 0,                         // Código de error (0 = OK)
  'size'     => 102400                     // Tamaño en bytes
)
```

---

## 🎯 7. BACKEND - MÉTODO store() EN PostulacionController

**Ubicación:** [backend/controllers/PostulacionController.php](backend/controllers/PostulacionController.php#L220-L227)

```php
/**
 * CERTIFICADO DE TÍTULO (categoría 4)
 */
if (!empty($files['cert']) && $files['cert']['error'] === UPLOAD_ERR_OK) {
  $docModel->create([
    'personaid' => $personaid,
    'cat_id' => 4  // ← Categoría 4 = Certificado de Título
  ], $files['cert']);
  
} else {
  throw new Exception("Certificado de Título es requerido");
}
```

**Lógica:**
1. Verificar que existe `$_FILES['cert']`
2. Verificar que `error === UPLOAD_ERR_OK` (0 = sin errores)
3. Llamar a método `create()` del DocumentoModel
4. Si falla → lanzar excepción

**Códigos de error posibles:**
| Código | Significado |
|--------|------------|
| 0 | UPLOAD_ERR_OK - Sin error |
| 1 | UPLOAD_ERR_INI_SIZE - Excede max_upload_filesize |
| 2 | UPLOAD_ERR_FORM_SIZE - Excede MAX_FILE_SIZE |
| 3 | UPLOAD_ERR_PARTIAL - Solo parte del archivo |
| 4 | UPLOAD_ERR_NO_FILE - Ningún archivo subido |
| 6 | UPLOAD_ERR_NO_TMP_DIR - No hay directorio temp |
| 7 | UPLOAD_ERR_CANT_WRITE - No se puede escribir |
| 8 | UPLOAD_ERR_EXTENSION - Extensión bloqueada |

---

## 💾 8. BACKEND - ALMACENAMIENTO EN DISCO Y BD

**Ubicación:** [backend/models/Documento.php](backend/models/Documento.php)

### 8.1 Método create() en DocumentoModel

```php
public function create($data, $file) {
  global $conn;

  // 1. VALIDACIONES
  if (empty($file['name']) || $file['error'] !== UPLOAD_ERR_OK) {
    throw new Exception("Error al subir archivo");
  }

  // 2. VALIDAR FORMATO
  $mime = $file['type'];
  $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
  
  if (!$this->esFormatoValido($ext, $mime)) {
    throw new Exception("Formato de archivo no permitido: $ext");
  }

  // 3. VALIDAR TAMAÑO (máximo 20MB)
  if ($file['size'] > 20 * 1024 * 1024) {
    throw new Exception("Archivo demasiado grande (máx 20MB)");
  }

  // 4. GENERAR NOMBRE ÚNICO
  $nombreUnico = $this->generarNombreArchivo($file['name']);
  
  // 5. GUARDAR EN DISCO
  $rutaDestino = '../uploads/' . $nombreUnico;
  
  if (!move_uploaded_file($file['tmp_name'], $rutaDestino)) {
    throw new Exception("Error al guardar archivo");
  }

  // 6. GUARDAR EN BD
  $stmt = $conn->prepare("
    INSERT INTO documento (
      personaid,
      cat_id,
      nombre_archivo,
      nombre_original,
      ruta_archivo,
      mime_type,
      tamaño,
      fecha,
      horas,
      nota,
      created_at
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
  ");

  $stmt->bind_param(
    "iisssiiiss",
    $data['personaid'],
    $data['cat_id'],
    $nombreUnico,
    $file['name'],
    $rutaDestino,
    $file['type'],
    $file['size'],
    $data['fecha'] ?? null,
    $data['horas'] ?? null,
    $data['nota'] ?? null
  );

  if (!$stmt->execute()) {
    // Si falla BD, eliminar archivo de disco
    @unlink($rutaDestino);
    throw new Exception("Error al guardar en BD: " . $stmt->error);
  }

  $stmt->close();
  return $conn->insert_id;
}
```

### 8.2 Generar nombre único

```php
private function generarNombreArchivo($nombreOriginal) {
  $ext = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));
  
  // Formato: ORIGINAL_PERSONAID_TIMESTAMP.EXT
  // Ej: certificado_123_1704900000.pdf
  
  $nombre = pathinfo($nombreOriginal, PATHINFO_FILENAME);
  $nombre = preg_replace('/[^a-z0-9_-]/i', '', str_replace(' ', '_', $nombre));
  
  return $nombre . '_' . time() . '.' . $ext;
}
```

### 8.3 Validación de formatos

```php
private function esFormatoValido($ext, $mime) {
  $formatosValidos = [
    'pdf'  => ['application/pdf'],
    'jpg'  => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'png'  => ['image/png'],
    'gif'  => ['image/gif'],
    'webp' => ['image/webp'],
    'bmp'  => ['image/bmp']
  ];

  if (!isset($formatosValidos[$ext])) {
    return false;
  }

  return in_array($mime, $formatosValidos[$ext]);
}
```

---

## 📊 9. BASE DE DATOS - TABLA documento

**Ubicación:** Schema tabla `documento`

```sql
CREATE TABLE documento (
  documentoid INT PRIMARY KEY AUTO_INCREMENT,
  personaid INT NOT NULL,
  cat_id INT NOT NULL,
  nombre_archivo VARCHAR(255),           -- Nombre único: cert_123_1704900000.pdf
  nombre_original VARCHAR(255),          -- Nombre original: mi_certificado.pdf
  ruta_archivo VARCHAR(500),             -- Ruta en servidor: ../uploads/cert_123_1704900000.pdf
  mime_type VARCHAR(100),                -- application/pdf
  tamaño INT,                            -- Bytes
  fecha DATE,                            -- Fecha asociada (ej: fecha del curso)
  horas INT,                             -- Horas (ej: horas del curso)
  nota TEXT,                             -- Descripción / nombre del curso
  deleted_at TIMESTAMP NULL,             -- Soft delete
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  
  FOREIGN KEY (personaid) REFERENCES persona(personaid),
  FOREIGN KEY (cat_id) REFERENCES categoriaDocumento(cat_id),
  INDEX (personaid, cat_id),
  INDEX (created_at)
);
```

**Registro ejemplo de certificado de título:**
```sql
INSERT INTO documento 
  (personaid, cat_id, nombre_archivo, nombre_original, ruta_archivo, mime_type, tamaño, created_at)
VALUES
  (1, 4, 'certificado_1_1704900000.pdf', 'mi_certificado.pdf', 
   '../uploads/certificado_1_1704900000.pdf', 'application/pdf', 102400, NOW());
```

---

## 📁 10. ESTRUCTURA DE ARCHIVOS EN DISCO

```
/uploads/
├── cv_1_1704900000.pdf              (Categoría 1: CV)
├── curso_2_1704900100.pdf           (Categoría 2: Curso)
├── certificado_1_1704900200.pdf     (Categoría 4: Certificado de Título) ← AQUÍ
├── otro_documento_1_1704900300.pdf  (Categoría 3: Otros)
└── ...
```

**Convención de nombres:**
```
[tipo]_[personaid]_[timestamp].[ext]

- tipo: certificado (para certificados de título)
- personaid: ID de la persona
- timestamp: Unix timestamp cuando se subió
- ext: extensión del archivo
```

---

## ✅ 11. RESPUESTA DEL BACKEND AL FRONTEND

**Si éxito:**
```json
{
  "status": "success",
  "message": "Postulación creada exitosamente",
  "data": {
    "postulacionid": 1,
    "personaid": 1,
    "correo": "usuario@example.com"
  }
}
```

**Si error (falta certificado):**
```json
{
  "status": "error",
  "message": "Certificado de Título es requerido"
}
```

**Si error (formato inválido):**
```json
{
  "status": "error",
  "message": "Formato de archivo no permitido"
}
```

---

## 🔍 12. VALIDACIONES RESUMIDAS

### Frontend (antes de enviar)
- ✅ Archivo seleccionado (required HTML5)
- ✅ Formato válido (PDF, JPG, PNG, GIF, WebP, BMP)
- ✅ Tamaño ≤ 20MB
- ✅ Feedback visual en tiempo real

### Backend (al recibir)
- ✅ $_FILES['cert'] existe
- ✅ error === UPLOAD_ERR_OK (0)
- ✅ Formato MIME válido
- ✅ Extensión permitida
- ✅ Tamaño ≤ 20MB
- ✅ Directorio destino escribible

---

## 🎬 13. SECUENCIA COMPLETA

```
USUARIO SELECCIONA ARCHIVO
    ↓
VALIDACIÓN EN TIEMPO REAL (Change event)
├─ Formato OK?
├─ Tamaño OK?
└─ Mostrar verde ✓ o rojo ✗
    ↓
USUARIO HACE SUBMIT
    ↓
VALIDACIÓN EN SUBMIT (Submit event)
├─ ¿Existe archivo?
├─ ¿Formato válido?
└─ Si falla → Error y NO enviar
    ↓
CONSTRUIR FormData
├─ Datos de postulación
├─ CV (archivo)
├─ Certificado (archivo) ← AQUÍ
├─ Cursos (archivos)
├─ Token CSRF
└─ Otros documentos
    ↓
ENVIAR POST VÍA AJAX
    ↓
BACKEND RECIBE $_FILES['cert']
    ↓
VALIDAR ARCHIVO
├─ error === 0?
├─ MIME type ok?
├─ Tamaño ≤ 20MB?
├─ Extensión válida?
└─ Si todo OK → continuar
    ↓
GENERAR NOMBRE ÚNICO
├─ certificado_1_1704900000.pdf
    ↓
GUARDAR ARCHIVO EN DISCO
├─ move_uploaded_file()
├─ /uploads/certificado_1_1704900000.pdf
    ↓
GUARDAR REGISTRO EN BD
├── INSERT INTO documento
├── personaid: 1
├── cat_id: 4
├── nombre_archivo: certificado_1_1704900000.pdf
├── nombre_original: mi_certificado.pdf
├── ruta_archivo: ../uploads/certificado_1_1704900000.pdf
├── mime_type: application/pdf
├── tamaño: 102400
    ↓
RESPUESTA AL FRONTEND
├─ status: success
└─ message: Postulación creada exitosamente
    ↓
MOSTRAR MENSAJE DE ÉXITO
└─ "¡Éxito! Tu postulación ha sido enviada"
```

---

## ⚠️ 14. ERRORES COMUNES

| Error | Causa | Solución |
|-------|-------|----------|
| **Certificado es requerido** | No seleccionó archivo | Seleccionar archivo primero |
| **Formato inválido** | Formato no soportado (ej: .exe) | Usar PDF o imagen (JPG, PNG, etc) |
| **Archivo muy grande** | > 20MB | Comprimir o usar archivo más pequeño |
| **Error al guardar** | /uploads sin permisos | Verificar chmod 755 en /uploads |
| **CSRF Token expirado** | Token > 24h | Recargar página del formulario |
| **Timeout (30s)** | Conexión lenta | Intentar con archivo más pequeño |

---

## 🔐 15. CONSIDERACIONES DE SEGURIDAD

```php
// 1. VALIDAR SIEMPRE EXTENSIÓN Y MIME TYPE
// No confiar en el frontend
if (!in_array($ext, ['pdf', 'jpg', 'png']) || !in_array($mime, $mimeValidos)) {
  throw new Exception("Formato no permitido");
}

// 2. VALIDAR TAMAÑO EN BACKEND
// El frontend puede ser bypasseado
if ($file['size'] > 20 * 1024 * 1024) {
  throw new Exception("Tamaño excedido");
}

// 3. GENERAR NOMBRE ÚNICO
// Evitar overwrites y path traversal
$nombreUnico = hash('sha256', time() . $personaid) . '.' . $ext;

// 4. GUARDAR FUERA DE WEBROOT SI ES POSIBLE
// Protege contra descargas no autorizadas
$rutaDestino = '/opt/uploads/' . $nombreUnico;  // Fuera de /public

// 5. USAR MOVE_UPLOADED_FILE
// Solo funciona con archivos PHP subidos
if (!move_uploaded_file($file['tmp_name'], $rutaDestino)) {
  throw new Exception("Error al guardar");
}

// 6. ELIMINAR ARCHIVO SI FALLA BD
// No dejar archivos huérfanos
@unlink($rutaDestino);

// 7. VALIDAR TOKEN CSRF
// Prevenir ataques CSRF
if (!validateCSRFToken($input['_token'])) {
  http_response_code(403);
  throw new Exception("Token inválido");
}

// 8. LOGUEAR SUBIDAS
// Para auditoría
error_log("UPLOAD: user=$personaid, file=$nombreOriginal, size=$size");
```

---

## 📋 RESUMEN

| Aspecto | Detalle |
|--------|---------|
| **Campo HTML** | `<input type="file" id="cert">` |
| **Validaciones Frontend** | Formato, tamaño (20MB) |
| **Método HTTP** | POST multipart/form-data |
| **Endpoint** | `/postulacion.php` |
| **Categoría BD** | 4 (Certificado) |
| **Tabla destino** | `documento` |
| **Almacenamiento** | `/uploads/` |
| **Convención nombre** | `certificado_[personaid]_[timestamp].[ext]` |
| **Requerido** | Sí (sin este no se guarda postulación) |

