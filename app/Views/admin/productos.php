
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

            <!-- Identificador del producto que se está editando -->
            <input type="hidden" id="id-producto" name="id_producto">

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

    <p>
        Coordenadas:
        X = <?= htmlspecialchars((string) ($producto['coord_x'] ?? 'Sin asignar')) ?>,
        Y = <?= htmlspecialchars((string) ($producto['coord_y'] ?? 'Sin asignar')) ?>
    </p>

    <div class="acciones-producto">

        <button
    type="button"
    class="editar-producto"
    data-id="<?= (int) $producto['id_producto'] ?>"
    data-nombre="<?= htmlspecialchars($producto['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
    data-categoria="<?= htmlspecialchars($producto['categoria'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
    data-ubicacion="<?= htmlspecialchars($producto['descripcion_ubicacion'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
    data-x="<?= htmlspecialchars((string) ($producto['coord_x'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
    data-y="<?= htmlspecialchars((string) ($producto['coord_y'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
    data-elemento="<?= htmlspecialchars($producto['id_elemento'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
>
    Editar
</button>

        <form method="POST" action="index.php?r=productos_eliminar">

            <input
                type="hidden"
                name="id_producto"
                value="<?= (int) $producto['id_producto'] ?>"
            >

            <button type="submit">
                Eliminar
            </button>

        </form>

    </div>

</article>

                <?php endforeach; ?>

            <?php else: ?>

                <p>No hay productos registrados todavía.</p>

            <?php endif; ?>

        </div>

    </section>

    <script src="/assets/js/selector-ubicacion.js"></script>

</section>
