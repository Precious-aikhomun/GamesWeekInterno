<?php
declare(strict_types=1);

// includes/config.local.php (copia de config.local.example.php)
// Este archivo está en .gitignore: NO lo subas al repositorio.

define('DB_HOST', 'localhost');
define('DB_USER', 'cambia_este_usuario');
define('DB_PASS', 'cambia_esta_contraseña');

// Opcional: descomenta si en tu entorno los esquemas tienen otro nombre
// define('DB_NAME_USUARIOS', 'gw_usuarios');
// define('DB_NAME_PROGRAMA', 'gw_programa');
// define('DB_NAME_OPERACIONES', 'gw_operaciones');

// =========================================================================
// CAPTACIÓN QR AISLADA (4ª BD independiente + ruta puente /qr + mini-panel)
// =========================================================================
// Usa un usuario MySQL exclusivo con permisos únicamente SELECT, INSERT sobre gw_captacion.
// define('DB_CAPTACION_HOST', 'localhost');
// define('DB_CAPTACION_NAME', 'gw_captacion');
// define('DB_CAPTACION_USER', 'gw_qr_user');
// define('DB_CAPTACION_PASS', 'cambia_esta_clave_qr');

// Destino de la ruta puente /qr (redirección temporal 302):
// - Fase 1 (captación previa): '/registro-qr/' (valor por defecto si se deja comentado)
// - Fase 2 (lanzamiento oficial): 'https://tudominio-definitivo.es/'
// define('QR_REDIRECT_TARGET', '/registro-qr/');

// Acceso al mini-panel privado de Marketing (/registro-qr/panel/):
// Si no se definen ambos valores, el panel permanece bloqueado por seguridad.
// Genera el hash ejecutando en PHP:
//   php -r "echo password_hash('TU_CLAVE_SEGURA', PASSWORD_DEFAULT) . PHP_EOL;"
// define('QR_PANEL_USER', 'marketing');
// define('QR_PANEL_PASS_HASH', '$2y$10$reemplaza_esto_por_un_hash_real_generado_con_password_hash');
