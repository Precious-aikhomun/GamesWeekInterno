<?php
declare(strict_types=1);

if (!defined('GW_APP')) {
    http_response_code(403);
    exit('Acceso denegado.');
}
// sections/ponentes.php
require_once __DIR__ . '/../includes/db.php';

$dbPrograma = DB_NAME_PROGRAMA;
$pdo        = dbPrograma();

$sqlPonentes = "
    SELECT
        p.id,
        p.nombre,
        p.apellidos,
        p.empresa_o_rol,
        p.foto_url
    FROM `{$dbPrograma}`.ponentes p
    ORDER BY p.id ASC
    LIMIT 50
";

$ponentes = $pdo->query($sqlPonentes)->fetchAll();

$sesionesPorPonente = [];
if (!empty($ponentes)) {
    $sqlSesiones = "
        SELECT
            ap.ponente_id,
            a.id AS actividad_id,
            a.titulo,
            a.tipo,
            a.fecha_inicio
        FROM `{$dbPrograma}`.actividad_ponentes ap
        INNER JOIN `{$dbPrograma}`.actividades a ON a.id = ap.actividad_id
        ORDER BY a.fecha_inicio ASC, a.id ASC
    ";
    foreach ($pdo->query($sqlSesiones)->fetchAll() as $sesion) {
        $pId = (int) $sesion['ponente_id'];
        $sesionesPorPonente[$pId][] = $sesion;
    }
}

if (!function_exists('etiquetaActividadPonente')) {
    function etiquetaActividadPonente(string $tipo, string $titulo): string
    {
        $tituloLimpio = trim($titulo);
        $prefijo = match ($tipo) {
            'taller' => 'Taller',
            'torneo' => 'Torneo',
            default  => 'Charla',
        };
        if (mb_stripos($tituloLimpio, $prefijo) === 0) {
            return $tituloLimpio;
        }
        return $prefijo . ' · ' . $tituloLimpio;
    }
}
?>

<section id="ponentes" class="section-block ponentes-section">
  <div class="section-head">
    <div>
      <div class="section-eyebrow">Invitados confirmados · CCC Madrid</div>
      <h2 class="section-title">Ponentes</h2>
      <p class="section-subtitle">
        Profesionales del desarrollo, diseño, audio y publicación indie que compartirán su experiencia en Gaming Week by CCC 2027.
      </p>
    </div>
  </div>

  <div class="ponentes-grid">
      <?php foreach ($ponentes as $ponente): ?>
        <?php
          $ponenteId      = (int) $ponente['id'];
          $nombreCompleto = trim($ponente['nombre'] . ' ' . $ponente['apellidos']);
          $sesiones       = $sesionesPorPonente[$ponenteId] ?? [];
          $iniciales      = mb_strtoupper(
              mb_substr($ponente['nombre'], 0, 1) . mb_substr($ponente['apellidos'], 0, 1)
          );
        ?>
        <article class="ponente-card">
          <div class="ponente-media">
            <?php
              $fotoUrl = trim((string) ($ponente['foto_url'] ?? ''));
              if (esUrlImagenSegura($fotoUrl)):
                $fotoSrc = str_starts_with($fotoUrl, 'assets/')
                    ? assetUrl($baseUrl ?? '', $fotoUrl)
                    : $fotoUrl;
            ?>
              <img 
                src="<?= e($fotoSrc) ?>" 
                alt="Retrato de <?= e($nombreCompleto) ?>" 
                class="ponente-foto"
                width="400"
                height="400"
                loading="lazy"
                decoding="async"
              >
            <?php else: ?>
              <div class="ponente-foto ponente-placeholder" aria-hidden="true">
                <span><?= e($iniciales) ?></span>
              </div>
            <?php endif; ?>
          </div>

          <h3 class="ponente-nombre"><?= e($nombreCompleto) ?></h3>
          <p class="ponente-rol"><?= e($ponente['empresa_o_rol']) ?></p>

          <?php if (!empty($sesiones)): ?>
            <div class="ponente-badges">
              <?php foreach ($sesiones as $sesion): ?>
                <?php
                  $etiqueta = etiquetaActividadPonente((string) ($sesion['tipo'] ?? 'charla'), (string) $sesion['titulo']);
                  $diaClave = substr((string) $sesion['fecha_inicio'], 0, 10);
                ?>
                <a
                  class="ponente-badge"
                  href="#programa"
                  data-programa-activity-id="<?= (int) $sesion['actividad_id'] ?>"
                  data-programa-day="<?= e($diaClave) ?>"
                  aria-label="Ver en el programa: <?= e($sesion['titulo']) ?>"
                >
                  <span><?= e($etiqueta) ?></span>
                  <span class="ponente-badge-arrow" aria-hidden="true">→</span>
                </a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
</section>