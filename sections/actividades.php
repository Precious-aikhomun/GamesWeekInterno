<?php /* Actividades: resumen filtrable, programa del evento y torneos con su clasificación */ ?>
<section id="actividades">

  <div class="section-block actividades-section" aria-labelledby="act-heading">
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
      <button type="button" class="act-pill is-active" data-filtro="torneos" aria-pressed="true">Torneos</button>
      <button type="button" class="act-pill" data-filtro="clasificacion" aria-pressed="false">Clasificación</button>
      <button type="button" class="act-pill" data-filtro="dia_indie" aria-pressed="false">Día Indie</button>
      <button type="button" class="act-pill" data-filtro="novedades" aria-pressed="false">Novedades</button>
    </div>

    <div id="actividades-estado" class="programa-empty" role="status" aria-live="polite">
      Cargando actividades...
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
          <a href="#programa" class="btn act-btn-sm" data-field="cta">Ver en programa</a>
        </div>
      </article>
    </template>

    <template id="tpl-clasificacion-card">
      <article class="torneo-card">
        <div>
          <div class="torneo-game-line">
            <span class="torneo-game-name" data-field="videojuego"></span>
            <span class="act-badge" data-field="formato"></span>
          </div>
          <h3 data-field="titulo"></h3>
          <div class="act-brackets-wrap" data-field="partidas"></div>
        </div>

        <div class="torneo-card-footer">
          <span class="act-plazas" data-field="plazas"></span>
          <a href="#clasificacion" class="btn act-btn-sm" data-field="cta">Ver cuadro</a>
        </div>
      </article>
    </template>
  </div>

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