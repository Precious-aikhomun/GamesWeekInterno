<?php
if (!defined('GW_APP')) {
    http_response_code(403);
    exit('Acceso denegado.');
}
$escBaseUrl = e($baseUrl ?? '');
?>
<div id="banner-cookies" class="banner-cookies" role="region" aria-label="Preferencias de cookies" tabindex="-1" hidden>
    <div class="banner-cookies__contenido">
        <p class="banner-cookies__texto">
            Usamos cookies propias y de terceros para analizar el tráfico y mejorar tu experiencia. 
            Puedes consultar más detalles en nuestra <a href="<?= $escBaseUrl ?>/legal/avisoLegal.php">Política de Cookies</a>.
        </p>
        <div class="banner-cookies__botones">
            <button type="button" id="btn-rechazar-cookies" class="btn-cookie btn-cookie--secundario">Rechazar</button>
            <button type="button" id="btn-aceptar-cookies" class="btn-cookie btn-cookie--primario">Aceptar</button>
        </div>
    </div>
</div>