<?php require_once __DIR__ . '/../includes/config.php'; ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Aviso Legal - Game Week</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&family=Barlow:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= $baseUrl ?>/css/style.css">
  <link rel="stylesheet" href="<?= $baseUrl ?>/css/header.css">
  <link rel="stylesheet" href="<?= $baseUrl ?>/css/modals.css">
  <link rel="stylesheet" href="<?= $baseUrl ?>/css/footer.css">
  <link rel="stylesheet" href="<?= $baseUrl ?>/css/cookies.css">
  <style>
    .avisoLegal {
      max-width: 920px;
      margin: 48px auto;
      padding: 36px 32px;
      background-color: var(--surface-elevated-bg);
      background-image: var(--surface-elevated-grad);
      border: var(--border-luminous);
      border-radius: var(--radius-xl);
      box-shadow: var(--shadow-luminous);
      text-align: left;
      line-height: 1.65;
      color: var(--muted);
    }
    .avisoLegal h1 {
      margin: 0 0 24px;
      font-family: var(--font-display);
      font-size: clamp(36px, 5vw, 54px);
      line-height: 1;
      color: var(--text);
    }
    .avisoLegal h3 {
      margin: 26px 0 8px;
      font-family: var(--font-body);
      font-size: 20px;
      font-weight: 700;
      color: var(--red);
    }
    @media (max-width: 640px) {
      .avisoLegal {
        margin: 24px 16px;
        padding: 24px 20px;
      }
    }
  </style>
</head>
<body>
  <?php include __DIR__ . '/../includes/header.php'; ?>
  <div class= "avisoLegal">
      <h1>AVISO LEGAL</h1>

      <h3>1. Datos identificativos del titular</h3>
      En cumplimiento con el deber de información recogido en el artículo 10 de la Ley 34/2002, de 11 de julio, de Servicios de la Sociedad de la Información y del Comercio Electrónico (LSSI-CE), se facilitan a continuación los datos identificativos del titular de este sitio web:

      - Titular / Razón social: [NOMBRE O RAZÓN SOCIAL]
      - NIF / CIF: [NIF O CIF]
      - Domicilio: [DIRECCIÓN COMPLETA]
      - Correo electrónico de contacto: [CORREO ELECTRÓNICO]
      - Sitio web: [URL DEL SITIO WEB]
      - Datos registrales (en su caso): [DATOS REGISTRALES]

      <h3>2. Objeto y ámbito de aplicación</h3>
      El presente Aviso Legal regula el acceso, la navegación y el uso del sitio web [NOMBRE DEL SITIO WEB] (en adelante, el "Sitio Web"), dedicado a la difusión de información, programación, ponentes, actividades y novedades relacionadas con el evento de videojuegos y cultura digital [NOMBRE DEL EVENTO].

      El acceso y uso del Sitio Web atribuye la condición de usuario e implica la aceptación plena y sin reservas de todas las disposiciones incluidas en este Aviso Legal desde el momento en que se accede al mismo.

      <h3>3. Condiciones de uso</h3>
      El usuario se compromete a hacer un uso adecuado, lícito y diligente del Sitio Web y de sus contenidos, conforme a la legislación vigente, la buena fe y el orden público. Queda expresamente prohibido:

      - Utilizar el Sitio Web con fines ilícitos, fraudulentos o lesivos contra los derechos e intereses del titular o de terceros.
      - Introducir o difundir virus informáticos, código malicioso o realizar acciones que puedan dañar, sobrecargar o impedir el normal funcionamiento del Sitio Web o de sus servidores.
      - Intentar acceder de forma no autorizada a áreas restringidas, bases de datos o sistemas informáticos vinculados al Sitio Web.

      <h3>4. Propiedad intelectual e industrial</h3>
      Todos los contenidos propios del Sitio Web —incluyendo, a título enunciativo, el diseño gráfico, código fuente, logotipos propios del evento, textos, fotografías, vídeos, iconos e interfaces— son titularidad de [NOMBRE DEL TITULAR] o se utilizan con la debida autorización de sus legítimos propietarios, estando protegidos por la normativa nacional e internacional sobre propiedad intelectual e industrial.

      Las marcas comerciales, nombres de videojuegos, logotipos de patrocinadores, colaboradores y entidades participantes que aparecen en el Sitio Web pertenecen a sus respectivos titulares y se muestran únicamente con fines informativos y promocionales del evento. Queda prohibida la reproducción, distribución, comunicación pública o transformación total o parcial de los contenidos sin autorización expresa y por escrito de su titular.

      <h3>5. Exclusión de garantías y responsabilidad</h3>
      - Disponibilidad y funcionamiento: El titular no garantiza la disponibilidad ininterrumpida del Sitio Web ni la ausencia de errores técnicos, aunque adoptará las medidas razonables para resolver cualquier incidencia con la mayor brevedad posible.
      - Cambios en la programación: La información sobre horarios, ponentes, actividades o participantes del evento tiene carácter informativo y puede estar sujeta a modificaciones organizativas sin previo aviso.
      - Enlaces externos: El Sitio Web puede incluir enlaces a páginas de terceros (patrocinadores, plataformas de vídeo, redes sociales o sistemas externos de inscripción/entradas). El titular no controla ni asume responsabilidad alguna sobre los contenidos, políticas o funcionamiento de dichos sitios externos.

      <h3>6. Protección de datos y cookies</h3>
      El tratamiento de los datos personales que el usuario pueda facilitar a través del Sitio Web, así como el uso de cookies, se rigen por lo dispuesto en la Política de Privacidad y la Política de Cookies, disponibles de forma permanente en el pie de página de este Sitio Web.

      <h3>7. Legislación aplicable y jurisdicción</h3>
      El presente Aviso Legal se rige en todos y cada uno de sus extremos por la legislación española. Para la resolución de cualquier controversia que pudiera derivarse del acceso o uso del Sitio Web, las partes se someten a los Juzgados y Tribunales de [CIUDAD], salvo que la normativa aplicable en materia de consumidores y usuarios establezca otro fuero imperativo.
  </div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
<?php include __DIR__ . '/../includes/modals.php'; ?>
<?php include __DIR__ . '/../includes/cookies.php'; ?>
</body>
</html>
