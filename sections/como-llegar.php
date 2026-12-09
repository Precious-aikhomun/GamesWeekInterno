<?php
if (!defined('GW_APP')) {
    http_response_code(403);
    exit('Acceso denegado.');
}
?>
<section id="como-llegar" class="section-block como-llegar-section">
  <div class="section-head">
    <div>
      <div class="section-eyebrow">Sede del evento · CCC Madrid</div>
      <h2 class="section-title">Cómo llegar</h2>
      <p class="section-subtitle">
        Encuentra el centro, revisa las opciones de transporte y abre la ruta directamente en Google Maps.
      </p>
    </div>
  </div>

  <div class="llegar-grid">
    <article class="llegar-card">
      <h3 class="llegar-sede"><?= e(SEDE_NOMBRE) ?></h3>

      <address class="llegar-direccion">
        <span class="llegar-icon" aria-hidden="true">📍</span>
        <span>
          <strong><?= e(SEDE_CALLE) ?></strong><br>
          <?= e(SEDE_CIUDAD) ?>
        </span>
      </address>

      <div class="llegar-transporte">
        <p class="llegar-label">Transporte y acceso</p>
        <ul>
          <li>
            <span class="llegar-icon" aria-hidden="true">🚇</span>
            <span><strong>Metro:</strong> Suanzes (Línea 5) a 6 minutos a pie o Ciudad Lineal.</span>
          </li>
          <li>
            <span class="llegar-icon" aria-hidden="true">🚌</span>
            <span><strong>Autobuses:</strong> Líneas 28, 77, 104 y 105.</span>
          </li>
          <li>
            <span class="llegar-icon" aria-hidden="true">🎟️</span>
            <span><strong>Acceso al torneo:</strong> entrada principal, Planta 5 (Arena PS5, Auditorio Tech, Aula Dev Lab y Zona Indie &amp; Cosplay).</span>
          </li>
        </ul>
      </div>

      <a class="llegar-btn"
         href="<?= e(MAPA_RUTA_URL) ?>"
         target="_blank"
         rel="noopener noreferrer">
        Abrir en Google Maps <span aria-hidden="true">↗</span><span class="sr-only"> (abre en nueva pestaña)</span>
      </a>
    </article>

    <div
      class="llegar-mapa"
      id="llegar-mapa"
      data-map-src="<?= e(MAPA_EMBED_URL) ?>"
      data-map-title="Mapa de la sede: <?= e(SEDE_NOMBRE) ?>, <?= e(SEDE_CALLE) ?>"
    >
      <div class="llegar-mapa-placeholder" id="llegar-mapa-placeholder">
        <p class="llegar-mapa-aviso">
          El mapa interactivo utiliza servicios externos de Google Maps que pueden establecer cookies de terceros.
        </p>
        <button type="button" class="llegar-btn llegar-btn--mapa" id="btn-cargar-mapa">
          Cargar mapa (acepta cookies de Google)
        </button>
      </div>
    </div>
  </div>
</section>
