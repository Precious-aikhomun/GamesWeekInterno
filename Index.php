<?php require_once __DIR__ . '/includes/config.php'; ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars(SITE_TITLE ?? 'Game Week 2027', ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&family=Barlow:wght@400;500;600;700&display=swap" rel="stylesheet">

  <!-- CSS críticos y de estructura principal -->
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="css/header.css">
  <link rel="stylesheet" href="css/actividades.css">
  <link rel="stylesheet" href="css/programa.css">
  <link rel="stylesheet" href="css/torneos.css">
  <link rel="stylesheet" href="css/ponentes.css">
  <link rel="stylesheet" href="css/como_llegar.css">
  <link rel="stylesheet" href="css/modals.css">
  <link rel="stylesheet" href="css/footer.css">
  <link rel="stylesheet" href="css/cookies.css">
</head>
<body>
  <?php include 'includes/header.php'; ?>
  <?php include 'sections/inicio.php'; ?>
  <?php include 'sections/actividades.php'; ?>
  <?php include 'sections/programa.php'; ?>
  <?php include 'sections/ponentes.php'; ?>
  <?php include 'sections/como-llegar.php'; ?>
  <?php include 'sections/torneos.php'; ?>
  <?php include 'includes/footer.php'; ?>
  <?php include 'includes/modals.php'; ?>
  <?php include 'includes/cookies.php'; ?>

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
