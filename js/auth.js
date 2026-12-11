// js/auth.js
(function () {
  var GW = window.GW;

  var btnOpenLogin = document.getElementById('btn-open-login');
  var btnHeroApuntate = document.getElementById('btn-hero-apuntate');
  var userMenu = document.getElementById('user-menu');
  var userAvatarInitial = document.getElementById('user-avatar-initial');
  var userDisplayName = document.getElementById('user-display-name');
  var userDropdownNick = document.getElementById('user-dropdown-nick');
  var userDropdownFullname = document.getElementById('user-dropdown-fullname');
  var userDropdownEmail = document.getElementById('user-dropdown-email');
  var btnLogout = document.getElementById('btn-logout');

  var formLogin = document.getElementById('form-login');
  var loginError = document.getElementById('login-error');
  var loginContextMsg = document.getElementById('login-context-msg');
  var btnSubmitLogin = document.getElementById('btn-submit-login');

  var formRegister = document.getElementById('form-register');
  var registerError = document.getElementById('register-error');
  var registerContextMsg = document.getElementById('register-context-msg');
  var btnSubmitRegister = document.getElementById('btn-submit-register');
  var regFechaInput = document.getElementById('reg-fecha');

  var btnSwitchToRegister = document.getElementById('btn-switch-to-register');
  var btnSwitchToLogin = document.getElementById('btn-switch-to-login');

  var resolveSessionReady;
  var sessionReady = new Promise(function (resolve) {
    resolveSessionReady = resolve;
  });

  if (regFechaInput) {
    regFechaInput.max = GW.getTodayLocalIso();
  }

  function updateHeaderAuth() {
    var user = GW.AppState.usuario;

    if (!user) {
      if (btnOpenLogin) btnOpenLogin.classList.remove('is-hidden');
      if (userMenu) {
        userMenu.classList.add('is-hidden');
        userMenu.classList.remove('is-open');
      }
      GW.updateInscripcionesBadge();
      return;
    }

    if (btnOpenLogin) btnOpenLogin.classList.add('is-hidden');
    if (userMenu) userMenu.classList.remove('is-hidden');

    // Priorizar nickname si el usuario ya dispone de uno
    var displayName = GW.getDisplayName(user);
    if (userDisplayName) userDisplayName.textContent = displayName;
    if (userAvatarInitial) userAvatarInitial.textContent = displayName.charAt(0).toUpperCase() || 'U';

    if (userDropdownNick) {
      if (user.nickname && String(user.nickname).trim() !== '') {
        userDropdownNick.textContent = '@' + user.nickname.trim();
        userDropdownNick.classList.remove('is-hidden');
      } else {
        userDropdownNick.textContent = '';
        userDropdownNick.classList.add('is-hidden');
      }
    }

    if (userDropdownFullname) {
      userDropdownFullname.textContent = (user.nombre + ' ' + user.apellidos).trim();
    }
    if (userDropdownEmail) {
      userDropdownEmail.textContent = user.email || '';
    }
  }

  function setContextMessage(text) {
    [loginContextMsg, registerContextMsg].forEach(function (el) {
      if (!el) return;
      if (text) {
        el.textContent = text;
        el.classList.remove('is-hidden');
      } else {
        el.textContent = '';
        el.classList.add('is-hidden');
      }
    });
  }

  function openLoginModal(contextText) {
    GW.hideAlert(loginError);
    GW.clearFieldErrors(formLogin);
    setContextMessage(contextText || '');
    GW.openModal('modal-login');
  }

  function openRegisterModal(contextText) {
    GW.hideAlert(registerError);
    GW.clearFieldErrors(formRegister);
    setContextMessage(contextText || '');
    GW.openModal('modal-register');
  }

  function openAuthForEnroll(actividad) {
    var msg = actividad
      ? 'Inicia sesión o regístrate para apuntarte a "' + actividad.titulo + '".'
      : 'Inicia sesión o regístrate para completar tu inscripción.';
    openLoginModal(msg);
  }

  function scrollToHashTarget(hash) {
    if (!hash || hash.charAt(0) !== '#') return;
    var target = document.getElementById(hash.slice(1));
    if (!target) return;
    var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    target.scrollIntoView({ behavior: reduced ? 'auto' : 'smooth' });
  }

  async function handlePostAuthSuccess(usuario, activeSubmitBtn) {
    var pendingId = GW.AppState.pendingActivityId;
    var pendingHash = GW.AppState.pendingRedirectHash;
    GW.AppState.pendingActivityId = null;
    GW.AppState.pendingRedirectHash = null;

    GW.AppState.usuario = usuario;
    updateHeaderAuth();

    if (pendingId && activeSubmitBtn) {
      activeSubmitBtn.textContent = 'Cargando inscripción...';
    } else {
      GW.closeAllModals();
      setContextMessage('');
    }

    await Promise.all([
      GW.loadActividades().catch(function () { return []; }),
      GW.loadMisInscripciones(false).catch(function () { return []; }),
    ]);

    GW.emit('gw:auth-changed', { usuario: usuario });

    if (pendingId) {
      setContextMessage('');
      var actividad = GW.findActividadById(pendingId);
      if (actividad && !actividad.mi_inscripcion && typeof GW.openInscripcionModal === 'function') {
        GW.openInscripcionModal(actividad);
      } else if (actividad && actividad.mi_inscripcion && typeof GW.openMisInscripciones === 'function') {
        GW.openMisInscripciones();
      } else {
        GW.closeAllModals();
      }
    } else if (pendingHash) {
      scrollToHashTarget(pendingHash);
    }
  }

  if (btnOpenLogin) {
    btnOpenLogin.addEventListener('click', function () {
      GW.AppState.pendingActivityId = null;
      GW.AppState.pendingRedirectHash = null;
      openLoginModal('');
    });
  }

  if (btnHeroApuntate) {
    btnHeroApuntate.addEventListener('click', async function (e) {
      e.preventDefault();
      await sessionReady;
      if (GW.AppState.usuario) {
        scrollToHashTarget('#programa');
        return;
      }
      GW.AppState.pendingActivityId = null;
      GW.AppState.pendingRedirectHash = '#programa';
      openLoginModal('Inicia sesión o regístrate para apuntarte a las charlas, talleres y torneos del programa.');
    });
  }

  if (btnSwitchToRegister) {
    btnSwitchToRegister.addEventListener('click', function () {
      var msg = loginContextMsg && !loginContextMsg.classList.contains('is-hidden')
        ? loginContextMsg.textContent
        : '';
      openRegisterModal(msg);
    });
  }

  if (btnSwitchToLogin) {
    btnSwitchToLogin.addEventListener('click', function () {
      var msg = registerContextMsg && !registerContextMsg.classList.contains('is-hidden')
        ? registerContextMsg.textContent
        : '';
      openLoginModal(msg);
    });
  }

  // Botones Ver / Ocultar contraseña
  document.addEventListener('click', function (e) {
    var toggle = e.target.closest('[data-toggle-pass]');
    if (!toggle) return;
    var input = document.getElementById(toggle.getAttribute('data-toggle-pass'));
    if (!input) return;
    var showing = input.type === 'text';
    input.type = showing ? 'password' : 'text';
    toggle.textContent = showing ? 'Ver' : 'Ocultar';
    toggle.setAttribute('aria-pressed', showing ? 'false' : 'true');
    toggle.setAttribute('aria-label', showing ? 'Mostrar contraseña' : 'Ocultar contraseña');
  });

  [formLogin, formRegister].forEach(function (form) {
    if (!form) return;
    form.addEventListener('input', function (e) {
      if (e.target && e.target.matches('input')) {
        GW.clearFieldError(e.target);
      }
    });
    form.addEventListener('change', function (e) {
      if (e.target && e.target.matches('input')) {
        GW.clearFieldError(e.target);
      }
    });
  });

  if (formLogin) {
    formLogin.addEventListener('submit', async function (e) {
      e.preventDefault();
      GW.hideAlert(loginError);
      GW.clearFieldErrors(formLogin);

      var emailEl = document.getElementById('login-email');
      var passwordEl = document.getElementById('login-password');
      var email = emailEl.value.trim();
      var password = passwordEl.value;

      var firstInvalid = null;
      if (!email) {
        GW.setFieldError(emailEl, 'Introduce tu correo electrónico.');
        firstInvalid = firstInvalid || emailEl;
      } else if (!GW.isValidEmail(email)) {
        GW.setFieldError(emailEl, 'Introduce un correo electrónico válido.');
        firstInvalid = firstInvalid || emailEl;
      }
      if (!password) {
        GW.setFieldError(passwordEl, 'Introduce tu contraseña.');
        firstInvalid = firstInvalid || passwordEl;
      }

      if (firstInvalid) {
        GW.showAlert(loginError, 'Revisa los campos marcados antes de continuar.', 'error');
        firstInvalid.focus();
        return;
      }

      btnSubmitLogin.disabled = true;
      btnSubmitLogin.textContent = 'Entrando...';

      try {
        var res = await GW.apiPost('api/auth.php?action=login', {
          email: email,
          password: password,
        });
        formLogin.reset();
        await handlePostAuthSuccess(res.usuario, btnSubmitLogin);
      } catch (err) {
        GW.showAlert(loginError, err.message, 'error');
      } finally {
        btnSubmitLogin.disabled = false;
        btnSubmitLogin.textContent = 'Entrar';
      }
    });
  }

  if (formRegister) {
    formRegister.addEventListener('submit', async function (e) {
      e.preventDefault();
      GW.hideAlert(registerError);
      GW.clearFieldErrors(formRegister);

      var nombreEl = document.getElementById('reg-nombre');
      var apellidosEl = document.getElementById('reg-apellidos');
      var emailEl = document.getElementById('reg-email');
      var fechaEl = document.getElementById('reg-fecha');
      var telefonoEl = document.getElementById('reg-telefono');
      var passwordEl = document.getElementById('reg-password');
      var privacidadEl = document.getElementById('reg-privacidad');

      var payload = {
        nombre: nombreEl.value.trim(),
        apellidos: apellidosEl.value.trim(),
        email: emailEl.value.trim(),
        fecha_nacimiento: fechaEl.value.trim(),
        telefono: telefonoEl.value.trim(),
        password: passwordEl.value,
        acepta_privacidad: Boolean(privacidadEl.checked),
      };

      var firstInvalid = null;
      if (!payload.nombre) {
        GW.setFieldError(nombreEl, 'Introduce tu nombre.');
        firstInvalid = firstInvalid || nombreEl;
      }
      if (!payload.apellidos) {
        GW.setFieldError(apellidosEl, 'Introduce tus apellidos.');
        firstInvalid = firstInvalid || apellidosEl;
      }
      if (!payload.email) {
        GW.setFieldError(emailEl, 'Introduce tu correo electrónico.');
        firstInvalid = firstInvalid || emailEl;
      } else if (!GW.isValidEmail(payload.email)) {
        GW.setFieldError(emailEl, 'El formato del correo electrónico no es válido.');
        firstInvalid = firstInvalid || emailEl;
      }
      if (!payload.fecha_nacimiento) {
        GW.setFieldError(fechaEl, 'Introduce tu fecha de nacimiento.');
        firstInvalid = firstInvalid || fechaEl;
      } else if (!GW.isValidBirthDate(payload.fecha_nacimiento)) {
        GW.setFieldError(fechaEl, 'Introduce una fecha de nacimiento válida.');
        firstInvalid = firstInvalid || fechaEl;
      }
      var pwdError = GW.validatePasswordStrength(payload.password);
      if (pwdError) {
        GW.setFieldError(passwordEl, pwdError);
        firstInvalid = firstInvalid || passwordEl;
      }
      if (!payload.acepta_privacidad) {
        GW.setFieldError(privacidadEl, 'Debes aceptar la Política de Privacidad para registrarte.');
        firstInvalid = firstInvalid || privacidadEl;
      }

      if (firstInvalid) {
        GW.showAlert(registerError, 'Revisa los campos marcados antes de crear la cuenta.', 'error');
        firstInvalid.focus();
        return;
      }

      btnSubmitRegister.disabled = true;
      btnSubmitRegister.textContent = 'Creando cuenta...';

      try {
        var res = await GW.apiPost('api/auth.php?action=register', payload);
        formRegister.reset();
        await handlePostAuthSuccess(res.usuario, btnSubmitRegister);
      } catch (err) {
        GW.showAlert(registerError, err.message, 'error');
      } finally {
        btnSubmitRegister.disabled = false;
        btnSubmitRegister.textContent = 'Crear cuenta';
      }
    });
  }

  if (btnLogout) {
    btnLogout.addEventListener('click', async function () {
      if (btnLogout.disabled) return;
      btnLogout.disabled = true;
      try {
        await GW.apiPost('api/auth.php?action=logout', {});
      } catch (err) {
        // Limpiar estado local incluso si la sesión ya había caducado
      } finally {
        btnLogout.disabled = false;
      }
      GW.clearLocalSessionState();
      GW.closeAllModals();
      GW.showToast('Has cerrado sesión correctamente.', 'success');
      await GW.loadActividades().catch(function () { return []; });
      GW.emit('gw:auth-changed', { usuario: null });
    });
  }

  async function initSession() {
    try {
      var res = await GW.apiGet('api/auth.php?action=status');
      GW.AppState.usuario = res.authenticated ? res.usuario : null;
      updateHeaderAuth();
      if (GW.AppState.usuario) {
        await GW.loadMisInscripciones(false).catch(function () { return []; });
      }
    } catch (err) {
      GW.AppState.usuario = null;
      updateHeaderAuth();
    } finally {
      if (typeof resolveSessionReady === 'function') {
        resolveSessionReady(GW.AppState.usuario);
      }
    }
    GW.emit('gw:auth-changed', { usuario: GW.AppState.usuario });
  }

  window.GW = Object.assign(GW, {
    sessionReady: sessionReady,
    updateHeaderAuth: updateHeaderAuth,
    openLoginModal: openLoginModal,
    openRegisterModal: openRegisterModal,
    openAuthForEnroll: openAuthForEnroll,
  });

  document.addEventListener('DOMContentLoaded', initSession);
})();
