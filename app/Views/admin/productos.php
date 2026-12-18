<<<<<<< HEAD

=======
>>>>>>> origin/feature-editor-konva
<?php
/**
 * app/Views/admin/productos.php
 * Gestión del catálogo de productos (encargado y reponedor): listado, formulario
 * de alta/edición y mini-mapa interactivo para ubicar el producto haciendo clic.
 */
<<<<<<< HEAD
?>

<section id="gestion-productos">

    <!-- Título de la página -->
    <h1>Gestión de productos</h1>
    <p>Administra los productos del supermercado y sus ubicaciones.</p>

    <!-- Formulario para añadir o editar productos -->
    <section id="formulario-producto">

        <h2>Añadir producto</h2>

        <form id="form-producto">

            <!-- Nombre del producto -->
            <label for="nombre-producto">Nombre del producto:</label>
            <input
                type="text"
                id="nombre-producto"
                name="nombre"
                placeholder="Ej. Leche entera 1L"
                required
            >

            <!-- Categoría del producto -->
            <label for="categoria-producto">Categoría:</label>
            <input
                type="text"
                id="categoria-producto"
                name="categoria"
                placeholder="Ej. Lácteos"
                required
            >

            <!-- Descripción de la ubicación -->
            <label for="descripcion-ubicacion">Descripción de la ubicación:</label>
            <input
                type="text"
                id="descripcion-ubicacion"
                name="descripcion_ubicacion"
                placeholder="Ej. Pasillo 3, estantería derecha"
            >

            <!-- Botón para guardar el producto -->
            <button type="submit" id="guardar-producto">
                Guardar producto
            </button>

        </form>

    </section>

    <!-- Apartado para seleccionar la ubicación en el mapa -->
    <section id="selector-mapa">

        <h2>Ubicación en el mapa</h2>

        <p>Selecciona en el plano el lugar donde se encuentra el producto.</p>

        <div id="mapa-productos">
            Aquí aparecerá el mapa del supermercado.
        </div>

        <!-- Información de las coordenadas seleccionadas -->
        <p id="coordenadas-producto">
            Todavía no has seleccionado ninguna ubicación.
        </p>

    </section>

    <!-- Listado de productos registrados -->
    <section id="listado-productos">

        <h2>Productos registrados</h2>

        <div id="lista-productos">

            <p>Aquí aparecerán los productos del supermercado.</p>

        </div>

    </section>

    <script src="/assets/js/selector-ubicacion.js"></script> <!-- Hace que el navegador cargue el JavaScript que acabamos de crear. Sin esta conexión, el clic sobre el mapa no ejecutará nuestro código.-->

</section>

=======
>>>>>>> origin/feature-editor-konva
