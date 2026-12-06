<?php
$escBaseUrl = htmlspecialchars($baseUrl ?? '', ENT_QUOTES, 'UTF-8');
?>
<div id="banner-cookies" class="banner-cookies" hidden>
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