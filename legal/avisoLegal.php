<?php
declare(strict_types=1);

define('GW_APP', true);
require_once __DIR__ . '/../includes/config.php';

$pageTitle    = 'Aviso Legal · ' . (SITE_TITLE ?? 'Gaming Week by CCC 2027');
$extraStyles  = ['css/legal.css'];
$extraScripts = [];

include __DIR__ . '/../includes/layout_head.php';
?>
<body>
  <?php include __DIR__ . '/../includes/header.php'; ?>
  <main id="contenido-principal" class="avisoLegal">
      <a class="legal-back-link" href="<?= e($baseUrl ?? '') ?>/#inicio"><span aria-hidden="true">←</span> Volver a Gaming Week by CCC</a>
      <h1>AVISO LEGAL</h1>

      <h2>1. Datos identificativos del titular</h2>
      <p>
        En cumplimiento con el deber de información recogido en el artículo 10 de la Ley 34/2002, de 11 de julio, de Servicios de la Sociedad de la Información y del Comercio Electrónico (LSSI-CE), se facilitan a continuación los datos identificativos del proyecto organizador de este sitio web:
      </p>
      <ul>
        <li><strong>Titular / Organización:</strong> Proyecto educativo <?= e(SITE_TITLE) ?> (<?= e(SEDE_NOMBRE) ?>)</li>
        <li><strong>Sede del evento:</strong> <?= e(SEDE_CALLE) ?>, <?= e(SEDE_CIUDAD) ?></li>
        <li><strong>Correo electrónico de contacto:</strong> organizacion@gamingweek-ccc.es</li>
        <li><strong>Ámbito:</strong> Portal académico y de gestión de actividades (TFG 2º DAW)</li>
      </ul>

      <h2>2. Objeto y ámbito de aplicación</h2>
      <p>
        El presente Aviso Legal regula el acceso, la navegación y el uso del sitio web de <strong><?= e(SITE_TITLE) ?></strong> (en adelante, el "Sitio Web"), dedicado a la difusión de información, programación, ponentes, actividades, torneos y gestión de inscripciones del evento Gaming Week by CCC 2027.
      </p>
      <p>
        El acceso y uso del Sitio Web atribuye la condición de usuario e implica la aceptación de todas las disposiciones incluidas en este Aviso Legal desde el momento en que se accede al mismo.
      </p>

      <h2>3. Condiciones de uso</h2>
      <p>El usuario se compromete a hacer un uso adecuado, lícito y diligente del Sitio Web y de sus contenidos, conforme a la legislación vigente, la buena fe y el orden público. Queda expresamente prohibido:</p>
      <ul>
        <li>Utilizar el Sitio Web con fines ilícitos, fraudulentos o lesivos contra los derechos e intereses de la organización o de terceros.</li>
        <li>Introducir o difundir código malicioso o realizar acciones que puedan dañar, sobrecargar o impedir el normal funcionamiento del Sitio Web o de sus servidores.</li>
        <li>Intentar acceder de forma no autorizada a áreas restringidas, bases de datos o sistemas informáticos vinculados al Sitio Web.</li>
      </ul>

      <h2>4. Propiedad intelectual e industrial</h2>
      <p>
        Todos los contenidos propios del Sitio Web —incluyendo el diseño gráfico, código fuente, logotipos del evento, textos, fotografías, iconos e interfaces— corresponden al equipo de desarrollo de <strong><?= e(SITE_TITLE) ?></strong> o se utilizan con autorización, estando protegidos por la normativa de propiedad intelectual e industrial.
      </p>
      <p>
        Las marcas comerciales, nombres de videojuegos, logotipos de patrocinadores y entidades colaboradoras que aparecen en el Sitio Web pertenecen a sus respectivos titulares y se muestran únicamente con fines informativos del evento.
      </p>

      <h2>5. Exclusión de garantías y responsabilidad</h2>
      <ul>
        <li><strong>Disponibilidad y funcionamiento:</strong> La organización adopta medidas razonables para mantener la disponibilidad del Sitio Web, sin poder garantizar la ausencia absoluta de interrupciones técnicas.</li>
        <li><strong>Cambios en la programación:</strong> La información sobre horarios, ponentes, salas o torneos tiene carácter informativo y puede estar sujeta a ajustes organizativos.</li>
        <li><strong>Enlaces externos:</strong> El Sitio Web puede incluir enlaces a páginas de terceros (patrocinadores o Google Maps). No asumimos responsabilidad sobre los contenidos o políticas de dichos sitios externos.</li>
      </ul>

      <h2>6. Protección de datos y cookies</h2>
      <p>
        El tratamiento de los datos personales facilitados en el Sitio Web y el uso de cookies se rigen por lo dispuesto en la <a href="<?= e($baseUrl ?? '') ?>/legal/privacidad.php">Política de Privacidad</a> y en el gestor de preferencias de cookies disponible de forma permanente en el pie de página.
      </p>

      <h2>7. Legislación aplicable y jurisdicción</h2>
      <p>
        El presente Aviso Legal se rige por la legislación española. Para la resolución de cualquier controversia que pudiera derivarse del acceso o uso del Sitio Web, las partes se someten a los Juzgados y Tribunales de Madrid, salvo fuero imperativo aplicable a consumidores y usuarios.
      </p>
  </main>
  <?php include __DIR__ . '/../includes/footer.php'; ?>
  <?php include __DIR__ . '/../includes/modals.php'; ?>
  <?php include __DIR__ . '/../includes/cookies.php'; ?>
  <?php include __DIR__ . '/../includes/layout_scripts.php'; ?>
</body>
</html>
