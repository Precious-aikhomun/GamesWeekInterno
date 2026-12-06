<?php
declare(strict_types=1);

if (!defined('GW_APP')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

// includes/layout_scripts.php
$escBaseUrl = e($baseUrl ?? '');

$commonScripts = [
    'js/header.js',
    'js/api.js',
    'js/auth.js',
    'js/cookies.js',
    'js/inscripcion-modal.js',
    'js/mis-inscripciones.js',
    'js/perfil.js',
];

$extraScriptsList = is_array($extraScripts ?? null) ? $extraScripts : [];
?>
<?php foreach ($commonScripts as $scriptPath): ?>
  <script src="<?= $escBaseUrl ?>/<?= htmlspecialchars($scriptPath, ENT_QUOTES, 'UTF-8') ?>" defer></script>
<?php endforeach; ?>
<?php foreach ($extraScriptsList as $scriptPath): ?>
  <script src="<?= $escBaseUrl ?>/<?= htmlspecialchars((string) $scriptPath, ENT_QUOTES, 'UTF-8') ?>" defer></script>
<?php endforeach; ?>
