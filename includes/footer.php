<?php
if (!defined('GW_APP')) {
    http_response_code(403);
    exit('Acceso denegado.');
}
$escBaseUrl = e($baseUrl ?? '');
?>
<footer class="pie-evento">
    <div class="pie-patrocinadores">
        <div class="contenedor-pie">
            <h3 class="titulo-patrocinadores">Patrocinadores Oficiales</h3>
            <div class="rejilla-patrocinadores">
                
                <a href="https://www.razer.com/es-es?srsltid=AYCX9vKlxOT8qStNzVIrSNnBM9vf8XBLA-Kjp4dVxndNSY2vDX4ZQQ66" target="_blank" rel="noopener" class="item-patrocinador" title="Patrocinador 1">
                     <img src="<?= $escBaseUrl ?>/assets/img/patrocinador-1.webp" alt="Logo Patrocinador 1" width="200" height="200" loading="lazy" decoding="async">
                </a>
                <a href="https://grimey.com/?srsltid=AYCX9vL9qsH3IH7nLps02DPyI2XpMXhV-t4ceZtT83ifIuK5lkvfYwPH" target="_blank" rel="noopener" class="item-patrocinador" title="Patrocinador 2">
                    <img src="<?= $escBaseUrl ?>/assets/img/patrocinador-2.webp" alt="Logo Patrocinador 2" width="199" height="200" loading="lazy" decoding="async">
                </a>
                <a href="https://www.nvidia.com/es-es/" target="_blank" rel="noopener" class="item-patrocinador" title="Patrocinador 3">
                    <img src="<?= $escBaseUrl ?>/assets/img/patrocinador-3.webp" alt="Logo Patrocinador 3" width="200" height="200" loading="lazy" decoding="async">
                </a>
                <a href="https://www.playstation.com/es-es/ps5/?srsltid=AYCX9vKvjaGOwyqSYvZiqzjPf7J5FuUaK34DqAb5ZBpuQMaDnMeupAIl" target="_blank" rel="noopener" class="item-patrocinador" title="Patrocinador 4">
                    <img src="<?= $escBaseUrl ?>/assets/img/patrocinador-4.webp" alt="Logo Patrocinador 4" width="200" height="200" loading="lazy" decoding="async">
                </a>
            </div>
        </div>
    </div>
          
    <div class="pie-inferior">
        <div class="contenedor-pie barra-inferior">
            <p>&copy; <?php echo date("Y"); ?> Evento Gaming &amp; Dev. Todos los derechos reservados.</p>
            <div class="enlaces-legales">
                <a href="<?= $escBaseUrl ?>/legal/avisoLegal.php">Aviso Legal</a>
                <span>·</span>
                <a href="<?= $escBaseUrl ?>/legal/privacidad.php">Política de Privacidad</a>
                <span>·</span>
                <button type="button" id="btn-preferencias-cookies" class="btn-link-legal">Configurar cookies</button>
            </div>
        </div>
    </div>
</footer>
