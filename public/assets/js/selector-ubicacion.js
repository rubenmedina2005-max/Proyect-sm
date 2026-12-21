
/**
 * public/assets/js/selector-ubicacion.js
 * Selector de ubicación y edición de productos.
 */

document.addEventListener("DOMContentLoaded", function () {

    // Obtenemos los elementos del HTML
    let mapa = document.getElementById("mapa-productos");
    let coordenadas = document.getElementById("coordenadas-producto");

    // Obtenemos los campos del formulario
    let formulario = document.getElementById("form-producto");
    let nombre = document.getElementById("nombre-producto");
    let categoria = document.getElementById("categoria-producto");
    let ubicacion = document.getElementById("descripcion-ubicacion");
    let campoId = document.getElementById("id-producto");

    // Obtenemos los campos ocultos
    let campoX = document.getElementById("coord-x");
    let campoY = document.getElementById("coord-y");
    let campoElemento = document.getElementById("id-elemento");

    // Obtenemos el título y el botón del formulario
    let tituloFormulario = document.querySelector("#formulario-producto h2");
    let botonGuardar = document.getElementById("guardar-producto");

    // Selector de ubicación en el mapa
    if (mapa && coordenadas) {

        mapa.addEventListener("click", function (evento) {

            let posicion = mapa.getBoundingClientRect();

            // Evitamos calcular coordenadas si el mapa no tiene tamaño
            if (posicion.width === 0 || posicion.height === 0) {
                return;
            }

            let x = (evento.clientX - posicion.left) * (1000 / posicion.width);
            let y = (evento.clientY - posicion.top) * (700 / posicion.height);

            x = Math.round(x);
            y = Math.round(y);

            coordenadas.textContent = "Ubicación seleccionada: X = "
                + x + ", Y = " + y;

            mapa.dataset.coordX = x;
            mapa.dataset.coordY = y;

            if (campoX && campoY) {
                campoX.value = x;
                campoY.value = y;
            }
        });
    }

    // Detectamos cuando se pulsa un botón Editar
    let botonesEditar = document.querySelectorAll(".editar-producto");

    botonesEditar.forEach(function (boton) {

        boton.addEventListener("click", function () {

            // Recuperamos los datos del producto
            let id = boton.dataset.id;
            let nombreProducto = boton.dataset.nombre;
            let categoriaProducto = boton.dataset.categoria;
            let ubicacionProducto = boton.dataset.ubicacion;
            let x = boton.dataset.x;
            let y = boton.dataset.y;
            let elemento = boton.dataset.elemento;

            // Rellenamos el formulario
            campoId.value = id;
            nombre.value = nombreProducto;
            categoria.value = categoriaProducto;
            ubicacion.value = ubicacionProducto;

            campoX.value = x;
            campoY.value = y;
            campoElemento.value = elemento;

            // Mostramos las coordenadas del producto
            coordenadas.textContent = "Ubicación seleccionada: X = "
                + x + ", Y = " + y;

            // Cambiamos el título y el botón
            tituloFormulario.textContent = "Editar producto";
            botonGuardar.textContent = "Actualizar producto";

            // Cambiamos la acción del formulario
            formulario.action = "index.php?r=productos_actualizar";

            // Subimos hasta el formulario
            formulario.scrollIntoView({ behavior: "smooth" });

        });
    });

});

