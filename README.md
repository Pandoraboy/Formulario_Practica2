<p align="center">
  <img src="public/assets/img/logo.png" alt="Logo del sistema" width="160">
</p>

# Sistema Web de Postulación Laboral

Aplicación web desarrollada para registrar postulantes, almacenar antecedentes personales y laborales, adjuntar documentación y recuperar información de postulaciones anteriores.

El proyecto fue construido durante una práctica profesional con foco en la digitalización del proceso de recepción de currículums y antecedentes para Recursos Humanos. La solución integra un frontend dinámico, una API REST en PHP, persistencia MySQL y servicios de exportación y descarga para respaldar o sincronizar la información con otra instalación.

## Estado del proyecto

El repositorio corresponde a una versión funcional utilizada en entorno local con XAMPP. Incluye el código del formulario, la API, el modelo de datos, vistas SQL, documentación técnica y endpoints auxiliares de integración.

Antes de utilizarlo en producción deben revisarse las configuraciones de seguridad, los permisos del servidor, la política de logs, la validación de archivos y el manejo de datos personales.

## Funcionalidades principales

- Registro de datos personales y laborales del postulante.
- Validación y normalización de RUT chileno.
- Búsqueda de personas existentes mediante RUT.
- Recuperación de la última postulación registrada.
- Precarga y reutilización de antecedentes anteriores.
- Selección dependiente de región, provincia y comuna.
- Selección de nivel educacional y profesión relacionada.
- Registro dinámico de cursos y certificaciones.
- Carga de CV, certificado de título y documentos adicionales.
- Administración de disponibilidad y tipo de horario.
- Persistencia transaccional de personas, postulaciones y documentos.
- CRUD REST para las entidades principales.
- Eliminación lógica mediante `deleted_at`.
- Exportación e importación de datos para procesos de integración.
- Descarga individual y generación de archivos ZIP con manifiesto.
- Vistas SQL para consultas, reportes y análisis.

## Arquitectura

```mermaid
flowchart TD
    U[Usuario] --> F[Frontend HTML, Bootstrap y JavaScript]
    F --> R[Rutas REST PHP]
    R --> C[Controladores]
    C --> M[Modelos]
    M --> DB[(MySQL)]
    C --> FS[Carpeta uploads]
    API[Endpoints de integración] --> DB
    API --> FS
```

La aplicación está organizada por responsabilidades:

| Capa | Responsabilidad |
|---|---|
| `public/` | Interfaz, estados del formulario, validaciones y consumo de API |
| `backend/routes/` | Recepción de solicitudes HTTP y selección de operaciones |
| `backend/controllers/` | Coordinación de casos de uso, respuestas y transacciones |
| `backend/models/` | Consultas, validación de persistencia y acceso a MySQL |
| `backend/services/` | Procesos especializados de descarga y generación de ZIP |
| `backend/API/` | Estado, exportación, importación y descargas para integración |
| `database/` | Esquema, índices, vistas y migraciones SQL |
| `uploads/` | Archivos cargados por los postulantes |
| `guias/` | Documentación técnica y registros de validación |

## Tecnologías utilizadas

- PHP 8.1 o superior.
- MySQL o MariaDB con motor InnoDB.
- Apache HTTP Server.
- HTML5.
- CSS3 y Bootstrap 5.
- JavaScript y jQuery.
- API REST con respuestas JSON.
- MySQLi con consultas preparadas.
- `FormData` para solicitudes multipart y carga de archivos.
- `ZipArchive` para descargas múltiples.

El proyecto no utiliza Composer ni requiere un proceso de compilación de frontend.

## Modelo de datos

El sistema utiliza nueve tablas principales:

```mermaid
erDiagram
    REGION ||--o{ PROVINCIA : contiene
    PROVINCIA ||--o{ COMUNA : contiene
    NIVEL_EDUCACIONAL ||--o{ PROFESION : clasifica
    PERSONA ||--o{ POSTULACION : realiza
    PERSONA ||--o{ DOCUMENTO : posee
    CATEGORIA_DOC ||--o{ DOCUMENTO : clasifica
    COMUNA ||--o{ POSTULACION : ubica
    NIVEL_EDUCACIONAL ||--o{ POSTULACION : registra
    PROFESION ||--o{ POSTULACION : registra
```

| Tabla | Propósito |
|---|---|
| `persona` | Identidad y datos personales |
| `postulacion` | Información laboral asociada a cada postulación |
| `documento` | Metadatos y rutas de los archivos |
| `categoria_doc` | Clasificación de documentos |
| `region` | Catálogo de regiones |
| `provincia` | Provincias asociadas a una región |
| `comuna` | Comunas asociadas a una provincia |
| `nivel_educacional` | Catálogo de niveles educacionales |
| `profesion` | Profesiones relacionadas con un nivel educacional |

El archivo `database/views.sql` incorpora once vistas orientadas a listados, disponibilidad, ubicación, documentos, cursos, completitud de perfiles y postulaciones recientes.

## Flujo de una postulación

```mermaid
sequenceDiagram
    actor Usuario
    participant Frontend
    participant API
    participant MySQL
    participant Archivos as uploads

    Usuario->>Frontend: Ingresa RUT
    Frontend->>Frontend: Valida módulo 11
    Frontend->>API: Consulta persona y última postulación
    API->>MySQL: Busca datos anteriores
    MySQL-->>API: Persona, postulación y documentos
    API-->>Frontend: Respuesta JSON
    Frontend-->>Usuario: Precarga información disponible
    Usuario->>Frontend: Completa datos y archivos
    Frontend->>API: Envía FormData
    API->>MySQL: Inicia transacción
    API->>MySQL: Crea o recupera persona
    API->>MySQL: Registra postulación
    API->>Archivos: Guarda documentos
    API->>MySQL: Registra metadatos
    API->>MySQL: Confirma transacción
    API-->>Frontend: Resultado de la operación
```

## Estructura del repositorio

```text
formulario_1/
├── backend/
│   ├── API/
│   ├── config/
│   ├── controllers/
│   ├── models/
│   ├── routes/
│   └── services/
├── cache/
├── database/
├── guias/
├── logs/
├── public/
│   ├── assets/
│   ├── importar_bdd.html
│   └── index.html
├── uploads/
├── .env
├── .gitignore
└── README.md
```

## Requisitos

- Windows, Linux o macOS.
- Apache 2.4 o superior.
- PHP 8.1 o superior.
- MySQL 5.7, MySQL 8 o una versión compatible de MariaDB.
- Extensiones PHP `mysqli`, `json` y `zip`.
- Permisos de escritura para `uploads/`, `logs/` y `cache/`.

Para desarrollo local se recomienda XAMPP con Apache configurado en el puerto `8080`, porque esa dirección aparece actualmente en la configuración del frontend.

## Instalación local con XAMPP

### 1. Clonar el repositorio

Ubica el proyecto dentro de la carpeta `htdocs`:

```bash
cd C:\xampp\htdocs
git clone <URL_DEL_REPOSITORIO> formulario_1
cd formulario_1
```

En Linux o macOS cambia la ruta por la carpeta pública configurada en Apache.

### 2. Crear la base de datos

Desde phpMyAdmin o el cliente de MySQL:

```sql
CREATE DATABASE formulario_cvv
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
```

Luego importa los archivos en este orden:

1. `database/script.sql`
2. `database/idx.sql`
3. `database/views.sql`

Ejemplo mediante consola:

```bash
mysql -u root -p formulario_cvv < database/script.sql
mysql -u root -p formulario_cvv < database/idx.sql
mysql -u root -p formulario_cvv < database/views.sql
```

### 3. Cargar los catálogos

La aplicación necesita registros en:

- `region`;
- `provincia`;
- `comuna`;
- `nivel_educacional`;
- `profesion`;
- `categoria_doc`.

El repositorio contiene `public/assets/data/regiones.json`, pero no incluye un proceso automático completo para importar la división territorial a MySQL. Estos catálogos deben recuperarse desde un respaldo de la base utilizada durante el desarrollo o cargarse mediante los endpoints CRUD.

Consideraciones sobre los SQL auxiliares:

- `database/migration_profesiones_nivel.sql` corresponde a una base antigua donde `profesion` todavía no tenía `nivel_eid`; no debe ejecutarse sobre una instalación nueva creada con `script.sql`.
- `database/add_horario_to_postulacion.sql` solo debe utilizarse cuando una base anterior no tenga la columna `horario`.
- `database/seed_data.sql` conserva inserts antiguos de profesiones sin `nivel_eid`; debe corregirse antes de ejecutarlo sobre el esquema actual.

### 4. Crear el archivo `.env`

Crea `.env` en la raíz del proyecto. No publiques este archivo ni uses credenciales reales en el repositorio.

```env
APP_ENV=development
APP_NAME="Formulario de Postulaciones"
APP_DEBUG=true
APP_TIMEZONE=America/Santiago
APP_URL=http://localhost:8080/formulario_1

DB_HOST=localhost
DB_PORT=3306
DB_NAME=formulario_cvv
DB_USER=root
DB_PASS=
DB_CHARSET=utf8mb4
DB_COLLATION=utf8mb4_unicode_ci

API_BASE_URL=http://localhost:8080/formulario_1/backend/routes
API_PATH=/backend/routes
API_VERSION=v1

UPLOAD_PATH=/uploads
UPLOAD_MAX_SIZE=20971520
UPLOAD_ALLOWED_EXTENSIONS=pdf,doc,docx,jpg,jpeg,png,xlsx,xls

EXPORT_TOKEN=REEMPLAZAR_POR_UN_TOKEN_SEGURO

RUT_VALIDATION_ENABLED=true
EMAIL_VALIDATION_ENABLED=true
CORS_ENABLED=true

LOG_LEVEL=debug
LOG_PATH=/logs
LOG_TO_FILE=true
```

### 5. Verificar las URL del frontend

La base de la API está definida directamente en:

- `public/index.html`;
- `public/assets/js/api-config.js`.

La versión revisada utiliza:

```text
http://localhost:8080/formulario_1/backend/routes
```

Si Apache utiliza otro puerto, dominio o nombre de carpeta, modifica ambas referencias antes de probar el formulario.

### 6. Verificar permisos

Apache necesita escribir en:

```text
uploads/
logs/
cache/
```

En Linux puede utilizarse una configuración equivalente a:

```bash
sudo chown -R www-data:www-data uploads logs cache
sudo chmod -R 775 uploads logs cache
```

### 7. Iniciar la aplicación

Inicia Apache y MySQL. Después abre:

```text
http://localhost:8080/formulario_1/public/index.html
```

Prueba rápida del catálogo de regiones:

```bash
curl "http://localhost:8080/formulario_1/backend/routes/region.php"
```

Prueba de conexión a MySQL:

```text
http://localhost:8080/formulario_1/backend/config/testConnection.php
```

## API REST

### Recursos principales

La ruta base utilizada en desarrollo es:

```text
http://localhost:8080/formulario_1/backend/routes
```

| Recurso | Endpoint | Métodos |
|---|---|---|
| Personas | `/persona.php` | `GET`, `POST`, `PUT`, `DELETE` |
| Postulaciones | `/postulacion.php` | `GET`, `POST`, `PUT`, `DELETE` |
| Documentos | `/documento.php` | `GET`, `POST`, `PUT`, `DELETE` |
| Regiones | `/region.php` | `GET`, `POST`, `PUT`, `DELETE` |
| Provincias | `/provincia.php` | `GET`, `POST`, `PUT`, `DELETE` |
| Comunas | `/comuna.php` | `GET`, `POST`, `PUT`, `DELETE` |
| Niveles educacionales | `/nivelEducacional.php` | `GET`, `POST`, `PUT`, `DELETE` |
| Profesiones | `/profesion.php` | `GET`, `POST`, `PUT`, `DELETE` |
| Categorías documentales | `/categoriaDocumento.php` | `GET`, `POST`, `PUT`, `DELETE` |
| Catálogos agrupados | `/data.php` | `GET` |

### Consultas frecuentes

```http
GET /backend/routes/persona.php?rut=12345678-9
GET /backend/routes/persona.php?id=1
GET /backend/routes/postulacion.php?personaid=1
GET /backend/routes/provincia.php?regionid=8
GET /backend/routes/comuna.php?provinciaid=81
GET /backend/routes/profesion.php?nivel_eid=3
GET /backend/routes/data.php?action=regiones
GET /backend/routes/data.php?action=provincias&regionid=8
GET /backend/routes/data.php?action=comunas&provinciaid=81
```

Los endpoints aceptan y devuelven JSON, salvo la creación de postulaciones con documentos, que utiliza `multipart/form-data`.

## Endpoints de integración y respaldo

Los endpoints auxiliares se encuentran en `backend/API/`.

| Archivo | Finalidad |
|---|---|
| `estado.php` | Verificar base de datos, directorio de archivos y capacidades del origen |
| `exportar_bd.php` | Exportar tablas permitidas en formato JSON |
| `importar_bdd.php` | Importar registros mediante una operación transaccional |
| `descargar.php` | Descargar un documento individual |
| `descargar_rango.php` | Generar un ZIP para un rango de documentos |
| `descargar_todo.php` | Generar un ZIP completo para respaldo o migración |
| `descargafinal.php` | Punto de entrada unificado mediante `DescargaService` |

Estos endpoints utilizan tokens. En una instalación nueva deben configurarse mediante variables de entorno y reemplazarse los valores de desarrollo que permanezcan escritos directamente en el código.

Ejemplo conceptual:

```bash
curl -H "X-Export-Token: TOKEN_SEGURO" \
  "http://localhost:8080/formulario_1/backend/API/exportar_bd.php?tablas=persona,postulacion"
```

## Validaciones implementadas

### Datos

- RUT chileno mediante módulo 11.
- Normalización del RUT antes de buscar o guardar.
- Correo mediante `FILTER_VALIDATE_EMAIL`.
- Validación de nombres y campos requeridos.
- Valores permitidos para disponibilidad y horario.
- Año de egreso dentro de un rango válido.
- Existencia de referencias antes de crear una postulación.

### Persistencia

- Consultas preparadas para operaciones parametrizadas.
- Transacciones en procesos que modifican varias entidades.
- Claves foráneas en MySQL.
- RUT único en `persona`.
- Eliminación lógica en las entidades principales.
- Índices simples y compuestos para consultas habituales.

### Archivos

- Tamaño máximo configurable, con valor de desarrollo de 20 MB.
- Lista de extensiones permitidas.
- Nombres físicos únicos.
- Verificación de existencia y lectura durante las descargas.
- Restricción de rutas al directorio permitido.
- Sanitización del nombre entregado al usuario.
- Manifiestos para descargas múltiples.

## Documentación incluida

La carpeta `guias/` contiene material complementario:

| Documento | Contenido |
|---|---|
| `API_DOCUMENTATION.md` | Referencia de endpoints y ejemplos |
| `ENDPOINTS_REFERENCE.md` | Resumen operativo de rutas |
| `FLUJO_COMPLETO_APP.md` | Flujo general de la aplicación |
| `FLUJO_BUSQUEDA_RUT_FINAL.md` | Recuperación de postulaciones anteriores |
| `FLUJO_CERTIFICADO_TITULO.md` | Manejo del certificado de título |
| `FLUJO_DATOS_NORMALIZADO.md` | Relación entre datos y entidades |
| `GUIA_CRUD_ENTIDADES.md` | Operaciones CRUD por recurso |
| `PATRON_MODELOS.md` | Organización de los modelos PHP |
| `TESTING_VALIDATION_COMPLETE.md` | Registro de validaciones ejecutadas durante el desarrollo |

Algunas guías reflejan etapas anteriores del proyecto. Para confirmar una ruta o comportamiento debe priorizarse el código actual.

## Seguridad y privacidad

Este sistema procesa información personal y documentos laborales. Para trabajar con el repositorio:

- no subir `.env`;
- no publicar archivos reales de `uploads/`;
- no almacenar respaldos con datos personales en Git;
- sustituir los tokens utilizados durante el desarrollo;
- restringir CORS a los dominios autorizados;
- desactivar `APP_DEBUG` fuera del entorno local;
- evitar registrar RUT, correo, teléfono, dirección o cuerpos completos de formularios;
- aplicar HTTPS en producción;
- limitar el acceso a los endpoints de exportación, importación y descarga;
- definir una política de conservación y eliminación de documentos.

El archivo `.gitignore` ya excluye `.env`, logs, cache y nuevos archivos de `uploads/`. Si esos elementos fueron agregados anteriormente al historial, deben retirarse también del índice de Git.

## Limitaciones conocidas

- La URL de la API está escrita directamente en dos archivos del frontend.
- El repositorio no incluye un `.env.example` listo para copiar.
- No existe un instalador automático para cargar todos los catálogos territoriales.
- `seed_data.sql` utiliza una versión anterior del esquema de profesiones.
- La validación backend de archivos se basa en tamaño y extensión; falta reforzarla mediante verificación MIME real.
- El token del formulario valida formato y antigüedad, pero no equivale a una protección CSRF asociada a sesión.
- La reutilización de documentos conserva referencias al mismo archivo físico; la eliminación debe considerar cuántos registros utilizan esa ruta.
- Algunos endpoints conservan tokens o direcciones de desarrollo escritos directamente en el código.
- Los logs de depuración deben reducirse antes de procesar datos reales.
- El proyecto no incluye una suite automatizada ejecutable desde una única orden.

Estas observaciones forman parte de la deuda técnica identificada para una futura versión de producción.

## Mejoras recomendadas

1. Centralizar todas las URL y tokens en configuración.
2. Incorporar `.env.example` sin credenciales.
3. Crear un instalador o migraciones versionadas para la base de datos.
4. Corregir y unificar los datos iniciales.
5. Agregar validación MIME mediante `finfo`.
6. Implementar CSRF vinculado a sesión.
7. Incorporar autenticación y autorización para operaciones administrativas.
8. Separar los documentos por postulación o implementar conteo de referencias.
9. Estandarizar logs sin información personal.
10. Agregar pruebas automatizadas de modelos, controladores y endpoints.

## Uso académico

Este repositorio documenta el desarrollo de una solución realizada durante una práctica profesional. Su estructura permite evidenciar trabajo en:

- modelado relacional;
- MySQL e integridad referencial;
- frontend dinámico;
- validación de formularios;
- APIs REST en PHP;
- manejo de archivos;
- transacciones;
- reutilización de antecedentes;
- exportación e importación de información;
- preparación de integraciones entre sistemas.

## Licencia

El repositorio no declara actualmente una licencia de software. Su uso, modificación o redistribución debe acordarse con el propietario del proyecto y con la institución para la cual fue desarrollado.
