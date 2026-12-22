# CRM Educativo — Gestión integral de un centro de estudios

Aplicación web desarrollada en **PHP 8.3 y MySQL** para gestionar usuarios, profesores, alumnos, cursos, asignaturas, matrículas, evaluaciones y calificaciones. Incluye control de acceso por roles, seguimiento de cambios de notas y generación de boletines académicos en PDF.

## Tecnologías

- PHP 8.3, arquitectura MVC con capas de **Controllers, Services y Repositories**.
- MySQL (tablas InnoDB, claves foráneas y consultas preparadas con PDO).
- HTML, CSS y Bootstrap 5 para la interfaz.
- Composer y carga automática PSR-4 (`App\\` → `src/`).
- `vlucas/phpdotenv` para configuración y `dompdf/dompdf` para generar PDF.

## Requisitos

- PHP **8.3** y Composer 2.
- MySQL y un servidor web compatible con PHP (por ejemplo, Apache en WAMP).
- Extensiones PHP necesarias para MySQL/PDO y para las dependencias de Composer. Comprueba los requisitos exactos con `composer check-platform-reqs` tras instalar.
- HTTPS y configuración segura del servidor para un eventual despliegue público.

## Instalación en desarrollo

Ejecuta estos pasos desde la **raíz del proyecto**:

1. Descarga o clona el repositorio.
2. Instala las dependencias:

   ```bash
   composer install
   ```

3. Crea la base de datos importando **`database/database.sql`** con phpMyAdmin o el cliente MySQL. Este archivo contiene la creación de la base `gestion_centro_estudios` y sus tablas.
4. Crea un archivo **`.env` en la raíz**, tomando como referencia el apartado siguiente.
5. Genera el primer administrador desde una terminal:

   ```bash
   php scripts/crearAdministradorInicial.php
   ```

   Este script solo se puede ejecutar por CLI y comprueba que la tabla `usuarios` esté vacía. **Debe ejecutarse antes de crear cualquier otra cuenta.**
6. Configura el servidor web con **`public/` como raíz pública**, o inicia el servidor de desarrollo de PHP desde la raíz:

   ```bash
   php -S localhost:8000 -t public
   ```

7. En el caso del servidor integrado, abre **http://localhost:8000/index.php?page=login** e inicia sesión con la cuenta administrativa inicial.

> El servidor integrado de PHP es solo para desarrollo. En Apache puedes crear un host virtual cuyo `DocumentRoot` apunte al directorio `public/`. No publiques la raíz del proyecto: `.env`, `src/`, `database/`, `scripts/` y `vendor/` deben permanecer fuera del alcance web.

## Variables de entorno

Ejemplo de `.env` local (sustituye los valores de ejemplo por credenciales propias):

```dotenv
APP_ENV=local
DB_HOST=localhost
DB_NAME=gestion_centro_estudios
DB_USER=root
DB_PASSWORD=""

ADMIN_INICIAL_USUARIO=admin
ADMIN_INICIAL_EMAIL=admin@example.test
ADMIN_INICIAL_PASSWORD="CAMBIAR_POR_UNA_CONTRASENA_SEGURA"
```

En producción utiliza `APP_ENV=production`, credenciales de base de datos específicas y HTTPS. No subas el `.env` al repositorio ni utilices el usuario `root` de MySQL en producción.

**Importante:** en el código actual, `DatabaseConnection` permite ciertos valores predeterminados únicamente cuando `APP_ENV=local`. En producción exige configurar las variables `DB_*`.

## Perfiles y permisos

| Funcionalidad | Administrador | Profesor |
| --- | --- | --- |
| Gestionar usuarios y contraseñas de otras cuentas | Sí | No |
| Consultar y modificar su propio perfil | Mediante la gestión de usuarios | Sí |
| Gestionar profesores, alumnos, cursos, asignaturas, matrículas y evaluaciones | Sí | No desde las pantallas administrativas |
| Consultar y registrar calificaciones | Sí | Solo en las combinaciones de curso/asignatura autorizadas |
| Generar boletines de matrícula en PDF | Sí | No |

Los permisos se comprueban en el servidor; ocultar una pestaña no es una medida de autorización por sí misma.

## Funcionalidades principales

- Inicio y cierre de sesión; recuperación de rol y estado activo del usuario desde la base de datos.
- Dashboard con pestañas según el rol: administración de los módulos o **Mi perfil** y **Notas**.
- Gestión de usuarios, cambio de contraseña, roles y bajas lógicas.
- Gestión de profesores, vinculación opcional con cuentas de acceso y asignación a cursos y asignaturas.
- Gestión de alumnos, cursos, asignaturas, matrículas y evaluaciones.
- Registro y edición de calificaciones de 0 a 10, con comprobación del contexto académico y permisos.
- Historial de modificaciones de calificaciones en `calificaciones_auditoria`.
- Descarga de boletines académicos por matrícula en PDF. La versión más reciente permite un nombre de descarga con alumno, curso y año académico.

## Estructura del proyecto

```text
public/
  index.php                  # Punto de entrada y enrutamiento
src/
  controllers/              # Entrada HTTP y coordinación de vistas
  services/                 # Reglas de negocio y autorización
  repositories/             # Acceso a datos con PDO
  models/                   # Entidades y enumeraciones
  middlewares/              # Autenticación y CSRF
  exceptions/               # Excepciones específicas
  infraestructura/database/ # Conexión MySQL
views/                       # Plantillas PHP y parciales Bootstrap
  pdf/                      # Plantilla HTML del boletín
scripts/
  crearAdministradorInicial.php
database/
  database.sql
composer.json
composer.lock
README.md
.env                         # Configuración privada; no versionar
```

## Seguridad y validaciones

El proyecto incorpora contraseñas con `password_hash()` y `password_verify()`, sesiones PHP, regeneración del identificador tras login, cookies `HttpOnly`, token CSRF en formularios sensibles, consultas preparadas con PDO y mensajes de autenticación genéricos.

Para reducir intentos automatizados de login se limita el número de solicitudes por IP y ventana temporal. En operaciones sensibles se emplean transacciones, `SELECT ... FOR UPDATE`, controles de duplicados y rollback ante errores. La auditoría conserva el usuario que modifica la calificación sin sustituir al profesor responsable original.

Las excepciones inesperadas se registran mediante `error_log()` y deben mostrar una respuesta genérica al usuario. En producción asegúrate también de desactivar la visualización de errores en la configuración del servidor, disponer de logs privados y utilizar HTTPS.

## Comprobaciones recomendadas antes de entregar

1. Ejecutar `composer install` y `composer check-platform-reqs` en una instalación limpia.
2. Importar el esquema y crear el primer administrador.
3. Verificar inicio/cierre de sesión, permisos de administrador y profesor y cambio de contraseña.
4. Revisar altas, modificaciones, estados y navegación por pestañas.
5. Registrar/editar una calificación y confirmar el historial de auditoría.
6. Descargar y abrir un boletín PDF.
7. Comprobar que `.env`, scripts, código fuente y archivos SQL no son accesibles desde el navegador.

> Las pruebas funcionales realizadas durante el desarrollo no sustituyen una auditoría de seguridad independiente ni una validación de despliegue público.

## Estado y alcance

Proyecto educativo desarrollado sin framework PHP, siguiendo una separación de responsabilidades entre controladores, servicios y repositorios. El código está orientado a una instalación controlada; un despliegue real con datos personales requiere completar las comprobaciones del entorno, copias de seguridad y requisitos de protección de datos aplicables.
