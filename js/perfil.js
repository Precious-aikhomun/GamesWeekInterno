// js/perfil.js
(function () {
  var GW = window.GW;

  var formPerfil = document.getElementById('form-perfil');
  var perfilFeedback = document.getElementById('perfil-feedback');
  var btnSubmitPerfil = document.getElementById('btn-submit-perfil');
  var perfilFechaInput = document.getElementById('perfil-fecha');

  var dangerZone = document.getElementById('perfil-danger-zone');
  var formDeleteAccount = document.getElementById('form-delete-account');
  var deleteError = document.getElementById('delete-account-error');
  var btnDeleteAccount = document.getElementById('btn-delete-account');

  if (perfilFechaInput) {
    perfilFechaInput.max = GW.getTodayLocalIso();
  }

  function populatePerfilForm() {
    var user = GW.AppState.usuario;
    if (!user) return;

    document.getElementById('perfil-nickname').value = user.nickname || '';
    document.getElementById('perfil-nombre').value = user.nombre || '';
    document.getElementById('perfil-apellidos').value = user.apellidos || '';
    document.getElementById('perfil-email').value = user.email || '';
    document.getElementById('perfil-fecha').value = user.fecha_nacimiento || '';
    document.getElementById('perfil-telefono').value = user.telefono || '';
    document.getElementById('perfil-pass-actual').value = '';
    document.getElementById('perfil-pass-nueva').value = '';
    document.getElementById('delete-account-password').value = '';
  }

  function openPerfilModal() {
    if (!GW.AppState.usuario) {
      GW.openLoginModal('Inicia sesión para consultar o editar tu perfil.');
      return;
    }

    GW.hideAlert(perfilFeedback);
    GW.hideAlert(deleteError);
    GW.clearFieldErrors(formPerfil);
    GW.clearFieldErrors(formDeleteAccount);
    if (dangerZone) dangerZone.open = false;
    populatePerfilForm();
    GW.openModal('modal-perfil');
  }

  [formPerfil, formDeleteAccount].forEach(function (form) {
    if (!form) return;
    form.addEventListener('input', function (e) {
      if (e.target && e.target.matches('input')) {
        GW.clearFieldError(e.target);
      }
    });
  });

  document.addEventListener('click', function (e) {
    var trigger = e.target.closest('[data-open-modal="perfil"]');
    if (trigger) {
      openPerfilModal();
    }
  });

  if (formPerfil) {
    formPerfil.addEventListener('submit', async function (e) {
      e.preventDefault();
      GW.hideAlert(perfilFeedback);
      GW.clearFieldErrors(formPerfil);

      var nickEl = document.getElementById('perfil-nickname');
      var nombreEl = document.getElementById('perfil-nombre');
      var apellidosEl = document.getElementById('perfil-apellidos');
      var emailEl = document.getElementById('perfil-email');
      var fechaEl = document.getElementById('perfil-fecha');
      var telEl = document.getElementById('perfil-telefono');
      var passActualEl = document.getElementById('perfil-pass-actual');
      var passNuevaEl = document.getElementById('perfil-pass-nueva');

      var payload = {
        nickname: nickEl.value.trim(),
        nombre: nombreEl.value.trim(),
        apellidos: apellidosEl.value.trim(),
        email: emailEl.value.trim(),
        fecha_nacimiento: fechaEl.value.trim(),
        telefono: telEl.value.trim(),
        password_actual: passActualEl.value,
        password_nueva: passNuevaEl.value,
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

      var emailCambiado = GW.AppState.usuario && String(GW.AppState.usuario.email || '').toLowerCase() !== payload.email.toLowerCase();
      if ((emailCambiado || payload.password_nueva !== '') && !payload.password_actual) {
        GW.setFieldError(passActualEl, 'Introduce tu contraseña actual para confirmar este cambio.');
        firstInvalid = firstInvalid || passActualEl;
      }
      if (payload.password_nueva !== '') {
        var pwdError = GW.validatePasswordStrength(payload.password_nueva);
        if (pwdError) {
          GW.setFieldError(passNuevaEl, pwdError);
          firstInvalid = firstInvalid || passNuevaEl;
        }
      }

      if (firstInvalid) {
        GW.showAlert(perfilFeedback, 'Revisa los campos marcados antes de guardar.', 'error');
        firstInvalid.focus();
        return;
      }

      btnSubmitPerfil.disabled = true;
      btnSubmitPerfil.textContent = 'Guardando...';

      try {
        var nickAnterior = GW.AppState.usuario ? String(GW.AppState.usuario.nickname || '') : '';
        var res = await GW.apiPost('api/auth.php?action=update_profile', payload);
        var nickNuevo = res.usuario ? String(res.usuario.nickname || '') : '';
        GW.AppState.usuario = res.usuario;
        GW.updateHeaderAuth();
        populatePerfilForm();
        GW.showAlert(perfilFeedback, res.mensaje, 'success');
        if (nickAnterior !== nickNuevo) {
          await GW.loadActividades().catch(function () { return []; });
        }
        GW.emit('gw:auth-changed', { usuario: res.usuario });
      } catch (err) {
        if (err.sessionExpired || (err.status === 401 && err.payload && err.payload.requiere_autenticacion)) {
          GW.closeAllModals();
          GW.openLoginModal('Tu sesión ha caducado. Inicia sesión de nuevo.');
          return;
        }
        GW.showAlert(perfilFeedback, err.message, 'error');
      } finally {
        btnSubmitPerfil.disabled = false;
        btnSubmitPerfil.textContent = 'Guardar cambios';
      }
    });
  }

  if (formDeleteAccount) {
    formDeleteAccount.addEventListener('submit', async function (e) {
      e.preventDefault();
      GW.hideAlert(deleteError);
      GW.clearFieldErrors(formDeleteAccount);

      var passwordEl = document.getElementById('delete-account-password');
      var password = passwordEl.value;
      if (!password) {
        GW.setFieldError(passwordEl, 'Introduce tu contraseña actual para confirmar.');
        GW.showAlert(deleteError, 'Introduce tu contraseña actual para confirmar.', 'error');
        passwordEl.focus();
        return;
      }

      btnDeleteAccount.disabled = true;
      btnDeleteAccount.textContent = 'Eliminando...';

      try {
        var res = await GW.apiPost('api/auth.php?action=delete_account', { password: password });
        GW.clearLocalSessionState();
        GW.closeAllModals();
        GW.showToast(res.mensaje, 'success');

        await GW.loadActividades().catch(function () { return []; });
        GW.emit('gw:auth-changed', { usuario: null });
      } catch (err) {
        if (err.sessionExpired || (err.status === 401 && err.payload && err.payload.requiere_autenticacion)) {
          GW.closeAllModals();
          GW.openLoginModal('Tu sesión ha caducado. Inicia sesión de nuevo.');
          return;
        }
        GW.showAlert(deleteError, err.message, 'error');
      } finally {
        btnDeleteAccount.disabled = false;
        btnDeleteAccount.textContent = 'Eliminar cuenta';
      }
    });
  }

  window.GW = Object.assign(GW, {
    openPerfilModal: openPerfilModal,
  });
})();
