/**
 * public/assets/js/cliente-mapa.js
 * Lógica del cliente en navegador: renderizado del plano en modo lectura con Konva.js,
 * búsqueda AJAX al escribir, pin animado en el producto y marcador de posición del usuario.
 */
<<<<<<< HEAD


/* Buscador de productos de SuperMaps */

// Esperamos a que se cargue el documento HTML
document.addEventListener("DOMContentLoaded", function () {

    // Obtenemos el campo de búsqueda y el apartado de resultados
    let buscador = document.getElementById("buscar-producto");
    let resultado = document.getElementById("resultado-ubicacion");
    let mapa = document.getElementById("mapa");

    // Comprobamos que los elementos existen
    if (buscador && resultado) {

        // Detectamos cuando el cliente escribe en el buscador
        buscador.addEventListener("input", function () {

            // Guardamos el texto que ha escrito
            let producto = buscador.value.trim();

            // Comprobamos si el buscador está vacío
            if (producto === "") {
                resultado.textContent = "Busca un producto para consultar su ubicación.";
            } else {
                resultado.textContent = "Buscando: " + producto;
            }

        });

    }

});
=======
>>>>>>> origin/feature-editor-konva
