# Formulario 1 - Sistema de Postulaciones

Sistema web completo para gestión de postulaciones con upload de documentos, validación de datos y cascada de ubicación geográfica.

## 🚀 Quick Start

### 1. Clonar el Proyecto
```bash
cd /xampp/htdocs
git clone <repo-url> formulario_1
cd formulario_1
```

### 2. Configurar Ambiente
```bash
# Copiar archivo de configuración
cp .env.example .env

# Editar .env con tus datos de BD (si es diferente a localhost/root)
nano .env
```

### 3. Base de Datos
```bash
# Crear BD y tablas
mysql -u root -p formulario_1 < database/script.sql

# Importar datos de referencia (regiones, provincias, comunas)
php backend/scripts/importar_regiones.php
```

### 4. Verificar API
```bash
# Test simple - debería retornar 16 regiones en JSON
curl "http://localhost/formulario_1/backend/api/data?action=regiones"
```

### 5. Abrir en Navegador
```
http://localhost/formulario_1/public/index.html
```

---

## 📁 Estructura del Proyecto

```
formulario_1/
├── .env                          # Configuración (no commitear!)
├── .env.example                  # Plantilla de configuración
├── .gitignore                    # Git ignore rules
├── SETUP.md                      # Guía de setup detallada
├── BACKEND_STATUS.md             # Estado del backend
├── README.md                     # Este archivo
│
├── backend/
│   ├── .htaccess                 # URL rewriting & CORS
│   ├── config/
│   │   ├── configDB.php          # Conexión a BD (usa .env)
│   │   └── env.php               # Parser de .env
│   ├── controllers/              # Lógica de negocio (9 controllers)
│   ├── models/                   # Acceso a datos (9 models)
│   ├── routes/                   # Endpoints REST (10 routes)
│   ├── scripts/
│   │   └── importar_regiones.php # Script de importación de datos
│   ├── API/
│   │   └── router.php            # CORS centralizado
│   └── API_DOCUMENTATION.md      # Documentación de API
│
├── database/
│   └── script.sql                # Schema y datos iniciales
│
├── public/
│   ├── index.html                # Frontend principal
│   └── assets/
│       ├── css/                  # Estilos
│       ├── js/
│       │   └── api-config.js     # jQuery helpers de API
│       ├── img/                  # Imágenes
│       └── data/
│           └── regiones.json     # Datos geográficos
│
├── uploads/                      # Almacenamiento de documentos
└── guias/                        # Documentación adicional
```

---

## 🔧 Configuración

### Variables de Ambiente (.env)

**Base de Datos:**
```env
DB_HOST=localhost
DB_PORT=3306
DB_NAME=formulario_1
DB_USER=root
DB_PASS=
DB_CHARSET=utf8mb4
```

**API:**
```env
APP_URL=http://localhost/formulario_1
API_BASE_URL=http://localhost/formulario_1/backend/api
UPLOAD_PATH=/formulario_1/uploads
UPLOAD_MAX_SIZE=20971520
```

**Seguridad:**
```env
CORS_ENABLED=true
CORS_ALLOWED_ORIGINS=*
FILE_UPLOAD_VALIDATION=true
RUT_VALIDATION_ENABLED=true
```

Más variables en `.env.example`

---

## 📚 API Endpoints

### Base URL
```
http://localhost/formulario_1/backend/api
```

### Endpoint de Datos (GET)
```
GET /data?action=regiones              # Todas las regiones
GET /data?action=provincias&regionid=1 # Provincias de región
GET /data?action=comunas&provinciaid=1 # Comunas de provincia
GET /data?action=niveles               # Niveles educacionales
GET /data?action=profesiones           # Profesiones
GET /data?action=categorias            # Categorías de documentos
```

### Endpoint de Personas (CRUD)
```
GET     /persona                       # Listar todas
GET     /persona?id=1                  # Por ID
GET     /persona?rut=12345678-9        # Por RUT
POST    /persona                       # Crear
PUT     /persona                       # Actualizar
DELETE  /persona?id=1                  # Eliminar (soft delete)
```

### Endpoint de Postulaciones (CRUD + Upload)
```
GET     /postulacion                   # Listar todas
GET     /postulacion?id=1              # Por ID
POST    /postulacion                   # Crear + upload documentos
PUT     /postulacion                   # Actualizar
DELETE  /postulacion?id=1              # Eliminar
```

### Otros Endpoints
```
/documento          # CRUD de documentos
/region             # CRUD de regiones
/provincia          # CRUD de provincias
/comuna             # CRUD de comunas
/profesion          # CRUD de profesiones
/nivelEducacional   # CRUD de niveles educacionales
/categoriaDocumento # CRUD de categorías
```

Ver `backend/API_DOCUMENTATION.md` para ejemplos completos.

---

## 🎯 Flujo de Postulación

1. **Persona** - Crear o verificar existencia
   ```bash
   POST /persona { rut, nombre, apellido_p, ... }
   → personaid: 1
   ```

2. **Postulación** - Crear aplicación con metadata
   ```bash
   POST /postulacion { personaid, comunaid, nivel_eid, ... }
   → postulacionid: 1
   ```

3. **Documentos** - Upload en 3 categorías:
   - **CV** (cat_id=1): Upload único
   - **Cursos** (cat_id=2): Múltiples con metadata (fecha, horas)
   - **Otros** (cat_id=3): Múltiples documentos

---

## 🔐 Seguridad

### Input Validation
- ✅ RUT: Validación módulo 11 (búsqueda)
- ✅ Email: Validación FILTER_VALIDATE_EMAIL
- ✅ Año Egreso: Rango 1900 - año actual
- ✅ Disponibilidad: ENUM validado

### File Upload
- ✅ Extensiones whitelist: pdf, doc, docx, jpg, jpeg, png, xlsx, xls
- ✅ Tamaño máximo: 20MB
- ✅ Validación de tipo MIME
- ✅ Almacenamiento en /uploads

### Database
- ✅ Prepared Statements (MySQLi)
- ✅ SQL Injection Prevention
- ✅ Transacciones para integridad
- ✅ Soft Delete Pattern

### API
- ✅ CORS Headers configurados
- ✅ Content-Type: application/json
- ✅ HTTP Status codes correctos
- ✅ Error handling robusto

---

## 🚀 Deployment

### Checklist Pre-Production
- [ ] Cambiar `APP_ENV` a `production`
- [ ] Cambiar `APP_DEBUG` a `false`
- [ ] Configurar credenciales BD reales en `.env`
- [ ] Establecer `CORS_ALLOWED_ORIGINS` a dominios específicos
- [ ] Habilitar HTTPS (cambiar API_BASE_URL a https://)
- [ ] Configurar logs en location accesible
- [ ] Verificar permisos de carpetas (uploads, logs)
- [ ] Backup automático de BD
- [ ] Monitorear error.log

### Servidor Requerimientos
- Apache 2.4+ con `mod_rewrite` habilitado
- PHP 7.4+
- MySQL 5.7+
- OpenSSL para HTTPS

---

## 📖 Documentación Adicional

| Archivo | Descripción |
|---------|------------|
| `SETUP.md` | Guía completa de setup paso a paso |
| `BACKEND_STATUS.md` | Estado actual del backend (100% listo) |
| `backend/API_DOCUMENTATION.md` | Referencia completa de API |
| `guias/GUIA_CRUD_ENTIDADES.md` | Patrones de CRUD |
| `guias/PATRON_MODELOS.md` | Arquitectura de modelos |

---

## 🐛 Troubleshooting

### API returns 404
**Causa:** `.htaccess` no está funcionando
```bash
# Verificar mod_rewrite está habilitado
a2enmod rewrite
systemctl restart apache2

# O en XAMPP: habilitar en httpd.conf
```

### Error de conexión a BD
**Causa:** Credenciales incorrectas en `.env`
```bash
# Verificar BD existe y credenciales son correctas
mysql -u root -p formulario_1 -e "SELECT 1;"
```

### Upload de archivos no funciona
**Causa:** Permisos incorrectos en /uploads
```bash
chmod 755 /xampp/htdocs/formulario_1/uploads
```

### CORS error en console
**Causa:** Headers no se envían
```bash
# Verificar contenido de .htaccess
cat backend/.htaccess | grep "Access-Control"
```

---

## 💾 Backup & Restore

### Backup
```bash
# BD
mysqldump -u root -p formulario_1 > backup_$(date +%Y%m%d).sql

# Archivos subidos
tar czf uploads_backup_$(date +%Y%m%d).tar.gz uploads/
```

### Restore
```bash
# BD
mysql -u root -p formulario_1 < backup_20240101.sql

# Archivos
tar xzf uploads_backup_20240101.tar.gz
```

---

## 📝 Licencia

Proyecto privado. Uso autorizado solo para usuarios listados.

---

## 👥 Contacto & Support

Para errores o preguntas:
1. Revisar logs: `tail -f logs/error.log`
2. Revisar console en DevTools (F12)
3. Ver `SETUP.md` troubleshooting section
4. Contactar al administrador

---

## ✅ Checklist Final

Antes de usar en producción:
- [ ] BD creada y tablas importadas
- [ ] Datos de referencia importados (regiones, etc.)
- [ ] .env configurado con credenciales correctas
- [ ] API endpoints responden (test con curl)
- [ ] Frontend carga en navegador
- [ ] Dropdowns se cargan correctamente
- [ ] POST de formulario funciona
- [ ] Upload de archivos funciona
- [ ] Logs se escriben correctamente

---

**Status:** ✅ READY FOR DEPLOYMENT

Proyecto completamente funcional. Solo requiere setup de BD e importación de datos.
