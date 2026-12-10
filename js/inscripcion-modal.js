// js/inscripcion-modal.js
(function () {
  var GW = window.GW;

  var summaryEl = document.getElementById('insc-summary');
  var overlapWarningEl = document.getElementById('insc-overlap-warning');
  var formEl = document.getElementById('form-inscripcion');
  var inputActId = document.getElementById('insc-actividad-id');
  var torneoFields = document.getElementById('insc-torneo-fields');
  var inputNickname = document.getElementById('insc-nickname');
  var nicknameHint = document.getElementById('insc-nickname-hint');
  var equipoGroup = document.getElementById('insc-equipo-group');
  var inputEquipo = document.getElementById('insc-equipo');
  var errorEl = document.getElementById('insc-error');
  var successEl = document.getElementById('insc-success');
  var actionsPending = document.getElementById('insc-actions-pending');
  var actionsDone = document.getElementById('insc-actions-done');
  var btnSubmit = document.getElementById('btn-submit-inscripcion');
  var btnVerMias = document.getElementById('btn-insc-ver-mias');

  var currentActividad = null;
  var modalSessionSeq = 0;

  function calcularEdadEnFecha(fechaNacIso, fechaRefSql) {
    if (!fechaNacIso || !/^\d{4}-\d{2}-\d{2}$/.test(String(fechaNacIso))) return null;
    var nacParts = String(fechaNacIso).split('-').map(Number);
    var refDate = GW.parseDateTime(fechaRefSql) || new Date();
    var edad = refDate.getFullYear() - nacParts[0];
    var mDiff = (refDate.getMonth() + 1) - nacParts[1];
    if (mDiff < 0 || (mDiff === 0 && refDate.getDate() < nacParts[2])) {
      edad -= 1;
    }
    return edad;
  }

  function findOverlappingActivities(actividad) {
    var start = GW.parseDateTime(actividad.fecha_inicio);
    var end = GW.parseDateTime(actividad.fecha_fin);
    if (!start || !end) return [];

    return GW.AppState.actividades.filter(function (otra) {
      if (otra.id === actividad.id || !otra.mi_inscripcion) return false;
      var oStart = GW.parseDateTime(otra.fecha_inicio);
      var oEnd = GW.parseDateTime(otra.fecha_fin);
      if (!oStart || !oEnd) return false;
      return oStart < end && oEnd > start;
    });
  }

  function renderSummary(actividad) {
    if (!summaryEl) return;

    var badges = '';
    if (actividad.codigo_programa) {
      badges += '<span class="badge-tag">' + GW.escapeHtml(actividad.codigo_programa) + '</span>';
    }
    badges += '<span class="badge-tag ' + (actividad.tipo === 'torneo' ? 'is-torneo' : '') + '">'
      + GW.escapeHtml(GW.getTipoLabel(actividad.tipo)) + '</span>';

    if (actividad.torneo && actividad.torneo.videojuego && actividad.torneo.videojuego.pegi) {
      badges += '<span class="badge-tag is-pegi">PEGI ' + GW.escapeHtml(actividad.torneo.videojuego.pegi) + '</span>';
    }

    var salaTxt = actividad.sala
      ? actividad.sala.nombre + (actividad.sala.ubicacion ? ' (' + actividad.sala.ubicacion + ')' : '')
      : 'Por confirmar';

    var plazasHtml = '';
    if (actividad.aforo_maximo === null) {
      plazasHtml = '<strong>Plazas:</strong> Aforo ilimitado';
    } else if (actividad.aforo_completo) {
      plazasHtml = '<strong class="is-waitlist-label">Estado:</strong> Aforo completo — entrarás en lista de espera ('
        + GW.escapeHtml(actividad.lista_espera_count) + ' en cola)';
    } else {
      plazasHtml = '<strong>Plazas disponibles:</strong> '
        + GW.escapeHtml(actividad.plazas_disponibles) + ' de ' + GW.escapeHtml(actividad.aforo_maximo);
    }

    var torneoExtra = '';
    if (actividad.torneo) {
      torneoExtra =
        '<div><strong>Juego:</strong> ' + GW.escapeHtml(actividad.torneo.videojuego.nombre)
        + ' (' + GW.escapeHtml(actividad.torneo.videojuego.plataforma) + ')</div>'
        + '<div><strong>Formato:</strong> ' + GW.escapeHtml(actividad.torneo.formato) + '</div>';
    }

    var requisitosExtra = '';
    if (actividad.datos_extra && actividad.datos_extra.requisitos && actividad.datos_extra.requisitos !== 'Ninguno') {
      requisitosExtra = '<div><strong>Requisitos:</strong> ' + GW.escapeHtml(actividad.datos_extra.requisitos) + '</div>';
    }

    var reglasHtml = '';
    if (actividad.torneo && actividad.torneo.reglas) {
      reglasHtml =
        '<details class="insc-reglas"><summary>Ver reglas del torneo</summary><p>'
        + GW.escapeHtml(actividad.torneo.reglas)
        + '</p></details>';
    }

    summaryEl.innerHTML =
      '<div class="activity-badges">' + badges + '</div>'
      + '<h3>' + GW.escapeHtml(actividad.titulo) + '</h3>'
      + '<div class="insc-summary-meta">'
      + '<div><strong>Horario:</strong> ' + GW.escapeHtml(GW.formatDayTab(String(actividad.fecha_inicio).slice(0, 10)))
      + ' · ' + GW.escapeHtml(GW.formatTimeRange(actividad.fecha_inicio, actividad.fecha_fin)) + '</div>'
      + '<div><strong>Sala:</strong> ' + GW.escapeHtml(salaTxt) + '</div>'
      + '<div>' + plazasHtml + '</div>'
      + torneoExtra
      + requisitosExtra
      + '</div>'
      + reglasHtml;
  }

  function openInscripcionModal(actividad) {
    if (!actividad) return;
    currentActividad = actividad;
    modalSessionSeq += 1;

    GW.hideAlert(errorEl);
    GW.hideAlert(successEl);
    GW.hideAlert(overlapWarningEl);
    GW.clearFieldErrors(formEl);
    if (successEl) successEl.innerHTML = '';

    if (inputActId) inputActId.value = String(actividad.id);
    renderSummary(actividad);

    var solapadas = findOverlappingActivities(actividad);
    if (solapadas.length > 0) {
      var nombres = solapadas.map(function (s) {
        return '"' + s.titulo + '" (' + GW.formatTimeRange(s.fecha_inicio, s.fecha_fin) + ')';
      }).join(', ');
      GW.showAlert(
        overlapWarningEl,
        'Aviso: esta actividad coincide en horario con ' + nombres + '.',
        'warning'
      );
    }

    var esTorneo = actividad.tipo === 'torneo';
    if (torneoFields) {
      torneoFields.classList.toggle('is-hidden', !esTorneo);
    }

    if (esTorneo && inputNickname) {
      var nickActual = (GW.AppState.usuario && GW.AppState.usuario.nickname) ? GW.AppState.usuario.nickname : '';
      inputNickname.value = nickActual;
      inputNickname.required = true;
      if (nicknameHint) {
        nicknameHint.textContent = nickActual
          ? 'Ya tienes guardado este Gamer Tag; puedes mantenerlo o editarlo antes de confirmar.'
          : 'Obligatorio para participar en torneos y personalizar tu perfil.';
      }
    } else if (inputNickname) {
      inputNickname.value = '';
      inputNickname.required = false;
    }

    var porEquipos = Boolean(actividad.datos_extra && actividad.datos_extra.por_equipos);
    if (equipoGroup && inputEquipo) {
      equipoGroup.classList.toggle('is-hidden', !(esTorneo && porEquipos));
      inputEquipo.value = '';
    }

    if (actionsPending) actionsPending.classList.remove('is-hidden');
    if (actionsDone) actionsDone.classList.add('is-hidden');

    var bloqueada = false;
    var bloqueoMsg = '';
    var bloqueoBtnTxt = '';

    if (actividad.finalizada || actividad.inscripcion_cerrada) {
      bloqueada = true;
      bloqueoMsg = 'El plazo de inscripción para esta actividad ya ha cerrado.';
      bloqueoBtnTxt = 'Inscripción cerrada';
    } else if (esTorneo && actividad.torneo && actividad.torneo.videojuego && actividad.torneo.videojuego.pegi > 3) {
      var pegi = Number(actividad.torneo.videojuego.pegi);
      var edad = GW.AppState.usuario ? calcularEdadEnFecha(GW.AppState.usuario.fecha_nacimiento, actividad.fecha_inicio) : null;
      if (edad !== null && edad < pegi) {
        bloqueada = true;
        bloqueoMsg = 'Este torneo requiere edad mínima PEGI ' + pegi + ' en la fecha del evento.';
        bloqueoBtnTxt = 'No cumple edad mínima';
      }
    }

    if (bloqueada) {
      GW.showAlert(errorEl, bloqueoMsg, 'error');
    }

    if (btnSubmit) {
      btnSubmit.disabled = bloqueada;
      btnSubmit.textContent = bloqueada
        ? bloqueoBtnTxt
        : (actividad.aforo_completo ? 'Apuntarme a lista de espera' : 'Confirmar inscripción');
    }

    GW.openModal('modal-inscripcion');
  }

  if (inputNickname) {
    inputNickname.addEventListener('input', function () {
      GW.clearFieldError(inputNickname);
    });
  }

  if (formEl) {
    formEl.addEventListener('submit', async function (e) {
      e.preventDefault();
      if (!currentActividad) return;

      GW.hideAlert(errorEl);
      GW.hideAlert(successEl);
      GW.clearFieldErrors(formEl);

      var payload = {
        actividad_id: Number(currentActividad.id),
      };

      if (currentActividad.tipo === 'torneo') {
        var nick = inputNickname ? inputNickname.value.trim() : '';
        if (!nick) {
          var msgNick = 'Necesitas indicar tu Nickname / Gamer Tag para apuntarte a un torneo.';
          if (inputNickname) GW.setFieldError(inputNickname, msgNick);
          GW.showAlert(errorEl, msgNick, 'error');
          if (inputNickname) inputNickname.focus();
          return;
        }
        payload.nickname = nick;
        if (inputEquipo && !equipoGroup.classList.contains('is-hidden')) {
          payload.nombre_equipo = inputEquipo.value.trim();
        }
      }

      var actividadSnapshot = currentActividad;
      var submitSeq = modalSessionSeq;

      btnSubmit.disabled = true;
      btnSubmit.textContent = 'Procesando...';

      try {
        var res = await GW.apiPost('api/inscripcion.php', payload);

        if (res.nickname && GW.AppState.usuario) {
          GW.AppState.usuario.nickname = res.nickname;
          GW.updateHeaderAuth();
        }

        if (submitSeq === modalSessionSeq && currentActividad && currentActividad.id === actividadSnapshot.id) {
          if (successEl) {
            successEl.classList.remove('is-hidden', 'is-error', 'is-warning');
            successEl.classList.add('is-success');
            var badgeEstado = res.estado === 'lista_espera'
              ? 'Lista de espera (#' + GW.escapeHtml(res.posicion_lista_espera || '-') + ')'
              : 'Plaza confirmada';
            successEl.innerHTML =
              '<strong>' + GW.escapeHtml(res.mensaje) + '</strong>'
              + '<div class="insc-ticket">'
              + '<span>' + badgeEstado + ' · Código de acceso:</span>'
              + '<div class="insc-ticket-actions">'
              + '<code>' + GW.escapeHtml(res.codigo_acceso) + '</code>'
              + '<button type="button" class="btn-copy-code" data-copy-code="' + GW.escapeHtml(res.codigo_acceso) + '">Copiar</button>'
              + '</div>'
              + '</div>';
          }

          if (actionsPending) actionsPending.classList.add('is-hidden');
          if (actionsDone) {
            actionsDone.classList.remove('is-hidden');
            var doneBtn = actionsDone.querySelector('[data-close-modal]');
            if (doneBtn) doneBtn.focus();
          }
        }

        var actLocal = GW.findActividadById(actividadSnapshot.id);
        if (actLocal) {
          actLocal.mi_inscripcion = {
            inscripcion_id: res.inscripcion_id,
            estado: res.estado,
            codigo_acceso: res.codigo_acceso,
            nombre_equipo: payload.nombre_equipo || null,
          };
          if (res.estado === 'confirmada') {
            actLocal.plazas_ocupadas = (Number(actLocal.plazas_ocupadas) || 0) + 1;
            if (actLocal.aforo_maximo !== null) {
              actLocal.plazas_disponibles = Math.max(0, Number(actLocal.aforo_maximo) - actLocal.plazas_ocupadas);
              actLocal.aforo_completo = actLocal.plazas_disponibles <= 0;
            }
          } else if (res.estado === 'lista_espera') {
            actLocal.lista_espera_count = (Number(actLocal.lista_espera_count) || 0) + 1;
            actLocal.aforo_completo = true;
          }
          GW.emit('gw:activities-updated', { actividades: GW.AppState.actividades });
        }

        await GW.loadMisInscripciones(false).catch(function () { return []; });
      } catch (err) {
        if (submitSeq !== modalSessionSeq || !currentActividad || currentActividad.id !== actividadSnapshot.id) {
          return;
        }
        if (err.sessionExpired || (err.payload && err.payload.requiere_autenticacion)) {
          GW.AppState.usuario = null;
          GW.AppState.pendingActivityId = Number(actividadSnapshot.id);
          GW.updateHeaderAuth();
          GW.openAuthForEnroll(actividadSnapshot);
          return;
        }
        GW.showAlert(errorEl, err.message, 'error');
        btnSubmit.disabled = false;
        btnSubmit.textContent = actividadSnapshot.aforo_completo
          ? 'Apuntarme a lista de espera'
          : 'Confirmar inscripción';
      }
    });
  }

  if (btnVerMias) {
    btnVerMias.addEventListener('click', function () {
      if (typeof GW.openMisInscripciones === 'function') {
        GW.openMisInscripciones();
      }
    });
  }

  window.GW = Object.assign(GW, {
    openInscripcionModal: openInscripcionModal,
  });
})();
