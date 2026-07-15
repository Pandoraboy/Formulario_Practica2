# Flujo de Búsqueda por RUT - Documentación Técnica

## Resumen Ejecutivo
Sistema de búsqueda inteligente por RUT que detecta automáticamente si es usuario nuevo, existente con postulación anterior, o existente actualizando datos. Implementado con AJAX de dos niveles (Persona → Postulación) para cargar datos progresivamente sin bloqueos UI.

---

## Arquitectura General

```
Entrada RUT (input)
    ↓
Formatear y validar (formatRut + validarRutCompleto)
    ↓
RUT cambió? (comparar rutAnterior)
    ├─ NO → Fin (no hacer nada)
    └─ SÍ → Limpiar TODOS los campos (limpiarTodosCamposFormulario)
             ↓
             Búsqueda AJAX #1: ¿Persona existe?
             ├─ SÍ → Búsqueda AJAX #2: ¿Tiene postulación anterior?
             │       ├─ SÍ → Cargar datos completos (escenario 2)
             │       └─ NO → Campos vacíos + botones (escenario 1)
             └─ NO → Nuevo registro vacío (escenario 1)
```

---

## Tres Escenarios de Uso

### ESCENARIO 1: Usuario Nuevo

**Trigger**: Se ingresa un RUT que NO existe en la BD

**Flujo:**
```javascript
1. Usuario ingresa RUT: "20.500.000-0" (ficticio)
   ↓
2. on('input') detecta cambio
   - rutAnterior = "20.500.000-0"
   ↓
3. Validar formato → OK
   ↓
4. limpiarTodosCamposFormulario():
   - Limpia: nombre, apellidos, fecha_nac, sexo, nacionalidad
   - Limpia: correo, telefono, direccion, ano_egreso, disponibilidad
   - Limpia: región, provincia, comuna
   - Limpia: nivel educacional, profesión
   - Limpia: archivos (CV, otros), cursos
   ↓
5. AJAX: GET /persona.php?rut=20500000
   → Response: { status: "success", data: null }
   ↓
6. Acciones:
   - cargarRegiones() (refresca opciones)
   - cargarNivelesEducacionales()
   - cargarProfesiones()
   - Mostrar: btn-agregarCurso (visible)
   - Mostrar: btn-verCursosPrevios (oculto)
```

**Estado Final:**
- ✅ Todos los campos vacíos
- ✅ Selects listos para completar
- ✅ Botón "Agregar Curso" visible
- ✅ Botón "Ver Cursos Previos" oculto
- ✅ Sin mensajes de estado

**Qué hace el usuario:**
1. Completa datos personales (nombre, apellidos, etc.)
2. Completa contacto (correo, teléfono)
3. Selecciona región/provincia/comuna
4. Agrega cursos
5. Envía formulario → Crea Nueva Persona + Nueva Postulación

---

### ESCENARIO 2: Usuario Anterior con Nueva Postulación

**Trigger**: Se ingresa un RUT que EXISTE con postulación anterior

**Flujo:**
```javascript
1. Usuario ingresa RUT: "12.345.678-9" (existente)
   ↓
2. on('input') detecta cambio
   - rutAnterior = "12.345.678-9"
   ↓
3. Validar formato → OK
   ↓
4. limpiarTodosCamposFormulario():
   - Limpia TODOS (igual que escenario 1)
   ↓
5. AJAX #1: GET /persona.php?rut=12345678
   → Response: { status: "success", data: { nombre: "Juan", apellido_p: "García", ... } }
   ↓
6. Cargar datos personales:
   - $('#nombre').val("Juan").addClass('is-valid')
   - $('#apellido_p').val("García").addClass('is-valid')
   - $('#fecha_nac').val("15/06/1985").addClass('is-valid')
   - etc.
   ↓
7. AJAX #2: GET /postulacion.php?rut=12345678
   → Response: { status: "success", data: { 
       correo: "juan@email.com", 
       telefono: "+56912345678",
       ano_egreso: 2015,
       region: "Metropolitana",
       ... 
     } }
   ↓
8. Cargar postulación anterior:
   - personaidActual = "persona_id_123"
   - $('#correo').val("juan@email.com").addClass('is-valid')
   - $('#telefono').val("+56912345678").addClass('is-valid')
   - $('#ano_egreso').val(2015).addClass('is-valid')
   - Cargar ubicación: región → provincia → comuna (con delays para cargar selects)
   - Cargar nivel_eid, profesionid
   ↓
9. Mostrar botones:
   - btn-verCursosPrevios (visible) → para ver cursos anteriores
   - btn-agregarCurso (visible) → para agregar nuevos cursos
```

**Estado Final:**
- ✅ Datos personales cargados (con validación visual is-valid)
- ✅ Datos de contacto cargados del registro anterior
- ✅ Ubicación preseleccionada (región/provincia/comuna)
- ✅ Nivel educacional y profesión preseleccionados
- ✅ Botón "Ver Cursos Previos" visible → abre modal
- ✅ Botón "Agregar Curso" visible → para nuevos cursos
- ✅ Cursos previos se cargan en modal (no en formulario)

**Qué hace el usuario:**
1. Revisa datos que se precargaron (puede cambiarlos)
2. Opcionalmente ve cursos previos en modal
3. Puede agregar nuevos cursos O modificar datos existentes
4. Envía formulario → Crea Nueva Postulación (vinculada a la Persona existente)

---

### ESCENARIO 3: Usuario Anterior Modificando Campos

**Trigger**: Usuario ya tiene datos cargados, modifica el RUT o campos individuales

**Sub-caso 3a: Cambio de RUT**
```javascript
1. Usuario actual: RUT "12.345.678-9" con datos cargados
   correo: "juan@email.com"
   telefono: "+56912345678"
   ↓
2. Cambia RUT a: "15.600.000-7" (otro usuario existente)
   ↓
3. on('input') detecta cambio
   - rutAnterior = "15.600.000-7"
   ↓
4. limpiarTodosCamposFormulario():
   - Borra: "juan@email.com" → ""
   - Borra: "+56912345678" → ""
   - Borra todos los demás campos
   ↓
5. AJAX #1 + AJAX #2: Busca persona con RUT "15.600.000-7"
   ↓
6. Carga datos de la NUEVA persona (escenario 1 o 2)
```

**Sub-caso 3b: Modificación de Campo Específico (SIN cambiar RUT)**
```javascript
1. Usuario mantiene RUT: "12.345.678-9"
   ↓
2. Modifica campo correo: "juan@email.com" → "juan.nuevo@gmail.com"
   ↓
3. Comportamiento: NO se ejecuta búsqueda RUT
   - El campo acepta el nuevo valor
   - Se valida el email (regex + longitud)
   - Se marca como is-valid o is-invalid
   ↓
4. Modifica campo teléfono: "+56912345678" → "+56987654321"
   ↓
5. Comportamiento: NO se ejecuta búsqueda RUT
   - El campo acepta el nuevo valor
   - Se valida teléfono
   - Se marca como is-valid o is-invalid
```

**Estado Final (3b):**
- ✅ RUT SIN cambios → No se dispara búsqueda
- ✅ Los campos modificados mantienen sus nuevos valores
- ✅ Los datos personales se mantienen igual
- ✅ Validación individual (correo, teléfono) funciona normalmente

**Qué hace el usuario:**
- Cambios puntuales sin perder datos
- Cuando envía: actualiza solo lo que cambió en la Postulación existente

---

## Funciones Clave

### 1. limpiarTodosCamposFormulario()
**Responsabilidad**: Resetear estado del formulario completo

**Campos que limpia:**
```javascript
// Datos personales
nombre, apellido_p, apellido_m, fecha_nac, sexo, nacionalidad

// CONTACTO (crítico)
correo, telefono, direccion, ano_egreso, disponibilidad

// Ubicación
regionSelect, provinciaSelect, comunaSelect

// Educación
nivel_eid, profesionid

// Archivos
cv, cvStatus, cvNombre, otrosArchivos, otrosStatus, otrosNombres

// Cursos
contenedorCursos (vacía), btnAgregarCurso (oculta)

// Botones
btnVerCursosPrevios (oculto), btnAgregarCurso (oculto)

// Estado
rutStatus (limpia), personaidActual = null
```

**Cuándo se llama:**
1. Cada vez que cambia el RUT (en on('input'))
2. Cuando RUT es inválido
3. Cuando se busca nueva persona

---

### 2. buscarPersonaRUT(rutLimpio)
**Responsabilidad**: Realizar búsqueda AJAX y disparar lógica siguiente

**AJAX Request:**
```
GET /backend/API/persona.php?rut=12345678
Timeout: 5000ms
```

**Respuestas Posibles:**
```javascript
// Caso A: Persona EXISTE
{
  status: "success",
  data: {
    personaid: 123,
    nombre: "Juan",
    apellido_p: "García",
    apellido_m: "López",
    fecha_nac: "1985-06-15",
    sexo: "M",
    nacionalidad: "Chilena"
  }
}

// Caso B: Persona NO EXISTE
{
  status: "success",
  data: null
}

// Caso C: Error en la BD
xhr.error() → Continúa sin datos
```

**Lógica Siguiente (en success callback):**
- Si data existe → Cargar datos + llamar buscarPostulacionAnterior()
- Si data es null → Mostrar UI para nuevo registro
- Si error → Mostrar UI para nuevo registro

---

### 3. buscarPostulacionAnterior(rutLimpio, persona)
**Responsabilidad**: Buscar postulación anterior SOLO si persona existe

**AJAX Request:**
```
GET /backend/API/postulacion.php?rut=12345678
Timeout: 5000ms
```

**Respuestas Posibles:**
```javascript
// Caso A: Postulación EXISTE
{
  status: "success",
  data: {
    personaid: 123,
    correo: "juan@email.com",
    telefono: "+56912345678",
    direccion: "Calle Principal 123",
    ano_egreso: 2015,
    disponibilidad: "Sí",
    region: "Metropolitana",
    provincia: "Santiago",
    comuna: "Providencia",
    nivel_educacional: "Profesional",
    profesion: "Ingeniero"
  }
}

// Caso B: NO HAY postulación anterior
{
  status: "success",
  data: null
}

// Caso C: Error en la BD
xhr.error() → Continúa sin datos
```

**Lógica Siguiente (en success callback):**
- Si data existe → Cargar contacto + ubicación + educación (ESCENARIO 2)
- Si data es null → Solo mostrar datos personales (ESCENARIO 1)
- Mostrar btn-agregarCurso (visible)
- Si data existe → Mostrar btn-verCursosPrevios (visible)

---

## Detección de Cambios de RUT

```javascript
let rutAnterior = '';  // Almacena último RUT procesado

$('#rut').on('input', function() {
  let val = formatRut($(this).val());
  $(this).val(val);
  
  // Comparar contra el anterior
  if (val !== rutAnterior && val) {
    rutAnterior = val;  // Actualizar referencia
    // ... ejecutar búsqueda
  }
});
```

**Por qué funciona:**
- `rutAnterior` guarda el último RUT que fue procesado
- Cada vez que digitas, se compara el RUT formateado actual vs `rutAnterior`
- Si son diferentes → Se ejecuta búsqueda
- Esto evita búsquedas repetidas del mismo RUT

**Ejemplo:**
```
Paso 1: Usuario escribe "1" → val="1", rutAnterior="", son diferentes → buscar
        → rutAnterior pasa a "1"
Paso 2: Usuario escribe "2" → val="12", rutAnterior="1", son diferentes → buscar
        → rutAnterior pasa a "12"
Paso 3: Usuario borra a "1" → val="1", rutAnterior="12", son diferentes → buscar
        → rutAnterior pasa a "1"
```

---

## Control de Búsquedas Concurrentes

```javascript
let buscandoEnCurso = false;

// En on('input'):
if (!buscandoEnCurso) {
  buscandoEnCurso = true;
  buscarPersonaRUT(rutLimpio);
}

// En callbacks AJAX (success/error):
buscandoEnCurso = false;  // Permitir siguiente búsqueda
```

**Por qué:**
- Evita que múltiples búsquedas AJAX se ejecuten simultáneamente
- Previene condiciones de carrera donde dos búsquedas responden en orden diferente al esperado
- Asegura que una búsqueda completa antes de permitir otra

---

## Flujo de Datos en la Tabla Postulacion

### En BD:
```sql
CREATE TABLE postulacion (
  postulacionid INT PRIMARY KEY,
  personaid INT FOREIGN KEY,
  correo VARCHAR(100),
  telefono VARCHAR(20),
  direccion VARCHAR(255),
  ano_egreso INT,
  disponibilidad VARCHAR(50),
  region VARCHAR(50),
  provincia VARCHAR(50),
  comuna VARCHAR(50),
  nivel_educacional VARCHAR(100),
  profesion VARCHAR(100),
  ... (otros campos)
);
```

### En Formulario:
1. **Primera vez** (nuevo usuario):
   - Usuario completa correo, teléfono, año_egreso
   - INSERT nuevo registro en postulacion
   - INSERT vinculado a personaid

2. **Regresa** (usuario anterior):
   - SELECT postulacion WHERE personaid = ? (trae última postulación)
   - Precarga correo, teléfono, año_egreso
   - Usuario puede modificar valores
   - UPDATE postulacion SET correo=?, telefono=?, ... WHERE postulacionid=?

3. **Nueva postulación** (mismo usuario, nueva solicitud):
   - SELECT persona WHERE rut = ? (trae datos del usuario)
   - SELECT postulacion WHERE rut = ? (trae última postulación ANTERIOR)
   - Precarga correo, teléfono del registro anterior
   - INSERT nueva postulacion (nuevo postulacionid, mismo personaid)

---

## Validaciones Aplicadas

### En Entrada (while typing):
```javascript
// RUT
validarRutCompleto(val)  // Modulo-11 DV check

// Correo (si se modifica después de carga)
validarEmailMejorado()   // Regex + longitud

// Teléfono (si se modifica después de carga)
validarTelefono()        // Formato +56 o 0 + dígitos

// Año egreso (si se modifica después de carga)
parseInt(val) >= 1950 && parseInt(val) <= currentYear

// Dirección (si se modifica después de carga)
validarDireccion()       // Mínimo 10 caracteres
```

### En Envío (submit):
```javascript
validarFormularioCompleto() // Valida TODO antes de POST
```

---

## Estados Visuales (is-valid / is-invalid)

### Bootstrap Classes:
```css
.is-valid    /* Input con borde verde, text verde, checkmark */
.is-invalid  /* Input con borde rojo, text rojo, ✗ */
```

### Cuándo se aplica is-valid:
1. Campo cargado automáticamente desde BD
2. Campo validado correctamente al completarlo manualmente

### Cuándo se aplica is-invalid:
1. Campo tiene error de validación
2. Usuario intenta enviar formulario con errores

### En nuestro caso (búsqueda RUT):
```javascript
// Cuando persona existe:
$('#nombre').addClass('is-valid')     // Es-valid porque viene de BD
$('#apellido_p').addClass('is-valid')

// Cuando postulación existe:
$('#correo').addClass('is-valid')     // Es-valid porque viene de BD
$('#telefono').addClass('is-valid')

// Cuando es nuevo registro:
// Todos vacíos, sin is-valid ni is-invalid
// Se aplican cuando usuario completa o intenta enviar
```

---

## Timeouts y Performance

```javascript
// AJAX timeout
$.ajax({
  timeout: 5000  // 5 segundos
})

// Delays para cargar selects (ubicación)
setTimeout(function() { ... }, 200)  // 200ms entre region → provincia
setTimeout(function() { ... }, 300)  // 300ms entre provincia → comuna

// Retry logic para ubicación
setTimeout(cargarUbi, 300)  // Si no encuentra región, reintentar en 300ms
```

**Justificación:**
- AJAX de 5s para dar tiempo a servidor sin bloquear eternamente
- Delays pequeños (200-300ms) para que los selects se pueblen antes de seleccionar
- Retry automático si la región no carga en primera pasada

---

## Resumen de Requisitos Cumplidos

| Requisito | Implementación |
|-----------|-----------------|
| Limpiar [correo, teléfono, año_egreso] | `limpiarTodosCamposFormulario()` limpia explícitamente |
| Detectar cambio de RUT | Variable `rutAnterior` + comparación en `on('input')` |
| Evitar loops de búsqueda | Variable `buscandoEnCurso` + flag booleano |
| No mostrar "Buscando..." | Eliminado del rutStatus, solo muestra resultado |
| Cargar datos automáticamente | AJAX #1 (persona) → AJAX #2 (postulación) |
| Distinguir 3 escenarios | Lógica en callbacks de AJAX (data null vs con datos) |
| Mantener datos de usuario anterior | Cargar desde postulacion anterior en AJAX #2 |

---

## Testing Checklist

```
[ ] Usuario nuevo - RUT que NO existe
    [ ] Campos se limpian
    [ ] Se carga región/nivel/profesión vacío
    [ ] Botón "Agregar Curso" visible
    [ ] Botón "Ver Cursos Previos" oculto

[ ] Usuario anterior - RUT que SÍ existe
    [ ] Se cargan datos personales (nombre, apellidos, fecha)
    [ ] Se cargan datos de contacto (correo, teléfono, año_egreso)
    [ ] Se preselecciona región/provincia/comuna
    [ ] Se preselecciona nivel educacional y profesión
    [ ] Botón "Ver Cursos Previos" visible
    [ ] Botón "Agregar Curso" visible

[ ] Cambio de RUT entre usuarios
    [ ] Al cambiar RUT, campos anteriores se limpian
    [ ] Se carga nueva persona correctamente
    [ ] Sin loops o "Buscando..." infinito

[ ] Modificación de campos (sin cambiar RUT)
    [ ] Correo se puede editar sin limpiar otros campos
    [ ] Teléfono se puede editar sin limpiar otros campos
    [ ] Año egreso se puede editar sin limpiar otros campos
    [ ] Validación individual funciona

[ ] Performance
    [ ] No hay lag al escribir RUT
    [ ] AJAX timeouts funcionan (5s max)
    [ ] UI no se bloquea durante búsqueda
```

---

## Archivos Afectados

| Archivo | Cambios |
|---------|---------|
| `/public/index.html` | Líneas 1444-1560: Funciones limpiarTodosCamposFormulario(), buscarPersonaRUT(), búsqueda de postulación anterior |
| `/backend/API/persona.php` | GET endpoint que retorna datos de persona por RUT |
| `/backend/API/postulacion.php` | GET endpoint que retorna última postulación por RUT |

---

**Versión**: 1.0  
**Última actualización**: Abril 27, 2026  
**Estado**: ✅ Producción
