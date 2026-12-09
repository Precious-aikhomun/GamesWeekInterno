// js/api.js
(function () {
  var AppState = {
    usuario: null,
    actividades: [],
    misInscripciones: [],
    pendingActivityId: null,
  };

  function escapeHtml(value) {
    if (value === null || value === undefined) return '';
    return String(value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  var baseUrlMeta = document.querySelector('meta[name="gw-base-url"]');
  var BASE_URL = baseUrlMeta ? String(baseUrlMeta.getAttribute('content') || '').replace(/\/+$/, '') : '';
  var csrfMeta = document.querySelector('meta[name="csrf-token"]');
  var csrfToken = csrfMeta ? String(csrfMeta.getAttribute('content') || '') : '';
  var inFlightActividades = null;

  function getCsrfToken() {
    return csrfToken;
  }

  function setCsrfToken(token) {
    if (typeof token !== 'string' || !token) return;
    csrfToken = token;
    if (csrfMeta) {
      csrfMeta.setAttribute('content', token);
    }
  }

  function resolveUrl(path) {
    var str = String(path || '');
    if (/^https?:\/\//i.test(str) || str.charAt(0) === '/') {
      return str;
    }
    return (BASE_URL ? BASE_URL : '') + '/' + str.replace(/^\/+/, '');
  }

  async function requestJson(url, options) {
    var resp;
    try {
      resp = await fetch(resolveUrl(url), Object.assign({ credentials: 'same-origin' }, options || {}));
    } catch (networkErr) {
      var netError = new Error('No se pudo conectar con el servidor. Comprueba tu conexión e inténtalo de nuevo.');
      netError.status = 0;
      netError.isNetworkError = true;
      throw netError;
    }

    var data = null;
    try {
      data = await resp.json();
    } catch (err) {
      data = { success: false, error: 'Respuesta inválida del servidor.' };
    }

    if (data && typeof data.csrf_token === 'string' && data.csrf_token !== '') {
      setCsrfToken(data.csrf_token);
    }

    if (resp.status === 401 && data && data.requiere_autenticacion) {
      handleSessionExpired();
    }

    if (!resp.ok || !data || data.success === false) {
      var rawMsg = (data && data.error) || 'Ha ocurrido un error inesperado.';
      var isCsrfError = resp.status === 403 && data && (
        data.code === 'csrf_invalid' || /csrf|token de seguridad/i.test(String(rawMsg))
      );
      var msg = isCsrfError
        ? 'Tu sesión de seguridad ha caducado. Recarga la página e inténtalo de nuevo.'
        : rawMsg;
      var error = new Error(msg);
      error.status = resp.status;
      error.payload = data || {};
      if (resp.status === 401 && data && data.requiere_autenticacion) {
        error.sessionExpired = true;
      }
      throw error;
    }

    return data;
  }

  var TIPO_LABELS = {
    charla: 'Charla',
    taller: 'Taller',
    torneo: 'Torneo',
    actividad_libre: 'Zona Libre',
  };

  function getTipoLabel(tipo) {
    return TIPO_LABELS[tipo] || tipo || '';
  }

  function clearLocalSessionState() {
    AppState.usuario = null;
    AppState.misInscripciones = [];
    AppState.pendingActivityId = null;
    updateInscripcionesBadge();
    if (window.GW && typeof window.GW.updateHeaderAuth === 'function') {
      window.GW.updateHeaderAuth();
    }
  }

  function handleSessionExpired() {
    clearLocalSessionState();
  }

  function apiGet(url) {
    return requestJson(url, {
      method: 'GET',
      headers: { Accept: 'application/json' },
    });
  }

  function apiPost(url, body) {
    var headers = {
      'Content-Type': 'application/json',
      Accept: 'application/json',
    };
    if (csrfToken) {
      headers['X-CSRF-Token'] = csrfToken;
    }

    return requestJson(url, {
      method: 'POST',
      headers: headers,
      body: JSON.stringify(body || {}),
    });
  }

  function emit(name, detail) {
    document.dispatchEvent(new CustomEvent(name, { detail: detail || {} }));
  }

  function openModal(modalId) {
    closeAllModals();
    var modal = document.getElementById(modalId);
    if (!modal) return;
    modal.classList.remove('is-hidden');
    document.body.classList.add('modal-open');

    var firstInput = modal.querySelector('input:not([type="hidden"]):not([disabled]), button:not(.gw-modal-close)');
    if (firstInput) {
      setTimeout(function () {
        firstInput.focus();
      }, 30);
    }
  }

  function closeModal(modalId) {
    var modal = document.getElementById(modalId);
    if (!modal) return;
    modal.classList.add('is-hidden');

    var anyOpen = document.querySelector('.gw-modal:not(.is-hidden)');
    if (!anyOpen) {
      document.body.classList.remove('modal-open');
    }
  }

  function closeAllModals() {
    document.querySelectorAll('.gw-modal').forEach(function (m) {
      m.classList.add('is-hidden');
    });
    document.body.classList.remove('modal-open');
  }

  function showAlert(el, message, type) {
    if (!el) return;
    el.classList.remove('is-hidden', 'is-error', 'is-success', 'is-warning');
    if (type === 'success') el.classList.add('is-success');
    else if (type === 'warning') el.classList.add('is-warning');
    else el.classList.add('is-error');
    el.textContent = message;
  }

  function hideAlert(el) {
    if (!el) return;
    el.classList.add('is-hidden');
    el.textContent = '';
  }

  function getTodayLocalIso() {
    var now = new Date();
    var y = now.getFullYear();
    var m = String(now.getMonth() + 1).padStart(2, '0');
    var d = String(now.getDate()).padStart(2, '0');
    return y + '-' + m + '-' + d;
  }

  function isValidEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(email || '').trim());
  }

  function isValidBirthDate(isoDate) {
    var value = String(isoDate || '').trim();
    if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) return false;
    var parts = value.split('-').map(Number);
    var dt = new Date(parts[0], parts[1] - 1, parts[2]);
    if (dt.getFullYear() !== parts[0] || dt.getMonth() !== parts[1] - 1 || dt.getDate() !== parts[2]) {
      return false;
    }
    return value >= '1900-01-01' && value <= getTodayLocalIso();
  }

  function parseDateTime(sqlDateTime) {
    if (!sqlDateTime) return null;
    return new Date(String(sqlDateTime).replace(' ', 'T'));
  }

  function formatDayTab(dateKey) {
    var d = new Date(dateKey + 'T12:00:00');
    if (isNaN(d.getTime())) return dateKey;
    var label = d.toLocaleDateString('es-ES', {
      weekday: 'short',
      day: 'numeric',
      month: 'short',
    });
    return label.charAt(0).toUpperCase() + label.slice(1);
  }

  function formatDayHeading(dateKey) {
    var d = new Date(dateKey + 'T12:00:00');
    if (isNaN(d.getTime())) return dateKey;
    var label = d.toLocaleDateString('es-ES', {
      weekday: 'long',
      day: 'numeric',
      month: 'long',
    });
    return label.charAt(0).toUpperCase() + label.slice(1);
  }

  function formatTime(sqlDateTime) {
    return String(sqlDateTime || '').slice(11, 16);
  }

  function formatTimeRange(inicio, fin) {
    return formatTime(inicio) + ' – ' + formatTime(fin);
  }

  function formatDateTimeHuman(sqlDateTime) {
    var key = String(sqlDateTime || '').slice(0, 10);
    return formatDayTab(key) + ' · ' + formatTime(sqlDateTime);
  }

  function getDisplayName(usuario) {
    if (!usuario) return '';
    if (usuario.nickname && String(usuario.nickname).trim() !== '') {
      return String(usuario.nickname).trim();
    }
    return String(usuario.nombre || '').trim();
  }

  function findActividadById(id) {
    var targetId = Number(id);
    return AppState.actividades.find(function (a) {
      return Number(a.id) === targetId;
    }) || null;
  }

  async function loadActividades() {
    if (inFlightActividades) {
      return inFlightActividades;
    }

    inFlightActividades = (async function () {
      var data = await apiGet('api/actividades.php');
      AppState.actividades = Array.isArray(data.actividades) ? data.actividades : [];
      emit('gw:activities-updated', { actividades: AppState.actividades });
      return AppState.actividades;
    })();

    try {
      return await inFlightActividades;
    } finally {
      inFlightActividades = null;
    }
  }

  async function loadMisInscripciones(incluirCanceladas) {
    if (!AppState.usuario) {
      AppState.misInscripciones = [];
      updateInscripcionesBadge();
      return [];
    }

    var query = incluirCanceladas ? '?incluir_canceladas=1' : '';
    var data = await apiGet('api/mis_inscripciones.php' + query);
    var lista = Array.isArray(data.inscripciones) ? data.inscripciones : [];
    AppState.misInscripciones = incluirCanceladas
      ? lista.filter(function (i) { return i.estado !== 'cancelada'; })
      : lista;
    updateInscripcionesBadge();
    return lista;
  }

  function updateInscripcionesBadge() {
    var activas = AppState.misInscripciones.filter(function (i) {
      return i.estado !== 'cancelada';
    }).length;
    var show = Boolean(AppState.usuario && activas > 0);
    ['badge-mis-inscripciones', 'badge-header-user'].forEach(function (id) {
      var badge = document.getElementById(id);
      if (!badge) return;
      badge.textContent = show ? String(activas) : '0';
      badge.classList.toggle('is-hidden', !show);
    });
  }

  function getToastRegion() {
    var region = document.getElementById('gw-toast-region');
    if (!region) {
      region = document.createElement('div');
      region.id = 'gw-toast-region';
      region.className = 'gw-toast-region';
      region.setAttribute('role', 'status');
      region.setAttribute('aria-live', 'polite');
      document.body.appendChild(region);
    }
    return region;
  }

  function showToast(message, type) {
    if (!message) return;
    var region = getToastRegion();
    var item = document.createElement('div');
    var kind = type === 'error' ? 'is-error' : (type === 'warning' ? 'is-warning' : 'is-success');
    item.className = 'gw-alert ' + kind;
    item.textContent = message;
    region.replaceChildren(item);
    setTimeout(function () {
      if (item.isConnected) {
        item.remove();
      }
    }, 5500);
  }

  async function copyText(text) {
    var value = String(text || '');
    if (!value) return false;
    if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
      try {
        await navigator.clipboard.writeText(value);
        return true;
      } catch (err) {
        // Fallback con textarea temporal
      }
    }
    var temp = document.createElement('textarea');
    temp.value = value;
    temp.setAttribute('readonly', '');
    temp.style.position = 'fixed';
    temp.style.opacity = '0';
    document.body.appendChild(temp);
    temp.select();
    var ok = false;
    try {
      ok = document.execCommand('copy');
    } catch (err) {
      ok = false;
    }
    temp.remove();
    return ok;
  }

  async function requestEnroll(actividadId) {
    if (window.GW && window.GW.sessionReady) {
      await window.GW.sessionReady;
    }

    var actividad = findActividadById(actividadId);
    if (!actividad) return;

    if (actividad.mi_inscripcion) {
      if (typeof window.GW.openMisInscripciones === 'function') {
        window.GW.openMisInscripciones();
      }
      return;
    }

    if (!AppState.usuario) {
      AppState.pendingActivityId = Number(actividad.id);
      if (typeof window.GW.openAuthForEnroll === 'function') {
        window.GW.openAuthForEnroll(actividad);
      }
      return;
    }

    if (typeof window.GW.openInscripcionModal === 'function') {
      window.GW.openInscripcionModal(actividad);
    }
  }

  // Cierre global de modales, copia de código y reintento de actividades
  document.addEventListener('click', function (e) {
    var copyBtn = e.target.closest('[data-copy-code]');
    if (copyBtn) {
      var code = copyBtn.getAttribute('data-copy-code') || '';
      copyText(code).then(function (ok) {
        if (!ok) {
          showToast('No se pudo copiar el código al portapapeles.', 'error');
          return;
        }
        copyBtn.classList.add('is-copied');
        copyBtn.textContent = 'Copiado ✓';
        setTimeout(function () {
          if (copyBtn.isConnected) {
            copyBtn.classList.remove('is-copied');
            copyBtn.textContent = 'Copiar';
          }
        }, 2000);
      });
      return;
    }

    var retryBtn = e.target.closest('[data-retry-activities]');
    if (retryBtn) {
      emit('gw:activities-loading');
      loadActividades().catch(function (err) {
        emit('gw:activities-error', { error: err });
      });
      return;
    }

    var closer = e.target.closest('[data-close-modal]');
    if (closer) {
      var id = closer.getAttribute('data-close-modal');
      if (id === 'modal-login' || id === 'modal-register') {
        AppState.pendingActivityId = null;
      }
      closeModal(id);
    }
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      var openModalEl = document.querySelector('.gw-modal:not(.is-hidden)');
      if (openModalEl) {
        if (openModalEl.id === 'modal-login' || openModalEl.id === 'modal-register') {
          AppState.pendingActivityId = null;
        }
        closeModal(openModalEl.id);
      }
    }
  });

  window.GW = Object.assign(window.GW || {}, {
    AppState: AppState,
    resolveUrl: resolveUrl,
    getCsrfToken: getCsrfToken,
    setCsrfToken: setCsrfToken,
    escapeHtml: escapeHtml,
    apiGet: apiGet,
    apiPost: apiPost,
    emit: emit,
    openModal: openModal,
    closeModal: closeModal,
    closeAllModals: closeAllModals,
    showAlert: showAlert,
    hideAlert: hideAlert,
    showToast: showToast,
    copyText: copyText,
    getTipoLabel: getTipoLabel,
    clearLocalSessionState: clearLocalSessionState,
    handleSessionExpired: handleSessionExpired,
    getTodayLocalIso: getTodayLocalIso,
    isValidEmail: isValidEmail,
    isValidBirthDate: isValidBirthDate,
    parseDateTime: parseDateTime,
    formatDayTab: formatDayTab,
    formatDayHeading: formatDayHeading,
    formatTime: formatTime,
    formatTimeRange: formatTimeRange,
    formatDateTimeHuman: formatDateTimeHuman,
    getDisplayName: getDisplayName,
    findActividadById: findActividadById,
    loadActividades: loadActividades,
    loadMisInscripciones: loadMisInscripciones,
    updateInscripcionesBadge: updateInscripcionesBadge,
    requestEnroll: requestEnroll,
  });
})();
