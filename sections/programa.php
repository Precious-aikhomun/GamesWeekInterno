<?php
if (!defined('GW_APP')) {
    http_response_code(403);
    exit('Acceso denegado.');
}
?>
<section id="programa" class="section-block">
  <div class="section-head">
    <div>
      <div class="section-eyebrow">18–22 enero 2027 · 12:00 – 17:00</div>
      <h2 class="section-title">Programa del evento</h2>
      <p class="section-subtitle">
        Consulta el horario por salas y pulsa <strong>Apuntarme</strong> directamente en la actividad que te interese.
      </p>
    </div>
  </div>

  <div class="programa-controls">
    <div class="programa-days" id="programa-days" role="tablist" aria-label="Días del evento"></div>
    <div class="programa-filters" id="programa-filters" role="group" aria-label="Filtrar actividades">
      <span class="programa-filter-label">Filtrar:</span>
      <button type="button" class="pill-btn is-filter is-active" data-filter-key="all" aria-pressed="true">Todo</button>
      <button type="button" class="pill-btn is-filter" data-filter-key="charla" aria-pressed="false">Charlas</button>
      <button type="button" class="pill-btn is-filter" data-filter-key="taller" aria-pressed="false">Talleres</button>
      <button type="button" class="pill-btn is-filter" data-filter-key="torneo" aria-pressed="false">Torneos</button>
      <button type="button" class="pill-btn is-filter" data-filter-key="Día Indie" id="dia-indie" aria-pressed="false">Día Indie</button>
      <button type="button" class="pill-btn is-filter" data-filter-key="Cosplay" aria-pressed="false">Cosplay</button>
      <button type="button" class="pill-btn is-filter" data-filter-key="Novedades" id="novedades" aria-pressed="false">Novedades</button>
    </div>
  </div>

  <div id="programa-live-status" class="sr-only" aria-live="polite"></div>
  <div class="inline-feedback is-hidden" id="programa-feedback" role="status" aria-live="polite"></div>

  <div id="programa-grid" role="tabpanel">
    <div class="programa-empty gw-loading-state"><span class="gw-spinner" aria-hidden="true"></span><span>Cargando programación oficial de Gaming Week by CCC 2027...</span></div>
  </div>
</section>
