# API Dashboard - Ejemplos de Llamadas
**Sistema de Postulación - Guía completa de endpoints para dashboard**  
Actualizado: Mayo 13, 2026

---

## 📋 TABLA DE CONTENIDOS
1. [Configuración Base](#configuración-base)
2. [Postulaciones](#postulaciones)
3. [Documentos/Archivos](#documentosarchivos)
4. [Analytics & Vistas](#analytics--vistas)
5. [Datos Maestros](#datos-maestros)
6. [Ejemplos Completos](#ejemplos-completos)

---

## Configuración Base

### URL Base
```
http://localhost:8080/formulario_1/backend/routes
```

### Headers Recomendados
```javascript
const headers = {
  'Content-Type': 'application/json',
  'Accept': 'application/json'
};
```

### Manejo de Errores Estándar
```javascript
// Respuesta exitosa
{
  status: 'success',
  data: [...],
  count: 5
}

// Respuesta con error
{
  status: 'error',
  message: 'Descripción del error'
}
```

---

## POSTULACIONES

### 1. Listar todas las postulaciones activas

**Endpoint:**
```
GET /postulacion.php
```

**Ejemplo JavaScript (Fetch):**
```javascript
fetch('http://localhost:8080/formulario_1/backend/routes/postulacion.php')
  .then(res => res.json())
  .then(data => {
    console.log('Total postulaciones:', data.count);
    console.log(data.data); // Array con todas las postulaciones
  });
```

**Ejemplo JavaScript (jQuery):**
```javascript
$.getJSON('/formulario_1/backend/routes/postulacion.php', function(response) {
  if (response.status === 'success') {
    response.data.forEach(post => {
      console.log(`${post.nombre_completo} - ${post.profesion}`);
    });
  }
});
```

**Respuesta Ejemplo:**
```json
{
  "status": "success",
  "data": [
    {
      "postulacionid": 5,
      "personaid": 1,
      "nombre_completo": "Juan Pérez García",
      "rut": "12.345.678-9",
      "correo": "juan@example.com",
      "telefono": "+56912345678",
      "direccion": "Calle Principal 123",
      "profesion": "Vendedor",
      "region": "Metropolitana",
      "provincia": "Santiago",
      "comuna": "Providencia",
      "disponibilidad": "inmediata",
      "horario": "full-time",
      "fecha_postulacion": "2026-05-13",
      "ano_egreso": 2020
    }
  ],
  "count": 1
}
```

---

### 2. Obtener postulación por ID

**Endpoint:**
```
GET /postulacion.php?id={postulacionid}
```

**Ejemplo:**
```javascript
const postId = 5;
fetch(`/formulario_1/backend/routes/postulacion.php?id=${postId}`)
  .then(res => res.json())
  .then(data => console.log(data.data[0]));
```

---

### 3. Obtener postulación por RUT (Búsqueda - MÁS USADO)

**Endpoint:**
```
GET /postulacion.php?rut={rut}
```

**Formato RUT:** Normalizado (12.345.678-9 o 12345678-9)

**Ejemplo:**
```javascript
const rut = '12.345.678-9';
fetch(`/formulario_1/backend/routes/postulacion.php?rut=${encodeURIComponent(rut)}`)
  .then(res => res.json())
  .then(data => {
    if (data.status === 'success' && data.data.length > 0) {
      const postulacion = data.data[0];
      console.log(`Candidato: ${postulacion.nombre_completo}`);
      console.log(`Profesión: ${postulacion.profesion}`);
      console.log(`Disponibilidad: ${postulacion.disponibilidad}`);
    }
  });
```

---

### 4. Obtener postulaciones por Persona ID

**Endpoint:**
```
GET /postulacion.php?personaid={personaid}
```

**Ejemplo:**
```javascript
const personaId = 1;
fetch(`/formulario_1/backend/routes/postulacion.php?personaid=${personaId}`)
  .then(res => res.json())
  .then(data => {
    console.log(`Esta persona tiene ${data.count} postulaciones`);
  });
```

---

### 5. Crear postulación (Con archivos - COMPLEJO)

**Endpoint:**
```
POST /postulacion.php
```

**Datos Requeridos:**
- rut, nombre, apellidoP, apellidoM
- fechaNacimiento, sexo, nacionalidad
- correo, telefono, direccion
- comunaid, profesionid, ano_egreso
- disponibilidad, horario
- Archivos: cv, cert, otrosArchivos (opcional)

**Ejemplo (desde formulario):**
```javascript
const form = document.querySelector('form');
const formData = new FormData(form);
formData.append('_token', csrfToken); // Si requiere CSRF

fetch('/formulario_1/backend/routes/postulacion.php', {
  method: 'POST',
  body: formData // ¡NO incluir Content-Type, FormData lo maneja!
})
.then(res => res.json())
.then(data => {
  if (data.status === 'success') {
    console.log('Postulación creada:', data.postulacionid);
  }
});
```

---

### 6. Actualizar postulación

**Endpoint:**
```
PUT /postulacion.php
```

**Ejemplo:**
```javascript
const updates = {
  id: 5,
  disponibilidad: 'part-time',
  telefono: '+56987654321'
};

fetch('/formulario_1/backend/routes/postulacion.php', {
  method: 'PUT',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify(updates)
})
.then(res => res.json())
.then(data => console.log(data));
```

---

### 7. Eliminar postulación

**Endpoint:**
```
DELETE /postulacion.php?id={postulacionid}
```

**Ejemplo:**
```javascript
fetch(`/formulario_1/backend/routes/postulacion.php?id=5`, {
  method: 'DELETE'
})
.then(res => res.json())
.then(data => console.log(data));
```

---

## DOCUMENTOS/ARCHIVOS

### 1. Obtener todos los documentos de una persona

**Endpoint:**
```
GET /documento.php?personaid={personaid}
```

**Ejemplo:**
```javascript
const personaId = 1;
fetch(`/formulario_1/backend/routes/documento.php?personaid=${personaId}`)
  .then(res => res.json())
  .then(data => {
    console.log('Documentos encontrados:', data.count);
    data.data.forEach(doc => {
      console.log(`- ${doc.nombre_original} (${doc.categoria_doc})`);
    });
  });
```

**Respuesta Ejemplo:**
```json
{
  "status": "success",
  "data": [
    {
      "documentoid": 42,
      "personaid": 1,
      "cat_id": 1,
      "categoria_doc": "CV",
      "nombre_original": "CV_Juan_Perez.pdf",
      "nombre_archivo": "doc_1_1_1714000000.pdf",
      "ruta_archivo": "../uploads/doc_1_1_1714000000.pdf",
      "fecha_creacion": "2026-05-10",
      "tamaño": 2048000
    },
    {
      "documentoid": 43,
      "personaid": 1,
      "cat_id": 2,
      "categoria_doc": "Curso",
      "nombre_original": "Certificado_Excel.pdf",
      "nota": "Excel Avanzado",
      "horas": 40,
      "fecha_creacion": "2026-05-08"
    }
  ],
  "count": 2
}
```

---

### 2. Obtener cursos de una persona

**Endpoint:**
```
GET /documento.php?personaid={personaid}&cursos=1
```

**Ejemplo:**
```javascript
fetch(`/formulario_1/backend/routes/documento.php?personaid=1&cursos=1`)
  .then(res => res.json())
  .then(data => {
    console.log('Cursos registrados:');
    data.data.forEach(curso => {
      console.log(`${curso.nota} - ${curso.horas} horas`);
    });
  });
```

---

### 3. Obtener documento específico

**Endpoint:**
```
GET /documento.php?id={documentoid}
```

**Ejemplo:**
```javascript
fetch(`/formulario_1/backend/routes/documento.php?id=42`)
  .then(res => res.json())
  .then(data => {
    const doc = data.data[0];
    console.log(`Archivo: ${doc.nombre_original}`);
    console.log(`Descarga: ${doc.ruta_archivo}`);
  });
```

---

### 4. Descargar archivo

**Endpoint:**
```
GET /descargar.php?personaid={personaid}&documentoid={documentoid}
```

**Ejemplo (HTML):**
```html
<a href="/formulario_1/backend/API/descargar.php?personaid=1&documentoid=42" target="_blank">
  Descargar CV
</a>
```

**Ejemplo (JavaScript):**
```javascript
function descargarArchivo(personaId, docId) {
  const url = `/formulario_1/backend/API/descargar.php?personaid=${personaId}&documentoid=${docId}`;
  window.location.href = url;
}
```

---

### 5. Subir documento/archivo

**Endpoint:**
```
POST /documento.php
```

**Datos (FormData):**
- `personaid`: ID de la persona
- `cat_id`: ID de categoría (1=CV, 2=Cursos, 3=Otros, 4=Certificado)
- `archivo`: File del input
- `nota`: Descripción (para cursos)
- `horas`: Horas de curso (opcional)

**Ejemplo:**
```javascript
const formData = new FormData();
formData.append('personaid', 1);
formData.append('cat_id', 2); // Curso
formData.append('nota', 'Excel Avanzado');
formData.append('horas', 40);
formData.append('archivo', fileInput.files[0]);

fetch('/formulario_1/backend/routes/documento.php', {
  method: 'POST',
  body: formData
})
.then(res => res.json())
.then(data => console.log(data));
```

---

### 6. Categorías de Documento

**Endpoint:**
```
GET /categoriaDocumento.php
```

**Respuesta:**
```json
{
  "status": "success",
  "data": [
    { "cat_id": 1, "nombre": "CV" },
    { "cat_id": 2, "nombre": "Cursos" },
    { "cat_id": 3, "nombre": "Otros" },
    { "cat_id": 4, "nombre": "Certificado de Título" }
  ]
}
```

---

## ANALYTICS & VISTAS

### 1. Candidatos por ubicación (Análisis Geográfico)

**Vista Base:** `v_candidatos_por_ubicacion`

**Endpoint Sugerido:** (Sin endpoint actual - usar consulta SQL directa en dashboard)

**Uso:**
```javascript
// Para dashboard, crear endpoint en PHP que ejecute:
// SELECT * FROM v_candidatos_por_ubicacion

// O usar modelo Postulacion para acceder a través de controller
$.getJSON('/formulario_1/backend/routes/postulacion.php', function(data) {
  // Agrupar por región
  const porRegion = {};
  data.data.forEach(post => {
    const region = post.region;
    if (!porRegion[region]) {
      porRegion[region] = { total: 0, candidatos: [] };
    }
    porRegion[region].total++;
    porRegion[region].candidatos.push(post);
  });
  console.log(porRegion);
});
```

---

### 2. Candidatos disponibles (Inmediata o Part-time)

**Vista Base:** `v_candidatos_disponibles`

**Cálculo en Frontend:**
```javascript
fetch('/formulario_1/backend/routes/postulacion.php')
  .then(res => res.json())
  .then(data => {
    const disponibles = data.data.filter(post => 
      ['inmediata', 'part-time'].includes(post.disponibilidad)
    );
    console.log(`Candidatos disponibles: ${disponibles.length}`);
  });
```

---

### 3. Candidatos por profesión

**Vista Base:** `v_candidatos_por_profesion`

**Ejemplo:**
```javascript
fetch('/formulario_1/backend/routes/postulacion.php')
  .then(res => res.json())
  .then(data => {
    const porProfesion = {};
    data.data.forEach(post => {
      const prof = post.profesion || 'Sin profesión';
      porProfesion[prof] = (porProfesion[prof] || 0) + 1;
    });
    console.log(porProfesion);
    // { "Vendedor": 3, "Técnico": 2, "Auxiliar": 1 }
  });
```

---

### 4. Postulaciones recientes (últimos 7 días)

**Vista Base:** `v_postulaciones_ultimas_dias`

**Ejemplo:**
```javascript
fetch('/formulario_1/backend/routes/postulacion.php')
  .then(res => res.json())
  .then(data => {
    const hace7dias = new Date(Date.now() - 7*24*60*60*1000).toISOString().split('T')[0];
    const recientes = data.data.filter(post => post.fecha_postulacion >= hace7dias);
    console.log(`Postulaciones últimos 7 días: ${recientes.length}`);
  });
```

---

## DATOS MAESTROS

### 1. Profesiones (sin filtro)

**Endpoint:**
```
GET /profesion.php
```

**Ejemplo:**
```javascript
fetch('/formulario_1/backend/routes/profesion.php')
  .then(res => res.json())
  .then(data => {
    data.data.forEach(prof => {
      console.log(`${prof.profesionid} - ${prof.nombre}`);
    });
  });
```

---

### 2. Profesiones por nivel educacional

**Endpoint:**
```
GET /profesion.php?nivel_eid={nivel_eid}
```

**Ejemplo:**
```javascript
// Técnicos (nivel_eid = 2)
fetch('/formulario_1/backend/routes/profesion.php?nivel_eid=2')
  .then(res => res.json())
  .then(data => console.log(data.data));
```

---

### 3. Niveles educacionales

**Endpoint:**
```
GET /nivelEducacional.php
```

**Respuesta:**
```json
{
  "status": "success",
  "data": [
    { "nivel_eid": 1, "nombre": "Enseñanza Media" },
    { "nivel_eid": 2, "nombre": "Técnico" },
    { "nivel_eid": 3, "nombre": "Profesional" },
    { "nivel_eid": 4, "nombre": "Postgrado" }
  ]
}
```

---

### 4. Regiones, Provincias, Comunas

**Endpoints:**
```
GET /region.php
GET /provincia.php?regionid={id}
GET /comuna.php?provinciaid={id}
```

**Ejemplo (Cascada):**
```javascript
// 1. Obtener región
fetch('/formulario_1/backend/routes/region.php')
  .then(res => res.json())
  .then(data => {
    const region = data.data[0]; // Metropolitana
    
    // 2. Obtener provincias
    return fetch(`/formulario_1/backend/routes/provincia.php?regionid=${region.regionid}`);
  })
  .then(res => res.json())
  .then(data => {
    const provincia = data.data[0]; // Santiago
    
    // 3. Obtener comunas
    return fetch(`/formulario_1/backend/routes/comuna.php?provinciaid=${provincia.provinciaid}`);
  })
  .then(res => res.json())
  .then(data => console.log(data.data));
```

---

## EJEMPLOS COMPLETOS

### Dashboard - Panel de Control

```javascript
class DashboardAPI {
  constructor(baseUrl = '/formulario_1/backend/routes') {
    this.baseUrl = baseUrl;
  }

  // RESUMEN GENERAL
  async obtenerResumen() {
    const res = await fetch(`${this.baseUrl}/postulacion.php`);
    const data = await res.json();
    
    return {
      total_postulaciones: data.count,
      disponibles: data.data.filter(p => 
        ['inmediata', 'part-time'].includes(p.disponibilidad)
      ).length,
      profesiones_unicas: new Set(data.data.map(p => p.profesion)).size,
      regiones_unicas: new Set(data.data.map(p => p.region)).size
    };
  }

  // OBTENER CANDIDATO CON TODOS SUS DATOS
  async obtenerCandidatoCompleto(rut) {
    try {
      // 1. Obtener postulación
      const resPost = await fetch(`${this.baseUrl}/postulacion.php?rut=${encodeURIComponent(rut)}`);
      const postData = await resPost.json();
      
      if (!postData.data || postData.data.length === 0) {
        throw new Error('Candidato no encontrado');
      }
      
      const postulacion = postData.data[0];
      
      // 2. Obtener documentos
      const resDocs = await fetch(`${this.baseUrl}/documento.php?personaid=${postulacion.personaid}`);
      const docData = await resDocs.json();
      
      // 3. Obtener cursos
      const resCursos = await fetch(`${this.baseUrl}/documento.php?personaid=${postulacion.personaid}&cursos=1`);
      const cursosData = await resCursos.json();
      
      return {
        postulacion,
        documentos: docData.data || [],
        cursos: cursosData.data || [],
        cv: (docData.data || []).find(d => d.cat_id === 1),
        certificado: (docData.data || []).find(d => d.cat_id === 4)
      };
    } catch (error) {
      console.error('Error al obtener candidato:', error);
      throw error;
    }
  }

  // LISTAR CANDIDATOS CON FILTROS
  async listarCandidatos(filtros = {}) {
    const res = await fetch(`${this.baseUrl}/postulacion.php`);
    const data = await res.json();
    
    let candidatos = data.data || [];
    
    if (filtros.disponibilidad) {
      candidatos = candidatos.filter(c => c.disponibilidad === filtros.disponibilidad);
    }
    
    if (filtros.profesion) {
      candidatos = candidatos.filter(c => c.profesion === filtros.profesion);
    }
    
    if (filtros.region) {
      candidatos = candidatos.filter(c => c.region === filtros.region);
    }
    
    if (filtros.horario) {
      candidatos = candidatos.filter(c => c.horario === filtros.horario);
    }
    
    return candidatos;
  }

  // ESTADÍSTICAS
  async obtenerEstadisticas() {
    const res = await fetch(`${this.baseUrl}/postulacion.php`);
    const data = await res.json();
    const postulaciones = data.data || [];
    
    const stats = {
      por_disponibilidad: {},
      por_profesion: {},
      por_region: {},
      por_horario: {}
    };
    
    postulaciones.forEach(p => {
      stats.por_disponibilidad[p.disponibilidad] = 
        (stats.por_disponibilidad[p.disponibilidad] || 0) + 1;
      stats.por_profesion[p.profesion] = 
        (stats.por_profesion[p.profesion] || 0) + 1;
      stats.por_region[p.region] = 
        (stats.por_region[p.region] || 0) + 1;
      stats.por_horario[p.horario] = 
        (stats.por_horario[p.horario] || 0) + 1;
    });
    
    return stats;
  }

  // DESCARGAR DOCUMENTO
  descargarDocumento(personaId, documentoId) {
    const url = `${this.baseUrl}/../API/descargar.php?personaid=${personaId}&documentoid=${documentoId}`;
    window.location.href = url;
  }
}

// USO:
const api = new DashboardAPI();

// Dashboard resumen
api.obtenerResumen().then(resumen => {
  console.log(resumen);
  // { total_postulaciones: 15, disponibles: 8, ... }
});

// Ver candidato específico
api.obtenerCandidatoCompleto('12.345.678-9').then(candidato => {
  console.log(candidato);
  // { postulacion: {...}, documentos: [...], cursos: [...] }
});

// Listar con filtros
api.listarCandidatos({ 
  disponibilidad: 'inmediata', 
  region: 'Metropolitana' 
}).then(candidatos => {
  console.log(`Encontrados ${candidatos.length} candidatos`);
});
```

---

## NOTAS IMPORTANTES

### ⚠️ Límites y Restricciones
- **Máximo de resultados:** No hay límite explícito (revisar en production)
- **Archivos:** Máximo 20MB por archivo
- **CORS:** Permitido desde localhost:8080
- **CSRF:** Requerido para POST en postulación.php

### 📍 Relaciones de Datos
- `postulacion` → `persona` (N:1)
- `postulacion` → `profesion` (N:1)  
  - `profesion` → `nivel_educacional` (N:1)
- `postulacion` → `comuna` → `provincia` → `region` (cascada)
- `documento` → `persona` (N:1)
- `documento` → `categoria_doc` (N:1)

### 🔗 Endpoints sin controller actual (crear si es necesario)
- Analytics agregadas (usar vistas SQL)
- Búsqueda avanzada (múltiples criterios)
- Exportación de datos (CSV/Excel)

---

**¿Preguntas o necesitas más ejemplos? Revisa las vistas SQL en `/database/views.sql`**
