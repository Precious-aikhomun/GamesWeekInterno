<?php
if (!defined('GW_APP')) {
    http_response_code(403);
    exit('Acceso denegado.');
}
$escBaseUrl = e($baseUrl ?? '');
?>
<div id="banner-cookies" class="banner-cookies" role="region" aria-label="Preferencias de cookies" tabindex="-1" hidden>
    <div class="banner-cookies__contenido">
        <div class="banner-cookies__texto">
            <span class="banner-cookies__estado is-hidden" id="cookies-estado-actual"></span>
            <p>
                Usamos cookies técnicas necesarias para tu sesión y, solo si lo aceptas, el mapa interactivo de Google Maps (que puede establecer cookies de terceros). Más detalles en nuestra <a href="<?= $escBaseUrl ?>/legal/privacidad.php#cookies">Política de Privacidad y Cookies</a>.
            </p>
        </div>
        <div class="banner-cookies__botones">
            <button type="button" id="btn-cerrar-cookies" class="btn-cookie btn-cookie--secundario is-hidden">Cerrar</button>
            <button type="button" id="btn-rechazar-cookies" class="btn-cookie btn-cookie--secundario">Rechazar</button>
            <button type="button" id="btn-aceptar-cookies" class="btn-cookie btn-cookie--primario">Aceptar</button>
        </div>
    </div>
</div>