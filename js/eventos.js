// js/eventos.js
(() => {
  'use strict';

  const MAPA_HASH_FILTRO = Object.freeze({
    '#eventos-destacados': 'destacados',
    '#eventos-dia-indie': 'dia_indie',
    '#actividades-dia-indie': 'dia_indie',
  });

  const MAPA_HASH_SECCION = Object.freeze({
    '#eventos-ponentes': 'ponentes',
    '#eventos-torneos': 'torneos',
    '#actividades-torneos': 'torneos',
    '#actividades-clasificacion': 'clasificacion',
  });

  const dom = {
    seccion: document.getElementById('eventos') || document.getElementById('actividades'),
    grid: document.getElementById('actividades-grid'),
    estado: document.getElementById('actividades-estado'),
    filtros: document.getElementById('actividades-filtros'),
    tplActividad: document.getElementById('tpl-actividad-card'),
  };

  if (Object.values(dom).some((el) => !el)) {
    return;
  }

  const state = {
    filtroActivo: 'destacados',
  };

  function esConPonentes(act) {
    return Array.isArray(act.ponentes) && act.ponentes.length > 0;
  }

  function obtenerDestacadosCurados(actividades) {
    const ponentesPool = actividades
      .filter(esConPonentes)
      .slice()
      .sort((a, b) => {
        const destA = a.datos_extra && a.datos_extra.destacada ? 0 : 1;
        const destB = b.datos_extra && b.datos_extra.destacada ? 0 : 1;
        if (destA !== destB) return destA - destB;
        const indieA = normalizar(a.tematica) === 'dia indie' ? 1 : 0;
        const indieB = normalizar(b.tematica) === 'dia indie' ? 1 : 0;
        if (indieA !== indieB) return indieA - indieB;
        return String(a.fecha_inicio || '').localeCompare(String(b.fecha_inicio || ''));
      })
      .slice(0, 3);

    const torneosPool = actividades
      .filter((act) => act.tipo === 'torneo')
      .slice(0, 3);

    const mezcla = [];
    const vistos = new Set();
    const maxLen = Math.max(ponentesPool.length, torneosPool.length);

    for (let i = 0; i < maxLen; i++) {
      if (ponentesPool[i] && !vistos.has(ponentesPool[i].id)) {
        vistos.add(ponentesPool[i].id);
        mezcla.push(ponentesPool[i]);
      }
      if (torneosPool[i] && !vistos.has(torneosPool[i].id)) {
        vistos.add(torneosPool[i].id);
        mezcla.push(torneosPool[i]);
      }
    }

    return mezcla;
  }

  function obtenerEventosPorFiltro(actividades, filtro) {
    if (filtro === 'ponentes') {
      return actividades.filter(esConPonentes);
    }
    if (filtro === 'torneos') {
      return actividades.filter((act) => act.tipo === 'torneo');
    }
    if (filtro === 'dia_indie') {
      return actividades.filter((act) => normalizar(act.tematica) === 'dia indie');
    }
    return obtenerDestacadosCurados(actividades);
  }

  function obtenerActividades() {
    return Array.isArray(window.GW?.AppState?.actividades) ? window.GW.AppState.actividades : [];
  }

  function normalizar(texto) {
    return (texto || '')
      .trim()
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '');
  }

  function formatearHorario(inicio, fin) {
    if (!inicio || !fin || inicio.length < 16 || fin.length < 16) {
      return 'Por confirmar';
    }
    const fecha = inicio.slice(0, 10).split('-').reverse().join('/');
    return `${fecha} · ${inicio.slice(11, 16)} – ${fin.slice(11, 16)}`;
  }

  function obtenerDetalleExtra(act) {
    if (act.torneo?.formato) {
      return { label: 'Formato:', valor: act.torneo.formato };
    }
    if (Array.isArray(act.ponentes) && act.ponentes.length > 0) {
      const nombres = act.ponentes
        .map((p) => `${p.nombre || ''} ${p.apellidos || ''}`.trim())
        .filter(Boolean)
        .join(', ');
      return nombres ? { label: 'Ponentes:', valor: nombres } : null;
    }
    return null;
  }

  function obtenerTextoPlazas(act) {
    if (act.finalizada) return 'Finalizada';
    if (act.mi_inscripcion) {
      return act.mi_inscripcion.estado === 'lista_espera'
        ? 'Inscrito · En lista de espera'
        : 'Inscrito · Confirmada';
    }
    if (!act.requiere_inscripcion || act.aforo_maximo == null) return 'Entrada libre';
    if (act.inscripcion_cerrada) return 'Inscripción cerrada';
    if (act.aforo_completo) return 'Aforo completo';
    return `${act.plazas_disponibles} / ${act.aforo_maximo} plazas`;
  }

  function mostrarCargando() {
    dom.estado.classList.add('gw-loading-state');
    dom.estado.innerHTML = '<span class="gw-spinner" aria-hidden="true"></span><span>Cargando eventos...</span>';
    dom.estado.hidden = false;
    dom.grid.hidden = true;
  }

  function mostrarEstado(mensaje, conReintento) {
    dom.estado.classList.remove('gw-loading-state');
    if (conReintento) {
      const p = document.createElement('p');
      p.textContent = mensaje;
      const actions = document.createElement('div');
      actions.className = 'programa-empty-actions';
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'btn-secondary-modal';
      btn.dataset.retryActivities = '1';
      btn.textContent = 'Reintentar';
      actions.appendChild(btn);
      dom.estado.replaceChildren(p, actions);
    } else {
      dom.estado.textContent = mensaje;
    }
    dom.estado.hidden = false;
    dom.grid.hidden = true;
  }

  function crearTarjetaActividad(act) {
    const clon = dom.tplActividad.content.cloneNode(true);
    const cardEl = clon.querySelector('.torneo-card');

    if (act.mi_inscripcion) {
      cardEl.classList.add('is-enrolled');
    }

    const esTorneo = act.tipo === 'torneo' && act.torneo?.videojuego;
    clon.querySelector('[data-field="kicker"]').textContent = esTorneo
      ? `${act.torneo.videojuego.nombre} · ${act.torneo.videojuego.plataforma}`
      : [act.tematica || 'General', act.codigo_programa].filter(Boolean).join(' · ');

    clon.querySelector('[data-field="badge"]').textContent = esTorneo
      ? `PEGI ${act.torneo.videojuego.pegi}`
      : (window.GW ? window.GW.getTipoLabel(act.tipo) : act.tipo);

    clon.querySelector('[data-field="titulo"]').textContent = act.titulo || '';
    clon.querySelector('[data-field="descripcion"]').textContent = act.descripcion || '';
    clon.querySelector('[data-field="horario"]').textContent = formatearHorario(act.fecha_inicio, act.fecha_fin);
    clon.querySelector('[data-field="sala"]').textContent = act.sala?.nombre || 'CCC Madrid';

    const extra = obtenerDetalleExtra(act);
    if (extra) {
      const rowEl = clon.querySelector('[data-row="extra"]');
      rowEl.querySelector('[data-field="extra-label"]').textContent = extra.label;
      rowEl.querySelector('[data-field="extra-val"]').textContent = extra.valor;
      rowEl.hidden = false;
    }

    const plazasEl = clon.querySelector('[data-field="plazas"]');
    plazasEl.textContent = obtenerTextoPlazas(act);
    if (act.aforo_completo || act.finalizada || act.inscripcion_cerrada) {
      plazasEl.classList.add('is-full');
    }

    const ctaSlot = clon.querySelector('[data-field="cta-slot"]');
    if (act.requiere_inscripcion) {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'btn-apuntarme';
      if (act.finalizada) {
        btn.disabled = true;
        btn.textContent = 'Finalizada';
      } else if (act.mi_inscripcion) {
        btn.classList.add(act.mi_inscripcion.estado === 'lista_espera' ? 'is-waitlist' : 'is-enrolled');
        if (act.mi_inscripcion.estado === 'lista_espera') {
          btn.textContent = 'En espera';
        } else {
          const check = document.createElement('span');
          check.setAttribute('aria-hidden', 'true');
          check.textContent = '✓ ';
          btn.append(check, document.createTextNode('Apuntado'));
        }
        btn.setAttribute('aria-label', `Gestionar inscripción en ${act.titulo}`);
        btn.dataset.enrollId = String(act.id);
      } else if (act.inscripcion_cerrada) {
        btn.disabled = true;
        btn.textContent = 'En curso / Cerrado';
      } else {
        btn.textContent = act.aforo_completo ? 'Lista de espera' : 'Apuntarme';
        btn.setAttribute(
          'aria-label',
          `${act.aforo_completo ? 'Apuntarme a lista de espera en' : 'Apuntarme a'} ${act.titulo}`
        );
        btn.dataset.enrollId = String(act.id);
      }
      ctaSlot.appendChild(btn);
    } else {
      const link = document.createElement('a');
      link.href = '#programa';
      link.className = 'btn act-btn-sm';
      link.textContent = 'Ver en programa';
      if (normalizar(act.tematica) === 'dia indie' || normalizar(act.tematica) === 'novedades') {
        link.dataset.programaFilter = act.tematica;
      }
      ctaSlot.appendChild(link);
    }

    return clon;
  }

  function renderizar() {
    const items = obtenerEventosPorFiltro(obtenerActividades(), state.filtroActivo);

    if (items.length === 0) {
      mostrarEstado('No hay eventos disponibles en esta categoría.', false);
      return;
    }

    const fragmento = document.createDocumentFragment();
    items.forEach((act) => {
      fragmento.appendChild(crearTarjetaActividad(act));
    });

    dom.grid.replaceChildren(fragmento);
    dom.estado.classList.remove('gw-loading-state');
    dom.estado.replaceChildren();
    dom.estado.hidden = true;
    dom.grid.hidden = false;
  }

  function seleccionarFiltro(nuevoFiltro) {
    const botonObjetivo = dom.filtros.querySelector(`[data-filtro="${nuevoFiltro}"]`);
    if (!botonObjetivo) return;

    state.filtroActivo = nuevoFiltro;

    dom.filtros.querySelectorAll('.act-pill').forEach((pill) => {
      const activo = pill === botonObjetivo;
      pill.classList.toggle('is-active', activo);
      pill.setAttribute('aria-pressed', String(activo));
    });

    if (obtenerActividades().length > 0) {
      renderizar();
    }
  }

  function scrollBehavior() {
    return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches
      ? 'auto'
      : 'smooth';
  }

  function navegarAFiltro(filtro) {
    seleccionarFiltro(filtro);
    dom.seccion.scrollIntoView({ behavior: scrollBehavior() });
  }

  function sincronizarConHash() {
    const seccionId = MAPA_HASH_SECCION[window.location.hash];
    if (seccionId) {
      document.getElementById(seccionId)?.scrollIntoView({ behavior: scrollBehavior() });
      return;
    }
    const filtroDesdeHash = MAPA_HASH_FILTRO[window.location.hash];
    if (filtroDesdeHash) {
      navegarAFiltro(filtroDesdeHash);
    }
  }

  dom.filtros.addEventListener('click', (event) => {
    const boton = event.target.closest('.act-pill[data-filtro]');
    if (boton) seleccionarFiltro(boton.dataset.filtro);
  });

  dom.grid.addEventListener('click', (event) => {
    const btn = event.target.closest('[data-enroll-id]');
    if (!btn || btn.disabled) return;
    window.GW?.requestEnroll(btn.dataset.enrollId);
  });

  document.addEventListener('click', (event) => {
    const enlace = event.target.closest('a[href*="#actividades-"], a[href*="#eventos-"]');
    if (!enlace) return;
    const seccionId = MAPA_HASH_SECCION[enlace.hash];
    if (seccionId) {
      event.preventDefault();
      window.history.replaceState(null, '', '#' + seccionId);
      document.getElementById(seccionId)?.scrollIntoView({ behavior: scrollBehavior() });
      return;
    }
    const filtro = MAPA_HASH_FILTRO[enlace.hash];
    if (filtro) {
      event.preventDefault();
      window.history.replaceState(null, '', enlace.hash);
      navegarAFiltro(filtro);
    }
  });

  window.addEventListener('hashchange', sincronizarConHash);
  document.addEventListener('gw:activities-loading', mostrarCargando);
  document.addEventListener('gw:activities-updated', renderizar);
  document.addEventListener('gw:activities-error', () => {
    mostrarEstado('No se pudieron cargar los eventos en este momento.', true);
  });

  sincronizarConHash();
  if (obtenerActividades().length > 0) {
    renderizar();
  }
})();