<?php
declare(strict_types=1);

define('GW_APP', true);
require_once __DIR__ . '/../includes/config.php';

$pageTitle    = 'Política de Privacidad · ' . (SITE_TITLE ?? 'Game Week 2027');
$extraStyles  = ['css/legal.css'];
$extraScripts = [];

include __DIR__ . '/../includes/layout_head.php';
?>
<body>
  <?php include __DIR__ . '/../includes/header.php'; ?>
  <main id="contenido-principal" class="avisoLegal">
    <a class="legal-back-link" href="<?= e($baseUrl ?? '') ?>/#inicio"><span aria-hidden="true">←</span> Volver a Game Week</a>
    <h1>POLÍTICA DE PRIVACIDAD</h1>

    <h2>1. Responsable del tratamiento</h2>
    <p>
      En cumplimiento del Reglamento (UE) 2016/679 (RGPD) y la Ley Orgánica 3/2018 (LOPDGDD), te informamos de que los datos personales recabados a través del portal de <strong>Game Week 2027</strong> serán tratados por el equipo organizador vinculado al <strong>Centro de Formación Profesional CCC</strong> (Calle de San Sotero, 3, 28037 Madrid, España).
    </p>

    <h2>2. Datos tratados y finalidad</h2>
    <p>Tratamos exclusivamente los datos necesarios para gestionar tu participación en el evento:</p>
    <ul>
      <li><strong>Registro y cuenta de usuario:</strong> nombre, apellidos, correo electrónico, fecha de nacimiento, teléfono opcional y contraseña cifrada para autenticar tu sesión y verificar requisitos de edad (PEGI) en torneos.</li>
      <li><strong>Inscripciones y torneos:</strong> actividades seleccionadas, estado de plaza o lista de espera, código de acceso, Gamer Tag / nickname y nombre de equipo cuando corresponda.</li>
      <li><strong>Seguridad técnica:</strong> dirección IP y registro temporal de intentos de acceso para prevenir abusos y accesos no autorizados.</li>
    </ul>

    <h2>3. Base jurídica del tratamiento</h2>
    <ul>
      <li><strong>Ejecución de la solicitud de inscripción:</strong> gestión de tu alta, plazas en actividades, lista de espera y control de acceso al recinto.</li>
      <li><strong>Consentimiento expreso:</strong> aceptación de esta política durante el registro y gestión opcional de cookies no esenciales.</li>
      <li><strong>Interés legítimo en seguridad:</strong> protección de la plataforma frente a intentos automatizados de intrusión.</li>
    </ul>

    <h2>4. Conservación y destinatarios</h2>
    <p>
      Tus datos se conservarán mientras mantengas activa tu cuenta o mientras sea necesario para la organización de Game Week 2027, y podrás eliminar tu cuenta y sus inscripciones asociadas en cualquier momento desde el apartado <em>Mi perfil</em>. No cedemos tus datos a terceros con fines comerciales.
    </p>

    <h2>5. Derechos de las personas interesadas</h2>
    <p>
      Puedes ejercer tus derechos de acceso, rectificación, supresión, oposición, limitación del tratamiento y portabilidad directamente desde tu área de perfil o contactando con la organización del evento en la sede indicada en el Aviso Legal. Asimismo, tienes derecho a presentar una reclamación ante la Agencia Española de Protección de Datos (AEPD).
    </p>

    <h2 id="cookies">6. Política de cookies y servicios de terceros</h2>
    <p>Este portal utiliza únicamente las tecnologías de almacenamiento estrictamente necesarias y el mapa interactivo opcional:</p>
    <ul>
      <li><strong>Cookie técnica de sesión (<code>PHPSESSID</code>):</strong> imprescindible para mantener tu sesión autenticada, validar tokens de seguridad CSRF y gestionar tus inscripciones.</li>
      <li><strong>Preferencia de consentimiento (<code>cookies_consentimiento</code>):</strong> guardada en el almacenamiento local del navegador para recordar si has aceptado o rechazado los servicios opcionales.</li>
      <li><strong>Cookies de terceros (Google Maps):</strong> únicamente se cargan en la sección <em>Cómo llegar</em> si aceptas el banner de cookies o pulsas <em>Cargar mapa (acepta cookies de Google)</em>. Puedes revocar tu elección en cualquier momento desde <em>Configurar cookies</em> en el pie de página.</li>
    </ul>
  </main>
  <?php include __DIR__ . '/../includes/footer.php'; ?>
  <?php include __DIR__ . '/../includes/modals.php'; ?>
  <?php include __DIR__ . '/../includes/cookies.php'; ?>
  <?php include __DIR__ . '/../includes/layout_scripts.php'; ?>
</body>
</html>
