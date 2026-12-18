
<?php
/**
 * app/Views/admin/productos.php
 * Gestión del catálogo de productos.
 */
?>

<section id="gestion-productos">

    <h1>Gestión de productos</h1>
    <p>Administra los productos del supermercado y sus ubicaciones.</p>

    <!-- Formulario para añadir o editar productos -->
    <section id="formulario-producto">

        <h2>Añadir producto</h2>

        <form id="form-producto" method="POST" action="index.php?r=productos_crear">

            <label for="nombre-producto">Nombre del producto:</label>
            <input
                type="text"
                id="nombre-producto"
                name="nombre"
                placeholder="Ej. Leche entera 1L"
                required
            >

            <label for="categoria-producto">Categoría:</label>
            <input
                type="text"
                id="categoria-producto"
                name="categoria"
                placeholder="Ej. Lácteos"
                required
            >

            <label for="descripcion-ubicacion">Descripción de la ubicación:</label>
            <input
                type="text"
                id="descripcion-ubicacion"
                name="descripcion_ubicacion"
                placeholder="Ej. Pasillo 3, estantería derecha"
            >

            <!-- Coordenadas seleccionadas en el mapa -->
            <input type="hidden" id="coord-x" name="coord_x">
            <input type="hidden" id="coord-y" name="coord_y">
            <input type="hidden" id="id-elemento" name="id_elemento">

            <button type="submit" id="guardar-producto">
                Guardar producto
            </button>

        </form>

    </section>

    <!-- Selector de ubicación en el mapa -->
    <section id="selector-mapa">

        <h2>Ubicación en el mapa</h2>

        <p>Selecciona en el plano el lugar donde se encuentra el producto.</p>

        <div id="mapa-productos">
            Aquí aparecerá el mapa del supermercado.
        </div>

        <p id="coordenadas-producto">
            Todavía no has seleccionado ninguna ubicación.
        </p>

    </section>

    <!-- Listado de productos registrados -->
    <section id="listado-productos">

        <h2>Productos registrados</h2>

        <div id="lista-productos">

            <?php if (!empty($productos)): ?>

                <?php foreach ($productos as $producto): ?>

                    <article class="producto">

                        <h3>
                            <?= htmlspecialchars($producto['nombre'] ?? '') ?>
                        </h3>

                        <p>
                            Categoría:
                            <?= htmlspecialchars($producto['categoria'] ?? '') ?>
                        </p>

                        <p>
                            Ubicación:
                            <?= htmlspecialchars($producto['descripcion_ubicacion'] ?? 'Sin ubicación') ?>
                        </p>

                    </article>

                <?php endforeach; ?>

            <?php else: ?>

                <p>No hay productos registrados todavía.</p>

            <?php endif; ?>

        </div>

    </section>

    <script src="/assets/js/selector-ubicacion.js"></script>

</section>
