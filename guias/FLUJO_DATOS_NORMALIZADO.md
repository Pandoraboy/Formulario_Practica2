# Flujo de Datos Normalizado - Sin Cursos

**Fecha**: Abril 2026  
**Estado**: ✅ Completado - Lógica de cursos eliminada, nombres normalizados

---

## 📋 Cambios Principales

### 1. Frontend (index.html)
- ❌ Eliminada sección `#contenedorCursos` (formularios dinámicos de cursos)
- ❌ Eliminadas funciones: `generarCursoHTML()`, `validarFilaCurso()`
- ❌ Eliminados event listeners: `.btn-agregar`, `.btn-eliminar`, `.btn-limpiar-certificado`
- ✅ Normalizados IDs de inputs a nombres de columnas BD

### 2. Mapeo Frontend → BD (NORMALIZADO)

| Field | Frontend ID | BD Table | BD Column | Type |
|-------|---|---|---|---|
| **Persona** | | | | |
| RUT | `#rut` | persona | rut | VARCHAR(12) |
| Nombre | `#nombre` | persona | nombre | VARCHAR(100) |
| Apellido Paterno | `#apellido_p` | persona | apellido_p | VARCHAR(100) |
| Apellido Materno | `#apellido_m` | persona | apellido_m | VARCHAR(100) |
| Fecha Nacimiento | `#fecha_nac` | persona | fecha_nac | DATE |
| Sexo | `#sexo` | persona | sexo | VARCHAR(10) |
| Nacionalidad | `#nacionalidad` | persona | nacionalidad | VARCHAR(50) |
| **Postulación** | | | | |
| Correo | `#correo` | postulacion | **correo** | VARCHAR(100) |
| Teléfono | `#telefono` | postulacion | telefono | VARCHAR(20) |
| Dirección | `#direccion` | postulacion | direccion | VARCHAR(255) |
| Región | `#regionSelect` | (cascada) | N/A | N/A |
| Provincia | `#provinciaSelect` | (cascada) | N/A | N/A |
| Comuna | `#comunaSelect` | postulacion | comunaid | INT (FK) |
| Nivel Educacional | `#nivel_eid` | postulacion | **nivel_eid** | INT (FK) |
| Profesión | `#profesionid` | postulacion | **profesionid** | INT (FK) |
| Año Egreso | `#ano_egreso` | postulacion | **ano_egreso** | INT |
| Disponibilidad | `#disponibilidad` | postulacion | disponibilidad | ENUM |
| **Documentos** | | | | |
| CV | `#cv` | documento | (archivo) | File → cat_id=1 |
| Otros Archivos | `#otrosArchivos` | documento | (archivo) | Files → cat_id=3 |

---

## 🔄 Flujo de Envío

### Paso 1: Recolección de datos (Frontend)
```javascript
const datos = {
  // PERSONA
  rut: $('#rut').val(),
  nombre: $('#nombre').val(),
  apellido_p: $('#apellido_p').val(),
  apellido_m: $('#apellido_m').val(),
  fecha_nac: $('#fecha_nac').val(),
  sexo: $('#sexo').val(),
  nacionalidad: $('#nacionalidad').val(),
  
  // POSTULACION
  correo: $('#correo').val(),        // ← ANTES: email
  telefono: $('#telefono').val(),
  direccion: $('#direccion').val(),
  comunaid: $('#comunaSelect').val(),
  nivel_eid: $('#nivel_eid').val(),  // ← ANTES: nivel_id
  profesionid: $('#profesionid').val(), // ← ANTES: profesion_id
  ano_egreso: $('#ano_egreso').val(), // ← ANTES: anioEgreso
  disponibilidad: $('#disponibilidad').val()
};
```

### Paso 2: Preparación del FormData
```javascript
let formData = new FormData();

// Agregar todos los datos
Object.keys(datos).forEach(key => {
  formData.append(key, datos[key]);
});

// Agregar archivos
formData.append('cv', $('#cv')[0].files[0]);
$('#otrosArchivos')[0].files.forEach((file, i) => {
  formData.append('otros_archivos[]', file);
});
```

### Paso 3: POST a Backend
```javascript
$.ajax({
  url: 'http://localhost:8080/formulario_1/backend/routes/postulacion.php',
  type: 'POST',
  data: formData,
  processData: false,
  contentType: false,
  // ...
});
```

### Paso 4: Backend procesa (PostulacionController::store)
```php
// 1. Crea/obtiene PERSONA con estos campos:
$personaModel->create([
  'rut', 'nombre', 'apellido_p', 'apellido_m', 
  'fecha_nac', 'sexo', 'nacionalidad'
]);

// 2. Crea POSTULACIÓN con:
$postModel->create($personaid, [
  'comunaid',
  'nivel_eid',        // ← ANTES: nivel_id
  'profesionid',      // ← ANTES: profesion_id
  'correo',           // ← ANTES: email
  'telefono',
  'direccion',
  'ano_egreso',       // ← ANTES: anioEgreso
  'disponibilidad'
]);

// 3. Crea DOCUMENTOS:
// - CV: documento con cat_id=1
// - Otros: documento con cat_id=3
// - Cursos: ELIMINADO (no se guardan)
```

### Paso 5: BD commit
```sql
-- Se insertan 3 registros en transacción:
INSERT INTO persona (rut, nombre, apellido_p, apellido_m, fecha_nac, sexo, nacionalidad);
INSERT INTO postulacion (personaid, comunaid, nivel_eid, profesionid, correo, telefono, direccion, ano_egreso, disponibilidad);
INSERT INTO documento (personaid, cat_id, nombre_archivo, ruta_archivo);  -- CV
INSERT INTO documento (personaid, cat_id, nombre_archivo, ruta_archivo);  -- Otros
```

---

## 🧪 Testing Checklist

- [ ] Llenar formulario completo
- [ ] Verificar que CV se sube (PDF válido)
- [ ] Verificar que otros archivos se suben (opcionales)
- [ ] Enviar formulario
- [ ] Revisar respuesta JSON (debe tener `status: success`)
- [ ] Validar en BD:
  - [ ] Nuevo registro en `persona` con RUT correcto
  - [ ] Nuevo registro en `postulacion` con persona_id correcto
  - [ ] CV guardado en `documento` con `cat_id=1`
  - [ ] Otros archivos en `documento` con `cat_id=3`

---

## 📝 Cambios en Backend

### PostulacionController::store()
```php
// ANTES
'nivel_id' => $data['nivel_id']
'profesion_id' => $data['profesion_id']
'email' => $data['email']

// AHORA
'nivel_eid' => $data['nivel_eid']
'profesionid' => $data['profesionid']
'correo' => $data['correo']
```

### Postulacion::validarDatos()
Actualizado para validar:
- `nivel_eid` (no `nivel_id`)
- `profesionid` (no `profesion_id`)
- `correo` (no `email`)
- `ano_egreso` (no `anioEgreso`)

### Postulacion::create() & update()
Actualizados `bind_param()` con nombres correctos

---

## 💡 Key Features

✅ **Sin lógica de cursos** - Se eliminó completamente  
✅ **Nombres normalizados** - Frontend IDs = BD column names  
✅ **FormData simplificado** - Loop directo, sin condicionales  
✅ **Validaciones consistentes** - Backend valida nombres BD correctos  
✅ **Transacciones** - Rollback automático si hay error  
✅ **Soft delete** - deleted_at para registros "eliminados"  
✅ **Cascade selects** - Región → Provincia → Comuna

---

## 🚫 Lo que NO existe más

- ❌ Tabla `curso` (nunca existió)
- ❌ Campo `datos.cursos` en FormData
- ❌ Funciones de agregar/eliminar cursos
- ❌ Mapeo inconsistente (email → correo, etc)

---

## 📞 Archivos Modificados

1. **public/index.html**
   - Eliminada sección cursos
   - Normalizados IDs de inputs
   - Simplificado FormData
   - Actualizado recolector de datos

2. **backend/controllers/PostulacionController.php**
   - Actualizado store() con nombres correctos

3. **backend/models/Postulacion.php**
   - Actualizado create()
   - Actualizado update()
   - Actualizado validarDatos()

---

**Estado Final**: Todo normalizado y listo para testing ✅
