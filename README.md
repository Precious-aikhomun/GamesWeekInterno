# Game Week 2027 · CCC Madrid

Portal web y sistema de gestión de programa, aforo, inscripciones, lista de espera y torneos para el evento **Game Week 2027** (TFG de Desarrollo de Aplicaciones Web).

## Stack tecnológico

- **Backend:** PHP 8.1+ nativo (`declare(strict_types=1);`), PDO con sentencias preparadas nativas (`ATTR_EMULATE_PREPARES => false`).
- **Base de datos:** MySQL 8.0+ / MariaDB (3 esquemas: `gw_usuarios`, `gw_programa`, `gw_operaciones`).
- **Frontend:** HTML5, CSS3 modular (`css/*.css`) y JavaScript Vanilla (`js/*.js`).

## Requisitos previos

- PHP 8.1 o superior con las extensiones:
  - `pdo_mysql`
  - `mbstring`
  - `gd` (opcional, para optimización de imágenes)
- Servidor MySQL 8.0+ y servidor web Apache (con `mod_headers`, `mod_deflate`, `mod_expires`) o servidor embebido de PHP para desarrollo.

## Puesta en marcha local

1. **Configurar credenciales locales:**
   Copia `includes/config.local.example.php` a `includes/config.local.php` (ignorado por Git) y define tus credenciales de MySQL (`DB_HOST`, `DB_USER`, `DB_PASS`), o exporta las variables de entorno `GW_DB_HOST`, `GW_DB_USER` y `GW_DB_PASS`.

2. **Inicializar las bases de datos:**
   Desde la carpeta `sql/`, ejecuta el script maestro:
   ```bash
   cd sql
   mysql -u root -p < init.sql
   ```

3. **Arrancar en desarrollo:**
   Si usas Apache (Laragon/XAMPP), apunta el `DocumentRoot` a la raíz del proyecto o accede a su carpeta. Con PHP embebido:
   ```bash
   php -S localhost:8000
   ```

## Estructura del proyecto

- `index.php`: página principal del evento.
- `api/`: endpoints JSON (`auth.php`, `actividades.php`, `inscripcion.php`, `cancelar_inscripcion.php`, `mis_inscripciones.php`).
- `includes/`: configuración, seguridad/CSRF, utilidades HTTP, helpers de dominio y conexión PDO, además de parciales HTML (`header.php`, `footer.php`, `modals.php`, `cookies.php`, `layout_head.php`, `layout_scripts.php`).
- `sections/`: secciones modulares de la portada.
- `legal/`: páginas legales (`avisoLegal.php`, `privacidad.php`).
- `css/`, `js/`, `assets/`: hojas de estilo, scripts cliente y recursos estáticos optimizados.
- `sql/`: esquemas SQL individuales y script maestro `init.sql`.
