<?php
if (!defined('GW_APP')) {
    http_response_code(403);
    exit('Acceso denegado.');
}
/* Actividades: resumen filtrable de torneos, clasificación y temáticas */
?>
<section id="actividades" aria-labelledby="act-heading">

  <div class="section-block actividades-section">
    <div class="section-head">
      <div>
        <div class="section-eyebrow">Explora el evento · CCC Madrid</div>
        <h2 id="act-heading" class="section-title d">Actividades</h2>
        <p class="section-subtitle">
          Explora los torneos oficiales, consulta la clasificación y descubre las actividades especiales de Día Indie y Novedades. Para ver el horario completo por días, visita <a href="#programa" class="lnk">Programa del evento</a>.
        </p>
      </div>
    </div>

    <div id="actividades-filtros" class="act-filtros" role="group" aria-label="Filtrar actividades">
      <button type="button" class="act-pill is-active" data-filtro="dia_indie" aria-pressed="true">Día Indie</button>
      <button type="button" class="act-pill" data-filtro="novedades" aria-pressed="false">Novedades</button>
      <button type="button" class="act-pill" data-filtro="torneos" aria-pressed="false">Torneos</button>
      <a href="#clasificacion" class="act-pill act-pill--link">Ver clasificación →</a>
    </div>

    <div id="actividades-estado" class="programa-empty gw-loading-state" role="status" aria-live="polite">
      <span class="gw-spinner" aria-hidden="true"></span>
      <span>Cargando actividades...</span>
    </div>

    <div id="actividades-grid" class="torneos-grid act-grid" hidden></div>

    <template id="tpl-actividad-card">
      <article class="torneo-card">
        <div>
          <div class="torneo-game-line">
            <span class="torneo-game-name" data-field="kicker"></span>
            <span class="act-badge" data-field="badge"></span>
          </div>
          <h3 data-field="titulo"></h3>
          <p class="act-desc" data-field="descripcion"></p>
          <ul class="torneo-details">
            <li><strong>Fecha:</strong> <span data-field="horario"></span></li>
            <li><strong>Sala:</strong> <span data-field="sala"></span></li>
            <li data-row="extra" hidden><strong data-field="extra-label"></strong> <span data-field="extra-val"></span></li>
          </ul>
        </div>

        <div class="torneo-card-footer">
          <span class="act-plazas" data-field="plazas"></span>
          <div class="act-cta-slot" data-field="cta-slot"></div>
        </div>
      </article>
    </template>
  </div>

</section>