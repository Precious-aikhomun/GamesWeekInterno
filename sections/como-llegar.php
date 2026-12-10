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
        <span class="llegar-icon" aria-hidden="true">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
        </span>
        <span>
          <strong><?= e(SEDE_CALLE) ?></strong><br>
          <?= e(SEDE_CIUDAD) ?>
        </span>
      </address>

      <div class="llegar-transporte">
        <p class="llegar-label">Transporte y acceso</p>
        <ul>
          <li>
            <span class="llegar-icon" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="4" y="3" width="16" height="14" rx="3"/><path d="M4 11h16"/><path d="M12 3v8"/><path d="m8 17-2 4"/><path d="m16 17 2 4"/><circle cx="8" cy="14" r="1"/><circle cx="16" cy="14" r="1"/></svg>
            </span>
            <span><strong>Metro:</strong> Suanzes (Línea 5) a 6 minutos a pie o Ciudad Lineal.</span>
          </li>
          <li>
            <span class="llegar-icon" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M8 6v6"/><path d="M16 6v6"/><path d="M2 12h20"/><rect x="3" y="4" width="18" height="14" rx="2"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/></svg>
            </span>
            <span><strong>Autobuses:</strong> Líneas 28, 77, 104 y 105.</span>
          </li>
          <li>
            <span class="llegar-icon" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/><path d="M13 5v2"/><path d="M13 17v2"/><path d="M13 11v2"/></svg>
            </span>
            <span><strong>Acceso al torneo:</strong> entrada principal, Planta 5 (Arena PS5, Auditorio Tech, Aula Dev Lab y Zona Indie &amp; Cosplay).</span>
          </li>
        </ul>
      </div>

      <a class="llegar-btn"
         href="<?= e(MAPA_RUTA_URL) ?>"
         target="_blank"
         rel="noopener noreferrer">
        Abrir en Google Maps <svg class="llegar-btn-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M7 17 17 7"/><path d="M7 7h10v10"/></svg><span class="sr-only"> (abre en nueva pestaña)</span>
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
