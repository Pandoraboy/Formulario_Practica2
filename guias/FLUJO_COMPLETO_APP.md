# Flujo General de la Aplicación - De Frontend a Base de Datos

## Resumen Ejecutivo

Sistema integral de postulación que recoge datos de usuario, educación y experiencia laboral, los valida en frontend, los envía al backend vía FormData (con archivos), y los persiste en base de datos relacional normalizada. El flujo está diseñado para:

- ✅ Distinguir entre usuario nuevo y usuario anterior
- ✅ Reutilizar datos de personas existentes
- ✅ Permitir múltiples postulaciones por persona
- ✅ Guardar cursos y certificados como documentos
- ✅ Mantener integridad referencial

---

## Arquitectura de 3 Capas

```
┌─────────────────────────────────────────┐
│   FRONTEND (public/index.html)          │
│   - Recolección datos                   │
│   - Validación local                    │
│   - FormData + Archivos                 │
└────────────┬────────────────────────────┘
             │ POST FormData + CSRF
             ↓
┌─────────────────────────────────────────┐
│   BACKEND (backend/API/)                │
│   - Router                              │
│   - Controllers                         │
│   - Models                              │
│   - Validación servidor                 │
└────────────┬────────────────────────────┘
             │ INSERT/UPDATE
             ↓
┌─────────────────────────────────────────┐
│   BASE DE DATOS (MySQL/MariaDB)         │
│   - Tabla persona                       │
│   - Tabla postulacion                   │
│   - Tabla documento (cursos)            │
│   - Tablas maestro (región, profesión)  │
└─────────────────────────────────────────┘
```

---

## Fase 1: INICIO Y CARGA INICIAL

### 1.1 Al Cargar la Página (public/index.html)

```javascript
// Se ejecutan automáticamente:
$(document).ready(function() {
  cargarRegiones();           // GET: region.php → Select #regionSelect
  cargarNivelesEducacionales(); // GET: nivelEducacional.php → Select #nivel_eid
  cargarProfesiones();        // GET: profesion.php → Select #profesionid
});

// Estos endpoints retornan:
// GET /backend/API/region.php
{
  status: "success",
  data: [
    { regionid: 1, nombre: "Metropolitana" },
    { regionid: 2, nombre: "Valparaíso" },
    ...
  ]
}
```

**Estado del formulario en inicio:**
- Todos los campos de entrada: VACÍOS
- Todos los selects: CARGANDO
- Status messages: OCULTOS
- Botones: DESHABILITADOS (hasta buscar RUT)

---

## Fase 2: BÚSQUEDA E IDENTIFICACIÓN (Ver FLUJO_BUSQUEDA_RUT_FINAL.md)

### 2.1 Usuario Ingresa RUT

```
INPUT RUT → Formatear → Validar → ¿Cambió?
                                      ↓
                                   SÍ → LIMPIAR TODOS
                                        ↓
                                        AJAX #1: ¿Persona existe?
                                        ├─ SÍ: AJAX #2: ¿Postulación previa?
                                        │     ├─ SÍ: Cargar todo (ESCENARIO 2)
                                        │     └─ NO: Solo personales (ESCENARIO 1)
                                        └─ NO: Nuevo registro (ESCENARIO 1)
```

### 2.2 Respuestas AJAX

**AJAX #1: GET /persona.php?rut=12345678**
```javascript
// Si existe:
{
  status: "success",
  data: {
    personaid: 42,
    rut: "12345678-9",
    nombre: "Juan",
    apellido_p: "García",
    apellido_m: "López",
    fecha_nac: "1985-06-15",
    sexo: "M",
    nacionalidad: "Chilena"
  }
}

// Si NO existe:
{
  status: "success",
  data: null
}
```

**AJAX #2: GET /postulacion.php?rut=12345678**
```javascript
// Si existe postulación anterior:
{
  status: "success",
  data: {
    postulacionid: 156,
    personaid: 42,
    correo: "juan@email.com",
    telefono: "+56912345678",
    direccion: "Calle Principal 123",
    ano_egreso: 2015,
    disponibilidad: "full-time",
    comuna: "Providencia",
    provincia: "Santiago",
    region: "Metropolitana",
    nivel_educacional: "Profesional",
    profesion: "Ingeniero",
    fecha_postulacion: "2025-03-15"
  }
}

// Si NO hay postulación:
{
  status: "success",
  data: null
}
```

---

## Fase 3: LLENADO DEL FORMULARIO

### 3.1 Usuario Nuevo (ESCENARIO 1)

```
RUT ingresado → No existe → Campos vacíos
                           ↓
Usuario completa manualmente:
  ├─ Datos personales: nombre, apellidos, fecha nac, sexo, nacionalidad
  ├─ Datos contacto: correo, teléfono, dirección
  ├─ Ubicación: región → provincia → comuna (selects cascada)
  ├─ Educación: nivel educacional, profesión
  ├─ Egreso: año de egreso
  ├─ Disponibilidad: inmediata / part-time / full-time
  ├─ Archivos: CV (1 archivo)
  ├─ Cursos: múltiples (nombre, horas, fecha, archivo PDF/imagen)
  └─ Otros archivos: opcional (múltiples)
```

### 3.2 Usuario Anterior (ESCENARIO 2)

```
RUT ingresado → Existe → Se precarga:
                         ├─ Datos personales (cargados automáticamente)
                         ├─ Correo (cargado automáticamente)
                         ├─ Teléfono (cargado automáticamente)
                         ├─ Dirección (cargado automáticamente)
                         ├─ Región/Provincia/Comuna (preseleccionados)
                         ├─ Nivel educacional (preseleccionado)
                         ├─ Profesión (preseleccionada)
                         └─ Año egreso (cargado automáticamente)

Usuario PUEDE:
  ├─ Modificar cualquier campo precargado
  ├─ Agregar nuevos cursos
  ├─ Cambiar disponibilidad
  └─ Cambiar archivos
```

---

## Fase 4: VALIDACIÓN EN CLIENTE

### 4.1 Validaciones Mientras Se Escribe (on input/blur)

```javascript
// RUT
validarRutCompleto(rut)
  ├─ Checksum modulo-11 (dígito verificador)
  └─ Formato 12.345.678-9 o 12345678-9

// Correo
validarEmailMejorado(correo)
  ├─ Regex: /^[^\s@]+@[^\s@]+\.[^\s@]+$/
  └─ Longitud: max 100 caracteres

// Teléfono
validarTelefono(telefono)
  ├─ Formato: +56 o 0 + 9 dígitos
  └─ Longitud: 10-15 caracteres

// Fecha nacimiento
validarFechaNacimiento(fecha)
  ├─ Formato DD/MM/YYYY
  ├─ Edad >= 18 años
  └─ No en el futuro

// Dirección
validarDireccion(direccion)
  ├─ Mínimo 10 caracteres
  └─ Incluye calle y número

// Año egreso
validarAnoEgreso(ano)
  ├─ >= 1950
  └─ <= año actual

// Archivos (CV, cursos, otros)
validarFormato(archivo)
  ├─ MIME type check
  ├─ Extensión check (fallback)
  └─ Tamaño: CV 20MB, Cursos 20MB, Otros 10MB

// Cursos
validarCursoCompleto(curso)
  ├─ Nombre: mínimo 5 caracteres
  ├─ Horas: número, >= 1
  ├─ Fecha: DD/MM/YYYY, edad >= 18 en esa fecha
  ├─ Archivo: PDF o imagen (si se proporciona)
  ├─ Formato: todos los campos requeridos
  └─ Consistencia: fecha <= fecha actual
```

### 4.2 Validación Completa en Submit

```javascript
validarFormularioCompleto()
  ├─ Validar RUT
  ├─ Validar datos personales (todos requeridos)
  ├─ Validar contacto (correo requerido, teléfono opcional)
  ├─ Validar ubicación (región, provincia, comuna requeridos)
  ├─ Validar educación (nivel, profesión requeridos)
  ├─ Validar año egreso
  ├─ Validar disponibilidad
  ├─ Validar CV (requerido)
  ├─ Validar cursos (mínimo 1 requerido)
  ├─ Validar datos de cursos (todos validados)
  └─ Si TODO OK → Proceder a envío
```

**Estados Visuales:**
```css
.is-valid      /* Campo válido (verde) */
.is-invalid    /* Campo inválido (rojo) */
.was-validated /* Formulario fue validado */
```

---

## Fase 5: PREPARACIÓN DE DATOS PARA ENVÍO

### 5.1 Recolección de Datos

```javascript
// Objeto datos recolectados
const datos = {
  // DATOS PERSONALES
  rut: "12345678-9",
  nombre: "Juan",
  apellidoP: "García",
  apellidoM: "López",
  fechaNacimiento: "1985-06-15",  // ISO format
  sexo: "M",
  nacionalidad: "Chilena",
  
  // DATOS POSTULACIÓN
  correo: "juan@email.com",
  telefono: "+56912345678",
  direccion: "Calle Principal 123",
  comunaid: 5,  // ID de la comuna seleccionada
  nivel_eid: 3,  // ID del nivel educacional
  profesionid: 12,  // ID de la profesión
  ano_egreso: 2015,
  disponibilidad: "full-time",
  fecha_postulacion: "2025-04-27"  // Fecha actual
};
```

### 5.2 Estructura FormData

```javascript
// Se crea FormData (para enviar archivos)
let formData = new FormData();

// 1. Agregar datos personales y postulación
Object.keys(datos).forEach(key => {
  formData.append(key, datos[key]);
});

// 2. Agregar archivo CV
formData.append('cv', File);  // $('#cv')[0].files[0]

// 3. Agregar cursos (como campos dinámicos)
// Para cada curso en #contenedorCursos:
formData.append('curso_0_nombre', "JavaScript Basics");
formData.append('curso_0_horas', "40");
formData.append('curso_0_fecha', "2024-06-15");  // ISO format
formData.append('curso_0_archivo', File);  // PDF del curso

formData.append('curso_1_nombre', "React Advanced");
formData.append('curso_1_horas', "60");
formData.append('curso_1_fecha', "2024-09-20");
formData.append('curso_1_archivo', File);

// 4. Contador de cursos
formData.append('cursos_count', 2);

// 5. Otros archivos (array)
formData.append('otros_archivos[]', File1);  // Certificado 1
formData.append('otros_archivos[]', File2);  // Certificado 2

// 6. Token CSRF (seguridad)
formData.append('_token', csrfToken);
```

**Nota sobre FormData:**
- No se puede inspeccionar con console.log (data: FormData opaco)
- Se envía con `processData: false, contentType: false`
- Ideal para archivos + datos combinados

---

## Fase 6: ENVÍO AL BACKEND

### 6.1 Request AJAX

```javascript
$.ajax({
  url: `${API_BASE}/postulacion.php`,  // /backend/API/postulacion.php
  type: 'POST',
  data: formData,
  dataType: 'json',
  processData: false,  // No procesar FormData
  contentType: false,  // Dejar que navegador establezca content-type
  timeout: 30000,      // 30 segundos
  
  success: function(jsonResponse) { ... },
  error: function(xhr, status, error) { ... }
});
```

### 6.2 Headers HTTP Generados

```
POST /backend/API/postulacion.php HTTP/1.1
Host: localhost
Content-Type: multipart/form-data; boundary=----WebKitFormBoundary...
Content-Length: 8742954
X-Requested-With: XMLHttpRequest

[Binary FormData content with files]
```

---

## Fase 7: PROCESAMIENTO EN BACKEND

### 7.1 Flujo en postulacion.php

```
1. Recibir POST y descodificar FormData
   ├─ $_POST: datos personales + postulación
   ├─ $_FILES['cv']: archivo CV
   ├─ $_FILES['curso_0_archivo']: archivo primer curso
   ├─ $_FILES['otros_archivos[]']: array de otros archivos
   └─ $_POST['_token']: verificar CSRF

2. Validar CSRF token
   └─ Si falla → Error 403

3. Validar datos en servidor (redundante a cliente pero crucial)
   ├─ RUT válido y checksum correcto
   ├─ Correo válido
   ├─ Campos requeridos presentes
   └─ Si falla → JSON error

4. Determinar si es usuario nuevo o existente
   └─ SELECT * FROM persona WHERE rut = ?

5. Si es nuevo:
   ├─ INSERT INTO persona (rut, nombre, apellido_p, ...)
   └─ Obtener personaid asignado (AUTO_INCREMENT)

6. Si existe:
   └─ Usar personaid existente

7. Convertir IDs de ubicación (región/provincia) a comunaid
   ├─ GET comunaid FROM comuna WHERE nombre = ? AND provinciaid = ?
   ├─ GET provinciaid FROM provincia WHERE nombre = ? AND regionid = ?
   └─ GET regionid FROM region WHERE nombre = ?

8. Insertar postulación
   └─ INSERT INTO postulacion (personaid, comunaid, nivel_eid, profesionid, 
                                correo, telefono, ...)
      RETURNING postulacionid

9. Guardar archivos
   ├─ Crear carpeta: uploads/{personaid}/
   ├─ Guardar CV: uploads/{personaid}/cv.pdf
   └─ Retornar ruta_archivo para BD

10. Insertar cursos como documentos
    └─ Para cada curso:
         INSERT INTO documento (personaid, cat_id, nombre_archivo, 
                               ruta_archivo, fecha, horas)
            SELECT personaid, cat_id FROM categoria_doc WHERE nombre='Curso'

11. Insertar otros archivos como documentos
    └─ Para cada archivo:
         INSERT INTO documento (personaid, cat_id, nombre_archivo, ruta_archivo)
            SELECT personaid, cat_id FROM categoria_doc WHERE nombre='Certificado'

12. Retornar respuesta JSON
    {
      status: "success",
      message: "Postulación registrada correctamente",
      postulacionid: 156,
      personaid: 42
    }
```

---

## Fase 8: ALMACENAMIENTO EN BASE DE DATOS

### 8.1 Diagrama de Relaciones

```
┌─────────────────────────────────┐
│         PERSONA                 │
│ (Datos del usuario)             │
├─────────────────────────────────┤
│ personaid (PK) ──┐              │
│ rut (UNIQUE)     │              │
│ nombre           │              │
│ apellido_p       │              │
│ apellido_m       │              │
│ fecha_nac        │              │
│ sexo             │              │
│ nacionalidad     │              │
│ created_at       │              │
│ updated_at       │              │
│ deleted_at       │              │
└─────────────────┬────────────────┘
                  │
                  │ 1:N
                  ↓
┌─────────────────────────────────────────────────────┐
│              POSTULACION                            │
│  (Una solicitud de trabajo)                         │
├─────────────────────────────────────────────────────┤
│ postulacionid (PK)                                  │
│ personaid (FK) ────────────────────────┘            │
│ comunaid (FK) ─┐                                    │
│ nivel_eid (FK) ├─── DATOS UBICACIÓN Y EDUCACIÓN    │
│ profesionid (FK) ──┐                               │
│ correo             │── DATOS POSTULACIÓN            │
│ telefono           │                                │
│ direccion         │                                │
│ ano_egreso        │                                │
│ disponibilidad    │                                │
│ fecha_postulacion │                                │
│ created_at        │                                │
│ updated_at        │                                │
│ deleted_at        │                                │
└────────┬──────────┬──────────────────────────────────┘
         │          │
         │          └── FK a NIVEL_EDUCACIONAL
         │              { nivel_eid, nombre }
         │
         ├── FK a PROFESION
         │   { profesionid, nombre }
         │
         └── FK a COMUNA
             ├── comunaid
             ├── nombre
             └── provinciaid (FK)
                  │
                  └── FK a PROVINCIA
                      ├── provinciaid
                      ├── nombre
                      └── regionid (FK)
                          │
                          └── FK a REGION
                              { regionid, nombre }

         └── FK a PERSONA (arriba)
             ├── personaid
             ├── nombre
             └── ...

N:1
│
│ (Persona tiene múltiples documentos)
│
↓
┌─────────────────────────────────────────┐
│           DOCUMENTO                     │
│  (Cursos y certificados)               │
├─────────────────────────────────────────┤
│ documentoid (PK)                        │
│ personaid (FK) → PERSONA                │
│ cat_id (FK) → CATEGORIA_DOC             │
│   (1 = Curso, 2 = Certificado, etc.)   │
│ nombre_archivo (ej: cv.pdf)             │
│ nombre_original (ej: CV_Juan.pdf)       │
│ ruta_archivo (/uploads/42/cv.pdf)       │
│ fecha (fecha del curso/certificado)     │
│ horas (horas del curso, NULL si cert.)  │
│ nota (texto libre, opcional)            │
│ created_at                              │
│ updated_at                              │
│ deleted_at                              │
└─────────────────────────────────────────┘
```

### 8.2 Secuencia de Inserts

```sql
-- 1. Si usuario NUEVO:
INSERT INTO persona (rut, nombre, apellido_p, apellido_m, fecha_nac, sexo, nacionalidad)
VALUES ('12345678-9', 'Juan', 'García', 'López', '1985-06-15', 'M', 'Chilena');
-- → personaid = 42 (AUTO_INCREMENT)

-- 2. Si usuario EXISTENTE:
SELECT personaid FROM persona WHERE rut = '12345678-9';
-- → personaid = 42

-- 3. Insertar postulación (ambos casos):
INSERT INTO postulacion 
  (personaid, comunaid, nivel_eid, profesionid, correo, telefono, 
   direccion, ano_egreso, disponibilidad, fecha_postulacion)
VALUES 
  (42, 5, 3, 12, 'juan@email.com', '+56912345678', 
   'Calle Principal 123', 2015, 'full-time', '2025-04-27');
-- → postulacionid = 156

-- 4. Guardar CV como documento:
INSERT INTO documento 
  (personaid, cat_id, nombre_archivo, nombre_original, ruta_archivo, fecha, horas)
VALUES 
  (42, 1, 'cv.pdf', 'CV_Juan_García.pdf', '/uploads/42/cv.pdf', NULL, NULL);

-- 5. Guardar cursos como documentos:
INSERT INTO documento 
  (personaid, cat_id, nombre_archivo, nombre_original, ruta_archivo, fecha, horas)
VALUES 
  (42, 2, 'curso_0.pdf', 'JavaScript_Basics.pdf', '/uploads/42/cursos/curso_0.pdf', '2024-06-15', 40),
  (42, 2, 'curso_1.pdf', 'React_Advanced.pdf', '/uploads/42/cursos/curso_1.pdf', '2024-09-20', 60);

-- 6. Guardar otros certificados:
INSERT INTO documento 
  (personaid, cat_id, nombre_archivo, nombre_original, ruta_archivo)
VALUES 
  (42, 3, 'cert_0.pdf', 'Certificado_AWS.pdf', '/uploads/42/certificados/cert_0.pdf'),
  (42, 3, 'cert_1.jpg', 'Badge_Google.jpg', '/uploads/42/certificados/cert_1.jpg');
```

### 8.3 Estado Final en BD Tras Submit

```
TABLA PERSONA:
personaid | rut        | nombre | apellido_p | fecha_nac  | ...
----------|------------|--------|------------|------------|----
42        | 12345678-9 | Juan   | García     | 1985-06-15 | ...

TABLA POSTULACION:
postulacionid | personaid | comunaid | nivel_eid | profesionid | correo              | ...
--------------|-----------|----------|-----------|-------------|---------------------|-----
156           | 42        | 5        | 3         | 12          | juan@email.com      | ...

TABLA DOCUMENTO:
documentoid | personaid | cat_id | nombre_archivo | ruta_archivo                  | fecha      | horas
------------|-----------|--------|----------------|-------------------------------|------------|-------
401         | 42        | 1      | cv.pdf         | /uploads/42/cv.pdf            | NULL       | NULL
402         | 42        | 2      | curso_0.pdf    | /uploads/42/cursos/curso_0.pdf| 2024-06-15 | 40
403         | 42        | 2      | curso_1.pdf    | /uploads/42/cursos/curso_1.pdf| 2024-09-20 | 60
404         | 42        | 3      | cert_0.pdf     | /uploads/42/certificados/cert | NULL       | NULL
```

---

## Fase 9: RESPUESTA AL CLIENTE

### 9.1 Response JSON Exitosa

```javascript
{
  status: "success",
  message: "Postulación registrada correctamente",
  postulacionid: 156,
  personaid: 42
}
```

### 9.2 Handling en Frontend

```javascript
success: function(jsonResponse) {
  if (jsonResponse.status === 'success') {
    // Mostrar mensaje de éxito
    mostrarExito('¡Postulación enviada correctamente!');
    
    // Guardar en localStorage para confirmación
    localStorage.setItem('postulacionid', jsonResponse.postulacionid);
    localStorage.setItem('personaid', jsonResponse.personaid);
    
    // Mostrar número de postulación
    mostrarMensaje(`Tu número de postulación es: ${jsonResponse.postulacionid}`);
    
    // Limpiar formulario
    $('#formularioPostulacion')[0].reset();
    
    // Redirigir a confirmación (opcional)
    setTimeout(() => {
      window.location.href = '/confirmacion.html?id=' + jsonResponse.postulacionid;
    }, 2000);
  }
}
```

### 9.3 Response Error

```javascript
{
  status: "error",
  message: "El RUT ya existe en otra postulación reciente",
  errors: {
    rut: "RUT no válido",
    correo: "Correo ya registrado"
  }
}
```

---

## Flujo Completo en Diagrama de Secuencia

```
Usuario                Frontend             Backend              BD
  │                      │                    │                  │
  ├─ Ingresa RUT ────────→│                    │                  │
  │                      ├─ Buscar persona ───→│                  │
  │                      │                    ├─ SELECT persona ──→│
  │                      │                    │                  ├─ retorna datos
  │                      │─────────────────────┤                  │
  │                      │ (carga campos)      │                  │
  ├─ Completa form ──────→│                    │                  │
  │                      │ (validación local)  │                  │
  ├─ Clic Enviar ────────→│                    │                  │
  │                      ├─ Validar completo  │                  │
  │                      ├─ Preparar FormData │                  │
  │                      ├─ POST FormData ────→│                  │
  │                      │                    ├─ Validar servidor │
  │                      │                    ├─ Guardar archivos │
  │                      │                    ├─ INSERT persona ──→│
  │                      │                    │                  ├─ OK
  │                      │                    ├─ INSERT postulac──→│
  │                      │                    │                  ├─ OK
  │                      │                    ├─ INSERT document ─→│
  │                      │                    │                  ├─ OK
  │                      │ (JSON success) ────┤                  │
  │                      │←───────────────────┤                  │
  │← (éxito + ID postul.)│                    │                  │
  │                      │                    │                  │
  └─ Ver confirmación    │                    │                  │
```

---

## Casos de Uso Específicos

### Caso 1: Usuario Completamente Nuevo

```
1. Ingresa RUT nunca antes visto
2. Sistema no encuentra ni persona ni postulación
3. Completa todos los campos manualmente
4. Adjunta CV y cursos
5. Al enviar:
   - Se crea NUEVA persona
   - Se crea NUEVA postulación vinculada a persona
   - Se guardan archivos
   - Se crea documentos para cursos
6. Resultado: persona.personaid=42, postulacion.postulacionid=156
```

### Caso 2: Usuario Anterior - Primera Nueva Postulación

```
1. Ingresa RUT que ya existe
2. Sistema carga datos personales y postulación anterior
3. Usuario modifica algunos datos (ej: correo, teléfono)
4. Agrega nuevos cursos
5. Al enviar:
   - Se actualiza PERSONA (si cambió algo)
   - Se crea NUEVA postulación (misma persona, diferente postulacionid)
   - Se guardan archivos nuevos
   - Se crean documentos para cursos nuevos
6. Resultado: persona.personaid=42 (sin cambios), postulacion.postulacionid=157 (nuevo)
```

### Caso 3: Usuario Anterior - Postulación Modificada

```
1. Ingresa RUT que ya existe
2. Sistema carga TODO (persona + postulación anterior)
3. Usuario modifica solo correo
4. Al enviar:
   - Se actualiza POSTULACION con correo nuevo
   - Se mantiene postulacionid igual
   - Documentos NO se regeneran (reutiliza anteriores)
6. Resultado: persona.personaid=42, postulacion.postulacionid=156 (sin cambios)
```

---

## Consideraciones de Seguridad

### 1. Validación Doble (Client + Server)

```javascript
// Client (frontend/index.html)
validarFormularioCompleto()
  └─ Validación local, rápida, UX

// Server (backend/API/postulacion.php)
validarDatosServidor()
  └─ Validación real, crucial, seguridad
```

**Nunca confiar solo en cliente.**

### 2. Token CSRF

```javascript
// En formulario:
formData.append('_token', csrfToken);

// En servidor:
if (!verificarCSRFToken($_POST['_token'])) {
  throw new Exception("CSRF token inválido");
}
```

### 3. Sanitización de Input

```javascript
// En servidor:
$rut = sanitizarRUT($_POST['rut']);
$correo = filter_var($_POST['correo'], FILTER_SANITIZE_EMAIL);
```

### 4. Upload de Archivos Seguro

```javascript
// Validar en servidor:
- MIME type real (no solo extensión)
- Tamaño máximo
- Almacenar FUERA de web root
- Renombrar archivo (no usar nombre del usuario)
- Verificar virus (opcional: integración ClamAV)
```

### 5. Rate Limiting (Anti-Spam)

```javascript
const MAX_ATTEMPTS = 3;
const ATTEMPT_RESET_TIME = 60 * 60 * 1000; // 1 hora

if (submitAttempts >= MAX_ATTEMPTS) {
  mostrarError('Demasiados intentos. Intenta después.');
  return;
}
```

---

## Métricas y Performance

### Tiempos Esperados

| Operación | Tiempo |
|-----------|--------|
| Cargar página | < 1s |
| Buscar RUT (AJAX) | 200-500ms |
| Validar formulario | 50-100ms |
| Enviar FormData (tamaño promedio) | 1-3s |
| Procesar backend | 2-5s |
| Total end-to-end | 5-10s |

### Tamaño de Datos

```
Datos personales: ~200 bytes
Datos postulación: ~300 bytes
CV (promedio): 2-5 MB
Cursos (2 cursos): 3-6 MB
Total upload: 5-15 MB
```

### Límites Configurados

```
CV: 20 MB
Cursos: 20 MB cada uno
Otros archivos: 10 MB cada uno
Total post: 100 MB (configuración PHP)
```

---

## Troubleshooting

| Problema | Causa | Solución |
|----------|-------|----------|
| "Buscando..." indefinido | AJAX timeout | Verificar backend responde en < 5s |
| Campos se limpian al cambiar RUT | Funcionamiento normal | Diseño intencional, nueva búsqueda |
| "RUT inválido" pero es correcto | Checksum modulo-11 falla | Verificar dígito verificador |
| Archivo no se carga | Tamaño excede límite | Reducir o comprimir archivo |
| Error 403 CSRF | Token expirado | Recargar página para obtener nuevo token |
| Datos no aparecen en BD | Error en INSERT | Ver logs backend, verificar constrains FK |

---

## Archivos Clave del Sistema

```
Frontend:
  public/index.html              2400+ líneas, todos los formularios
  public/assets/js/api-config.js Configuración de base URL

Backend:
  backend/API/router.php         Enrutador principal
  backend/API/postulacion.php    Endpoint POST para registros
  backend/controllers/
    PersonaController.php        Lógica crear/actualizar persona
    PostulacionController.php    Lógica crear/actualizar postulación
    DocumentoController.php      Lógica guardar cursos/certificados
  backend/models/
    Persona.php                  Mapeo modelo a tabla persona
    Postulacion.php              Mapeo modelo a tabla postulación
    Documento.php                Mapeo modelo a tabla documento

Base de Datos:
  database/script.sql            DDL: crear tablas, índices, constraints
  database/seed_data.sql         Datos maestro: regiones, profesiones

Documentación:
  guias/FLUJO_BUSQUEDA_RUT_FINAL.md    Búsqueda por RUT (esta guía)
  guias/FLUJO_DATOS_NORMALIZADO.md     Normalización BD
  guias/PATRON_MODELOS.md              Patrón MVC
```

---

## Resumen del Flujo Completo

```
1. INICIO
   └─ Cargar selects maestro (región, nivel, profesión)

2. BÚSQUEDA
   └─ Usuario ingresa RUT → determinar escenario

3. PRECARGA (si existe)
   └─ Cargar datos persona + postulación anterior

4. LLENADO
   └─ Usuario completa/modifica campos

5. VALIDACIÓN
   └─ Validar localmente, mostrar errores

6. PREPARACIÓN
   └─ Recolectar datos, crear FormData, adjuntar archivos

7. ENVÍO
   └─ POST al backend vía AJAX

8. PROCESAMIENTO
   └─ Backend valida, guarda archivos, inserta en BD

9. CONFIRMACIÓN
   └─ Retornar JSON con postulacionid, personaid

10. CIERRE
    └─ Mostrar mensaje éxito, limpiar formulario
```

---

**Versión**: 1.0  
**Última actualización**: Abril 27, 2026  
**Estado**: ✅ Producción  
**Relacionado**: FLUJO_BUSQUEDA_RUT_FINAL.md, PATRON_MODELOS.md, FLUJO_DATOS_NORMALIZADO.md
