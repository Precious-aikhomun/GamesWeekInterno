// js/torneos.js
(function () {
  var GW = window.GW;

  var torneosGrid = document.getElementById('torneos-grid');
  var clasifTabs = document.getElementById('clasificacion-tabs');
  var clasifContent = document.getElementById('clasificacion-content');

  var selectedTorneoId = null;
  var lastClasifSignature = '';

  function renderTorneosCards(torneos) {
    if (!torneosGrid) return;

    if (torneos.length === 0) {
      torneosGrid.innerHTML = '<div class="programa-empty">No hay torneos disponibles todavía.</div>';
      return;
    }

    torneosGrid.innerHTML = torneos.map(function (act) {
      var info = act.torneo || {};
      var juego = info.videojuego || {};
      var miInsc = act.mi_inscripcion;
      var salaTxt = act.sala ? act.sala.nombre : 'Por confirmar';

      var capacityTxt = act.aforo_maximo === null
        ? 'Sin límite'
        : (act.aforo_completo
          ? 'Completo (' + act.lista_espera_count + ' en espera)'
          : act.plazas_disponibles + ' / ' + act.aforo_maximo + ' plazas');

      var btnHtml = '';
      var escTitle = GW.escapeHtml(act.titulo);
      if (act.finalizada) {
        btnHtml = '<button type="button" class="btn-apuntarme" disabled>Finalizado</button>';
      } else if (miInsc) {
        var cls = miInsc.estado === 'lista_espera' ? 'is-waitlist' : 'is-enrolled';
        var lbl = miInsc.estado === 'lista_espera' ? 'En espera' : '<span aria-hidden="true">✓</span> Apuntado';
        btnHtml = '<button type="button" class="btn-apuntarme ' + cls + '" data-enroll-id="'
          + GW.escapeHtml(act.id) + '" aria-label="Gestionar inscripción en ' + escTitle + '">' + lbl + '</button>';
      } else if (act.inscripcion_cerrada) {
        btnHtml = '<button type="button" class="btn-apuntarme" disabled>En curso / Cerrado</button>';
      } else {
        var ctaLbl = act.aforo_completo ? 'Lista de espera' : 'Apuntarme';
        var ariaCta = (act.aforo_completo ? 'Apuntarme a lista de espera en ' : 'Apuntarme a ') + escTitle;
        btnHtml = '<button type="button" class="btn-apuntarme" data-enroll-id="'
          + GW.escapeHtml(act.id) + '" aria-label="' + ariaCta + '">' + ctaLbl + '</button>';
      }

      var reglasHtml = info.reglas
        ? '<details class="torneo-reglas"><summary>Ver reglas del torneo</summary><p>' + GW.escapeHtml(info.reglas) + '</p></details>'
        : '';

      return (
        '<article class="torneo-card ' + (miInsc ? 'is-enrolled' : '') + '">'
        + '<div>'
        + '  <div class="torneo-game-line">'
        + '    <span class="torneo-game-name">' + GW.escapeHtml(juego.nombre || 'Torneo')
        + (juego.plataforma ? ' · ' + GW.escapeHtml(juego.plataforma) : '') + '</span>'
        + (juego.pegi ? '<span class="badge-tag is-pegi">PEGI ' + GW.escapeHtml(juego.pegi) + '</span>' : '')
        + '  </div>'
        + '  <h3>' + GW.escapeHtml(act.titulo) + '</h3>'
        + '  <p class="activity-desc">' + GW.escapeHtml(act.descripcion) + '</p>'
        + '  <ul class="torneo-details">'
        + '    <li><strong>Fecha:</strong> ' + GW.escapeHtml(GW.formatDateTimeHuman(act.fecha_inicio))
        + ' – ' + GW.escapeHtml(GW.formatTime(act.fecha_fin)) + '</li>'
        + '    <li><strong>Sala:</strong> ' + GW.escapeHtml(salaTxt) + '</li>'
        + (info.formato ? '<li><strong>Formato:</strong> ' + GW.escapeHtml(info.formato) + '</li>' : '')
        + (info.premios ? '<li><strong>Premios:</strong> ' + GW.escapeHtml(info.premios) + '</li>' : '')
        + '  </ul>'
        + reglasHtml
        + '</div>'
        + '<div class="torneo-card-footer">'
        + '  <span class="capacity-text ' + (act.aforo_completo ? 'is-full' : '') + '">' + GW.escapeHtml(capacityTxt) + '</span>'
        + btnHtml
        + '</div>'
        + '</article>'
      );
    }).join('');
  }

  function syncClasifTabsState() {
    if (!clasifTabs) return;
    clasifTabs.querySelectorAll('[data-torneo-tab]').forEach(function (btn) {
      var isSelected = Number(btn.getAttribute('data-torneo-tab')) === selectedTorneoId;
      btn.classList.toggle('is-active', isSelected);
      btn.setAttribute('aria-selected', isSelected ? 'true' : 'false');
      btn.setAttribute('tabindex', isSelected ? '0' : '-1');
    });
    if (clasifContent && selectedTorneoId !== null) {
      clasifContent.setAttribute('aria-labelledby', 'clasif-tab-' + selectedTorneoId);
    }
  }

  function renderClasificacion(torneos) {
    if (!clasifTabs || !clasifContent) return;

    if (torneos.length === 0) {
      lastClasifSignature = '';
      clasifTabs.innerHTML = '';
      clasifContent.innerHTML = '<div class="programa-empty">Sin cuadros publicados.</div>';
      return;
    }

    var existeSeleccionado = torneos.some(function (t) { return t.id === selectedTorneoId; });
    if (!existeSeleccionado) {
      selectedTorneoId = torneos[0].id;
    }

    var signature = torneos.map(function (t) { return t.id; }).join('|');
    if (signature !== lastClasifSignature || clasifTabs.children.length === 0) {
      lastClasifSignature = signature;
      clasifTabs.innerHTML = torneos.map(function (t) {
        var label = (t.torneo && t.torneo.videojuego && t.torneo.videojuego.nombre) || t.titulo;
        var isSelected = t.id === selectedTorneoId;
        return '<button type="button" role="tab" id="clasif-tab-' + GW.escapeHtml(t.id)
          + '" class="pill-btn ' + (isSelected ? 'is-active' : '')
          + '" data-torneo-tab="' + GW.escapeHtml(t.id)
          + '" aria-selected="' + (isSelected ? 'true' : 'false')
          + '" tabindex="' + (isSelected ? '0' : '-1')
          + '" aria-controls="clasificacion-content">' + GW.escapeHtml(label) + '</button>';
      }).join('');
    }
    syncClasifTabsState();

    var torneoActivo = torneos.find(function (t) { return t.id === selectedTorneoId; });
    var partidas = (torneoActivo && torneoActivo.torneo && Array.isArray(torneoActivo.torneo.partidas))
      ? torneoActivo.torneo.partidas
      : [];

    if (partidas.length === 0) {
      clasifContent.innerHTML =
        '<div class="programa-empty">Cuadro pendiente de sorteo. Las eliminatorias aparecerán al comenzar el torneo.</div>';
      return;
    }

    var rondasOrder = [];
    var porRonda = {};
    partidas.forEach(function (p) {
      if (!porRonda[p.ronda]) {
        porRonda[p.ronda] = [];
        rondasOrder.push(p.ronda);
      }
      porRonda[p.ronda].push(p);
    });

    clasifContent.innerHTML =
      '<div class="bracket-grid">'
      + rondasOrder.map(function (ronda) {
        var matchesHtml = porRonda[ronda].map(function (m) {
          var p1Name = m.participante_1 || 'Por determinar';
          var p2Name = m.participante_2 || 'Por determinar';
          var p1Win = m.ganador_inscripcion_id && m.ganador_inscripcion_id === m.inscripcion_1_id;
          var p2Win = m.ganador_inscripcion_id && m.ganador_inscripcion_id === m.inscripcion_2_id;
          var score1 = m.estado_partida === 'pendiente' ? '-' : (m.puntos_1 !== null && m.puntos_1 !== undefined ? m.puntos_1 : '-');
          var score2 = m.estado_partida === 'pendiente' ? '-' : (m.puntos_2 !== null && m.puntos_2 !== undefined ? m.puntos_2 : '-');

          var isLive = m.estado_partida === 'en_juego';
          var liveBadge = isLive
            ? '<div class="match-live-badge"><span class="match-live-dot" aria-hidden="true"></span>En directo</div>'
            : '';

          return (
            '<div class="match-box ' + (isLive ? 'is-live' : '') + '">'
            + liveBadge
            + '<div class="match-player ' + (p1Win ? 'is-winner' : '') + (!m.participante_1 ? ' is-empty' : '') + '">'
            + '  <span>' + GW.escapeHtml(p1Name) + (p1Win ? '<span class="sr-only"> (Ganador)</span>' : '') + '</span>'
            + '  <span class="match-score">' + GW.escapeHtml(score1) + '</span>'
            + '</div>'
            + '<div class="match-player ' + (p2Win ? 'is-winner' : '') + (!m.participante_2 ? ' is-empty' : '') + '">'
            + '  <span>' + GW.escapeHtml(p2Name) + (p2Win ? '<span class="sr-only"> (Ganador)</span>' : '') + '</span>'
            + '  <span class="match-score">' + GW.escapeHtml(score2) + '</span>'
            + '</div>'
            + '</div>'
          );
        }).join('');

        return (
          '<div class="bracket-round">'
          + '<h4>' + GW.escapeHtml(ronda) + '</h4>'
          + matchesHtml
          + '</div>'
        );
      }).join('')
      + '</div>';
  }

  function renderAll() {
    var torneos = GW.AppState.actividades.filter(function (a) {
      return a.tipo === 'torneo';
    });
    renderTorneosCards(torneos);
    renderClasificacion(torneos);
  }

  if (torneosGrid) {
    torneosGrid.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-enroll-id]');
      if (!btn || btn.disabled) return;
      GW.requestEnroll(btn.getAttribute('data-enroll-id'));
    });
  }

  if (clasifTabs) {
    clasifTabs.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-torneo-tab]');
      if (!btn) return;
      selectedTorneoId = Number(btn.getAttribute('data-torneo-tab'));
      var torneos = GW.AppState.actividades.filter(function (a) { return a.tipo === 'torneo'; });
      renderClasificacion(torneos);
    });

    clasifTabs.addEventListener('keydown', function (e) {
      var tabs = Array.prototype.slice.call(clasifTabs.querySelectorAll('[role="tab"]'));
      if (tabs.length === 0) return;
      var idx = tabs.indexOf(document.activeElement);
      if (idx === -1) return;

      var nextIdx = -1;
      if (e.key === 'ArrowRight') nextIdx = (idx + 1) % tabs.length;
      else if (e.key === 'ArrowLeft') nextIdx = (idx - 1 + tabs.length) % tabs.length;
      else if (e.key === 'Home') nextIdx = 0;
      else if (e.key === 'End') nextIdx = tabs.length - 1;
      if (nextIdx === -1) return;

      e.preventDefault();
      var targetTab = tabs[nextIdx];
      selectedTorneoId = Number(targetTab.getAttribute('data-torneo-tab'));
      var torneos = GW.AppState.actividades.filter(function (a) { return a.tipo === 'torneo'; });
      renderClasificacion(torneos);
      var updatedTab = document.getElementById(targetTab.id);
      if (updatedTab) updatedTab.focus();
    });
  }

  function renderLoading() {
    if (torneosGrid) {
      torneosGrid.innerHTML =
        '<div class="programa-empty gw-loading-state"><span class="gw-spinner" aria-hidden="true"></span><span>Cargando torneos oficiales...</span></div>';
    }
  }

  function renderError() {
    if (torneosGrid) {
      torneosGrid.innerHTML =
        '<div class="programa-empty">'
        + '<p>No se pudieron cargar los torneos en este momento.</p>'
        + '<div class="programa-empty-actions">'
        + '<button type="button" class="btn-secondary-modal" data-retry-activities="1">Reintentar</button>'
        + '</div>'
        + '</div>';
    }
    if (clasifContent) {
      clasifContent.innerHTML = '<div class="programa-empty">No se han podido cargar los cuadros de clasificación.</div>';
    }
  }

  document.addEventListener('gw:activities-loading', renderLoading);
  document.addEventListener('gw:activities-updated', renderAll);
  document.addEventListener('gw:activities-error', renderError);

  if (Array.isArray(GW.AppState.actividades) && GW.AppState.actividades.length > 0) {
    renderAll();
  }
})();
