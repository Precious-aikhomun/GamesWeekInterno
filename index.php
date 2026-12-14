<?php
declare(strict_types=1);

define('GW_APP', true);
require_once __DIR__ . '/includes/config.php';

$pageTitle    = SITE_TITLE ?? 'Gaming Week by CCC 2027';
$preloadImage = 'assets/img/gamer.webp';
$extraStyles  = [
    'css/actividades.css',
    'css/programa.css',
    'css/torneos.css',
    'css/ponentes.css',
    'css/como_llegar.css',
];
$extraScripts = [
    'js/main.js',
    'js/torneos.js',
    'js/actividades.js',
    'js/programa.js',
];

include __DIR__ . '/includes/layout_head.php';
?>
<body>
  <?php include __DIR__ . '/includes/header.php'; ?>
  <main id="contenido-principal">
    <?php include __DIR__ . '/sections/inicio.php'; ?>
    <?php include __DIR__ . '/sections/actividades.php'; ?>
    <?php include __DIR__ . '/sections/programa.php'; ?>
    <?php include __DIR__ . '/sections/torneos.php'; ?>
    <?php include __DIR__ . '/sections/ponentes.php'; ?>
    <?php include __DIR__ . '/sections/como-llegar.php'; ?>
  </main>
  <?php include __DIR__ . '/includes/footer.php'; ?>
  <?php include __DIR__ . '/includes/modals.php'; ?>
  <?php include __DIR__ . '/includes/cookies.php'; ?>

  <?php include __DIR__ . '/includes/layout_scripts.php'; ?>
</body>
</html>
