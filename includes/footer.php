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
            <h2 class="titulo-patrocinadores">Patrocinadores Oficiales</h2>
            <div class="rejilla-patrocinadores">
                
                <a href="https://www.razer.com/es-es" target="_blank" rel="noopener" class="item-patrocinador" aria-label="Razer (abre en nueva pestaña)">
                     <img src="<?= $escBaseUrl ?>/assets/img/patrocinador-1.webp" alt="" width="200" height="200" loading="lazy" decoding="async">
                </a>
                <a href="https://grimey.com/" target="_blank" rel="noopener" class="item-patrocinador" aria-label="Grimey (abre en nueva pestaña)">
                    <img src="<?= $escBaseUrl ?>/assets/img/patrocinador-2.webp" alt="" width="199" height="200" loading="lazy" decoding="async">
                </a>
                <a href="https://www.nvidia.com/es-es/" target="_blank" rel="noopener" class="item-patrocinador" aria-label="NVIDIA (abre en nueva pestaña)">
                    <img src="<?= $escBaseUrl ?>/assets/img/patrocinador-3.webp" alt="" width="200" height="200" loading="lazy" decoding="async">
                </a>
                <a href="https://www.playstation.com/es-es/ps5/" target="_blank" rel="noopener" class="item-patrocinador" aria-label="PlayStation (abre en nueva pestaña)">
                    <img src="<?= $escBaseUrl ?>/assets/img/patrocinador-4.webp" alt="" width="200" height="200" loading="lazy" decoding="async">
                </a>
            </div>
        </div>
    </div>
          
    <div class="pie-inferior">
        <div class="contenedor-pie barra-inferior">
            <p>&copy; <?php echo date("Y"); ?> Game Week 2027 · CCC Madrid. Todos los derechos reservados.</p>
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
