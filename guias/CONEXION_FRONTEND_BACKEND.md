# 🚀 PLAN DE CONEXIÓN FRONTEND → BACKEND

## ✅ ESTADO ACTUAL

### API REST - 100% Funcional
```
✅ 25 GET endpoints probados
✅ POST (Create) funcionando con validaciones
✅ PUT (Update) disponible
✅ DELETE (Soft Delete) implementado
✅ Error handling y validaciones activas
```

### Base de Datos - Completamente Poblada
```
✅ 6 Personas
✅ 6 Postulaciones
✅ 8 Documentos
✅ 7 Niveles educacionales
✅ 10 Profesiones
✅ 346 Comunas + Provincias + Regiones
```

---

## 📋 ENDPOINTS DISPONIBLES

### Personas
```
GET    /persona.php              ← Obtener todas
GET    /persona.php?id=1         ← Por ID
GET    /persona.php?rut=17123456 ← Por RUT
POST   /persona.php              ← Crear nueva
PUT    /persona.php              ← Actualizar
DELETE /persona.php              ← Eliminar (soft delete)
```

### Postulaciones
```
GET    /postulacion.php          ← Obtener todas
GET    /postulacion.php?id=1     ← Por ID
GET    /postulacion.php?personaid=1 ← Por persona
POST   /postulacion.php          ← Crear
PUT    /postulacion.php          ← Actualizar
DELETE /postulacion.php          ← Eliminar
```

### Datos Maestros (Lookup Lists)
```
GET /nivelEducacional.php
GET /profesion.php
GET /region.php
GET /provincia.php
GET /provincia.php?regionid=1
GET /comuna.php
GET /comuna.php?provinciaid=1
GET /documento.php
GET /categoriaDocumento.php
```

---

## 🔌 GUÍA DE INTEGRACIÓN FRONTEND

### Paso 1: Cargar Datos Maestros (Dropdowns)

**En el evento `$(document).ready()` o al cargar la página:**

```javascript
// Cargar Regiones
function cargarRegiones() {
    $.ajax({
        url: 'http://localhost:8080/formulario_1/backend/routes/region.php',
        type: 'GET',
        dataType: 'json',
        success: function(response) {
            if (response.status === 'success') {
                let options = '<option value="">Selecciona una región</option>';
                response.data.forEach(region => {
                    options += `<option value="${region.regionid}">${region.nombre}</option>`;
                });
                $('#regionSelect').html(options);
            }
        },
        error: function() {
            console.error('Error cargando regiones');
        }
    });
}

// Cargar Niveles Educacionales
function cargarNiveles() {
    $.ajax({
        url: 'http://localhost:8080/formulario_1/backend/routes/nivelEducacional.php',
        type: 'GET',
        dataType: 'json',
        success: function(response) {
            if (response.status === 'success') {
                let options = '<option value="">Selecciona nivel</option>';
                response.data.forEach(nivel => {
                    options += `<option value="${nivel.nivel_eid}">${nivel.nombre}</option>`;
                });
                $('#nivelEducacional').html(options);
            }
        }
    });
}

// Cargar Profesiones
function cargarProfesiones() {
    $.ajax({
        url: 'http://localhost:8080/formulario_1/backend/routes/profesion.php',
        type: 'GET',
        dataType: 'json',
        success: function(response) {
            if (response.status === 'success') {
                let options = '<option value="">Selecciona profesión</option>';
                response.data.forEach(prof => {
                    options += `<option value="${prof.profesionid}">${prof.nombre}</option>`;
                });
                $('#profesion').html(options);
            }
        }
    });
}

// Cargar Provincias cuando cambia región
$('#regionSelect').change(function() {
    let regionid = $(this).val();
    $.ajax({
        url: `http://localhost:8080/formulario_1/backend/routes/provincia.php?regionid=${regionid}`,
        type: 'GET',
        dataType: 'json',
        success: function(response) {
            if (response.status === 'success') {
                let options = '<option value="">Selecciona provincia</option>';
                response.data.forEach(prov => {
                    options += `<option value="${prov.provinciaid}">${prov.nombre}</option>`;
                });
                $('#provinciaSelect').html(options);
            }
        }
    });
});

// Cargar Comunas cuando cambia provincia
$('#provinciaSelect').change(function() {
    let provinciaid = $(this).val();
    $.ajax({
        url: `http://localhost:8080/formulario_1/backend/routes/comuna.php?provinciaid=${provinciaid}`,
        type: 'GET',
        dataType: 'json',
        success: function(response) {
            if (response.status === 'success') {
                let options = '<option value="">Selecciona comuna</option>';
                response.data.forEach(comuna => {
                    options += `<option value="${comuna.comunaid}">${comuna.nombre}</option>`;
                });
                $('#comunaSelect').html(options);
            }
        }
    });
});

// Ejecutar al cargar la página
$(document).ready(function() {
    cargarRegiones();
    cargarNiveles();
    cargarProfesiones();
});
```

---

### Paso 2: Preparar Datos del Formulario

**En el evento de submit del formulario:**

```javascript
$('#formularioPostulacion').submit(function(e) {
    e.preventDefault();

    // Recolectar datos EXACTAMENTE con los nombres que espera el backend
    const datos = {
        // Persona
        rut: $('#rut').val(),
        nombre: $('#nombre').val(),
        apellidoP: $('#apellidoP').val(),          // ⚠️ camelCase
        apellidoM: $('#apellidoM').val(),          // ⚠️ camelCase
        fechaNacimiento: $('#fechaNacimiento').val(), // ⚠️ camelCase
        sexo: $('#sexo').val(),
        nacionalidad: $('#nacionalidad').val(),
        email: $('#email').val(),
        telefono: $('#telefono').val(),
        direccion: $('#direccion').val(),
        
        // Postulación
        comunaid: $('#comunaSelect').val(),        // ⚠️ exacto
        nivel_id: $('#nivelEducacional').val(),    // ⚠️ exacto
        profesion_id: $('#profesion').val(),       // ⚠️ exacto
        anioEgreso: $('#anioEgreso').val(),        // ⚠️ camelCase
        disponibilidad: $('#disponibilidad').val()
    };

    console.log('Datos a enviar:', datos);

    // Validaciones básicas en cliente
    if (!datos.rut || !datos.nombre || !datos.apellidoP) {
        alert('Por favor completa todos los campos requeridos');
        return false;
    }

    // Enviar al backend
    enviarFormulario(datos);
});
```

---

### Paso 3: Enviar Datos al Backend

**Preparar FormData para archivos + datos:**

```javascript
function enviarFormulario(datos) {
    // Crear FormData
    let formData = new FormData();

    // Agregar datos de persona/postulación
    Object.keys(datos).forEach(key => {
        if (datos[key]) {
            formData.append(key, datos[key]);
        }
    });

    // Agregar archivos
    let cvFile = $('#cv')[0].files[0];
    if (cvFile) {
        formData.append('cv', cvFile);
    }

    // Mostrar estado
    const $btnSubmit = $('button[type="submit"]');
    $btnSubmit.prop('disabled', true).html('Enviando...');

    // POST al backend
    $.ajax({
        url: 'http://localhost:8080/formulario_1/backend/routes/postulacion.php',
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        dataType: 'json',
        success: function(response) {
            if (response.status === 'success') {
                console.log('✅ Postulación creada:', response);
                alert('¡Postulación enviada exitosamente!');
                $('#formularioPostulacion')[0].reset();
                // Redirigir o mostrar mensaje de éxito
            } else {
                console.error('❌ Error:', response.message);
                alert('Error: ' + response.message);
            }
        },
        error: function(xhr) {
            console.error('Error en request:', xhr);
            alert('Error al enviar el formulario');
        },
        complete: function() {
            $btnSubmit.prop('disabled', false).html('Enviar Postulación');
        }
    });
}
```

---

## ⚠️ PUNTOS CRÍTICOS

### 1. Nombres de Variables EXACTOS
El frontend DEBE enviar estas claves exactas:

| Frontend | Backend Espera |
|----------|-----------------|
| `apellidoP` | aperlidoP (camelCase) |
| `apellidoM` | apellidoM (camelCase) |
| `fechaNacimiento` | fechaNacimiento (camelCase) |
| `comunaid` | comunaid (snake_case) |
| `nivel_id` | nivel_id (snake_case) |
| `profesion_id` | profesion_id (snake_case) |
| `anioEgreso` | anioEgreso (camelCase) |

### 2. RUT Válido
- Formato: `XX.XXX.XXX-X` o `XXXXXXXX-X`
- Debe incluir dígito verificador correcto
- Ejemplos válidos: `17.123.456-5`, `18.456.789-3`

### 3. URLs Base
- **Base URL:** `http://localhost:8080/formulario_1/backend/routes`
- Todos los endpoints parten de aquí

### 4. Content-Type
- Para JSON: `Content-Type: application/json`
- Para FormData (con archivos): NO especificar Content-Type (jQuery lo hace automáticamente)

### 5. Validaciones en el Backend
- Email debe ser válido
- RUT debe ser único
- Campos requeridos: rut, nombre, apellidoP, sexo, nacionalidad
- Disponibilidad solo acepta: `inmediata`, `part-time`, `full-time`, `por_horas`, `no_disponible`

---

## 🧪 PRUEBAS ANTES DE CONECTAR

### Verificar Endpoints Individuales
```bash
# Obtener todos los niveles
curl "http://localhost:8080/formulario_1/backend/routes/nivelEducacional.php"

# Obtener una persona
curl "http://localhost:8080/formulario_1/backend/routes/persona.php?id=1"

# Crear nivel (POST)
curl -X POST http://localhost:8080/formulario_1/backend/routes/nivelEducacional.php \
  -H "Content-Type: application/json" \
  -d '{"nombre":"Nivel Test"}'
```

### Revisar Console del Navegador
- Abre DevTools (F12)
- Ve a la pestaña Network
- Mira los requests HTTP
- Verifica los responses JSON

---

## 📊 FLUJO COMPLETO

```
1. Página Carga
   ↓
2. Se cargan Regiones, Niveles, Profesiones (AJAX GET)
   ↓
3. Usuario selecciona Región
   ↓
4. Se cargan Provincias automáticamente (AJAX GET)
   ↓
5. Usuario selecciona Provincia
   ↓
6. Se cargan Comunas automáticamente (AJAX GET)
   ↓
7. Usuario completa formulario
   ↓
8. Click en "Enviar"
   ↓
9. Validación en cliente (JavaScript)
   ↓
10. Se prepara FormData (datos + archivos)
   ↓
11. POST a /postulacion.php (AJAX)
   ↓
12. Backend crea Persona + Postulación + Documentos
   ↓
13. Respuesta con éxito/error
   ↓
14. Mostrar mensaje al usuario
```

---

## 🚀 PRÓXIMOS PASOS

### 1. Conectar Dropdowns
- [ ] Implementar cargarRegiones()
- [ ] Implementar cargarNiveles()
- [ ] Implementar cargarProfesiones()
- [ ] Prueba: Verifica que los selects se pueblan

### 2. Conectar Envío
- [ ] Implementar función enviarFormulario()
- [ ] Prueba: Envía un formulario completo
- [ ] Verifica BD con query_examples.php

### 3. Error Handling
- [ ] Mostrar errores de validación
- [ ] Manejo de RUT duplicado
- [ ] Mostrar errores de red

### 4. UX Improvements
- [ ] Loading states
- [ ] Success messages
- [ ] Validación en cliente
- [ ] Resetear form después de envío

---

**¿Listo para conectar el frontend? El backend está 100% funcional.**
