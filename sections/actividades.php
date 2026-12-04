<?php /* Actividades: programa del evento y torneos con su clasificación */ ?>
<section id="actividades">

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
      <div class="programa-filters" id="programa-filters" aria-label="Filtrar actividades">
        <button type="button" class="pill-btn is-filter is-active" data-filter-key="all">Todo</button>
        <button type="button" class="pill-btn is-filter" data-filter-key="charla">Charlas</button>
        <button type="button" class="pill-btn is-filter" data-filter-key="taller">Talleres</button>
        <button type="button" class="pill-btn is-filter" data-filter-key="torneo">Torneos</button>
        <button type="button" class="pill-btn is-filter" data-filter-key="Día Indie" id="dia-indie">Día Indie</button>
        <button type="button" class="pill-btn is-filter" data-filter-key="Cosplay">Cosplay</button>
        <button type="button" class="pill-btn is-filter" data-filter-key="Novedades" id="novedades">Novedades</button>
      </div>
    </div>

    <div class="inline-feedback is-hidden" id="programa-feedback" role="status" aria-live="polite"></div>

    <div id="programa-grid">
      <div class="programa-empty">Cargando programación oficial de Game Week 2027...</div>
    </div>
  </section>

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
      <div class="programa-empty">Cargando torneos oficiales...</div>
    </div>

    <div id="clasificacion" class="clasificacion-block">
      <div class="clasificacion-head">
        <h3>Cuadros y clasificación</h3>
        <div class="clasificacion-tabs" id="clasificacion-tabs"></div>
      </div>
      <div id="clasificacion-content">
        <div class="programa-empty">Selecciona un torneo para consultar sus rondas.</div>
      </div>
    </div>
  </section>

</section>