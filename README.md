# Gaming Week by CCC 2027

Portal web y sistema de gestión de programa, aforo, inscripciones, lista de espera y torneos para el evento **Gaming Week by CCC 2027** (TFG de Desarrollo de Aplicaciones Web).

## Funcionalidades principales

- **Portada y catálogo del evento:** cuenta atrás en tiempo real hasta el inicio (`EVENT_START` en `includes/config.php`), sección de actividades filtrable por temática y tipo, programa por días con pestañas y vista adaptada a móvil, ficha de ponentes y sección **Cómo llegar** con mapa de la sede.
- **Autenticación y gestión de perfil:** registro, inicio y cierre de sesión, edición de datos personales y contraseña, y baja definitiva de cuenta con limpieza de registros en `gw_operaciones` y promoción automática de lista de espera.
- **Inscripciones, aforo y torneos:** reserva y cancelación transaccional (`FOR UPDATE`) con código de acceso único (`GW-XX-XXXXXX`), lista de espera con promoción FIFO automática al liberar plazas, verificación de edad mínima **PEGI**, requerimiento de *nickname* (y nombre de equipo en torneos 5v5), consulta de cuadros de torneos y estado de check-in.
- **Privacidad y cookies (RGPD):** banner de consentimiento y panel de preferencias persistido en `localStorage`, carga condicional del iframe de Google Maps solo tras aceptación y páginas legales (`legal/avisoLegal.php` y `legal/privacidad.php`).
- **UX/UI, accesibilidad y rendimiento:** sistema visual modular con tokens CSS y contraste WCAG, *focus trap* y cierre con `Escape` en modales, pestañas con roles ARIA, *scrollspy* en la navegación (`js/header.js`), tipografías locales `Barlow` / `Barlow Condensed` precargadas y *cache-busting* automático mediante `assetUrl()` (`?v=mtime`).

## Stack tecnológico

- **Backend:** PHP 8.1+ nativo (`declare(strict_types=1);`), PDO con sentencias preparadas nativas (`ATTR_EMULATE_PREPARES => false`).
- **Base de datos:** MySQL 8.0+ / MariaDB (3 esquemas separados por dominio: `gw_usuarios`, `gw_programa`, `gw_operaciones`).
- **Frontend:** HTML5, CSS3 modular (`css/*.css`) y JavaScript Vanilla (`js/*.js`).

## Requisitos previos

- **PHP 8.1 o superior** con las extensiones:
  - `pdo_mysql`
  - `mbstring`
- **MySQL 8.0+ o MariaDB** compatible con `json`, `utf8mb4` y claves foráneas InnoDB entre esquemas en la misma instancia.
- **Servidor web Apache** (con `mod_headers`, `mod_deflate` y `mod_expires` recomendados) o servidor embebido de PHP exclusivamente para desarrollo local.

## Puesta en marcha local

1. **Configurar credenciales locales:**
   Copia `includes/config.local.example.php` a `includes/config.local.php` (ignorado por Git) y define `DB_HOST`, `DB_USER` y `DB_PASS`, o exporta las variables de entorno `GW_DB_HOST`, `GW_DB_USER` y `GW_DB_PASS`.
   Opcionalmente puedes personalizar los nombres de los tres esquemas con `DB_NAME_USUARIOS`, `DB_NAME_PROGRAMA` y `DB_NAME_OPERACIONES` (o mediante las variables `GW_DB_USUARIOS`, `GW_DB_PROGRAMA` y `GW_DB_OPERACIONES`).

   > `DB_USER` y `DB_PASS` son obligatorias: si no se definen en `includes/config.local.php` o por entorno, `includes/db.php` detendrá la petición con HTTP `500`.

2. **Inicializar la estructura de las bases de datos:**
   Desde la carpeta `sql/`, ejecuta el script maestro `init.sql`. Este script crea los tres esquemas vacíos, todas sus tablas, índices y las claves foráneas inter-esquema (sin datos ficticios):

   - **Bash / CMD:**
     ```bash
     cd sql
     mysql -u root -p < init.sql
     ```
   - **PowerShell (Windows):**
     ```powershell
     cd sql
     Get-Content init.sql | mysql -u root -p
     ```

3. **Cargar datos de demostración (opcional, solo desarrollo):**
   Si ejecutas únicamente `init.sql`, las tablas estarán vacías y las secciones dinámicas (actividades, programa, torneos y ponentes) no mostrarán contenido. Para poblar el entorno local con datos de prueba completos (salas, videojuegos, ponentes, actividades, torneos, inscripciones y 3 usuarios ficticios), ejecuta después `seed_demo.sql`:

   - **Bash / CMD:**
     ```bash
     mysql -u root -p < seed_demo.sql
     ```
   - **PowerShell (Windows):**
     ```powershell
     Get-Content seed_demo.sql | mysql -u root -p
     ```

   > **Solo para desarrollo/demo:** no ejecutes `seed_demo.sql` en producción. Incluye tres cuentas ficticias (`admin@gamingweek.es`, `laura.gomez@alumno.es` y `david.ruiz@alumno.es`) cuya contraseña común es `Demo2027!`.

4. **Arrancar en desarrollo:**
   - **Apache (Laragon/XAMPP):** apunta el `DocumentRoot` a la raíz del proyecto o accede a su carpeta desde el navegador.
   - **Servidor embebido de PHP (solo local):**
     ```bash
     php -S localhost:8000
     ```
     Ten en cuenta que `php -S` ignora los archivos `.htaccess` (no aplica caché/compresión ni bloquea el acceso directo a `sql/`), por lo que no debe exponerse fuera de `localhost`.

## Arquitectura de bases de datos

Los tres esquemas conviven en la misma instancia MySQL y están enlazados mediante claves foráneas inter-esquema en `sql/init.sql`:

- **`gw_usuarios`:** `usuarios` (perfil y credenciales) e `intentos_acceso` (registro de tasa de intentos de login, registro, edición de perfil y baja).
- **`gw_programa`:** `salas`, `videojuegos`, `ponentes`, `actividades` y `actividad_ponentes`.
- **`gw_operaciones`:** `inscripciones`, `asistencias`, `torneos_detalle` y `torneo_partidas`.

Relaciones principales entre esquemas:
- `gw_operaciones.inscripciones.usuario_id` → `gw_usuarios.usuarios.id` (`ON DELETE CASCADE`)
- `gw_operaciones.inscripciones.actividad_id` → `gw_programa.actividades.id` (`ON DELETE CASCADE`)
- `gw_operaciones.asistencias.usuario_id` → `gw_usuarios.usuarios.id` (`ON DELETE CASCADE`)
- `gw_operaciones.asistencias.actividad_id` → `gw_programa.actividades.id` (`ON DELETE SET NULL`)
- `gw_operaciones.torneos_detalle.actividad_id` → `gw_programa.actividades.id` (`ON DELETE CASCADE`)
- `gw_operaciones.torneos_detalle.videojuego_id` → `gw_programa.videojuegos.id` (`ON DELETE RESTRICT`)

## API JSON

Todos los endpoints viven en `api/` y devuelven respuestas JSON uniformes (`includes/http.php`):

| Endpoint | Método | Seguridad | Descripción |
| --- | --- | --- | --- |
| `api/actividades.php` | `GET` | Sesión opcional | Lista actividades, ocupación, ponentes, partidas de torneos e inscripción del usuario. Soporta filtros (`tipo`, `fecha`, `tematica`, `sala_id`) y caché HTTP/`ETag` (`304`) para peticiones anónimas. |
| `api/auth.php` | `GET` / `POST` | CSRF en `POST` | Gestiona autenticación mediante `action`: `status` (`GET`), `login`, `register`, `update_profile`, `delete_account` y `logout` (`POST`). |
| `api/inscripcion.php` | `POST` | Sesión + CSRF | Inscribe al usuario en una actividad o torneo (`actividad_id`, `nickname`, `nombre_equipo`), valida PEGI y asigna plaza confirmada o lista de espera. |
| `api/cancelar_inscripcion.php` | `POST` | Sesión + CSRF | Cancela una inscripción (`inscripcion_id` o `actividad_id`), limpia cruces pendientes de torneo y promueve al siguiente en lista de espera. |
| `api/mis_inscripciones.php` | `GET` | Sesión | Devuelve las inscripciones activas del usuario (o también canceladas con `?incluir_canceladas=1`), su posición en cola y estado de check-in. |

## Seguridad y endurecimiento

- **Protección CSRF y origen:** todas las operaciones `POST` validan `Content-Type: application/json`, coincidencia de `Origin`/`Referer` con `Host` y token `X-CSRF-Token` rotado en autenticación.
- **Sesiones seguras:** cookies `HttpOnly` y `SameSite=Lax` (`Secure` en HTTPS), `session.use_strict_mode = 1` y caducidad por inactividad de 2 horas (`SESSION_IDLE_TIMEOUT = 7200`).
- **Contraseñas y fuerza bruta:** hashing con `Argon2id` (o `bcrypt` como respaldo), política mínima de 8 caracteres combinando letras y números/símbolos sin claves triviales, y limitación por IP/cuenta en `gw_usuarios.intentos_acceso`.
- **Cabeceras HTTP y acceso a archivos:** `Content-Security-Policy` diferenciada para vistas HTML y API, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, `Strict-Transport-Security` en HTTPS, guarda `GW_APP` en scripts PHP internos y reglas `.htaccess` que deniegan el acceso directo a `includes/`, `sections/`, `sql/` y ficheros `.sql`/`.bak`/`.log`.

## Estructura del proyecto

- `index.php`: página principal del evento.
- `api/`: endpoints JSON (`auth.php`, `actividades.php`, `inscripcion.php`, `cancelar_inscripcion.php`, `mis_inscripciones.php`).
- `includes/`:
  - Configuración y núcleo backend: `config.php`, `config.local.example.php`, `db.php`, `db_helpers.php`, `http.php`, `security.php`.
  - Parciales HTML compartidos: `layout_head.php`, `layout_scripts.php`, `header.php`, `footer.php`, `modals.php`, `cookies.php`.
  - `.htaccess` de bloqueo directo.
- `sections/`: secciones modulares de portada (`inicio.php`, `actividades.php`, `programa.php`, `torneos.php`, `ponentes.php`, `como-llegar.php`) y `.htaccess` de bloqueo directo.
- `legal/`: páginas legales (`avisoLegal.php`, `privacidad.php`).
- `css/`, `js/`, `assets/`: hojas de estilo modulares, scripts cliente Vanilla JS, fuentes locales `Barlow` y recursos gráficos optimizados (`.webp` / `.png`).
- `sql/`: esquemas DDL puros (`gw_usuarios.sql`, `gw_programa.sql`, `gw_operaciones.sql`), script maestro `init.sql`, datos de demostración `seed_demo.sql` y `.htaccess` de bloqueo directo.
- `.htaccess`, `.editorconfig`, `.gitignore`: reglas de servidor Apache, formato de código y exclusiones de Git.
