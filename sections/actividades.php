<?php
if (!defined('GW_APP')) {
    http_response_code(403);
    exit('Acceso denegado.');
}
/* Eventos destacados: mezcla curada de ponentes, torneos y temáticas clave */
?>
<section id="eventos" aria-labelledby="eventos-heading">

  <div class="section-block actividades-section">
    <div class="section-head">
      <div>
        <div class="section-eyebrow">Lo más destacado · CCC Madrid</div>
        <h2 id="eventos-heading" class="section-title d">Eventos destacados</h2>
        <p class="section-subtitle">
          Descubre a nuestros ponentes invitados y los torneos principales de Gaming Week by CCC 2027. Para ver el horario completo por días, visita <a href="#programa" class="lnk">Programa del evento</a>.
        </p>
      </div>
    </div>

    <div id="actividades-filtros" class="act-filtros" role="group" aria-label="Filtrar eventos destacados">
      <button type="button" class="act-pill is-active" data-filtro="destacados" aria-pressed="true">Destacados</button>
      <button type="button" class="act-pill" data-filtro="ponentes" aria-pressed="false">Ponentes</button>
      <button type="button" class="act-pill" data-filtro="torneos" aria-pressed="false">Torneos</button>
      <button type="button" class="act-pill" data-filtro="dia_indie" aria-pressed="false">Día Indie</button>
    </div>

    <div id="actividades-estado" class="programa-empty gw-loading-state" role="status" aria-live="polite">
      <span class="gw-spinner" aria-hidden="true"></span>
      <span>Cargando eventos destacados...</span>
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