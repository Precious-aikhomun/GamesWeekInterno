<?php require_once __DIR__ . '/includes/config.php'; ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars(SITE_TITLE ?? 'Game Week 2027', ENT_QUOTES, 'UTF-8') ?></title>

  <!-- CSS críticos y de estructura principal -->
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="css/header.css">
  <link rel="stylesheet" href="css/torneos.css">
  <link rel="stylesheet" href="css/actividades.css">

  <!-- CSS de secciones inferiores y modales (carga diferida) -->
  <link rel="stylesheet" href="css/programa.css" media="print" onload="this.media='all'">
  <link rel="stylesheet" href="css/ponentes.css" media="print" onload="this.media='all'">
  <link rel="stylesheet" href="css/como_llegar.css" media="print" onload="this.media='all'">
  <link rel="stylesheet" href="css/modals.css" media="print" onload="this.media='all'">
  <link rel="stylesheet" href="css/footer.css" media="print" onload="this.media='all'">
  <link rel="stylesheet" href="css/cookies.css" media="print" onload="this.media='all'">
</head>
<body>
  <?php include __DIR__ . '/includes/header.php'; ?>

  <main>
    <?php include __DIR__ . '/sections/inicio.php'; ?>
    <?php include __DIR__ . '/sections/actividades.php'; ?>
    <?php include __DIR__ . '/sections/ponentes.php'; ?>
    <?php include __DIR__ . '/sections/como-llegar.php'; ?>
  </main>

  <?php include __DIR__ . '/includes/footer.php'; ?>
  <?php include __DIR__ . '/includes/modals.php'; ?>
  <?php include __DIR__ . '/includes/cookies.php'; ?>

  <script src="js/header.js" defer></script>
  <script src="js/main.js" defer></script>
  <script src="js/api.js" defer></script>
  <script src="js/auth.js" defer></script>
  <script src="js/cookies.js" defer></script>
  <script src="js/inscripcion-modal.js" defer></script>
  <script src="js/mis-inscripciones.js" defer></script>
  <script src="js/perfil.js" defer></script>
  <script src="js/actividades.js" defer></script>
  <script src="js/programa.js" defer></script>
</body>
</html>