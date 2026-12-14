<?php
declare(strict_types=1);

// registro-qr/privacidad.php
// Política de privacidad aislada para el flujo QR (sin navegación a la landing en desarrollo).

define('GW_APP', true);
require_once __DIR__ . '/../includes/db_captacion.php';

enviarCabecerasSeguridad(false);
header('X-Robots-Tag: noindex, nofollow');

$rawBaseUrl = (string) ($baseUrl ?? '');
$origen     = normalizarOrigenQr(isset($_GET['origen']) && is_string($_GET['origen']) ? $_GET['origen'] : null);
$volverHref = './' . ($origen !== null ? '?origen=' . rawurlencode($origen) : '');
$pageTitle  = 'Política de Privacidad · ' . (defined('SITE_TITLE') ? SITE_TITLE : 'Gaming Week by CCC 2027');
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($pageTitle) ?></title>
  <link rel="preload" as="font" type="font/ttf" crossorigin href="<?= e(assetUrl($rawBaseUrl, 'assets/fonts/Barlow/BarlowCondensed-ExtraBold.ttf')) ?>">
  <link rel="preload" as="font" type="font/ttf" crossorigin href="<?= e(assetUrl($rawBaseUrl, 'assets/fonts/Barlow/Barlow-Regular.ttf')) ?>">
  <link rel="stylesheet" href="<?= e(assetUrl($rawBaseUrl, 'css/style.css')) ?>">
  <link rel="stylesheet" href="<?= e(assetUrl($rawBaseUrl, 'css/legal.css')) ?>">
  <link rel="stylesheet" href="<?= e(assetUrl($rawBaseUrl, 'css/registro-qr.css')) ?>">
</head>
<body class="qr-page">
  <header class="qr-topbar">
    <div class="qr-topbar-inner">
      <div class="brand" aria-label="Gaming Week by CCC 2027">
        <img src="<?= e(assetUrl($rawBaseUrl, 'assets/img/logo.png')) ?>" alt="Gaming Week by CCC" width="144" height="30">
      </div>
      <span class="qr-event-pill d">11–15 Ene 2027 · CCC Madrid</span>
    </div>
  </header>

  <main id="contenido-principal" class="avisoLegal qr-legal-card">
    <a class="legal-back-link" href="<?= e($volverHref) ?>"><span aria-hidden="true">←</span> Volver al registro</a>
<?php include __DIR__ . '/../includes/privacidad_contenido.php'; ?>
  </main>

  <footer class="qr-footer">
    <p>© 2027 Gaming Week by CCC · Centro de Formación Profesional CCC (Madrid)</p>
  </footer>
</body>
</html>
