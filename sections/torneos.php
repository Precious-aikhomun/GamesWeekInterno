<?php
if (!defined('GW_APP')) {
    http_response_code(403);
    exit('Acceso denegado.');
}
?>
<section id="torneos" class="section-block torneos-section">
  <div class="section-head">
    <div>
      <div class="section-eyebrow">Arena Gaming · CCC Madrid</div>
      <h2 class="section-title">Torneos y competición</h2>
      <p class="section-subtitle">
        Elige tu juego, revisa las reglas y la edad mínima PEGI y reserva tu plaza con tu Gamer Tag.
      </p>
    </div>
  </div>

  <div id="torneos-grid" class="torneos-grid">
    <div class="programa-empty gw-loading-state"><span class="gw-spinner" aria-hidden="true"></span><span>Cargando torneos oficiales...</span></div>
  </div>

  <div id="clasificacion" class="clasificacion-block">
    <div class="clasificacion-head">
      <h3>Cuadros y clasificación</h3>
      <div class="clasificacion-tabs" id="clasificacion-tabs" role="tablist" aria-label="Torneos en clasificación"></div>
    </div>
    <div id="clasificacion-content" role="tabpanel">
      <div class="programa-empty">Selecciona un torneo para consultar sus rondas.</div>
    </div>
  </div>
</section>
