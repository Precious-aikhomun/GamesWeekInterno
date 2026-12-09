document.addEventListener('DOMContentLoaded', () => {
  const banner = document.getElementById('banner-cookies');
  const btnAceptar = document.getElementById('btn-aceptar-cookies');
  const btnRechazar = document.getElementById('btn-rechazar-cookies');
  const btnCerrar = document.getElementById('btn-cerrar-cookies');
  const estadoEl = document.getElementById('cookies-estado-actual');
  const btnPreferencias = document.getElementById('btn-preferencias-cookies');
  const btnCargarMapa = document.getElementById('btn-cargar-mapa');
  const mapaContenedor = document.getElementById('llegar-mapa');
  const mapaPlaceholder = document.getElementById('llegar-mapa-placeholder');

  function leerConsentimiento() {
    try {
      return localStorage.getItem('cookies_consentimiento');
    } catch (err) {
      return null;
    }
  }

  function guardarConsentimiento(valor) {
    try {
      localStorage.setItem('cookies_consentimiento', valor);
    } catch (err) {
      // Ignorar si el almacenamiento local está restringido
    }
  }

  function cargarMapaGoogle() {
    if (!mapaContenedor || mapaContenedor.querySelector('iframe')) return;
    const src = mapaContenedor.getAttribute('data-map-src');
    if (!src) return;

    const iframe = document.createElement('iframe');
    iframe.src = src;
    iframe.title = mapaContenedor.getAttribute('data-map-title') || 'Mapa de la sede';
    iframe.allowFullscreen = true;
    iframe.loading = 'lazy';
    iframe.referrerPolicy = 'strict-origin-when-cross-origin';

    if (mapaPlaceholder) {
      mapaPlaceholder.hidden = true;
    }
    mapaContenedor.appendChild(iframe);
  }

  function retirarMapaGoogle() {
    if (!mapaContenedor) return;
    const iframe = mapaContenedor.querySelector('iframe');
    if (iframe) {
      iframe.remove();
    }
    if (mapaPlaceholder) {
      mapaPlaceholder.hidden = false;
    }
  }

  function cargarScriptsOpcionales() {
    cargarMapaGoogle();
  }

  let openedFromPrefs = false;

  function actualizarEstadoBanner(mostrarCerrar) {
    const estado = leerConsentimiento();
    if (estadoEl) {
      estadoEl.classList.remove('is-hidden', 'is-rejected');
      if (estado === 'aceptadas') {
        estadoEl.textContent = 'Estado actual: Cookies de Google Maps activas';
      } else if (estado === 'rechazadas') {
        estadoEl.textContent = 'Estado actual: Cookies opcionales rechazadas';
        estadoEl.classList.add('is-rejected');
      } else if (mostrarCerrar) {
        estadoEl.textContent = 'Estado actual: Sin configurar';
        estadoEl.classList.add('is-rejected');
      } else {
        estadoEl.textContent = '';
        estadoEl.classList.add('is-hidden');
      }
    }
    if (btnCerrar) {
      btnCerrar.classList.toggle('is-hidden', !mostrarCerrar);
    }
  }

  const consentimiento = leerConsentimiento();
  if (banner && !consentimiento) {
    actualizarEstadoBanner(false);
    banner.hidden = false;
  } else if (consentimiento === 'aceptadas') {
    cargarScriptsOpcionales();
  }

  if (btnAceptar) {
    btnAceptar.addEventListener('click', () => {
      guardarConsentimiento('aceptadas');
      if (banner) banner.hidden = true;
      cargarScriptsOpcionales();
      if (openedFromPrefs && btnPreferencias) {
        openedFromPrefs = false;
        btnPreferencias.focus();
      }
    });
  }

  if (btnRechazar) {
    btnRechazar.addEventListener('click', () => {
      guardarConsentimiento('rechazadas');
      if (banner) banner.hidden = true;
      retirarMapaGoogle();
      if (openedFromPrefs && btnPreferencias) {
        openedFromPrefs = false;
        btnPreferencias.focus();
      }
    });
  }

  if (btnCerrar) {
    btnCerrar.addEventListener('click', () => {
      if (banner) banner.hidden = true;
      if (openedFromPrefs && btnPreferencias) {
        openedFromPrefs = false;
        btnPreferencias.focus();
      }
    });
  }

  if (btnCargarMapa) {
    btnCargarMapa.addEventListener('click', () => {
      guardarConsentimiento('aceptadas');
      if (banner) banner.hidden = true;
      cargarScriptsOpcionales();
    });
  }

  if (btnPreferencias && banner) {
    btnPreferencias.addEventListener('click', () => {
      openedFromPrefs = true;
      actualizarEstadoBanner(true);
      banner.hidden = false;
      banner.focus();
    });
  }
});
