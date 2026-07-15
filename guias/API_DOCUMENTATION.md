# API Documentation - Formulario 1

## Overview

API REST para gestión de postulaciones, personas y documentos. Implementada en PHP con MySQL y CORS habilitado para frontend separado.

**Base URL:** `http://localhost/formulario_1/backend/api`

---

## Arquitectura

```
backend/
├── config/
│   └── configDB.php          # Configuración MySQL
├── models/                    # Capa de datos (MVC)
│   ├── Persona.php
│   ├── Postulacion.php
│   ├── Documento.php
│   ├── Region.php
│   ├── Provincia.php
│   ├── Comuna.php
│   ├── NivelEducacional.php
│   ├── Profesion.php
│   └── CategoriaDocumento.php
├── controllers/               # Lógica de negocio
│   ├── PersonaController.php
│   ├── PostulacionController.php
│   ├── DocumentoController.php
│   ├── RegionController.php
│   ├── ProvinciaController.php
│   ├── ComunaController.php
│   ├── NivelEducacionalController.php
│   ├── ProfesionController.php
│   ├── CategoriaDocumentoController.php
│   └── dataController.php
├── routes/                    # Endpoints REST
│   ├── persona.php
│   ├── postulacion.php
│   ├── documento.php
│   ├── region.php
│   ├── provincia.php
│   ├── comuna.php
│   ├── nivelEducacional.php
│   ├── profesion.php
│   ├── categoriaDocumento.php
│   └── data.php              # Datos de referencia
├── scripts/
│   └── importar_regiones.php
├── .htaccess                 # URL Rewriting
└── API/
    └── router.php            # Centralizado CORS headers
```

---

## Endpoints

### 1. PERSONA

Gestión de información de personas.

#### GET /api/persona
```bash
curl "http://localhost/formulario_1/backend/api/persona"
```
Response:
```json
{
  "status": "success",
  "count": 5,
  "data": [
    {
      "personaid": 1,
      "rut": "12345678-9",
      "nombre": "Juan",
      "apellido_p": "Pérez",
      "apellido_m": "García",
      "fecha_nac": "1990-01-15",
      "sexo": "M",
      "nacionalidad": "Chilena",
      "created_at": "2024-01-10 10:30:00",
      "updated_at": "2024-01-10 10:30:00"
    }
  ]
}
```

#### GET /api/persona?id=1
Obtener persona por ID:
```bash
curl "http://localhost/formulario_1/backend/api/persona?id=1"
```

#### GET /api/persona?rut=12345678-9
Obtener persona por RUT:
```bash
curl "http://localhost/formulario_1/backend/api/persona?rut=12345678-9"
```

#### POST /api/persona
Crear nueva persona:
```bash
curl -X POST -H "Content-Type: application/json" \
  -d '{
    "rut": "12345678-9",
    "nombre": "Juan",
    "apellido_p": "Pérez",
    "apellido_m": "García",
    "fecha_nac": "1990-01-15",
    "sexo": "M",
    "nacionalidad": "Chilena"
  }' \
  http://localhost/formulario_1/backend/api/persona
```

#### PUT /api/persona
Actualizar persona (requiere `personaid` en payload):
```bash
curl -X PUT -H "Content-Type: application/json" \
  -d '{
    "personaid": 1,
    "nombre": "Juan Carlos",
    "apellido_p": "Pérez",
    "apellido_m": "García",
    "sexo": "M",
    "nacionalidad": "Chilena"
  }' \
  http://localhost/formulario_1/backend/api/persona
```

#### DELETE /api/persona?id=1
Soft delete de persona:
```bash
curl -X DELETE "http://localhost/formulario_1/backend/api/persona?id=1"
```

---

### 2. POSTULACION

Gestión de postulaciones y aplicaciones.

#### POST /api/postulacion
Crear postulación completa con documentos:
```bash
curl -X POST \
  -F "rut=12345678-9" \
  -F "nombre=Juan" \
  -F "apellido_p=Pérez" \
  -F "sexo=M" \
  -F "nacionalidad=Chilena" \
  -F "correo=juan@example.com" \
  -F "comunaid=1" \
  -F "nivel_eid=2" \
  -F "profesionid=5" \
  -F "disponibilidad=immediata" \
  -F "ano_egreso=2020" \
  -F "cv=@archivo.pdf" \
  -F "cursos_count=2" \
  -F "curso_0_fecha=2022-06-15" \
  -F "curso_0_horas=40" \
  -F "curso_0_archivo=@curso1.pdf" \
  -F "curso_1_fecha=2023-03-20" \
  -F "curso_1_horas=20" \
  -F "otros_count=1" \
  -F "otro_0=@documento.pdf" \
  http://localhost/formulario_1/backend/api/postulacion
```

#### GET /api/postulacion
Lista todas las postulaciones:
```bash
curl "http://localhost/formulario_1/backend/api/postulacion"
```

#### GET /api/postulacion?id=1
Obtener postulación por ID:
```bash
curl "http://localhost/formulario_1/backend/api/postulacion?id=1"
```

---

### 3. DOCUMENTO

Gestión de documentos y archivos.

#### GET /api/documento
Lista todos los documentos:
```bash
curl "http://localhost/formulario_1/backend/api/documento"
```

#### POST /api/documento
Subir nuevo documento:
```bash
curl -X POST \
  -F "personaid=1" \
  -F "cat_id=1" \
  -F "nombre_archivo=CV.pdf" \
  -F "archivo=@CV.pdf" \
  http://localhost/formulario_1/backend/api/documento
```

---

### 4. DATA (Referencias)

Endpoint especial para obtener datos de referencia para dropdowns.

#### GET /api/data?action=regiones
```bash
curl "http://localhost/formulario_1/backend/api/data?action=regiones"
```
Response:
```json
{
  "status": "success",
  "count": 16,
  "data": [
    {"regionid": 1, "nombre": "Región de Arica y Parinacota"},
    {"regionid": 2, "nombre": "Región de Tarapacá"},
    ...
  ]
}
```

#### GET /api/data?action=provincias&regionid=1
```bash
curl "http://localhost/formulario_1/backend/api/data?action=provincias&regionid=1"
```

#### GET /api/data?action=comunas&provinciaid=1
```bash
curl "http://localhost/formulario_1/backend/api/data?action=comunas&provinciaid=1"
```

#### GET /api/data?action=niveles
```bash
curl "http://localhost/formulario_1/backend/api/data?action=niveles"
```

#### GET /api/data?action=profesiones
```bash
curl "http://localhost/formulario_1/backend/api/data?action=profesiones"
```

#### GET /api/data?action=categorias
```bash
curl "http://localhost/formulario_1/backend/api/data?action=categorias"
```

---

## Response Format

### Success Response (200)
```json
{
  "status": "success",
  "count": 10,
  "data": [...],
  "message": "Operación exitosa"
}
```

### Error Response (400/500)
```json
{
  "status": "error",
  "message": "Descripción del error",
  "code": "ERROR_CODE"
}
```

---

## CORS Headers

Todos los endpoints incluyen headers CORS:
```
Access-Control-Allow-Origin: *
Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS
Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With
```

---

## Validations

### RUT (Personas)
- Formato: `12345678-9` (con dígito verificador)
- Longitud: 8-9 dígitos
- Validación: Módulo 11 (algoritmo chileno)

### Email (Postulación)
- Validación: `filter_var(email, FILTER_VALIDATE_EMAIL)`

### Disponibilidad (Postulación)
Valores válidos:
- `inmediata`
- `part-time`
- `full-time`
- `por_horas`
- `no_disponible`

### Año de Egreso
- Rango: 1900 a año actual
- Requerido en postulación

### Documentos
- Peso máximo: 20MB por archivo
- Extensiones permitidas: pdf, doc, docx, jpg, jpeg, png, xlsx, xls
- Almacenamiento: `/uploads/` (relative to project root)

---

## Database Schema

### Tablas principales:
- `persona` - Información de personas
- `postulacion` - Postulaciones/aplicaciones
- `documento` - Documentos y archivos
- `region`, `provincia`, `comuna` - División geográfica
- `nivel_educacional` - Niveles de educación
- `profesion` - Catálogo de profesiones
- `categoria_doc` - Categorías de documentos

Todas las tablas incluyen:
- `created_at` - Timestamp de creación
- `updated_at` - Timestamp de última actualización
- `deleted_at` - Soft delete (NULL = activo)

---

## Error Handling

Errores comunes:

| Code | HTTP | Mensaje |
|------|------|---------|
| 400 | Bad Request | Datos inválidos o faltantes |
| 401 | Unauthorized | No autenticado |
| 403 | Forbidden | No autorizado |
| 404 | Not Found | Recurso no encontrado |
| 500 | Server Error | Error interno del servidor |

---

## Frontend Integration (jQuery)

Consultar `/public/assets/js/api-config.js` para funciones de helper.

### Ejemplo de uso:

```html
<script src="jquery.min.js"></script>
<script src="bootstrap.min.js"></script>
<script src="api-config.js"></script>

<script>
// Cargar regiones en select
loadRegiones('regionSelect', function(response) {
    console.log('Regiones cargadas:', response.data);
});

// Cargar provincias cuando región cambia
$('#regionSelect').change(function() {
    const regionid = $(this).val();
    loadProvincias(regionid, 'provinciaSelect');
});

// Hacer GET request
apiGet('/persona', {id: 1}, function(response) {
    console.log('Persona:', response.data);
});

// Hacer POST request
apiPost('/persona', {
    rut: '12345678-9',
    nombre: 'Juan',
    apellido_p: 'Pérez'
}, function(response) {
    showAlert('Persona creada exitosamente', 'success');
});
</script>
```

---

## Setup & Deployment

1. **Database Setup:**
   ```bash
   mysql -u root -p formulario_1 < database/script.sql
   ```

2. **Import Reference Data:**
   ```bash
   php backend/scripts/importar_regiones.php
   ```

3. **Verify Configuration:**
   - Check `backend/config/configDB.php` has correct database name
   - Ensure `/uploads` directory is writable

4. **Test API:**
   ```bash
   curl http://localhost/formulario_1/backend/api/data?action=regiones
   ```

---

## Notes

- Soft delete is used throughout (deleted_at IS NULL filter)
- Transactions protect multi-step operations
- All inputs are validated and sanitized
- RUT validation follows Chilean standards
- File uploads are type-checked and size-limited
- API uses action-based routing for data endpoints
