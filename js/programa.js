// js/programa.js
(function () {
  var GW = window.GW;

  var daysContainer = document.getElementById('programa-days');
  var filtersContainer = document.getElementById('programa-filters');
  var gridContainer = document.getElementById('programa-grid');
  var feedbackEl = document.getElementById('programa-feedback');

  var selectedDay = null;
  var selectedFilter = 'all';
  var lastDaysSignature = '';
  var liveStatusEl = document.getElementById('programa-live-status');
  var userSelectedDayManually = false;
  var lastAutoTodayKey = null;
  var midnightTimerId = null;
  var pendingFocusActivity = null;
  var highlightTimerId = null;

  (function applyInitialFilterFromUrl() {
    var paramFilter = new URLSearchParams(window.location.search).get('filtro');
    if (!paramFilter || !filtersContainer) return;
    var matchingBtn = Array.prototype.find.call(
      filtersContainer.querySelectorAll('[data-filter-key]'),
      function (btn) {
        return btn.getAttribute('data-filter-key') === paramFilter;
      }
    );
    if (matchingBtn) {
      selectedFilter = paramFilter;
      selectedDay = 'all';
      userSelectedDayManually = true;
    }
  })();

  function getMadridTodayKey() {
    try {
      return new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Europe/Madrid',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
      }).format(new Date());
    } catch (e) {
      return GW.getTodayLocalIso();
    }
  }

  function getMillisUntilNextMadridMidnight() {
    try {
      var parts = new Intl.DateTimeFormat('en-GB', {
        timeZone: 'Europe/Madrid',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false,
      }).formatToParts(new Date());
      var map = {};
      parts.forEach(function (p) { map[p.type] = Number(p.value); });
      var h = isNaN(map.hour) ? 0 : (map.hour % 24);
      var m = isNaN(map.minute) ? 0 : map.minute;
      var s = isNaN(map.second) ? 0 : map.second;
      var elapsedSec = h * 3600 + m * 60 + s;
      return Math.max(1000, (86400 - elapsedSec + 1) * 1000);
    } catch (e) {
      var now = new Date();
      var next = new Date(now.getFullYear(), now.getMonth(), now.getDate() + 1, 0, 0, 1);
      return Math.max(1000, next.getTime() - now.getTime());
    }
  }

  function getDefaultDayForEvent(days) {
    if (!days || days.length === 0) return 'all';
    var todayKey = getMadridTodayKey();
    lastAutoTodayKey = todayKey;
    if (days.indexOf(todayKey) !== -1) {
      return todayKey;
    }
    return days[0];
  }

  function getUniqueDays(actividades) {
    var seen = {};
    var days = [];
    actividades.forEach(function (act) {
      var key = String(act.fecha_inicio || '').slice(0, 10);
      if (key && !seen[key]) {
        seen[key] = true;
        days.push(key);
      }
    });
    return days.sort();
  }

  function getRooms(actividades) {
    var map = {};
    var list = [];
    actividades.forEach(function (act) {
      if (!act.sala) return;
      if (!map[act.sala.id]) {
        map[act.sala.id] = act.sala;
        list.push(act.sala);
      }
    });
    return list;
  }

  function matchesFilter(act) {
    if (selectedFilter === 'all') return true;
    if (selectedFilter === 'charla' || selectedFilter === 'taller' || selectedFilter === 'torneo') {
      return act.tipo === selectedFilter;
    }
    return act.tematica === selectedFilter;
  }

  function syncDayTabsState() {
    if (!daysContainer) return;
    daysContainer.querySelectorAll('[data-day]').forEach(function (btn) {
      var isSelected = btn.getAttribute('data-day') === selectedDay;
      btn.classList.toggle('is-active', isSelected);
      btn.setAttribute('aria-selected', isSelected ? 'true' : 'false');
      btn.setAttribute('tabindex', isSelected ? '0' : '-1');
    });
    if (gridContainer && selectedDay) {
      gridContainer.setAttribute('aria-labelledby', 'programa-day-tab-' + selectedDay);
    }
  }

  function renderDayTabs(days) {
    if (!daysContainer) return;

    if (!selectedDay || (selectedDay !== 'all' && days.indexOf(selectedDay) === -1)) {
      selectedDay = getDefaultDayForEvent(days);
    }

    var signature = days.join('|');
    if (signature === lastDaysSignature && daysContainer.children.length > 0) {
      syncDayTabsState();
      return;
    }

    lastDaysSignature = signature;
    var html = days.map(function (dayKey) {
      var isSelected = selectedDay === dayKey;
      return '<button type="button" role="tab" id="programa-day-tab-' + GW.escapeHtml(dayKey)
        + '" class="pill-btn ' + (isSelected ? 'is-active' : '')
        + '" data-day="' + GW.escapeHtml(dayKey)
        + '" aria-selected="' + (isSelected ? 'true' : 'false')
        + '" tabindex="' + (isSelected ? '0' : '-1')
        + '" aria-controls="programa-grid">'
        + GW.escapeHtml(GW.formatDayTab(dayKey)) + '</button>';
    }).join('');

    var allSelected = selectedDay === 'all';
    html += '<button type="button" role="tab" id="programa-day-tab-all" class="pill-btn '
      + (allSelected ? 'is-active' : '')
      + '" data-day="all" aria-selected="' + (allSelected ? 'true' : 'false')
      + '" tabindex="' + (allSelected ? '0' : '-1')
      + '" aria-controls="programa-grid">Todos los días</button>';

    daysContainer.innerHTML = html;
    syncDayTabsState();
  }

  function renderFilterButtons() {
    if (!filtersContainer) return;
    filtersContainer.querySelectorAll('[data-filter-key]').forEach(function (btn) {
      var isActive = btn.getAttribute('data-filter-key') === selectedFilter;
      btn.classList.toggle('is-active', isActive);
      btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
    });
  }

  function buildCardHtml(act) {
    var miInsc = act.mi_inscripcion;
    var featured = act.datos_extra && act.datos_extra.destacada ? 'is-featured' : '';
    var enrolledCls = miInsc ? 'is-enrolled' : '';

    var badges = '';
    if (act.tematica) {
      badges += '<span class="badge-tag is-track">' + GW.escapeHtml(act.tematica) + '</span>';
    }
    if (act.tipo === 'torneo') {
      badges += '<span class="badge-tag is-torneo">Torneo</span>';
    }
    if (act.torneo && act.torneo.videojuego && act.torneo.videojuego.pegi > 3) {
      badges += '<span class="badge-tag is-pegi">PEGI ' + GW.escapeHtml(act.torneo.videojuego.pegi) + '</span>';
    }

    var ponentesTxt = '';
    if (Array.isArray(act.ponentes) && act.ponentes.length > 0) {
      ponentesTxt = '<div class="activity-meta">Con '
        + act.ponentes.map(function (p) { return GW.escapeHtml(p.nombre + ' ' + p.apellidos); }).join(', ')
        + '</div>';
    }
    var salaTxt = (act.sala && act.sala.nombre)
      ? '<div class="activity-room">Sala: ' + GW.escapeHtml(act.sala.nombre) + '</div>'
      : '';

    var capacityTxt = '';
    var capacityCls = 'capacity-text';
    if (!act.requiere_inscripcion) {
      capacityTxt = 'Acceso libre';
    } else if (act.aforo_maximo === null) {
      capacityTxt = 'Sin límite de plazas';
    } else if (act.aforo_completo) {
      capacityTxt = 'Aforo completo (' + act.lista_espera_count + ' en espera)';
      capacityCls += ' is-full';
    } else {
      capacityTxt = act.plazas_disponibles + ' / ' + act.aforo_maximo + ' plazas';
    }

    var btnHtml = '';
    var escTitle = GW.escapeHtml(act.titulo);
    if (act.finalizada) {
      btnHtml = '<button type="button" class="btn-apuntarme" disabled>Finalizada</button>';
    } else if (!act.requiere_inscripcion) {
      btnHtml = '<span class="badge-tag is-track">Entrada libre</span>';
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

    var codeTxt = act.codigo_programa
      ? '<span class="activity-code">' + GW.escapeHtml(act.codigo_programa) + '</span>'
      : '';

    return (
      '<article class="activity-card ' + featured + ' ' + enrolledCls + '" data-activity-id="' + GW.escapeHtml(act.id) + '" tabindex="-1">'
      + '<div>'
      + '  <div class="activity-time">' + GW.escapeHtml(GW.formatTimeRange(act.fecha_inicio, act.fecha_fin)) + codeTxt + '</div>'
      + '  <div class="activity-badges">' + badges + '</div>'
      + '  <h4 class="activity-title">' + GW.escapeHtml(act.titulo) + '</h4>'
      + '  <p class="activity-desc">' + GW.escapeHtml(act.descripcion) + '</p>'
      + salaTxt
      + ponentesTxt
      + '</div>'
      + '<div class="activity-footer">'
      + '  <span class="' + capacityCls + '">' + GW.escapeHtml(capacityTxt) + '</span>'
      + btnHtml
      + '</div>'
      + '</article>'
    );
  }

  function renderDaySchedule(dayKey, actsDelDia, rooms) {
    // Usar solo las salas que tienen al menos 1 actividad ese día si hay filtro activo, o todas las salas del evento
    var activeRooms = rooms.filter(function (room) {
      return actsDelDia.some(function (a) { return a.sala && a.sala.id === room.id; });
    });
    if (activeRooms.length === 0) activeRooms = rooms;

    // Agrupar franjas horarias por hora de inicio
    var timeSlots = [];
    var byTimeRoom = {};

    actsDelDia.forEach(function (act) {
      var timeKey = GW.formatTime(act.fecha_inicio);
      var roomId = act.sala ? act.sala.id : 0;
      if (!byTimeRoom[timeKey]) {
        byTimeRoom[timeKey] = {};
        timeSlots.push(timeKey);
      }
      if (!byTimeRoom[timeKey][roomId]) {
        byTimeRoom[timeKey][roomId] = [];
      }
      byTimeRoom[timeKey][roomId].push(act);
    });

    timeSlots.sort();

    var html = '<div class="programa-day-block">'
      + '<h3 class="programa-day-heading">' + GW.escapeHtml(GW.formatDayHeading(dayKey)) + '</h3>'
      + '<div class="schedule-table-wrap" tabindex="0" aria-label="Horario por salas">'
      + '<div class="schedule-grid" data-cols="' + activeRooms.length + '">'
      + '<div class="schedule-time-label schedule-corner-label">Hora</div>';

    activeRooms.forEach(function (room) {
      html += '<div class="schedule-col-header">'
        + '<strong>' + GW.escapeHtml(room.nombre) + '</strong>'
        + (room.ubicacion ? '<small>' + GW.escapeHtml(room.ubicacion) + '</small>' : '')
        + '</div>';
    });

    timeSlots.forEach(function (timeKey) {
      html += '<div class="schedule-time-label">' + GW.escapeHtml(timeKey) + '</div>';
      activeRooms.forEach(function (room) {
        var acts = (byTimeRoom[timeKey] && byTimeRoom[timeKey][room.id]) || [];
        if (acts.length === 0) {
          html += '<div class="schedule-empty-cell" aria-hidden="true"></div>';
        } else {
          html += '<div class="schedule-slot-stack">'
            + acts.map(buildCardHtml).join('')
            + '</div>';
        }
      });
    });

    html += '</div></div></div>';
    return html;
  }

  function renderPrograma() {
    if (!gridContainer) return;

    var allActs = GW.AppState.actividades;
    var allDays = getUniqueDays(allActs);
    renderDayTabs(allDays);
    renderFilterButtons();

    var filtered = allActs.filter(matchesFilter);
    if (selectedDay !== 'all') {
      filtered = filtered.filter(function (a) {
        return String(a.fecha_inicio || '').slice(0, 10) === selectedDay;
      });
    }

    if (liveStatusEl) {
      liveStatusEl.textContent = filtered.length === 0
        ? 'No hay actividades que coincidan con los filtros seleccionados.'
        : (filtered.length === 1
          ? '1 actividad mostrada en el programa.'
          : filtered.length + ' actividades mostradas en el programa.');
    }

    if (filtered.length === 0) {
      var recoveryBtns = '';
      if (selectedDay !== 'all') {
        recoveryBtns += '<button type="button" class="btn-secondary-modal" data-programa-action="all-days">Ver en todos los días</button>';
      }
      if (selectedFilter !== 'all') {
        recoveryBtns += '<button type="button" class="btn-secondary-modal" data-programa-action="reset">Restablecer filtros</button>';
      }
      gridContainer.innerHTML =
        '<div class="programa-empty">'
        + '<p>No hay actividades que coincidan con el día o filtro seleccionado.</p>'
        + (recoveryBtns ? '<div class="programa-empty-actions">' + recoveryBtns + '</div>' : '')
        + '</div>';
      return;
    }

    var rooms = getRooms(allActs);
    var daysToShow = getUniqueDays(filtered);
    gridContainer.innerHTML = daysToShow.map(function (dayKey) {
      var dayActs = filtered.filter(function (a) {
        return String(a.fecha_inicio || '').slice(0, 10) === dayKey;
      });
      return renderDaySchedule(dayKey, dayActs, rooms);
    }).join('');
  }

  if (daysContainer) {
    daysContainer.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-day]');
      if (!btn) return;
      selectedDay = btn.getAttribute('data-day');
      userSelectedDayManually = true;
      renderPrograma();
    });

    daysContainer.addEventListener('keydown', function (e) {
      var tabs = Array.prototype.slice.call(daysContainer.querySelectorAll('[role="tab"]'));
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
      selectedDay = targetTab.getAttribute('data-day');
      userSelectedDayManually = true;
      renderPrograma();
      var updatedTab = document.getElementById(targetTab.id);
      if (updatedTab) updatedTab.focus();
    });
  }

  if (filtersContainer) {
    filtersContainer.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-filter-key]');
      if (!btn) return;
      selectedFilter = btn.getAttribute('data-filter-key');
      if (selectedDay !== 'all') {
        var acts = GW.AppState.actividades;
        var hasInSelectedDay = acts.some(function (a) {
          return matchesFilter(a) && String(a.fecha_inicio || '').slice(0, 10) === selectedDay;
        });
        if (!hasInSelectedDay && acts.some(matchesFilter)) {
          selectedDay = 'all';
        }
      }
      renderPrograma();
    });
  }

  if (gridContainer) {
    gridContainer.addEventListener('click', function (e) {
      var actionBtn = e.target.closest('[data-programa-action]');
      if (actionBtn) {
        var action = actionBtn.getAttribute('data-programa-action');
        if (action === 'all-days') {
          selectedDay = 'all';
          userSelectedDayManually = true;
        } else if (action === 'reset') {
          selectedDay = 'all';
          selectedFilter = 'all';
          userSelectedDayManually = true;
        }
        renderPrograma();
        return;
      }

      var btn = e.target.closest('[data-enroll-id]');
      if (!btn || btn.disabled) return;
      GW.requestEnroll(btn.getAttribute('data-enroll-id'));
    });
  }

  function scrollBehavior() {
    return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches
      ? 'auto'
      : 'smooth';
  }

  function focusProgramaActivity(activityId, dayKey) {
    if (!gridContainer) return;
    var numericId = Number(activityId);
    var acts = GW.AppState.actividades;

    if (!Array.isArray(acts) || acts.length === 0) {
      pendingFocusActivity = { id: numericId, dayKey: dayKey || null };
      var progFallback = document.getElementById('programa');
      if (progFallback) {
        progFallback.scrollIntoView({ behavior: scrollBehavior() });
      }
      return;
    }

    var act = GW.findActividadById(numericId);
    var resolvedDay = (act && String(act.fecha_inicio || '').slice(0, 10)) || dayKey || 'all';
    selectedFilter = 'all';
    selectedDay = resolvedDay;
    userSelectedDayManually = true;
    renderPrograma();

    var cardEl = gridContainer.querySelector('.activity-card[data-activity-id="' + numericId + '"]');
    var scrollTarget = cardEl || document.getElementById('programa');
    if (cardEl) {
      gridContainer.querySelectorAll('.activity-card.is-highlighted').forEach(function (el) {
        el.classList.remove('is-highlighted');
      });
      cardEl.classList.add('is-highlighted');
      if (highlightTimerId) clearTimeout(highlightTimerId);
      highlightTimerId = setTimeout(function () {
        cardEl.classList.remove('is-highlighted');
      }, 2600);
    }
    window.requestAnimationFrame(function () {
      if (scrollTarget) {
        scrollTarget.scrollIntoView({ behavior: scrollBehavior(), block: cardEl ? 'center' : 'start' });
      }
      if (cardEl) {
        cardEl.focus({ preventScroll: true });
      }
    });
  }

  // Enlaces clicables en Ponentes navegan directamente a esa actividad en Programa
  document.addEventListener('click', function (e) {
    var actLink = e.target.closest('a[data-programa-activity-id]');
    if (!actLink || !gridContainer) return;
    e.preventDefault();
    focusProgramaActivity(
      actLink.getAttribute('data-programa-activity-id'),
      actLink.getAttribute('data-programa-day')
    );
  });

  // Enlaces externos de filtro (si existen) filtran el programa automáticamente
  document.addEventListener('click', function (e) {
    var link = e.target.closest('[data-programa-filter]');
    if (!link || !gridContainer) return;
    e.preventDefault();
    selectedFilter = link.getAttribute('data-programa-filter') || 'all';
    selectedDay = 'all';
    userSelectedDayManually = true;
    renderPrograma();
    var progSection = document.getElementById('programa');
    if (progSection) {
      progSection.scrollIntoView({ behavior: scrollBehavior() });
    }
  });

  function renderLoading() {
    if (feedbackEl) {
      GW.hideAlert(feedbackEl);
    }
    if (gridContainer) {
      gridContainer.innerHTML =
        '<div class="programa-empty gw-loading-state"><span class="gw-spinner" aria-hidden="true"></span><span>Cargando programación oficial de Gaming Week by CCC 2027...</span></div>';
    }
  }

  function renderError(err) {
    if (gridContainer) {
      gridContainer.innerHTML =
        '<div class="programa-empty">'
        + '<p>No se ha podido cargar el programa en este momento.</p>'
        + '<div class="programa-empty-actions">'
        + '<button type="button" class="btn-secondary-modal" data-retry-activities="1">Reintentar</button>'
        + '</div>'
        + '</div>';
    }
    if (feedbackEl && err && err.message) {
      GW.showAlert(feedbackEl, err.message, 'error');
    }
  }

  function checkAndAdvanceDayAtMidnight() {
    var currentTodayKey = getMadridTodayKey();
    if (!lastAutoTodayKey) {
      lastAutoTodayKey = currentTodayKey;
      return;
    }
    if (currentTodayKey === lastAutoTodayKey) return;

    var prevTodayKey = lastAutoTodayKey;
    lastAutoTodayKey = currentTodayKey;

    var days = getUniqueDays(GW.AppState.actividades);
    if (days.indexOf(currentTodayKey) !== -1 && (!userSelectedDayManually || selectedDay === prevTodayKey)) {
      selectedDay = currentTodayKey;
      userSelectedDayManually = false;
      renderPrograma();
    }
  }

  function scheduleMidnightAdvance() {
    if (midnightTimerId) {
      clearTimeout(midnightTimerId);
    }
    midnightTimerId = setTimeout(function () {
      checkAndAdvanceDayAtMidnight();
      scheduleMidnightAdvance();
    }, getMillisUntilNextMadridMidnight());
  }

  document.addEventListener('visibilitychange', function () {
    if (!document.hidden) {
      checkAndAdvanceDayAtMidnight();
    }
  });

  document.addEventListener('gw:activities-loading', renderLoading);
  document.addEventListener('gw:activities-updated', function () {
    if (feedbackEl) GW.hideAlert(feedbackEl);
    renderPrograma();
    if (pendingFocusActivity) {
      var req = pendingFocusActivity;
      pendingFocusActivity = null;
      focusProgramaActivity(req.id, req.dayKey);
    }
  });
  document.addEventListener('gw:activities-error', function (e) {
    renderError(e.detail && e.detail.error);
  });

  scheduleMidnightAdvance();

  document.addEventListener('DOMContentLoaded', async function () {
    try {
      await GW.loadActividades();
    } catch (err) {
      GW.emit('gw:activities-error', { error: err });
    }
  });
})();
