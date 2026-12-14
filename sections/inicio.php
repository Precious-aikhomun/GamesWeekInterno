<?php
if (!defined('GW_APP')) {
    http_response_code(403);
    exit('Acceso denegado.');
}
/* Sección de inicio: portada con cuenta regresiva */
?>
<div class="stage">
<div class="bg" aria-hidden="true"><img src="<?= e(assetUrl($baseUrl ?? '', 'assets/img/gamer.webp')) ?>" alt="" data-alt="Jugador con gafas de realidad virtual y sudadera Gaming Week by CCC" width="1920" height="1258" fetchpriority="high" decoding="async"></div>
<div id="inicio" class="hero">
  <section>
    <div class="eyebrow d">CCC Madrid presenta</div>
    <h1 class="d">Gaming<span>Week</span><small class="hero-byline">by CCC</small></h1>
    <div class="mpic"><img src="<?= e(assetUrl($baseUrl ?? '', 'assets/img/gamer.webp')) ?>" alt="Jugador con gafas de realidad virtual y sudadera Gaming Week by CCC" width="1920" height="1258" fetchpriority="high" decoding="async"></div>
    <div class="dates d">18–22 Ene 2027</div>
    <div class="cd-l d" id="cd-label">Cuenta atrás</div>
    <div class="cd" id="cd" data-target="<?= e(EVENT_START) ?>" role="timer" aria-live="off" aria-labelledby="cd-label">
      <div><strong class="d" id="dd">--</strong><small>Días</small></div>
      <div><strong class="d" id="hh">--</strong><small>Horas</small></div>
      <div><strong class="d" id="mm">--</strong><small>Min</small></div>
      <div><strong class="d" id="ss">--</strong><small>Seg</small></div>
    </div>
    <div class="rows">
      <div class="row"><small>Acceso</small><span>CCC Madrid · Gratis · Plazas limitadas</span></div>
      <div class="row"><small>Incluye</small><span>Torneos · Charlas · Talleres · Cosplay</span></div>
    </div>
    <div class="btns"><a class="btn" id="btn-hero-apuntate" href="#programa">Apúntate <span aria-hidden="true">→</span></a><a class="lnk" href="#programa">Ver programa</a></div>
  </section>
  </div>
</div>
