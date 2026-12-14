<?php
declare(strict_types=1);

define('GW_APP', true);
require_once __DIR__ . '/../includes/config.php';

$pageTitle    = 'Política de Privacidad · ' . (SITE_TITLE ?? 'Gaming Week by CCC 2027');
$extraStyles  = ['css/legal.css'];
$extraScripts = [];

include __DIR__ . '/../includes/layout_head.php';
?>
<body>
  <?php include __DIR__ . '/../includes/header.php'; ?>
  <main id="contenido-principal" class="avisoLegal">
    <a class="legal-back-link" href="<?= e($baseUrl ?? '') ?>/#inicio"><span aria-hidden="true">←</span> Volver a Gaming Week by CCC</a>
<?php include __DIR__ . '/../includes/privacidad_contenido.php'; ?>
  </main>
  <?php include __DIR__ . '/../includes/footer.php'; ?>
  <?php include __DIR__ . '/../includes/modals.php'; ?>
  <?php include __DIR__ . '/../includes/cookies.php'; ?>
  <?php include __DIR__ . '/../includes/layout_scripts.php'; ?>
</body>
</html>
