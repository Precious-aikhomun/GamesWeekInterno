// js/actividades.js
(() => {
  'use strict';

  const API_URL = 'api/actividades.php';

  const ETIQUETAS_TIPO = Object.freeze({
    charla: 'Charla',
    taller: 'Taller',
    torneo: 'Torneo',
    actividad_libre: 'Zona Libre',
  });

  const MAPA_HASH_FILTRO = Object.freeze({
    '#actividades-torneos': 'torneos',
    '#actividades-clasificacion': 'clasificacion',
    '#actividades-dia-indie': 'dia_indie',
    '#actividades-novedades': 'novedades',
  });

  const FILTROS_PREDICADOS = Object.freeze({
    torneos: (act) => act.tipo === 'torneo',
    dia_indie: (act) => normalizar(act.tematica) === 'dia indie',
    novedades: (act) => normalizar(act.tematica) === 'novedades',
  });

  const dom = {
    seccion: document.getElementById('actividades'),
    grid: document.getElementById('actividades-grid'),
    estado: document.getElementById('actividades-estado'),
    filtros: document.getElementById('actividades-filtros'),
    tplActividad: document.getElementById('tpl-actividad-card'),
    tplClasificacion: document.getElementById('tpl-clasificacion-card'),
  };

  if (Object.values(dom).some((el) => !el)) {
    return;
  }

  const state = {
    actividades: [],
    filtroActivo: 'torneos',
    abortController: null,
  };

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
    if (act.mi_inscripcion) return `Inscrito (${act.mi_inscripcion.estado})`;
    if (!act.requiere_inscripcion || act.aforo_maximo == null) return 'Entrada libre';
    if (act.aforo_completo) return 'Aforo completo';
    return `${act.plazas_disponibles} / ${act.aforo_maximo} plazas`;
  }

  function mostrarEstado(mensaje) {
    dom.estado.textContent = mensaje;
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
      : (ETIQUETAS_TIPO[act.tipo] || act.tipo);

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
    if (act.aforo_completo || act.finalizada) {
      plazasEl.classList.add('is-full');
    }

    const ctaEl = clon.querySelector('[data-field="cta"]');
    if (act.tipo === 'torneo') {
      ctaEl.href = '#programa';
      ctaEl.dataset.programaFilter = 'torneo';
      ctaEl.textContent = 'Apuntarme';
    } else if (normalizar(act.tematica) === 'dia indie' || normalizar(act.tematica) === 'novedades') {
      ctaEl.href = '#programa';
      ctaEl.dataset.programaFilter = act.tematica;
    }

    return clon;
  }

  function crearElementoRonda(nombreRonda, duelos) {
    const roundDiv = document.createElement('div');
    roundDiv.className = 'bracket-round';

    const h4 = document.createElement('h4');
    h4.textContent = nombreRonda;
    roundDiv.appendChild(h4);

    duelos.forEach((p) => {
      const box = document.createElement('div');
      box.className = 'match-box';
      if (p.estado_partida === 'en_curso') {
        box.classList.add('is-live');
      }

      const jugadores = [
        { nombre: p.participante_1, puntos: p.puntos_1, id: p.inscripcion_1_id },
        { nombre: p.participante_2, puntos: p.puntos_2, id: p.inscripcion_2_id },
      ];

      jugadores.forEach((jugador) => {
        const row = document.createElement('div');
        row.className = 'match-player';
        if (!jugador.nombre) row.classList.add('is-empty');
        if (p.ganador_inscripcion_id && p.ganador_inscripcion_id === jugador.id) {
          row.classList.add('is-winner');
        }

        const nameSpan = document.createElement('span');
        nameSpan.textContent = jugador.nombre || 'Por determinar';

        const scoreSpan = document.createElement('span');
        scoreSpan.className = 'match-score';
        scoreSpan.textContent = jugador.nombre ? String(jugador.puntos ?? '-') : '-';

        row.append(nameSpan, scoreSpan);
        box.appendChild(row);
      });

      roundDiv.appendChild(box);
    });

    return roundDiv;
  }

  function crearTarjetaClasificacion(act) {
    const clon = dom.tplClasificacion.content.cloneNode(true);
    const partidas = Array.isArray(act.torneo?.partidas) ? act.torneo.partidas : [];

    clon.querySelector('[data-field="videojuego"]').textContent = act.torneo?.videojuego?.nombre || 'eSports';
    clon.querySelector('[data-field="formato"]').textContent = act.torneo?.formato || 'Eliminación directa';
    clon.querySelector('[data-field="titulo"]').textContent = act.titulo || '';
    clon.querySelector('[data-field="plazas"]').textContent = act.aforo_maximo != null
      ? `${act.plazas_ocupadas ?? 0} / ${act.aforo_maximo} inscritos`
      : `${act.plazas_ocupadas ?? 0} inscritos`;

    const contenedorEl = clon.querySelector('[data-field="partidas"]');

    if (partidas.length === 0) {
      const emptyEl = document.createElement('div');
      emptyEl.className = 'programa-empty';
      emptyEl.textContent = 'Cuadro pendiente de sorteo.';
      contenedorEl.appendChild(emptyEl);
    } else {
      const rondas = new Map();
      partidas.forEach((p) => {
        const claveRonda = p.ronda || 'Ronda';
        if (!rondas.has(claveRonda)) rondas.set(claveRonda, []);
        rondas.get(claveRonda).push(p);
      });

      rondas.forEach((duelos, nombreRonda) => {
        contenedorEl.appendChild(crearElementoRonda(nombreRonda, duelos));
      });
    }

    const ctaEl = clon.querySelector('[data-field="cta"]');
    ctaEl.addEventListener('click', (event) => {
      event.preventDefault();
      navegarAFiltro('torneos');
    });

    return clon;
  }

  function renderizar() {
    const esClasificacion = state.filtroActivo === 'clasificacion';
    const predicado = esClasificacion
      ? FILTROS_PREDICADOS.torneos
      : (FILTROS_PREDICADOS[state.filtroActivo] || FILTROS_PREDICADOS.torneos);

    const items = state.actividades.filter(predicado);

    if (items.length === 0) {
      mostrarEstado(
        esClasificacion
          ? 'No hay clasificaciones disponibles todavía.'
          : 'No hay actividades disponibles en esta categoría.'
      );
      return;
    }

    const fragmento = document.createDocumentFragment();
    items.forEach((act) => {
      fragmento.appendChild(esClasificacion ? crearTarjetaClasificacion(act) : crearTarjetaActividad(act));
    });

    dom.grid.replaceChildren(fragmento);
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

    if (state.actividades.length > 0) {
      renderizar();
    }
  }

  function navegarAFiltro(filtro) {
    seleccionarFiltro(filtro);
    dom.seccion.scrollIntoView({ behavior: 'smooth' });
  }

  function sincronizarConHash() {
    const filtroDesdeHash = MAPA_HASH_FILTRO[window.location.hash];
    if (filtroDesdeHash) {
      navegarAFiltro(filtroDesdeHash);
    }
  }

  async function cargarActividades() {
    state.abortController?.abort();
    state.abortController = new AbortController();

    try {
      const respuesta = await fetch(API_URL, {
        headers: { Accept: 'application/json' },
        signal: state.abortController.signal,
      });

      if (!respuesta.ok) {
        throw new Error(`HTTP ${respuesta.status}`);
      }

      const datos = await respuesta.json();
      if (!datos.success) {
        throw new Error(datos.error || 'Respuesta inválida de la API');
      }

      state.actividades = Array.isArray(datos.actividades) ? datos.actividades : [];
      renderizar();
    } catch (error) {
      if (error.name === 'AbortError') return;
      console.error('[actividades.js]', error);
      mostrarEstado('No se pudieron cargar las actividades en este momento.');
    }
  }

  dom.filtros.addEventListener('click', (event) => {
    const boton = event.target.closest('.act-pill');
    if (boton) seleccionarFiltro(boton.dataset.filtro);
  });

  document.addEventListener('click', (event) => {
    const enlace = event.target.closest('a[href*="#actividades-"]');
    if (!enlace) return;
    const filtro = MAPA_HASH_FILTRO[enlace.hash];
    if (filtro) {
      navegarAFiltro(filtro);
    }
  });

  window.addEventListener('hashchange', sincronizarConHash);

  sincronizarConHash();
  cargarActividades();
})();