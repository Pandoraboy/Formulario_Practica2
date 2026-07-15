# 📊 BASE DE DATOS - ESTADO Y CONSULTAS DISPONIBLES

## ✅ ESTADO ACTUAL DE LA BD

### Resumen de Datos Poblados
| Tabla | Registros | Estado |
|-------|-----------|--------|
| **persona** | 6 | ✅ Poblada |
| **postulacion** | 6 | ✅ Poblada |
| **documento** | 8 | ✅ Poblada |
| **nivel_educacional** | 7 | ✅ Poblada |
| **profesion** | 10 | ✅ Poblada |
| **categoria_doc** | 3 | ✅ Poblada |
| **region** | 16 | ✅ Poblada |
| **provincia** | 56 | ✅ Poblada |
| **comuna** | 346 | ✅ Poblada |

---

## 🔍 EJEMPLOS DE CONSULTAS

### 1. Obtener Todas las Personas con sus Postulaciones
```sql
SELECT 
    p.personaid,
    p.nombre,
    p.apellido_p,
    p.apellido_m,
    p.rut,
    p.sexo,
    p.fecha_nac,
    post.postulacionid,
    post.fecha_postulacion,
    post.disponibilidad,
    c.nombre as comuna,
    ne.nombre as nivel_educacional,
    prof.nombre as profesion
FROM persona p
LEFT JOIN postulacion post ON p.personaid = post.personaid
LEFT JOIN comuna c ON post.comunaid = c.comunaid
LEFT JOIN nivel_educacional ne ON post.nivel_eid = ne.nivel_eid
LEFT JOIN profesion prof ON post.profesionid = prof.profesionid
WHERE p.deleted_at IS NULL;
```

### 2. Obtener Documentos por Persona
```sql
SELECT 
    p.nombre,
    p.apellido_p,
    d.documentoid,
    cd.nombre as categoria,
    d.nombre_archivo,
    d.fecha,
    d.horas,
    d.nota
FROM documento d
JOIN persona p ON d.personaid = p.personaid
JOIN categoria_doc cd ON d.cat_id = cd.cat_id
WHERE d.deleted_at IS NULL
ORDER BY p.personaid, cd.cat_id;
```

### 3. Postulaciones Agrupadas por Disponibilidad
```sql
SELECT 
    post.disponibilidad,
    COUNT(*) as cantidad,
    AVG(YEAR(CURDATE()) - YEAR(p.fecha_nac)) as edad_promedio
FROM postulacion post
JOIN persona p ON post.personaid = p.personaid
WHERE post.deleted_at IS NULL
GROUP BY post.disponibilidad;
```

### 4. Postulaciones por Nivel Educacional
```sql
SELECT 
    ne.nombre,
    COUNT(post.postulacionid) as cantidad
FROM nivel_educacional ne
LEFT JOIN postulacion post ON ne.nivel_eid = post.nivel_eid
WHERE ne.deleted_at IS NULL
GROUP BY ne.nivel_eid, ne.nombre
ORDER BY cantidad DESC;
```

### 5. Postulaciones por Profesión
```sql
SELECT 
    prof.nombre,
    COUNT(post.postulacionid) as cantidad
FROM profesion prof
LEFT JOIN postulacion post ON prof.profesionid = post.profesionid
WHERE prof.deleted_at IS NULL
GROUP BY prof.profesionid, prof.nombre
ORDER BY cantidad DESC;
```

### 6. Ubicación Geográfica de Postulaciones
```sql
SELECT 
    r.nombre as region,
    prov.nombre as provincia,
    c.nombre as comuna,
    COUNT(post.postulacionid) as cantidad
FROM postulacion post
JOIN comuna c ON post.comunaid = c.comunaid
JOIN provincia prov ON c.provinciaid = prov.provinciaid
JOIN region r ON prov.regionid = r.regionid
WHERE post.deleted_at IS NULL
GROUP BY r.regionid, prov.provinciaid, c.comunaid
ORDER BY r.nombre, prov.nombre, c.nombre;
```

### 7. Información Completa de una Postulación
```sql
SELECT 
    p.*,
    post.*,
    c.nombre as comuna,
    prov.nombre as provincia,
    r.nombre as region,
    ne.nombre as nivel_educacional,
    prof.nombre as profesion
FROM postulacion post
JOIN persona p ON post.personaid = p.personaid
JOIN comuna c ON post.comunaid = c.comunaid
JOIN provincia prov ON c.provinciaid = prov.provinciaid
JOIN region r ON prov.regionid = r.regionid
JOIN nivel_educacional ne ON post.nivel_eid = ne.nivel_eid
JOIN profesion prof ON post.profesionid = prof.profesionid
WHERE post.postulacionid = ?
AND post.deleted_at IS NULL;
```

### 8. Personas Sin Postulación
```sql
SELECT 
    p.*
FROM persona p
LEFT JOIN postulacion post ON p.personaid = post.personaid
WHERE post.postulacionid IS NULL
AND p.deleted_at IS NULL;
```

### 9. Documentos de una Persona
```sql
SELECT 
    d.*,
    cd.nombre as categoria
FROM documento d
JOIN categoria_doc cd ON d.cat_id = cd.cat_id
WHERE d.personaid = ?
AND d.deleted_at IS NULL
ORDER BY cd.nombre;
```

### 10. Estadísticas de Edad por Disponibilidad
```sql
SELECT 
    post.disponibilidad,
    COUNT(*) as cantidad,
    AVG(YEAR(CURDATE()) - YEAR(p.fecha_nac)) as edad_promedio,
    MIN(YEAR(CURDATE()) - YEAR(p.fecha_nac)) as edad_minima,
    MAX(YEAR(CURDATE()) - YEAR(p.fecha_nac)) as edad_maxima
FROM postulacion post
JOIN persona p ON post.personaid = p.personaid
WHERE post.deleted_at IS NULL
GROUP BY post.disponibilidad;
```

---

## 📋 SCRIPTS DISPONIBLES

### Ejecutar Ejemplos de Queries
```bash
php query_examples.php
```
Muestra ejemplos ejecutados de todas las consultas principales.

### Verificar Estado de la BD
```bash
php backend/scripts/test_connection.php
```
Verifica conectividad y cuenta de registros en cada tabla.

### Ejecutar Test Completo
```bash
php backend/scripts/test_flow.php
```
Prueba el flujo completo de creación de persona y postulación.

---

## 🔧 PRÓXIMOS PASOS

### 1. Pruebas de API
- Probar endpoints GET, POST, PUT, DELETE en cada ruta
- Validar responses JSON
- Verificar manejo de errores

### 2. Validaciones Adicionales
- Validar formato de teléfono e email
- Completar validaciones de campos opcionales
- Agregar más reglas de negocio

### 3. Mejoras de Seguridad
- Implementar autenticación
- Agregar autorización por roles
- Validar acceso a recursos

### 4. Funcionalidades Avanzadas
- Búsqueda y filtrado
- Paginación de resultados
- Exportación de datos (CSV, PDF)

---

## 📝 NOTAS IMPORTANTES

- ✅ Todos los datos tienen foreign keys válidas
- ✅ Los datos geográficos están completos (16 regiones, 56 provincias, 346 comunas)
- ✅ Hay datos de ejemplo en cada entidad principal
- ⚠️ Usar soft deletes: verificar `deleted_at IS NULL` en queries
- ⚠️ Las postulaciones requieren RUT único de persona

---

## 🗂️ ESTRUCTURA DE CARPETAS IMPORTANTE

```
formulario_1/
├── backend/
│   ├── API/
│   │   └── router.php         (Enrutador principal)
│   ├── controllers/           (Lógica de negocio)
│   ├── models/               (Acceso a datos)
│   ├── routes/               (Endpoints específicos)
│   ├── scripts/              (Utilidades y tests)
│   └── config/
│       └── configDB.php      (Conexión a BD)
├── public/
│   └── index.html            (Frontend)
└── database/
    └── script.sql            (Esquema)
```

---

**Generado:** 2026-04-17 | **Estado BD:** ✅ Lista para consultas
