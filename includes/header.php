<?php
if (!defined('GW_APP')) {
    http_response_code(403);
    exit('Acceso denegado.');
}
$escBaseUrl = e($baseUrl ?? '');
$hasSessionUser = filter_var($_SESSION['usuario_id'] ?? null, FILTER_VALIDATE_INT) !== false
    && (int) ($_SESSION['usuario_id'] ?? 0) > 0;
?>
<!-- includes/header.php -->
<a class="skip-link" href="#contenido-principal">Saltar al contenido principal</a>
<header class="site-header">
  <div class="header-inner">

    <a class="brand" href="<?= $escBaseUrl ?>/#inicio">
      <img src="<?= $escBaseUrl ?>/assets/img/logo.png" alt="" width="300" height="118" decoding="async">
      <b class="d">Game <i>Week</i></b>
    </a>

    <button class="nav-toggle" type="button" aria-label="Abrir menú" aria-expanded="false" aria-controls="menu-principal"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><line x1="4" y1="6" x2="20" y2="6"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="18" x2="20" y2="18"/></svg></button>

    <nav class="site-nav" id="menu-principal" aria-label="Navegación principal">
      <ul class="menu">
        <li class="has-sub">
          <a href="<?= $escBaseUrl ?>/#actividades">Actividades</a>
          <button class="sub-toggle" type="button" aria-label="Mostrar subapartados" aria-expanded="false" aria-controls="submenu-actividades"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg></button>
          <ul class="submenu" id="submenu-actividades">
            <li><a href="<?= $escBaseUrl ?>/#torneos">Torneos</a></li>
            <li><a href="<?= $escBaseUrl ?>/#clasificacion">Clasificación</a></li>
            <li><a href="<?= $escBaseUrl ?>/?filtro=D%C3%ADa%20Indie#programa" data-programa-filter="Día Indie">Día Indie</a></li>
            <li><a href="<?= $escBaseUrl ?>/?filtro=Novedades#programa" data-programa-filter="Novedades">Novedades</a></li>
          </ul>
        </li>

        <li><a href="<?= $escBaseUrl ?>/#programa">Programa</a></li>
        <li><a href="<?= $escBaseUrl ?>/#ponentes">Ponentes</a></li>
        <li><a href="<?= $escBaseUrl ?>/#como-llegar">Cómo llegar</a></li>

        <li class="menu-auth" id="header-auth">
          <button type="button" class="btn-header-auth<?= $hasSessionUser ? ' is-hidden' : '' ?>" id="btn-open-login">Iniciar sesión</button>

          <div class="user-menu<?= $hasSessionUser ? '' : ' is-hidden' ?>" id="user-menu">
            <button
              type="button"
              class="user-menu-btn"
              id="btn-user-menu"
              aria-expanded="false"
              aria-haspopup="true"
              aria-controls="user-dropdown"
            >
              <span class="user-avatar-dot" id="user-avatar-initial" aria-hidden="true">U</span>
              <span class="user-display-name" id="user-display-name">Usuario</span>
              <span class="badge-count user-btn-badge is-hidden" id="badge-header-user" aria-hidden="true">0</span>
              <span class="user-caret" aria-hidden="true"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m6 9 6 6 6-6"/></svg></span>
            </button>

            <div class="user-dropdown" id="user-dropdown">
              <div class="user-dropdown-meta">
                <span class="user-dropdown-nick is-hidden" id="user-dropdown-nick"></span>
                <span class="user-dropdown-fullname" id="user-dropdown-fullname"></span>
                <span class="user-dropdown-email" id="user-dropdown-email"></span>
              </div>

              <button type="button" class="user-dropdown-item" data-open-modal="mis-inscripciones">
                <span>Mis inscripciones</span>
                <span class="badge-count is-hidden" id="badge-mis-inscripciones">0</span>
              </button>

              <button type="button" class="user-dropdown-item" data-open-modal="perfil">
                <span>Mi perfil</span>
              </button>

              <hr class="user-dropdown-sep">

              <button type="button" class="user-dropdown-item is-danger" id="btn-logout">
                <span>Cerrar sesión</span>
              </button>
            </div>
          </div>
        </li>
      </ul>
    </nav>

  </div>
</header>