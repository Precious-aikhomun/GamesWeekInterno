<?php
declare(strict_types=1);

if (!defined('GW_APP')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

// includes/layout_head.php
enviarCabecerasSeguridad(false);
iniciarSesionSegura();

$escBaseUrl = e($baseUrl ?? '');
$escTitle   = e((string) ($pageTitle ?? (SITE_TITLE ?? 'Game Week 2027')));
$escCsrf    = e(getCsrfToken());

$commonStyles = [
    'css/style.css',
    'css/header.css',
    'css/modals.css',
    'css/footer.css',
    'css/cookies.css',
];

$extraStylesList = is_array($extraStyles ?? null) ? $extraStyles : [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="gw-base-url" content="<?= $escBaseUrl ?>">
  <meta name="csrf-token" content="<?= $escCsrf ?>">
  <title><?= $escTitle ?></title>

<?php foreach ($commonStyles as $stylePath): ?>
  <link rel="stylesheet" href="<?= $escBaseUrl ?>/<?= e($stylePath) ?>">
<?php endforeach; ?>
<?php foreach ($extraStylesList as $stylePath): ?>
  <link rel="stylesheet" href="<?= $escBaseUrl ?>/<?= e((string) $stylePath) ?>">
<?php endforeach; ?>
</head>
