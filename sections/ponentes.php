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
        p.foto_url,
        GROUP_CONCAT(
            DISTINCT a.codigo_programa 
            ORDER BY a.fecha_inicio ASC 
            SEPARATOR '||'
        ) AS etiquetas
    FROM `{$dbPrograma}`.ponentes p
    LEFT JOIN `{$dbPrograma}`.actividad_ponentes ap ON p.id = ap.ponente_id
    LEFT JOIN `{$dbPrograma}`.actividades a ON ap.actividad_id = a.id
    GROUP BY p.id
    ORDER BY p.id ASC
    LIMIT 50
";

$ponentes = $pdo->query($sqlPonentes)->fetchAll();
?>

<section id="ponentes" class="section-block ponentes-section">
  <div class="section-head">
    <div>
      <div class="section-eyebrow">Invitados confirmados · CCC Madrid</div>
      <h2 class="section-title">Ponentes</h2>
      <p class="section-subtitle">
        Profesionales del desarrollo, diseño, audio y publicación indie que compartirán su experiencia en Game Week 2027.
      </p>
    </div>
  </div>

  <div class="ponentes-grid">
      <?php foreach ($ponentes as $ponente): ?>
        <?php
          $nombreCompleto = trim($ponente['nombre'] . ' ' . $ponente['apellidos']);
          $etiquetas = !empty($ponente['etiquetas']) ? explode('||', $ponente['etiquetas']) : [];
          $iniciales = mb_strtoupper(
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

          <?php if (!empty($etiquetas)): ?>
            <div class="ponente-badges">
              <?php foreach ($etiquetas as $etiqueta): ?>
                <span class="ponente-badge"><?= e($etiqueta) ?></span>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
</section>