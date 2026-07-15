# API Endpoints & Vistas - Checklist
**Sistema de Postulación - Dashboard Ready**  
Verificado: Mayo 13, 2026

---

## ✅ ENDPOINTS DISPONIBLES

### Postulaciones
- [x] `GET /postulacion.php` - Todas las postulaciones
- [x] `GET /postulacion.php?id={id}` - Postulación por ID
- [x] `GET /postulacion.php?rut={rut}` - Postulación por RUT (MÁS USADO)
- [x] `GET /postulacion.php?personaid={id}` - Postulaciones por persona
- [x] `POST /postulacion.php` - Crear postulación
- [x] `PUT /postulacion.php` - Actualizar postulación
- [x] `DELETE /postulacion.php?id={id}` - Eliminar postulación

### Documentos/Archivos
- [x] `GET /documento.php` - Todos los documentos
- [x] `GET /documento.php?id={id}` - Documento por ID
- [x] `GET /documento.php?personaid={id}` - Documentos de persona
- [x] `GET /documento.php?personaid={id}&cursos=1` - Cursos de persona
- [x] `POST /documento.php` - Subir documento
- [x] `PUT /documento.php` - Actualizar documento
- [x] `DELETE /documento.php?id={id}` - Eliminar documento
- [x] `GET /descargar.php?personaid={id}&documentoid={id}` - Descargar archivo

### Datos Maestros
- [x] `GET /profesion.php` - Todas las profesiones
- [x] `GET /profesion.php?id={id}` - Profesión por ID (trae nivel_eid)
- [x] `GET /profesion.php?nivel_eid={id}` - Profesiones por nivel
- [x] `GET /nivelEducacional.php` - Niveles educacionales
- [x] `GET /categoriaDocumento.php` - Categorías de documento
- [x] `GET /region.php` - Todas las regiones
- [x] `GET /provincia.php?regionid={id}` - Provincias por región
- [x] `GET /comuna.php?provinciaid={id}` - Comunas por provincia
- [x] `GET /persona.php` - Todas las personas
- [x] `GET /persona.php?rut={rut}` - Persona por RUT

### Datos Agregados
- [x] `GET /data?action=regiones` - Regiones (desde data.php)
- [x] `GET /data?action=provincias&regionid={id}` - Provincias
- [x] `GET /data?action=comunas&provinciaid={id}` - Comunas

---

## ✅ VISTAS SQL DISPONIBLES

### Para Listados Generales
- [x] `v_postulaciones_activas` - Todas las postulaciones con datos completos
  - Columnas: postulacionid, personaid, nombre_completo, rut, correo, telefono, direccion, profesion, region, provincia, comuna, disponibilidad, horario, fecha_postulacion, ano_egreso
  - Uso: Dashboard principal, listado de candidatos

- [x] `v_candidatos_completos` - Candidatos con CV cargado + datos completos
  - Columnas: personaid, nombre_completo, rut, correo, telefono, ubicacion, profesion, nivel_educacional, disponibilidad, fecha_postulacion
  - Uso: Filtro de candidatos con perfil completo
  - ✅ Nivel educacional obtenido de profesion.nivel_eid (NO de postulacion)

### Para Analytics
- [x] `v_candidatos_por_ubicacion` - Candidatos agrupados por región/provincia/comuna
  - Columnas: region, provincia, comuna, cantidad_candidatos
  - Uso: Análisis geográfico

- [x] `v_candidatos_disponibles` - Solo candidatos con disponibilidad inmediata/part-time
  - Columnas: postulacionid, nombre_completo, rut, correo, telefono, profesion, disponibilidad, fecha_postulacion
  - Uso: Filtro rápido para contactar

- [x] `v_candidatos_por_profesion` - Conteos por profesión y disponibilidad
  - Columnas: profesion, cantidad_candidatos, disponibles_inmediata, disponibles_part_time, disponibles_full_time
  - Uso: Análisis de demanda laboral

- [x] `v_postulaciones_ultimas_dias` - Postulaciones últimos 7 días
  - Columnas: postulacionid, nombre_completo, rut, correo, profesion, fecha_postulacion, cantidad_documentos
  - Uso: Seguimiento de candidatos recientes

### Para Documentos
- [x] `v_documentos_candidato` - Documentos de cada candidato
  - Columnas: documentoid, personaid, nombre_completo, rut, cat_id, categoria_doc, nombre_original, fecha_creacion, horas, created_at
  - Uso: Historial de documentos por candidato

- [x] `v_cursos_por_candidato` - Solo los cursos (cat_id=2)
  - Columnas: personaid, nombre_completo, rut, nombre_curso, fecha, horas, nombre_archivo, created_at
  - Uso: Ver capacitación de candidatos

- [x] `v_documentos_para_descargar` - Documentos listos para descargar (seguro)
  - Columnas: documentoid, personaid, nombre_candidato, rut, descripcion, nombre_original, nombre_archivo, ruta_archivo, cat_id, created_at
  - Uso: Endpoint /descargar.php (filtrado seguro)

---

## 📊 CASOS DE USO TÍPICOS

### 1. Dashboard Principal
```javascript
// Resumen general
GET /postulacion.php
- Total postulaciones: count
- Disponibles: filter por disponibilidad
- Profesiones únicas: count distinct
- Regiones: count distinct
```

### 2. Búsqueda de Candidato
```javascript
// Por RUT (más rápido)
GET /postulacion.php?rut=12.345.678-9
- Obtener postulación
- Obtener documentos: GET /documento.php?personaid={id}
- Obtener cursos: GET /documento.php?personaid={id}&cursos=1
```

### 3. Listado con Filtros
```javascript
GET /postulacion.php + filtrar en frontend
- Disponibilidad: inmediata, part-time, full-time, por_horas, no_disponible
- Profesión: por nombre
- Región/Provincia/Comuna: por código
- Horario: diurno, c_turno, nocturno
```

### 4. Descargar CV o Documentos
```javascript
GET /descargar.php?personaid={id}&documentoid={id}
O usar ruta_archivo del documento directamente
```

### 5. Analytics por Profesión
```javascript
GET /postulacion.php
+ Agrupar por profesion
+ Contar disponibilidades
-> v_candidatos_por_profesion (pre-calculada)
```

### 6. Candidatos Calificados
```javascript
FROM v_candidatos_completos
- Ya tienen CV cargado
- Datos completos
- Con nivel_educacional (de profesion)
```

---

## 🔧 CAMBIOS REALIZADOS (Mayo 13, 2026)

### ✅ Removido: nivel_eid de tabla postulacion
- **Razón**: Relación en cascada (profesión → nivel educacional)
- **Impacto**: Frontend ahora obtiene nivel_eid desde profesion API
- **Vistas actualizadas**: v_candidatos_completos
- **Estado**: ✅ Sincronizado

### ✅ Vista v_postulaciones_activas
- **Removida columna**: nivel_educacional (no disponible si no tiene profesión)
- **Razón**: Mantener consistencia con postulacion table
- **Alternativa**: Usar v_candidatos_completos para nivel_educacional

### ✅ Vista v_candidatos_completos  
- **Cambio**: `LEFT JOIN nivel_educacional ne ON pr.nivel_eid` (de profesion)
- **Antes**: `LEFT JOIN nivel_educacional ne ON p.nivel_eid` (no existe)
- **Beneficio**: Garantiza que nivel_educacional siempre se puede obtener

---

## 📝 DOCUMENTACIÓN

| Archivo | Contenido |
|---------|----------|
| `API_DASHBOARD_EJEMPLOS.md` | Ejemplos detallados de todas las llamadas |
| `API_ENDPOINTS_REFERENCE.md` | Referencia rápida de endpoints |
| `ENDPOINTS_REFERENCE.md` | Documentación adicional |

---

## ⚠️ NOTAS PARA EL DASHBOARD

### Estructura de Datos
```
Persona (persona.php)
  ├── Postulación (postulacion.php) → Ubicación (región → provincia → comuna)
  │   ├── Profesión (profesion.php) → Nivel Educacional (nivelEducacional.php)
  │   └── Horario, Disponibilidad
  └── Documentos (documento.php)
      ├── CV (cat_id=1)
      ├── Cursos (cat_id=2) → con horas y nota
      ├── Otros (cat_id=3)
      └── Certificado de Título (cat_id=4)
```

### Campos Útiles para Filtros
```javascript
// Disponibilidad
const disponibilidades = ['inmediata', 'part-time', 'full-time', 'por_horas', 'no_disponible'];

// Horario
const horarios = ['diurno', 'c_turno', 'nocturno'];

// Categorías de Documento
const categorias = {
  1: 'CV',
  2: 'Cursos',
  3: 'Otros',
  4: 'Certificado de Título'
};
```

### Funciones Recomendadas para Dashboard

1. **obtenerResumen()** - KPIs principales
2. **buscarCandidato(rut)** - Búsqueda rápida
3. **listarCandidatos(filtros)** - Listado con filtros
4. **obtenerEstadisticas()** - Gráficos y análisis
5. **descargarCV(personaId)** - Descarga rápida

---

## ✅ Estado General
- **Endpoints**: ✅ Todos funcionales
- **Vistas**: ✅ 8 vistas disponibles
- **Documentación**: ✅ Completa
- **Dashboard**: ✅ Listo para usar

**Próximos pasos:**
1. Crear controller/endpoint para analytics agregadas (opcional)
2. Implementar búsqueda avanzada (opcional)
3. Agregar exportación CSV/Excel (opcional)
