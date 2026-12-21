<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$storeId = (int) ($_SESSION['id_supermercado'] ?? 1);
$storeName = (string) ($_SESSION['nombre_supermercado'] ?? 'SuperMercado Centro');
$role = (string) ($_SESSION['rol'] ?? 'encargado');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editor de plano · SuperMaps</title>
    <link rel="stylesheet" href="<?= $versionedCss('base.css') ?>">
    <link rel="stylesheet" href="<?= $versionedCss('admin.css') ?>">
    <script src="https://unpkg.com/konva@9/konva.min.js"></script>
</head>
<body class="admin-page">
<header class="topbar-admin">
    <a class="brand-lockup" href="index.php?r=dashboard">
        <span class="brand-icon" aria-hidden="true">SM</span>
        <span>SuperMaps</span>
    </a>
    <nav class="breadcrumb" aria-label="Migas de pan">
        <span>Administración</span><span>/</span><strong>Editor de plano</strong>
    </nav>
    <div class="topbar-meta">
        <span class="badge"><?= htmlspecialchars($storeName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
        <span class="badge badge-role"><?= htmlspecialchars($role, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
        <button type="button" class="button" id="btn-tema">Tema oscuro</button>
        <a class="button-link" href="index.php?r=dashboard">Volver al panel</a>
    </div>
</header>

<main class="editor-app" id="editor-app" data-supermercado-id="<?= $storeId ?>">
    <div class="editor-heading">
        <div>
            <p class="eyebrow">Diseño de tienda</p>
            <h1>Plano del supermercado</h1>
            <p>Espacio fijo de 1000 × 700 px.</p>
        </div>
        <div class="editor-actions">
            <span class="pending-indicator" id="estado-cambios" aria-live="polite">Cargando plano</span>
            <button type="button" class="button icon-button" id="btn-deshacer" title="Deshacer" disabled>↶</button>
            <button type="button" class="button icon-button" id="btn-rehacer" title="Rehacer" disabled>↷</button>
            <button type="button" class="button" id="btn-exportar">Exportar JSON</button>
            <label class="button" for="input-importar-json">Importar JSON</label>
            <input type="file" id="input-importar-json" accept=".json,application/json" hidden>
            <button type="button" class="button button-primary" id="btn-guardar-plano">Guardar plano</button>
        </div>
    </div>

    <div class="editor-workspace">
        <aside class="editor-sidebar panel" aria-label="Biblioteca">
            <section class="panel-section">
                <h2>Añadir</h2>
                <div class="library-grid">
                    <button type="button" class="library-item" data-add="estanteria">
                        <span class="library-icon shelf-icon">E</span>
                        <span>Estantería larga</span>
                        <small>320 × 48</small>
                    </button>
                    <button type="button" class="library-item" data-add="stand">
                        <span class="library-icon stand-icon">S</span>
                        <span>Stand</span>
                        <small>120 × 90</small>
                    </button>
                    <button type="button" class="library-item" data-add="caja">
                        <span class="library-icon caja-icon">CA</span>
                        <span>Caja</span>
                        <small>90 × 50</small>
                    </button>
                    <button type="button" class="library-item" data-add="entrada">
                        <span class="library-icon entrada-icon">→</span>
                        <span>Entrada</span>
                        <small>110 × 36</small>
                    </button>
                    <button type="button" class="library-item" data-add="bano">
                        <span class="library-icon bano-icon">B</span>
                        <span>Baño</span>
                        <small>48 × 48</small>
                    </button>
                </div>
            </section>
            <section class="panel-section">
                <h2>Borrador local</h2>
                <p class="panel-hint" id="texto-borrador">Sin cambios locales pendientes.</p>
                <button type="button" class="button" id="btn-restaurar-borrador" hidden>Restaurar borrador</button>
            </section>
        </aside>

        <section class="editor-center">
            <div class="canvas-panel panel">
                <div class="canvas-toolbar">
                    <span class="canvas-dimensions">Área 1000 × 700 px · cuadrícula 20 px</span>
                    <div class="canvas-tools">
                        <button type="button" class="button" id="btn-modo-pan" aria-pressed="false">Mover vista</button>
                        <button type="button" class="button icon-button" id="btn-zoom-menos">−</button>
                        <span class="zoom-label" id="texto-zoom">100%</span>
                        <button type="button" class="button icon-button" id="btn-zoom-mas">+</button>
                        <button type="button" class="button" id="btn-resetear-vista">Restablecer</button>
                    </div>
                </div>
                <div class="lienzo-viewport">
                    <div id="lienzo-konva" role="application" aria-label="Plano interactivo"></div>
                </div>
                <div class="canvas-footer">
                    <span id="estado-seleccion">Sin selección</span>
                    <span>Arrastra para mover · ajuste cada 20 px al soltar · Alt lo desactiva</span>
                </div>
            </div>
            <p class="editor-toast" id="estado-toast" role="status" hidden></p>
        </section>

        <aside class="editor-sidebar inspector-sidebar panel" aria-label="Inspector">
            <section class="panel-section">
                <h2>Inspector</h2>
                <div id="inspector-vacio" class="inspector-placeholder">Selecciona un elemento.</div>

                <div id="inspector-contenido" hidden>
                    <label class="field" for="input-etiqueta">
                        <span>Etiqueta</span>
                        <input type="text" id="input-etiqueta" maxlength="80">
                    </label>

                    <label class="field" for="select-tipo">
                        <span>Tipo</span>
                        <select id="select-tipo">
                            <option value="estanteria">Estantería</option>
                            <option value="stand">Stand</option>
                            <option value="caja">Caja</option>
                            <option value="entrada">Entrada</option>
                            <option value="bano">Baño</option>
                        </select>
                    </label>

                    <div id="controles-estanteria" class="shelf-controls" hidden>
                        <label class="field" for="select-nevera">
                            <span>Nevera</span>
                            <select id="select-nevera">
                                <option value="ninguno">Sin nevera</option>
                                <option value="lado_a">Lado A</option>
                                <option value="lado_b">Lado B</option>
                                <option value="ambos">Ambos lados</option>
                            </select>
                        </label>
                        <label class="field" for="select-tramos">
                            <span>Dividir en tramos</span>
                            <select id="select-tramos">
                                <option value="1">1 tramo</option>
                                <option value="2">2 tramos</option>
                                <option value="3">3 tramos</option>
                                <option value="4">4 tramos</option>
                                <option value="5">5 tramos</option>
                                <option value="6">6 tramos</option>
                            </select>
                        </label>
                        <button type="button" class="button" id="btn-aplicar-tramos">Aplicar división</button>
                        <div id="lista-tramos" class="section-list"></div>
                    </div>

                    <div class="inspector-grid">
                        <label class="field" for="input-pos-x"><span>X</span><input type="number" id="input-pos-x" min="0" max="1000"></label>
                        <label class="field" for="input-pos-y"><span>Y</span><input type="number" id="input-pos-y" min="0" max="700"></label>
                        <label class="field" for="input-ancho"><span>Ancho</span><input type="number" id="input-ancho" min="32" max="1000"></label>
                        <label class="field" for="input-alto"><span>Alto</span><input type="number" id="input-alto" min="32" max="700"></label>
                    </div>

                    <label class="field" for="input-rotacion">
                        <span>Rotación</span>
                        <input type="number" id="input-rotacion" min="0" max="359" value="0">
                    </label>
                    <div class="rotation-buttons">
                        <button type="button" class="button" data-rotacion="-90">−90°</button>
                        <button type="button" class="button" data-rotacion="90">+90°</button>
                        <button type="button" class="button" data-rotacion="0">0°</button>
                    </div>

                    <div class="inspector-actions">
                        <button type="button" class="button" id="btn-duplicar">Duplicar</button>
                        <button type="button" class="button button-danger" id="btn-eliminar">Eliminar</button>
                    </div>
                </div>
            </section>
        </aside>
    </div>
</main>

<script src="assets/js/editor-konva.js?v=<?= (int) filemtime(__DIR__ . '/../../../public/assets/js/editor-konva.js') ?>"></script>
</body>
</html>
