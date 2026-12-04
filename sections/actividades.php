<<<<<<< HEAD
<section id="actividades" class="act-section" aria-labelledby="act-heading">
  <div class="act-container">
    <header class="act-header">
      <p class="act-eyebrow">EXPLORA EL EVENTO · POR CATEGORÍA</p>
      <h2 id="act-heading" class="section-title d">Actividades</h2>
      <p class="act-subtitle">
        Consulta todas las actividades de la Game Week 2027 o filtra por torneos, clasificación, Día Indie y novedades.
      </p>
    </header>

    <div id="actividades-filtros" class="act-filtros" role="group" aria-label="Filtrar actividades">
      <button type="button" class="act-chip is-active" data-filtro="todas" aria-pressed="true">Todas</button>
      <button type="button" class="act-chip" data-filtro="torneos" aria-pressed="false">Torneos</button>
      <button type="button" class="act-chip" data-filtro="clasificacion" aria-pressed="false">Clasificación</button>
      <button type="button" class="act-chip" data-filtro="dia_indie" aria-pressed="false">Día Indie</button>
      <button type="button" class="act-chip" data-filtro="novedades" aria-pressed="false">Novedades</button>
    </div>

    <p id="actividades-estado" class="act-estado" role="status" aria-live="polite">
      Cargando actividades...
    </p>

    <div id="actividades-grid" class="act-grid" hidden></div>

    <template id="tpl-actividad-card">
      <article class="act-card">
        <div class="act-card-body">
          <div class="act-card-top">
            <span class="act-badge" data-field="tipo"></span>
            <span class="act-tematica" data-field="tematica"></span>
          </div>
          <span class="act-codigo" data-field="codigo"></span>
          <h3 class="act-card-title" data-field="titulo"></h3>
          <p class="act-card-desc" data-field="descripcion"></p>
          <p class="act-card-extra" data-field="extra" hidden></p>
        </div>

        <footer class="act-card-footer">
          <ul class="act-meta">
            <li><strong>Horario:</strong> <span data-field="horario"></span></li>
            <li><strong>Sala:</strong> <span data-field="sala"></span></li>
          </ul>
          <div class="act-actions">
            <span class="act-plazas" data-field="plazas"></span>
            <a href="#programa" class="act-btn">Ver en programa →</a>
          </div>
        </footer>
      </article>
    </template>

    <template id="tpl-clasificacion-card">
      <article class="act-card">
        <div class="act-card-body">
          <div class="act-card-top">
            <span class="act-badge">Clasificación</span>
            <span class="act-tematica" data-field="videojuego"></span>
          </div>
          <h3 class="act-card-title" data-field="titulo"></h3>
          <p class="act-card-desc" data-field="formato"></p>
          <ul class="act-partidas-list" data-field="partidas"></ul>
        </div>

        <footer class="act-card-footer">
          <div class="act-actions">
            <span class="act-plazas" data-field="plazas"></span>
            <a href="#torneos" class="act-btn">Ver cuadro →</a>
          </div>
        </footer>
      </article>
    </template>
  </div>
=======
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

>>>>>>> af2712c360d708ac354ddf025cccdd12fb72ae11
</section>