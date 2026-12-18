/**
 * public/assets/js/selector-ubicacion.js
 * Mini-mapa interactivo en la pantalla de productos: dibuja el plano actual y captura
 * las coordenadas (X, Y) y el elemento seleccionado al hacer clic sobre una estantería.
 */
<<<<<<< HEAD



/* Selector de ubicación de productos */

// Esperamos a que se cargue el documento HTML
document.addEventListener("DOMContentLoaded", function () {

    // Obtenemos el espacio reservado para el mapa
    let mapa = document.getElementById("mapa-productos");

    // Obtenemos el apartado donde mostraremos las coordenadas
    let coordenadas = document.getElementById("coordenadas-producto");

    // Comprobamos que los elementos existen
    if (mapa && coordenadas) {

        // Detectamos cuando el trabajador hace clic en el mapa
        mapa.addEventListener("click", function (evento) {

            // Obtenemos la posición del mapa en la pantalla
            let posicion = mapa.getBoundingClientRect();

            // Calculamos las coordenadas del clic dentro del mapa
            let x = evento.clientX - posicion.left;
            let y = evento.clientY - posicion.top;

            // Mostramos las coordenadas seleccionadas
            coordenadas.textContent = "Ubicación seleccionada: X = "
                + Math.round(x) + ", Y = " + Math.round(y);

            // Guardamos las coordenadas en el mapa
            mapa.dataset.coordX = Math.round(x);
            mapa.dataset.coordY = Math.round(y);

        });

    }

});
=======
>>>>>>> origin/feature-editor-konva
