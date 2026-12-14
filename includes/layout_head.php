<?php
declare(strict_types=1);

if (!defined('GW_APP')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

// includes/layout_head.php
enviarCabecerasSeguridad(false);
iniciarSesionSegura();

$rawBaseUrl   = (string) ($baseUrl ?? '');
$escBaseUrl   = e($rawBaseUrl);
$escTitle     = e((string) ($pageTitle ?? (SITE_TITLE ?? 'Gaming Week by CCC 2027')));
$escCsrf      = e(getCsrfToken());
$preloadFonts = [
    'assets/fonts/Barlow/BarlowCondensed-ExtraBold.ttf',
    'assets/fonts/Barlow/Barlow-Regular.ttf',
];
$preloadImgPath = is_string($preloadImage ?? null) && $preloadImage !== '' ? $preloadImage : null;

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
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="gw-base-url" content="<?= $escBaseUrl ?>">
  <meta name="csrf-token" content="<?= $escCsrf ?>">
  <title><?= $escTitle ?></title>

<?php foreach ($preloadFonts as $fontPath): ?>
  <link rel="preload" as="font" type="font/ttf" crossorigin href="<?= e(assetUrl($rawBaseUrl, $fontPath)) ?>">
<?php endforeach; ?>
<?php if ($preloadImgPath !== null): ?>
  <link rel="preload" as="image" href="<?= e(assetUrl($rawBaseUrl, $preloadImgPath)) ?>" fetchpriority="high">
<?php endif; ?>
<?php foreach ($commonStyles as $stylePath): ?>
  <link rel="stylesheet" href="<?= e(assetUrl($rawBaseUrl, $stylePath)) ?>">
<?php endforeach; ?>
<?php foreach ($extraStylesList as $stylePath): ?>
  <link rel="stylesheet" href="<?= e(assetUrl($rawBaseUrl, (string) $stylePath)) ?>">
<?php endforeach; ?>
</head>
