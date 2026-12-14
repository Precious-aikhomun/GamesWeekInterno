// js/registro-qr.js
(function () {
  'use strict';

  var form = document.getElementById('form-registro-qr');
  if (!form) {
    return;
  }

  var formWrapper = document.getElementById('qr-form-wrapper');
  var confirmBox = document.getElementById('qr-confirmacion');
  var footerSocials = document.getElementById('qr-footer-socials');
  var confirmBadge = document.getElementById('qr-confirm-badge');
  var confirmTitle = document.getElementById('qr-confirm-title');
  var confirmMsg = document.getElementById('qr-confirm-msg');
  var confirmSub = document.getElementById('qr-confirm-sub');
  var errorBox = document.getElementById('qr-error');
  var submitBtn = document.getElementById('btn-submit-qr');
  var togglePassBtn = document.getElementById('btn-toggle-pass-qr');
  var passwordInput = document.getElementById('qr-password');

  var CLAVES_TRIVIALES = [
    '12345678', '123456789', '1234567890', 'password', 'password123',
    'qwerty123', 'admin123', 'gamingweek', 'gamingweek2027', 'gamingweekccc', '00000000', '11111111'
  ];

  function getCsrfToken() {
    var meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? (meta.getAttribute('content') || '') : '';
  }

  function setCsrfToken(newToken) {
    if (typeof newToken !== 'string' || !newToken) {
      return;
    }
    var meta = document.querySelector('meta[name="csrf-token"]');
    if (meta) {
      meta.setAttribute('content', newToken);
    }
  }

  function showError(message) {
    if (!errorBox) {
      return;
    }
    errorBox.textContent = message;
    errorBox.hidden = false;
  }

  function clearError() {
    if (!errorBox) {
      return;
    }
    errorBox.textContent = '';
    errorBox.hidden = true;
  }

  function validatePasswordClient(password) {
    if (password.length < 8) {
      return 'La contraseña debe tener al menos 8 caracteres.';
    }
    if (CLAVES_TRIVIALES.indexOf(password.toLowerCase()) !== -1) {
      return 'Elige una contraseña menos predecible.';
    }
    var hasLetter = /\p{L}/u.test(password);
    var hasNumberOrSymbol = /[\d\W_]/u.test(password);
    if (!hasLetter || !hasNumberOrSymbol) {
      return 'La contraseña debe combinar al menos letras y números o símbolos.';
    }
    return '';
  }

  function showConfirmation(options) {
    if (!formWrapper || !confirmBox) {
      return;
    }

    if (confirmBadge) {
      confirmBadge.textContent = options.badgeText;
      if (options.isDuplicate) {
        confirmBadge.classList.add('qr-confirm-badge--info');
      } else {
        confirmBadge.classList.remove('qr-confirm-badge--info');
      }
    }

    if (confirmTitle) {
      confirmTitle.textContent = options.titleText;
    }
    if (confirmMsg) {
      confirmMsg.textContent = options.mainText;
    }
    if (confirmSub) {
      confirmSub.textContent = options.subText;
    }

    formWrapper.hidden = true;
    confirmBox.hidden = false;
    if (footerSocials) {
      footerSocials.hidden = true;
    }
    confirmBox.scrollIntoView({ behavior: 'smooth', block: 'start' });
    confirmBox.focus({ preventScroll: true });
  }

  if (togglePassBtn && passwordInput) {
    togglePassBtn.addEventListener('click', function () {
      var isHidden = passwordInput.type === 'password';
      passwordInput.type = isHidden ? 'text' : 'password';
      togglePassBtn.textContent = isHidden ? 'Ocultar' : 'Ver';
      togglePassBtn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
      togglePassBtn.setAttribute('aria-label', isHidden ? 'Ocultar contraseña' : 'Mostrar contraseña');
    });
  }

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    clearError();

    var nombre = (document.getElementById('qr-nombre').value || '').trim();
    var apellidos = (document.getElementById('qr-apellidos').value || '').trim();
    var email = (document.getElementById('qr-email').value || '').trim();
    var fechaNacimiento = (document.getElementById('qr-fecha-nacimiento').value || '').trim();
    var password = passwordInput ? passwordInput.value : '';
    var telefono = (document.getElementById('qr-telefono').value || '').trim();
    var nickname = (document.getElementById('qr-nickname').value || '').trim();
    var origen = (document.getElementById('qr-origen').value || '').trim();
    var empresaWeb = (document.getElementById('qr-empresa-web').value || '').trim();
    var aceptaPrivacidad = document.getElementById('qr-acepta-privacidad').checked;
    var aceptaAviso = document.getElementById('qr-acepta-aviso').checked;

    if (!nombre || !apellidos || !email || !fechaNacimiento) {
      showError('Completa los campos obligatorios: nombre, apellidos, correo electrónico y fecha de nacimiento.');
      return;
    }

    var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
      showError('Introduce un correo electrónico válido.');
      return;
    }

    var passError = validatePasswordClient(password);
    if (passError) {
      showError(passError);
      return;
    }

    if (!aceptaPrivacidad) {
      showError('Debes aceptar la Política de Privacidad para crear tu cuenta.');
      return;
    }

    var originalBtnText = submitBtn ? submitBtn.textContent : '';
    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.textContent = 'Creando tu cuenta…';
    }

    fetch('api.php', {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-Token': getCsrfToken()
      },
      body: JSON.stringify({
        nombre: nombre,
        apellidos: apellidos,
        email: email,
        fecha_nacimiento: fechaNacimiento,
        password: password,
        telefono: telefono,
        nickname: nickname,
        origen: origen,
        empresa_web: empresaWeb,
        acepta_privacidad: aceptaPrivacidad,
        acepta_aviso_lanzamiento: aceptaAviso
      })
    })
      .then(function (response) {
        return response.json().catch(function () {
          return { success: false, error: 'Respuesta inesperada del servidor.' };
        }).then(function (payload) {
          return { status: response.status, payload: payload };
        });
      })
      .then(function (result) {
        var payload = result.payload || {};
        if (payload.csrf_token) {
          setCsrfToken(payload.csrf_token);
        }

        if (result.status >= 200 && result.status < 300 && payload.success) {
          var saludoNombre = payload.nombre ? '¡Hola, ' + payload.nombre + '! ' : '';
          var subTexto = payload.acepta_aviso_lanzamiento
            ? 'También te avisaremos por correo electrónico en cuanto abramos la web oficial para que puedas apuntarte a torneos y actividades.'
            : 'No necesitas volver a registrarte: en cuanto lancemos la web oficial podrás entrar directamente con tu correo y contraseña.';

          showConfirmation({
            isDuplicate: false,
            badgeText: 'Registro completado',
            titleText: '¡Tu cuenta ya está lista!',
            mainText: saludoNombre + 'Hemos guardado tu cuenta para Gaming Week by CCC 2027.',
            subText: subTexto
          });
          return;
        }

        if (result.status === 409 && payload.duplicado) {
          showConfirmation({
            isDuplicate: true,
            badgeText: 'Cuenta ya registrada',
            titleText: '¡Ya estabas registrado!',
            mainText: payload.error || 'Ya tenemos un registro con este correo para Gaming Week by CCC 2027.',
            subText: 'No necesitas volver a registrarte. Cuando lancemos la web oficial podrás iniciar sesión con tu cuenta.'
          });
          return;
        }

        showError(payload.error || 'No se pudo completar el registro. Revisa los datos e inténtalo de nuevo.');
      })
      .catch(function () {
        showError('Error de conexión. Comprueba tu red e inténtalo de nuevo.');
      })
      .finally(function () {
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.textContent = originalBtnText;
        }
      });
  });
})();
