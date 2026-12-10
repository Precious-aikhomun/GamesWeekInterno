// js/mis-inscripciones.js
(function () {
  var GW = window.GW;

  var listEl = document.getElementById('mis-inscripciones-list');
  var countEl = document.getElementById('mis-insc-count');
  var feedbackEl = document.getElementById('mis-insc-feedback');
  var toggleCanceladas = document.getElementById('toggle-canceladas');

  function estadoLabel(item) {
    if (item.estado === 'confirmada') return 'Confirmada';
    if (item.estado === 'lista_espera') {
      return item.posicion_lista_espera
        ? 'Lista de espera #' + item.posicion_lista_espera
        : 'Lista de espera';
    }
    return 'Cancelada';
  }

  function renderLista(items) {
    if (!listEl || !countEl) return;

    var activas = items.filter(function (i) { return i.estado !== 'cancelada'; }).length;
    countEl.textContent = activas === 1
      ? '1 inscripción activa'
      : activas + ' inscripciones activas';

    if (items.length === 0) {
      var progHref = document.getElementById('programa') ? '#programa' : GW.resolveUrl('#programa');
      var tornHref = document.getElementById('torneos') ? '#torneos' : GW.resolveUrl('#torneos');
      listEl.innerHTML =
        '<div class="programa-empty">'
        + '<p>Todavía no estás inscrito en ninguna actividad. Puedes apuntarte directamente desde el Programa o los Torneos.</p>'
        + '<div class="mis-insc-empty-links">'
        + '<a href="' + GW.escapeHtml(progHref) + '" class="btn-secondary-modal" data-close-modal="modal-mis-inscripciones">Ir al Programa</a>'
        + '<a href="' + GW.escapeHtml(tornHref) + '" class="btn-secondary-modal" data-close-modal="modal-mis-inscripciones">Ver Torneos</a>'
        + '</div>'
        + '</div>';
      return;
    }

    listEl.innerHTML = items.map(function (item) {
      var cancelled = item.estado === 'cancelada';
      var salaTxt = item.sala ? item.sala.nombre : 'Por confirmar';
      var torneoInfo = item.torneo
        ? '<span><strong>Juego:</strong> ' + GW.escapeHtml(item.torneo.videojuego || '') + '</span>'
        : '';
      var equipoInfo = item.nombre_equipo
        ? '<span><strong>Equipo:</strong> ' + GW.escapeHtml(item.nombre_equipo) + '</span>'
        : '';

      var cancelBtn = '';
      if (!cancelled && !item.finalizada && !item.inscripcion_cerrada) {
        cancelBtn =
          '<button type="button" class="btn-danger-modal btn-cancelar-insc" data-insc-id="'
          + GW.escapeHtml(item.inscripcion_id) + '" data-item-estado="' + GW.escapeHtml(item.estado)
          + '" data-item-titulo="' + GW.escapeHtml(item.titulo)
          + '" aria-label="Cancelar inscripción en ' + GW.escapeHtml(item.titulo)
          + '">Cancelar inscripción</button>';
      } else if (!cancelled && !item.finalizada && item.inscripcion_cerrada) {
        cancelBtn = '<span class="capacity-text">En curso / Cerrada</span>';
      } else if (item.finalizada && !cancelled) {
        cancelBtn = '<span class="capacity-text">Actividad finalizada</span>';
      }

      return (
        '<article class="mis-insc-item ' + (cancelled ? 'is-cancelled' : '') + '">'
        + '<div class="mis-insc-top">'
        + '  <div>'
        + '    <div class="activity-badges">'
        + (item.codigo_programa ? '<span class="badge-tag">' + GW.escapeHtml(item.codigo_programa) + '</span>' : '')
        + '      <span class="badge-tag">' + GW.escapeHtml(GW.getTipoLabel(item.tipo)) + '</span>'
        + '    </div>'
        + '    <h3>' + GW.escapeHtml(item.titulo) + '</h3>'
        + '  </div>'
        + '  <span class="status-pill is-' + GW.escapeHtml(item.estado) + '">' + GW.escapeHtml(estadoLabel(item)) + '</span>'
        + '</div>'
        + '<div class="mis-insc-info">'
        + '  <span><strong>Horario:</strong> ' + GW.escapeHtml(GW.formatDateTimeHuman(item.fecha_inicio))
        + ' – ' + GW.escapeHtml(GW.formatTime(item.fecha_fin)) + '</span>'
        + '  <span><strong>Sala:</strong> ' + GW.escapeHtml(salaTxt) + '</span>'
        + torneoInfo
        + equipoInfo
        + '</div>'
        + '<div class="insc-ticket">'
        + '  <span>Código de acceso:</span>'
        + '  <div class="insc-ticket-actions">'
        + '    <code>' + GW.escapeHtml(item.codigo_acceso) + '</code>'
        + '    <button type="button" class="btn-copy-code" data-copy-code="' + GW.escapeHtml(item.codigo_acceso) + '">Copiar</button>'
        + '  </div>'
        + '</div>'
        + (cancelBtn ? '<div class="mis-insc-bottom">' + cancelBtn + '</div>' : '')
        + '</article>'
      );
    }).join('');
  }

  async function refreshMisInscripciones() {
    if (!GW.AppState.usuario) {
      GW.openLoginModal('Inicia sesión para consultar tus inscripciones.');
      return;
    }

    if (listEl) {
      listEl.innerHTML =
        '<div class="programa-empty gw-loading-state"><span class="gw-spinner" aria-hidden="true"></span><span>Cargando tus inscripciones...</span></div>';
    }
    var incluir = Boolean(toggleCanceladas && toggleCanceladas.checked);
    if (toggleCanceladas) toggleCanceladas.disabled = true;

    try {
      var lista = await GW.loadMisInscripciones(incluir);
      renderLista(lista);
    } catch (err) {
      if (err.sessionExpired || (err.payload && err.payload.requiere_autenticacion)) {
        GW.closeAllModals();
        GW.openLoginModal('Tu sesión ha caducado. Inicia sesión de nuevo.');
        return;
      }
      if (listEl) {
        listEl.innerHTML =
          '<div class="programa-empty">'
          + '<p>No se pudieron cargar tus inscripciones en este momento.</p>'
          + '<button type="button" class="btn-secondary-modal" data-retry-mis-insc="1">Reintentar</button>'
          + '</div>';
      }
      GW.showAlert(feedbackEl, err.message, 'error');
    } finally {
      if (toggleCanceladas) toggleCanceladas.disabled = false;
    }
  }

  async function openMisInscripciones() {
    GW.hideAlert(feedbackEl);
    GW.openModal('modal-mis-inscripciones');
    await refreshMisInscripciones();
  }

  document.addEventListener('click', function (e) {
    var trigger = e.target.closest('[data-open-modal="mis-inscripciones"]');
    if (trigger) {
      openMisInscripciones();
    }
  });

  if (toggleCanceladas) {
    toggleCanceladas.addEventListener('change', refreshMisInscripciones);
  }

  if (listEl) {
    listEl.addEventListener('click', async function (e) {
      var retryBtn = e.target.closest('[data-retry-mis-insc]');
      if (retryBtn) {
        GW.hideAlert(feedbackEl);
        await refreshMisInscripciones();
        return;
      }

      var abortBtn = e.target.closest('[data-abort-cancel]');
      if (abortBtn) {
        var boxToAbort = abortBtn.closest('.cancel-confirm-box');
        var bottomToRestore = abortBtn.closest('.mis-insc-bottom');
        if (boxToAbort && bottomToRestore) {
          var inscIdAbort = boxToAbort.getAttribute('data-insc-id');
          var estadoAbort = boxToAbort.getAttribute('data-item-estado') || '';
          var tituloAbort = boxToAbort.getAttribute('data-item-titulo') || '';
          bottomToRestore.innerHTML =
            '<button type="button" class="btn-danger-modal btn-cancelar-insc" data-insc-id="'
            + GW.escapeHtml(inscIdAbort) + '" data-item-estado="' + GW.escapeHtml(estadoAbort)
            + '" data-item-titulo="' + GW.escapeHtml(tituloAbort)
            + '" aria-label="Cancelar inscripción en ' + GW.escapeHtml(tituloAbort)
            + '">Cancelar inscripción</button>';
          var restoredBtn = bottomToRestore.querySelector('.btn-cancelar-insc');
          if (restoredBtn) restoredBtn.focus();
        }
        return;
      }

      var btn = e.target.closest('.btn-cancelar-insc');
      if (btn && !btn.disabled) {
        var bottomEl = btn.closest('.mis-insc-bottom');
        var idToConfirm = btn.getAttribute('data-insc-id');
        var itemEstado = btn.getAttribute('data-item-estado') || '';
        var itemTitulo = btn.getAttribute('data-item-titulo') || '';
        if (!bottomEl) return;
        var avisoTxt = itemEstado === 'lista_espera'
          ? 'Saldrás de la lista de espera de esta actividad.'
          : 'Perderás tu plaza y pasará a la siguiente persona en lista de espera.';
        bottomEl.innerHTML =
          '<div class="cancel-confirm-box" data-insc-id="' + GW.escapeHtml(idToConfirm)
          + '" data-item-estado="' + GW.escapeHtml(itemEstado)
          + '" data-item-titulo="' + GW.escapeHtml(itemTitulo) + '">'
          + '<p>' + avisoTxt + '</p>'
          + '<div class="cancel-confirm-actions">'
          + '  <button type="button" class="btn-secondary-modal" data-abort-cancel="1">Mantener</button>'
          + '  <button type="button" class="btn-danger-modal is-armed" data-confirm-cancel-id="' + GW.escapeHtml(idToConfirm) + '">Sí, cancelar</button>'
          + '</div>'
          + '</div>';
        var keepBtn = bottomEl.querySelector('[data-abort-cancel]');
        if (keepBtn) keepBtn.focus();
        return;
      }

      var confirmBtn = e.target.closest('[data-confirm-cancel-id]');
      if (!confirmBtn || confirmBtn.disabled) return;

      var inscId = Number(confirmBtn.getAttribute('data-confirm-cancel-id'));
      var abortSibling = confirmBtn.parentElement ? confirmBtn.parentElement.querySelector('[data-abort-cancel]') : null;
      confirmBtn.disabled = true;
      confirmBtn.textContent = 'Cancelando...';
      if (abortSibling) abortSibling.disabled = true;
      GW.hideAlert(feedbackEl);

      try {
        var res = await GW.apiPost('api/cancelar_inscripcion.php', { inscripcion_id: inscId });
        GW.showAlert(feedbackEl, res.mensaje, 'success');

        await Promise.all([
          refreshMisInscripciones(),
          GW.loadActividades().catch(function () { return []; }),
        ]);
      } catch (err) {
        if (err.sessionExpired || (err.payload && err.payload.requiere_autenticacion)) {
          GW.closeAllModals();
          GW.openLoginModal('Tu sesión ha caducado. Inicia sesión de nuevo.');
          return;
        }
        GW.showAlert(feedbackEl, err.message, 'error');
        confirmBtn.disabled = false;
        confirmBtn.textContent = 'Sí, cancelar';
        if (abortSibling) abortSibling.disabled = false;
      }
    });
  }

  window.GW = Object.assign(GW, {
    openMisInscripciones: openMisInscripciones,
  });
})();
