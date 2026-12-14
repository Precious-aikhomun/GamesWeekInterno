<?php
declare(strict_types=1);

// registro-qr/index.php
// Página aislada de registro previo vía QR para Gaming Week by CCC 2027.

define('GW_APP', true);
require_once __DIR__ . '/../includes/db_captacion.php';

enviarCabecerasSeguridad(false);
header('X-Robots-Tag: noindex, nofollow');
iniciarSesionSegura();

$rawBaseUrl     = (string) ($baseUrl ?? '');
$csrfToken      = getCsrfToken();
$origen         = normalizarOrigenQr(isset($_GET['origen']) && is_string($_GET['origen']) ? $_GET['origen'] : null);
$privacidadHref = 'privacidad.php' . ($origen !== null ? '?origen=' . rawurlencode($origen) : '');
$pageTitle      = 'Registro previo · ' . (defined('SITE_TITLE') ? SITE_TITLE : 'Gaming Week by CCC 2027');

releaseSessionLock();

function renderRedesSocialesQr(): string
{
    $redes = [
        [
            'id'    => 'instagram',
            'label' => 'Instagram',
            'handle'=> '@gamingweekccc',
            'url'   => 'https://www.instagram.com/gamingweekccc',
            'svg'   => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="17.5" cy="6.5" r="1.2" fill="currentColor"/></svg>',
        ],
        [
            'id'    => 'tiktok',
            'label' => 'TikTok',
            'handle'=> '@gamingweekccc',
            'url'   => 'https://www.tiktok.com/@gamingweekccc',
            'svg'   => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M14.5 3v11.2a3.8 3.8 0 1 1-3-3.72v2.1a1.75 1.75 0 1 0 1.25 1.68V3h1.75c.38 2.15 2.02 3.82 4.15 4.15V9.1a6.2 6.2 0 0 1-4.15-1.56Z" fill="currentColor"/></svg>',
        ],
        [
            'id'    => 'twitch',
            'label' => 'Twitch',
            'handle'=> 'gamingweekccc',
            'url'   => 'https://www.twitch.tv/gamingweekccc',
            'svg'   => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M4 3h17v11.5l-4.5 4.5H13l-2.8 2.8H7.8V19H4V3Zm2 2v11.5h3.5v2.2l2.2-2.2h4l3.3-3.3V5H6Zm5 3.5h2v4.5h-2V8.5Zm4.5 0h2v4.5h-2V8.5Z" fill="currentColor"/></svg>',
        ],
        [
            'id'    => 'spotify',
            'label' => 'Spotify',
            'handle'=> 'Gaming Week by CCC',
            'url'   => 'https://open.spotify.com/user/313jvqusstkemb5y4oc5e3zeczru',
            'svg'   => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9.5" fill="none" stroke="currentColor" stroke-width="1.9"/><path d="M7.6 9.8c2.9-.8 6.2-.5 8.8.9M8.3 12.8c2.3-.6 5-.4 7.1.8M9 15.6c1.8-.4 3.8-.2 5.4.6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>',
        ],
    ];

    $html = '';
    foreach ($redes as $red) {
        $html .= '<a class="qr-social-link qr-social-link--' . e($red['id']) . '"'
            . ' href="' . e($red['url']) . '"'
            . ' target="_blank" rel="noopener noreferrer"'
            . ' aria-label="' . e($red['label'] . ' (' . $red['handle'] . ') — abre en nueva pestaña') . '">'
            . '<span class="qr-social-icon">' . $red['svg'] . '</span>'
            . '<span class="qr-social-meta"><strong>' . e($red['label']) . '</strong><small>' . e($red['handle']) . '</small></span>'
            . '</a>';
    }

    return $html;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="robots" content="noindex, nofollow">
  <meta name="gw-base-url" content="<?= e($rawBaseUrl) ?>">
  <meta name="csrf-token" content="<?= e($csrfToken) ?>">
  <title><?= e($pageTitle) ?></title>
  <link rel="preload" as="font" type="font/ttf" crossorigin href="<?= e(assetUrl($rawBaseUrl, 'assets/fonts/Barlow/BarlowCondensed-ExtraBold.ttf')) ?>">
  <link rel="preload" as="font" type="font/ttf" crossorigin href="<?= e(assetUrl($rawBaseUrl, 'assets/fonts/Barlow/Barlow-Regular.ttf')) ?>">
  <link rel="preload" as="font" type="font/ttf" crossorigin href="<?= e(assetUrl($rawBaseUrl, 'assets/fonts/Barlow/Barlow-SemiBold.ttf')) ?>">
  <link rel="stylesheet" href="<?= e(assetUrl($rawBaseUrl, 'css/style.css')) ?>">
  <link rel="stylesheet" href="<?= e(assetUrl($rawBaseUrl, 'css/registro-qr.css')) ?>">
  <script src="<?= e(assetUrl($rawBaseUrl, 'js/registro-qr.js')) ?>" defer></script>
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

  <main id="contenido-principal" class="qr-main">
    <section class="qr-hero" aria-labelledby="qr-hero-title">
      <p class="eyebrow d">CCC Madrid presenta</p>
      <h1 id="qr-hero-title" class="d">Gaming<span>Week</span><small class="qr-hero-byline">by CCC · 2027</small></h1>
      <p class="qr-lead">
        Crea ya tu cuenta oficial antes del estreno de la web. En cuanto lancemos el portal completo podrás iniciar sesión directamente y apuntarte a torneos, charlas y talleres sin volver a registrarte.
      </p>

      <ul class="qr-facts" aria-label="Datos del evento">
        <li><strong>Fechas</strong><span>11–15 de enero de 2027</span></li>
        <li><strong>Sede</strong><span>CCC Madrid · C/ San Sotero, 3</span></li>
        <li><strong>Acceso</strong><span>Gratis · Plazas limitadas</span></li>
      </ul>
    </section>

    <section class="qr-card" aria-labelledby="qr-form-title">
      <div id="qr-form-wrapper">
        <div class="qr-card-head">
          <h2 id="qr-form-title" class="d">Crea tu cuenta ahora</h2>
          <p class="qr-form-note">Los campos marcados con <span aria-hidden="true">*</span><span class="sr-only">asterisco</span> son obligatorios.</p>
        </div>

        <form id="form-registro-qr" class="qr-form" novalidate>
          <input type="hidden" id="qr-origen" name="origen" value="<?= e($origen ?? '') ?>">

          <div class="qr-hp-field" aria-hidden="true">
            <label for="qr-empresa-web">Deja este campo vacío</label>
            <input type="text" id="qr-empresa-web" name="empresa_web" tabindex="-1" autocomplete="off" value="">
          </div>

          <div class="qr-form-row">
            <div class="qr-field">
              <label for="qr-nombre">Nombre *</label>
              <input type="text" id="qr-nombre" name="nombre" maxlength="80" autocomplete="given-name" required placeholder="Ej. Lucía">
            </div>
            <div class="qr-field">
              <label for="qr-apellidos">Apellidos *</label>
              <input type="text" id="qr-apellidos" name="apellidos" maxlength="120" autocomplete="family-name" required placeholder="Ej. Gómez Ruiz">
            </div>
          </div>

          <div class="qr-field">
            <label for="qr-email">Correo electrónico *</label>
            <input type="email" id="qr-email" name="email" maxlength="150" autocomplete="email" inputmode="email" required placeholder="tu@correo.com">
          </div>

          <div class="qr-field">
            <label for="qr-fecha-nacimiento">Fecha de nacimiento *</label>
            <input type="date" id="qr-fecha-nacimiento" name="fecha_nacimiento" min="1900-01-01" max="<?= e(date('Y-m-d')) ?>" autocomplete="bday" aria-describedby="qr-fecha-hint" required>
            <small id="qr-fecha-hint">Necesaria para validar la edad mínima (PEGI) al inscribirte en torneos.</small>
          </div>

          <div class="qr-field">
            <label for="qr-password">Contraseña *</label>
            <div class="qr-password-wrap">
              <input type="password" id="qr-password" name="password" minlength="8" maxlength="255" autocomplete="new-password" aria-describedby="qr-password-hint" required placeholder="Mínimo 8 caracteres">
              <button type="button" class="qr-toggle-pass" id="btn-toggle-pass-qr" aria-pressed="false" aria-label="Mostrar contraseña">Ver</button>
            </div>
            <small id="qr-password-hint">Mínimo 8 caracteres, combinando letras con al menos un número o símbolo (sin claves comunes).</small>
          </div>

          <fieldset class="qr-optional-group">
            <legend>Datos opcionales</legend>
            <div class="qr-form-row">
              <div class="qr-field">
                <label for="qr-telefono">Teléfono (opcional)</label>
                <input type="tel" id="qr-telefono" name="telefono" maxlength="25" autocomplete="tel" inputmode="tel" placeholder="600 000 000">
              </div>
              <div class="qr-field">
                <label for="qr-nickname">Gamer Tag / Nickname (opcional)</label>
                <input type="text" id="qr-nickname" name="nickname" maxlength="50" autocomplete="nickname" aria-describedby="qr-nickname-hint" placeholder="Ej. ShadowK">
                <small id="qr-nickname-hint">Solo es necesario si vas a participar en torneos.</small>
              </div>
            </div>
          </fieldset>

          <div class="qr-checks">
            <label class="qr-checkbox">
              <input type="checkbox" id="qr-acepta-privacidad" name="acepta_privacidad" required>
              <span>He leído y acepto la <a href="<?= e($privacidadHref) ?>" target="_blank" rel="noopener">Política de Privacidad<span class="sr-only"> (abre en nueva pestaña)</span></a> para crear mi cuenta en Gaming Week by CCC 2027. *</span>
            </label>

            <label class="qr-checkbox">
              <input type="checkbox" id="qr-acepta-aviso" name="acepta_aviso_lanzamiento">
              <span>Quiero que me aviséis por correo cuando se lance la web oficial para poder inscribirme en actividades y torneos.</span>
            </label>
          </div>

          <div id="qr-error" class="qr-alert qr-alert--error" role="alert" aria-live="polite" hidden></div>

          <button type="submit" id="btn-submit-qr" class="qr-submit-btn">Crear mi cuenta para Gaming Week by CCC</button>
        </form>
      </div>

      <div id="qr-confirmacion" class="qr-confirmacion" tabindex="-1" hidden>
        <div class="qr-confirm-badge d" id="qr-confirm-badge">Registro completado</div>
        <h2 class="d" id="qr-confirm-title">¡Tu cuenta ya está lista!</h2>
        <p class="qr-confirm-msg" id="qr-confirm-msg"></p>
        <p class="qr-confirm-sub" id="qr-confirm-sub"></p>

        <div class="qr-event-box">
          <h3 class="d">Nos vemos en Gaming Week by CCC 2027</h3>
          <ul>
            <li><strong>Cuándo:</strong> 11–15 de enero de 2027</li>
            <li><strong>Dónde:</strong> <?= e(defined('SEDE_NOMBRE') ? SEDE_NOMBRE : 'Centro de Formación Profesional CCC') ?> · <?= e(defined('SEDE_CALLE') ? SEDE_CALLE : 'Calle de San Sotero, 3') ?>, <?= e(defined('SEDE_CIUDAD') ? SEDE_CIUDAD : '28037 Madrid') ?></li>
            <li><strong>Próximo paso:</strong> Guarda tu correo y contraseña; podrás acceder directamente en cuanto abramos el portal oficial.</li>
          </ul>
        </div>

        <div class="qr-social-block">
          <h3 class="d">Síguenos para enterarte del lanzamiento</h3>
          <div class="qr-social-grid">
            <?= renderRedesSocialesQr() ?>
          </div>
        </div>
      </div>
    </section>
  </main>

  <footer class="qr-footer">
    <div id="qr-footer-socials" class="qr-social-block qr-social-block--footer">
      <p class="qr-footer-social-title">Nuestras redes oficiales</p>
      <div class="qr-social-grid">
        <?= renderRedesSocialesQr() ?>
      </div>
    </div>
    <p class="qr-footer-legal">
      <a href="<?= e($privacidadHref) ?>">Política de Privacidad</a>
      <span aria-hidden="true">·</span>
      <span>© 2027 Gaming Week by CCC</span>
    </p>
  </footer>
</body>
</html>
