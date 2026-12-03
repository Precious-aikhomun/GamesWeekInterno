document.addEventListener("DOMContentLoaded", () => {
    const banner = document.getElementById("banner-cookies");
    const btnAceptar = document.getElementById("btn-aceptar-cookies");
    const btnRechazar = document.getElementById("btn-rechazar-cookies");

    const consentimiento = localStorage.getItem("cookies_consentimiento");

    // Si aún no ha elegido, mostramos el banner
    if (!consentimiento) {
        banner.hidden = false;
    } else if (consentimiento === "aceptadas") {
        cargarScriptsOpcionales();
    }

    btnAceptar.addEventListener("click", () => {
        localStorage.setItem("cookies_consentimiento", "aceptadas");
        banner.hidden = true;
        cargarScriptsOpcionales();
    });

    btnRechazar.addEventListener("click", () => {
        localStorage.setItem("cookies_consentimiento", "rechazadas");
        banner.hidden = true;
    });

    function cargarScriptsOpcionales() {
        // Aquí cargarías Google Analytics, píxeles o scripts externos
        // solo cuando el usuario haya pulsado "Aceptar"
    }
});