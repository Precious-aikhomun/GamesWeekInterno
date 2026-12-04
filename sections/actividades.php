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
</section>