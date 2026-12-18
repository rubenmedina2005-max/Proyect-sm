<?php
/**
 * app/Views/admin/editor_plano.php
 * Vista del editor 2D (solo rol 'encargado'): barra de herramientas para añadir
 * estanterías, neveras, cajas o entradas, propiedades del elemento y lienzo Konva.js.
 */
<<<<<<< HEAD
=======
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editor de Plano 2D - SuperMaps</title>
    <link rel="stylesheet" href="assets/css/base.css">
    <link rel="stylesheet" href="assets/css/admin.css">
    <!-- Librería Konva.js -->
    <script src="https://unpkg.com/konva@9/konva.min.js"></script>
</head>
<body>
    <header class="topbar-admin">
        <h1>SuperMaps · Editor de Plano 2D</h1>
        <nav>
            <a href="index.php?r=dashboard">Volver al Dashboard / QR</a>
        </nav>
    </header>

    <main class="editor-layout">
        <!-- Barra de herramientas -->
        <aside class="toolbar-editor">
            <h3>Añadir elementos</h3>
            <button type="button" class="btn-add" data-tipo="estanteria">+ Estantería</button>
            <button type="button" class="btn-add" data-tipo="nevera">+ Nevera</button>
            <button type="button" class="btn-add" data-tipo="caja">+ Caja</button>
            <button type="button" class="btn-add" data-tipo="entrada">+ Entrada</button>
            <button type="button" class="btn-add" data-tipo="stand">+ Stand</button>

            <hr>

            <h3>Elemento seleccionado</h3>
            <label for="input-etiqueta">Etiqueta / Pasillo:</label>
            <input type="text" id="input-etiqueta" placeholder="Selecciona un elemento..." disabled>

            <div class="acciones-elemento">
                <button type="button" id="btn-rotar" disabled>Rotar 45°</button>
                <button type="button" id="btn-eliminar" class="btn-danger" disabled>Eliminar</button>
            </div>

            <hr>

            <button type="button" id="btn-guardar-plano" class="btn-primary">Guardar Plano</button>
            <p id="estado-guardado" aria-live="polite"></p>
        </aside>

        <!-- Contenedor del lienzo 1000x700 -->
        <section class="canvas-wrapper">
            <div id="lienzo-konva"></div>
        </section>
    </main>

    <script src="assets/js/editor-konva.js"></script>
</body>
</html>
>>>>>>> origin/feature-editor-konva
