<?php
declare(strict_types=1);

// includes/layout_head.php
$escBaseUrl = htmlspecialchars($baseUrl ?? '', ENT_QUOTES, 'UTF-8');
$escTitle   = htmlspecialchars((string) ($pageTitle ?? (SITE_TITLE ?? 'Game Week 2027')), ENT_QUOTES, 'UTF-8');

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
  <title><?= $escTitle ?></title>

<?php foreach ($commonStyles as $stylePath): ?>
  <link rel="stylesheet" href="<?= $escBaseUrl ?>/<?= htmlspecialchars($stylePath, ENT_QUOTES, 'UTF-8') ?>">
<?php endforeach; ?>
<?php foreach ($extraStylesList as $stylePath): ?>
  <link rel="stylesheet" href="<?= $escBaseUrl ?>/<?= htmlspecialchars((string) $stylePath, ENT_QUOTES, 'UTF-8') ?>">
<?php endforeach; ?>
</head>
