# 📚 REFERENCIA COMPLETA DE ENDPOINTS - API FORMULARIO 1

**Última actualización:** Mayo 2026

---

## 🔗 Información Base

### Base URL
```
http://localhost/formulario_1/backend/api
```

### Autenticación
- **CORS**: Habilitado para todos los orígenes (`*`)
- **CSRF Token**: Requerido en `POST /api/postulacion`
- **Métodos HTTP soportados**: GET, POST, PUT, DELETE, OPTIONS
- **Content-Type**: 
  - `application/json` (para JSON)
  - `multipart/form-data` (para archivos)

### Headers CORS
```
Access-Control-Allow-Origin: *
Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS
Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With
Access-Control-Allow-Credentials: true
```

---

## 📊 Estructura de Respuestas

### ✅ Respuesta de Éxito (200/201)
```json
{
  "status": "success",
  "count": 10,
  "data": [
    {
      "id": 1,
      "nombre": "Ejemplo",
      "created_at": "2024-01-10 10:30:00",
      "updated_at": "2024-01-10 10:30:00"
    }
  ],
  "message": "Operación exitosa"
}
```

### ❌ Respuesta de Error (400/500)
```json
{
  "status": "error",
  "message": "Descripción del error",
  "code": "ERROR_CODE"
}
```

---

## 👤 1. PERSONA - Gestión de Personas

Endpoint base: `/api/persona`

### GET - Listar todas las personas
```
GET /api/persona
```

**Response (200):**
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

---

### GET - Obtener persona por ID
```
GET /api/persona?id=1
```

**Parámetros:**
- `id` (int, requerido): ID de la persona

**Response (200):**
```json
{
  "status": "success",
  "count": 1,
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

---

### GET - Obtener persona por RUT
```
GET /api/persona?rut=12345678-9
```

**Parámetros:**
- `rut` (string, requerido): RUT en formato `12345678-9`

**Response (200):**
```json
{
  "status": "success",
  "count": 1,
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

---

### POST - Crear nueva persona
```
POST /api/persona
Content-Type: application/json
```

**Parámetros (Body JSON):**
```json
{
  "rut": "12345678-9",
  "nombre": "Juan",
  "apellido_p": "Pérez",
  "apellido_m": "García",
  "fecha_nac": "1990-01-15",
  "sexo": "M",
  "nacionalidad": "Chilena"
}
```

**Campos requeridos:**
- `rut`: Formato `12345678-9`, con validación Módulo 11
- `nombre`: String
- `apellido_p`: String
- `apellido_m`: String
- `fecha_nac`: Formato `YYYY-MM-DD`
- `sexo`: String (M/F)
- `nacionalidad`: String

**Response (201):**
```json
{
  "status": "success",
  "message": "Persona creada exitosamente",
  "data": {
    "personaid": 1,
    "rut": "12345678-9",
    "nombre": "Juan",
    "apellido_p": "Pérez",
    "apellido_m": "García",
    "fecha_nac": "1990-01-15",
    "sexo": "M",
    "nacionalidad": "Chilena",
    "created_at": "2024-01-10 10:30:00"
  }
}
```

---

### PUT - Actualizar persona
```
PUT /api/persona
Content-Type: application/json
```

**Parámetros (Body JSON):**
```json
{
  "personaid": 1,
  "nombre": "Juan Carlos",
  "apellido_p": "Pérez",
  "apellido_m": "García",
  "sexo": "M",
  "nacionalidad": "Chilena"
}
```

**Campos requeridos:**
- `personaid`: ID de la persona a actualizar

**Campos opcionales:**
- `nombre`, `apellido_p`, `apellido_m`, `sexo`, `nacionalidad`, `fecha_nac`

**Response (200):**
```json
{
  "status": "success",
  "message": "Persona actualizada exitosamente"
}
```

---

### DELETE - Eliminar persona (Soft Delete)
```
DELETE /api/persona?id=1
```

**Parámetros:**
- `id` (int, requerido): ID de la persona

**Response (200):**
```json
{
  "status": "success",
  "message": "Persona eliminada exitosamente"
}
```

---

## 📋 2. POSTULACION - Gestión de Postulaciones

Endpoint base: `/api/postulacion`

### GET - Listar todas las postulaciones
```
GET /api/postulacion
```

**Response (200):**
```json
{
  "status": "success",
  "count": 3,
  "data": [
    {
      "postulacionid": 1,
      "personaid": 1,
      "rut": "12345678-9",
      "correo": "juan@example.com",
      "comunaid": 1,
      "nivel_eid": 2,
      "profesionid": 5,
      "disponibilidad": "immediata",
      "ano_egreso": 2020,
      "created_at": "2024-01-10 10:30:00",
      "updated_at": "2024-01-10 10:30:00"
    }
  ]
}
```

---

### GET - Obtener postulación por ID
```
GET /api/postulacion?id=1
```

**Parámetros:**
- `id` (int, requerido): ID de la postulación

**Response (200):**
```json
{
  "status": "success",
  "count": 1,
  "data": [
    {
      "postulacionid": 1,
      "personaid": 1,
      "rut": "12345678-9",
      "nombre": "Juan",
      "apellido_p": "Pérez",
      "correo": "juan@example.com",
      "comunaid": 1,
      "nivel_eid": 2,
      "profesionid": 5,
      "disponibilidad": "immediata",
      "ano_egreso": 2020,
      "created_at": "2024-01-10 10:30:00"
    }
  ]
}
```

---

### POST - Crear postulación completa
```
POST /api/postulacion
Content-Type: multipart/form-data
```

**Parámetros (Form-Data):**

**Datos Personales:**
```
rut: "12345678-9"
nombre: "Juan"
apellido_p: "Pérez"
apellido_m: "García"
sexo: "M"
nacionalidad: "Chilena"
```

**Datos de Postulación:**
```
correo: "juan@example.com"
comunaid: 1
nivel_eid: 2
profesionid: 5
disponibilidad: "immediata"
ano_egreso: 2020
_token: "csrf_xxxxx_1234567890"
```

**Archivos:**
```
cv: [archivo PDF]
```

**Cursos (opcional):**
```
cursos_count: 2
curso_0_fecha: "2022-06-15"
curso_0_horas: 40
curso_0_archivo: [archivo PDF]
curso_1_fecha: "2023-03-20"
curso_1_horas: 20
curso_1_archivo: [archivo PDF]
```

**Otros Documentos (opcional):**
```
otros_count: 1
otro_0: [archivo PDF]
otro_1: [archivo JPG]
```

**Response (201):**
```json
{
  "status": "success",
  "message": "Postulación creada exitosamente",
  "data": {
    "postulacionid": 1,
    "personaid": 1,
    "correo": "juan@example.com"
  }
}
```

**Notas Importantes:**
- El `_token` (CSRF Token) es requerido
- El formato del token debe ser: `csrf_[random]_[timestamp]`
- El token no puede ser más antiguo de 24 horas
- Los cursos y documentos son opcionales
- Se pueden incluir múltiples cursos usando índices 0, 1, 2, etc.

---

## 📄 3. DOCUMENTO - Gestión de Documentos/Archivos

Endpoint base: `/api/documento`

### GET - Listar todos los documentos
```
GET /api/documento
```

**Response (200):**
```json
{
  "status": "success",
  "count": 10,
  "data": [
    {
      "documentoid": 1,
      "personaid": 1,
      "cat_id": 1,
      "nombre_archivo": "CV.pdf",
      "ruta_archivo": "uploads/CV_1_20240110.pdf",
      "fecha": "2022-06-15",
      "horas": 40,
      "created_at": "2024-01-10 10:30:00"
    }
  ]
}
```

---

### GET - Obtener documento por ID
```
GET /api/documento?id=1
```

**Parámetros:**
- `id` (int, requerido): ID del documento

---

### GET - Obtener documentos de una persona
```
GET /api/documento?personaid=1
```

**Parámetros:**
- `personaid` (int, requerido): ID de la persona

---

### GET - Obtener cursos de una persona
```
GET /api/documento?personaid=1&cursos=true
```

**Parámetros:**
- `personaid` (int, requerido): ID de la persona
- `cursos` (boolean): Filtrar solo cursos

**Response (200):**
```json
{
  "status": "success",
  "count": 2,
  "data": [
    {
      "documentoid": 1,
      "personaid": 1,
      "cat_id": 3,
      "nombre_archivo": "Curso_Excel.pdf",
      "fecha": "2022-06-15",
      "horas": 40,
      "created_at": "2024-01-10 10:30:00"
    }
  ]
}
```

---

### POST - Subir documento
```
POST /api/documento
Content-Type: multipart/form-data
```

**Parámetros (Form-Data):**
```
personaid: 1
cat_id: 1
fecha: "2022-06-15" (opcional)
horas: 40 (opcional)
nota: "Descripción" (opcional)
archivo: [archivo PDF/JPG/PNG]
```

**Campos requeridos:**
- `personaid`: ID de la persona
- `cat_id`: ID de la categoría del documento
- `archivo`: Archivo a subir

**Restricciones:**
- Tamaño máximo: 10MB por archivo
- Formatos permitidos: PDF, JPG, JPEG, PNG

**Response (201):**
```json
{
  "status": "success",
  "message": "Documento subido exitosamente",
  "data": {
    "documentoid": 1,
    "nombre_archivo": "CV.pdf",
    "ruta_archivo": "uploads/CV_1_20240110.pdf"
  }
}
```

---

### PUT - Actualizar metadatos de documento
```
PUT /api/documento
Content-Type: application/json
```

**Parámetros (Body JSON):**
```json
{
  "documentoid": 1,
  "fecha": "2022-06-15",
  "horas": 40,
  "nota": "Nueva descripción"
}
```

---

### DELETE - Eliminar documento
```
DELETE /api/documento?id=1
```

**Parámetros:**
- `id` (int, requerido): ID del documento

---

## 🌍 4. REGION - Gestión de Regiones

Endpoint base: `/api/region`

### GET - Listar todas las regiones
```
GET /api/region
```

**Response (200):**
```json
{
  "status": "success",
  "count": 16,
  "data": [
    {
      "regionid": 1,
      "nombre": "Región de Arica y Parinacota"
    },
    {
      "regionid": 2,
      "nombre": "Región de Tarapacá"
    }
  ]
}
```

---

### GET - Obtener región por ID
```
GET /api/region?id=1
```

**Parámetros:**
- `id` (int, requerido): ID de la región

---

### POST - Crear región
```
POST /api/region
Content-Type: application/json
```

**Parámetros (Body JSON):**
```json
{
  "nombre": "Región de Prueba"
}
```

---

### PUT - Actualizar región
```
PUT /api/region
Content-Type: application/json
```

**Parámetros (Body JSON):**
```json
{
  "id": 1,
  "nombre": "Nombre actualizado"
}
```

---

### DELETE - Eliminar región
```
DELETE /api/region?id=1
```

**Parámetros:**
- `id` (int, requerido): ID de la región

---

## 🏛️ 5. PROVINCIA - Gestión de Provincias

Endpoint base: `/api/provincia`

### GET - Listar todas las provincias
```
GET /api/provincia
```

---

### GET - Obtener provincia por ID
```
GET /api/provincia?id=1
```

**Parámetros:**
- `id` (int, requerido): ID de la provincia

---

### GET - Obtener provincias de una región
```
GET /api/provincia?regionid=1
```

**Parámetros:**
- `regionid` (int, requerido): ID de la región

**Response (200):**
```json
{
  "status": "success",
  "count": 3,
  "data": [
    {
      "provinciaid": 1,
      "nombre": "Arica",
      "regionid": 1
    }
  ]
}
```

---

### POST - Crear provincia
```
POST /api/provincia
Content-Type: application/json
```

**Parámetros (Body JSON):**
```json
{
  "nombre": "Arica",
  "regionid": 1
}
```

---

### PUT - Actualizar provincia
```
PUT /api/provincia
Content-Type: application/json
```

**Parámetros (Body JSON):**
```json
{
  "id": 1,
  "nombre": "Arica (actualizado)",
  "regionid": 1
}
```

---

### DELETE - Eliminar provincia
```
DELETE /api/provincia?id=1
```

**Parámetros:**
- `id` (int, requerido): ID de la provincia

---

## 🏘️ 6. COMUNA - Gestión de Comunas

Endpoint base: `/api/comuna`

### GET - Listar todas las comunas
```
GET /api/comuna
```

---

### GET - Obtener comuna por ID
```
GET /api/comuna?id=1
```

**Parámetros:**
- `id` (int, requerido): ID de la comuna

---

### GET - Obtener comunas de una provincia
```
GET /api/comuna?provinciaid=1
```

**Parámetros:**
- `provinciaid` (int, requerido): ID de la provincia

**Response (200):**
```json
{
  "status": "success",
  "count": 5,
  "data": [
    {
      "comunaid": 1,
      "nombre": "Arica",
      "provinciaid": 1
    }
  ]
}
```

---

### POST - Crear comuna
```
POST /api/comuna
Content-Type: application/json
```

**Parámetros (Body JSON):**
```json
{
  "nombre": "Arica",
  "provinciaid": 1
}
```

---

### PUT - Actualizar comuna
```
PUT /api/comuna
Content-Type: application/json
```

**Parámetros (Body JSON):**
```json
{
  "id": 1,
  "nombre": "Arica (actualizado)",
  "provinciaid": 1
}
```

---

### DELETE - Eliminar comuna
```
DELETE /api/comuna?id=1
```

**Parámetros:**
- `id` (int, requerido): ID de la comuna

---

## 💼 7. PROFESION - Gestión de Profesiones

Endpoint base: `/api/profesion`

### GET - Listar todas las profesiones
```
GET /api/profesion
```

---

### GET - Obtener profesión por ID
```
GET /api/profesion?id=1
```

**Parámetros:**
- `id` (int, requerido): ID de la profesión

---

### GET - Obtener profesiones por nivel educacional
```
GET /api/profesion?nivel_eid=2
```

**Parámetros:**
- `nivel_eid` (int, requerido): ID del nivel educacional

**Response (200):**
```json
{
  "status": "success",
  "count": 5,
  "data": [
    {
      "profesionid": 1,
      "nombre": "Ingeniero Comercial",
      "nivel_eid": 2
    }
  ]
}
```

---

### POST - Crear profesión
```
POST /api/profesion
Content-Type: application/json
```

**Parámetros (Body JSON):**
```json
{
  "nombre": "Ingeniero Comercial",
  "nivel_eid": 2
}
```

---

### PUT - Actualizar profesión
```
PUT /api/profesion
Content-Type: application/json
```

**Parámetros (Body JSON):**
```json
{
  "id": 1,
  "nombre": "Ingeniero Comercial",
  "nivel_eid": 2
}
```

---

### DELETE - Eliminar profesión
```
DELETE /api/profesion?id=1
```

**Parámetros:**
- `id` (int, requerido): ID de la profesión

---

## 📚 8. NIVEL EDUCACIONAL - Gestión de Niveles

Endpoint base: `/api/nivelEducacional`

### GET - Listar todos los niveles
```
GET /api/nivelEducacional
```

**Response (200):**
```json
{
  "status": "success",
  "count": 6,
  "data": [
    {
      "nivel_eid": 1,
      "nombre": "Educación Básica",
      "descripcion": "Enseñanza primaria"
    },
    {
      "nivel_eid": 2,
      "nombre": "Educación Media",
      "descripcion": "Enseñanza secundaria"
    }
  ]
}
```

---

### GET - Obtener nivel por ID
```
GET /api/nivelEducacional?id=1
```

**Parámetros:**
- `id` (int, requerido): ID del nivel

---

### POST - Crear nivel
```
POST /api/nivelEducacional
Content-Type: application/json
```

**Parámetros (Body JSON):**
```json
{
  "nombre": "Educación Superior",
  "descripcion": "Enseñanza universitaria"
}
```

---

### PUT - Actualizar nivel
```
PUT /api/nivelEducacional
Content-Type: application/json
```

**Parámetros (Body JSON):**
```json
{
  "id": 1,
  "nombre": "Educación Básica",
  "descripcion": "Actualizado"
}
```

---

### DELETE - Eliminar nivel
```
DELETE /api/nivelEducacional?id=1
```

**Parámetros:**
- `id` (int, requerido): ID del nivel

---

## 🏷️ 9. CATEGORIA DOCUMENTO - Gestión de Categorías

Endpoint base: `/api/categoriaDocumento`

### GET - Listar todas las categorías
```
GET /api/categoriaDocumento
```

**Response (200):**
```json
{
  "status": "success",
  "count": 4,
  "data": [
    {
      "cat_id": 1,
      "nombre": "CV",
      "descripcion": "Currículum Vitae"
    },
    {
      "cat_id": 2,
      "nombre": "Certificado",
      "descripcion": "Certificados de competencia"
    }
  ]
}
```

---

### GET - Obtener categoría por ID
```
GET /api/categoriaDocumento?id=1
```

**Parámetros:**
- `id` (int, requerido): ID de la categoría

---

### POST - Crear categoría
```
POST /api/categoriaDocumento
Content-Type: application/json
```

**Parámetros (Body JSON):**
```json
{
  "nombre": "CV",
  "descripcion": "Currículum Vitae"
}
```

---

### PUT - Actualizar categoría
```
PUT /api/categoriaDocumento
Content-Type: application/json
```

**Parámetros (Body JSON):**
```json
{
  "id": 1,
  "nombre": "CV Actualizado",
  "descripcion": "Nueva descripción"
}
```

---

### DELETE - Eliminar categoría
```
DELETE /api/categoriaDocumento?id=1
```

**Parámetros:**
- `id` (int, requerido): ID de la categoría

---

## ⚙️ 10. DATA - Datos de Referencia

Endpoint especial para consultas de datos de referencia (sin CRUD completo).

Endpoint base: `/api/data`

### GET - Obtener todas las regiones
```
GET /api/data?action=regiones
```

**Response (200):**
```json
{
  "status": "success",
  "count": 16,
  "data": [
    {
      "regionid": 1,
      "nombre": "Región de Arica y Parinacota"
    }
  ]
}
```

---

### GET - Obtener provincias de una región
```
GET /api/data?action=provincias&regionid=1
```

**Parámetros:**
- `action` (string, requerido): `provincias`
- `regionid` (int, requerido): ID de la región

**Response (200):**
```json
{
  "status": "success",
  "count": 3,
  "data": [
    {
      "provinciaid": 1,
      "nombre": "Arica"
    }
  ]
}
```

---

### GET - Obtener comunas de una provincia
```
GET /api/data?action=comunas&provinciaid=1
```

**Parámetros:**
- `action` (string, requerido): `comunas`
- `provinciaid` (int, requerido): ID de la provincia

**Response (200):**
```json
{
  "status": "success",
  "count": 5,
  "data": [
    {
      "comunaid": 1,
      "nombre": "Arica"
    }
  ]
}
```

---

### GET - Obtener todos los niveles educacionales
```
GET /api/data?action=niveles
```

**Response (200):**
```json
{
  "status": "success",
  "count": 6,
  "data": [
    {
      "nivel_eid": 1,
      "nombre": "Educación Básica"
    }
  ]
}
```

---

### GET - Obtener todas las profesiones
```
GET /api/data?action=profesiones
```

**Response (200):**
```json
{
  "status": "success",
  "count": 15,
  "data": [
    {
      "profesionid": 1,
      "nombre": "Ingeniero Comercial",
      "nivel_eid": 2
    }
  ]
}
```

---

### GET - Obtener todas las categorías de documento
```
GET /api/data?action=categorias
```

**Response (200):**
```json
{
  "status": "success",
  "count": 4,
  "data": [
    {
      "cat_id": 1,
      "nombre": "CV",
      "descripcion": "Currículum Vitae"
    }
  ]
}
```

---

## 🔒 Validaciones y Restricciones

### Validaciones de Datos

| Campo | Validación | Ejemplo |
|-------|-----------|---------|
| **RUT** | Formato con dígito verificador, Módulo 11 | `12345678-9` |
| **Email** | FILTER_VALIDATE_EMAIL | `user@example.com` |
| **Fecha** | Formato YYYY-MM-DD | `1990-01-15` |
| **Sexo** | M o F | `M` o `F` |
| **Archivo** | Máximo 10MB, PDF/JPG/PNG | - |

### CSRF Token (POST /api/postulacion)
- Formato requerido: `csrf_[random_string]_[timestamp_ms]`
- Tiempo máximo de validez: 24 horas
- Ejemplo: `csrf_abc123def456_1704867000000`

---

## 🧪 Ejemplos de Uso en cURL

### Ejemplo 1: Obtener todas las personas
```bash
curl -X GET "http://localhost/formulario_1/backend/api/persona"
```

### Ejemplo 2: Crear una persona
```bash
curl -X POST "http://localhost/formulario_1/backend/api/persona" \
  -H "Content-Type: application/json" \
  -d '{
    "rut": "12345678-9",
    "nombre": "Juan",
    "apellido_p": "Pérez",
    "apellido_m": "García",
    "fecha_nac": "1990-01-15",
    "sexo": "M",
    "nacionalidad": "Chilena"
  }'
```

### Ejemplo 3: Obtener provincias de región 1
```bash
curl -X GET "http://localhost/formulario_1/backend/api/data?action=provincias&regionid=1"
```

### Ejemplo 4: Subir documento
```bash
curl -X POST "http://localhost/formulario_1/backend/api/documento" \
  -F "personaid=1" \
  -F "cat_id=1" \
  -F "archivo=@CV.pdf"
```

### Ejemplo 5: Obtener postulación por ID
```bash
curl -X GET "http://localhost/formulario_1/backend/api/postulacion?id=1"
```

---

## 📞 Notas Importantes

1. **CORS**: La API permite solicitudes desde cualquier origen
2. **Rate Limiting**: No hay límite de tasa de solicitudes configurado actualmente
3. **Paginación**: No hay paginación implementada (retorna todos los registros)
4. **Soft Delete**: Las personas se eliminan lógicamente (no se borran de la BD)
5. **Timestamps**: Todos los registros incluyen `created_at` y `updated_at`
6. **Rutas**: El router está centralizado en `backend/API/router.php`

---

## 📝 Historial de Cambios

- **Mayo 2026**: Documento creado con referencia completa de todos los endpoints
- **Incluye**: 10 recursos principales, ejemplos de uso, validaciones y formatos de respuesta

---

**Para más información:** Ver [API_DOCUMENTATION.md](API_DOCUMENTATION.md)
