<?php
/**
 * app/Views/admin/editor_plano.php
 * Editor visual del plano de tienda; conserva la referencia espacial 1000x700.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$editorStoreId = (int) ($_SESSION['id_supermercado'] ?? 1);
$editorStoreName = (string) ($_SESSION['nombre_supermercado'] ?? 'SuperMercado Centro');
$editorRole = (string) ($_SESSION['rol'] ?? 'encargado');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#2563eb">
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
            <span>Administración</span><span aria-hidden="true">/</span><strong>Editor de plano</strong>
        </nav>
        <div class="topbar-meta">
            <span class="badge"><?= htmlspecialchars($editorStoreName, ENT_QUOTES, 'UTF-8') ?></span>
            <span class="badge badge-role"><?= htmlspecialchars($editorRole, ENT_QUOTES, 'UTF-8') ?></span>
            <button type="button" class="button button-quiet" id="btn-tema" aria-label="Cambiar tema">Tema oscuro</button>
            <a class="button-link" href="index.php?r=dashboard">Volver al panel</a>
        </div>
    </header>

    <main class="editor-app" id="editor-app" data-supermercado-id="<?= $editorStoreId ?>">
        <div class="editor-heading">
            <div>
                <p class="eyebrow">Diseño de tienda</p>
                <h1>Plano del supermercado</h1>
                <p>Organiza mobiliario y accesos. Las coordenadas se mantienen en el espacio base de 1000 × 700 px.</p>
            </div>
            <div class="editor-actions">
                <span class="pending-indicator" id="estado-cambios" aria-live="polite">Cargando plano</span>
                <button type="button" class="button icon-button" id="btn-deshacer" aria-label="Deshacer" title="Deshacer (Ctrl+Z)" disabled>↶</button>
                <button type="button" class="button icon-button" id="btn-rehacer" aria-label="Rehacer" title="Rehacer (Ctrl+Y)" disabled>↷</button>
                <button type="button" class="button" id="btn-exportar">Exportar JSON</button>
                <label class="button" for="input-importar-json">Importar JSON</label>
                <input type="file" id="input-importar-json" accept=".json,application/json" hidden>
                <button type="button" class="button button-primary" id="btn-guardar-plano">Guardar plano</button>
            </div>
        </div>

        <div class="editor-workspace">
            <aside class="editor-sidebar panel" aria-label="Biblioteca y apariencia">
                <section class="panel-section">
                    <h2>Plantillas rápidas</h2>
                    <p class="panel-hint">Añade una distribución inicial al plano actual.</p>
                    <label class="field" for="selector-plantilla">
                        <span>Distribución</span>
                        <select id="selector-plantilla">
                            <option value="pasillo">Pasillo estándar</option>
                            <option value="pequeno">Supermercado pequeño</option>
                            <option value="autoservicio">Autoservicio con cajas</option>
                        </select>
                    </label>
                    <button type="button" class="button" id="btn-aplicar-plantilla">Añadir plantilla</button>
                </section>

                <section class="panel-section">
                    <h2>Biblioteca</h2>
                    <p class="panel-hint">Selecciona una pieza para añadirla al plano.</p>
                    <div class="library-category">
                        <span class="field-label">Mobiliario</span>
                        <div class="library-grid">
                            <button type="button" class="library-item btn-add" data-tipo="estanteria"><span class="library-icon" style="background:#3b82f6">E</span><span>Estantería</span></button>
                            <button type="button" class="library-item btn-add" data-tipo="nevera"><span class="library-icon" style="background:#0891b2">N</span><span>Nevera</span></button>
                            <button type="button" class="library-item btn-add" data-tipo="stand"><span class="library-icon" style="background:#7c3aed">S</span><span>Stand</span></button>
                        </div>
                    </div>
                    <div class="library-category">
                        <span class="field-label">Servicios y circulación</span>
                        <div class="library-grid">
                            <button type="button" class="library-item btn-add" data-tipo="caja"><span class="library-icon" style="background:#d97706">C</span><span>Caja</span></button>
                            <button type="button" class="library-item btn-add" data-tipo="entrada"><span class="library-icon" style="background:#059669">P</span><span>Entrada</span></button>
                            <button type="button" class="library-item btn-add" data-tipo="pasillo_info"><span class="library-icon" style="background:#475569">I</span><span>Pasillo</span></button>
                        </div>
                    </div>
                </section>

                <section class="panel-section">
                    <h2>Ajustes del plano</h2>
                    <label class="field" for="selector-cuadricula">
                        <span>Cuadrícula de ajuste</span>
                        <select id="selector-cuadricula">
                            <option value="10">10 px</option>
                            <option value="20" selected>20 px</option>
                            <option value="40">40 px</option>
                            <option value="0">Desactivada</option>
                        </select>
                    </label>
                    <label class="check-row"><input type="checkbox" id="check-guias" checked> Alinear con otros muebles</label>
                    <label class="check-row"><input type="checkbox" id="check-cuadricula" checked> Mostrar cuadrícula</label>
                </section>

                <section class="panel-section">
                    <h2>Marca de la tienda</h2>
                    <label class="field" for="input-color-marca">
                        <span>Color principal</span>
                        <span class="color-control"><input type="color" id="input-color-marca" value="#2563eb"><span class="field-hint">Se guarda para esta tienda</span></span>
                    </label>
                    <label class="field" for="selector-estilo-pasillos">
                        <span>Guías del plano</span>
                        <select id="selector-estilo-pasillos">
                            <option value="solid">Líneas continuas</option>
                            <option value="dotted">Líneas punteadas</option>
                        </select>
                    </label>
                    <label class="field" for="input-grosor-borde">
                        <span>Grosor del mobiliario</span>
                        <span class="toolbar-row"><input type="range" id="input-grosor-borde" min="1" max="5" step="1" value="2"><output id="valor-grosor-borde">2 px</output></span>
                    </label>
                </section>

                <section class="panel-section">
                    <h2>Borrador local</h2>
                    <p class="panel-hint" id="texto-borrador">Los cambios se guardan automáticamente en este dispositivo.</p>
                    <button type="button" class="button" id="btn-restaurar-borrador" hidden>Restaurar borrador</button>
                </section>
            </aside>

            <section class="editor-center" aria-label="Lienzo del plano">
                <div class="canvas-panel panel">
                    <div class="canvas-toolbar">
                        <span class="canvas-dimensions">Área de tienda · 1000 × 700 px</span>
                        <div class="canvas-tools">
                            <button type="button" class="button" id="btn-modo-pan" aria-pressed="false">Mover vista</button>
                            <button type="button" class="button icon-button" id="btn-zoom-menos" aria-label="Alejar">−</button>
                            <span class="zoom-label" id="texto-zoom">100 %</span>
                            <button type="button" class="button icon-button" id="btn-zoom-mas" aria-label="Acercar">+</button>
                            <button type="button" class="button" id="btn-resetear-vista">Restablecer vista</button>
                        </div>
                    </div>
                    <div class="lienzo-viewport">
                        <div id="lienzo-konva" role="application" aria-label="Plano interactivo 1000 por 700 píxeles"></div>
                    </div>
                    <div class="canvas-footer">
                        <span id="estado-seleccion">Sin selección</span>
                        <span>Mayús + clic para selección múltiple · Espacio para mover la vista</span>
                    </div>
                </div>
                <p class="status-message editor-toast" id="estado-toast" role="status" hidden></p>
            </section>

            <aside class="editor-sidebar inspector-sidebar panel" aria-label="Inspector de elemento">
                <section class="panel-section">
                    <h2>Inspector</h2>
                    <div id="inspector-vacio" class="inspector-placeholder">Selecciona un mueble para editar sus propiedades.</div>
                    <div id="inspector-multiple" class="inspector-placeholder" hidden>
                        <span id="texto-seleccion-multiple"></span>
                        <button type="button" class="button button-danger" id="btn-eliminar-multiple">Eliminar selección</button>
                    </div>
                    <div id="inspector-contenido" class="inspector-content" hidden>
                        <div class="field">
                            <label for="input-etiqueta">Etiqueta</label>
                            <input type="text" id="input-etiqueta" maxlength="80">
                        </div>
                        <div class="field">
                            <label for="select-tipo">Categoría</label>
                            <select id="select-tipo">
                                <option value="estanteria">Estantería</option>
                                <option value="nevera">Nevera</option>
                                <option value="caja">Caja</option>
                                <option value="entrada">Entrada</option>
                                <option value="stand">Stand</option>
                                <option value="pasillo_info">Pasillo</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="input-color-elemento">Color del elemento</label>
                            <input type="color" id="input-color-elemento" value="#3b82f6">
                        </div>
                        <div class="inspector-grid">
                            <label class="field" for="input-pos-x"><span>Posición X</span><input type="number" id="input-pos-x" min="0" max="1000" step="1"></label>
                            <label class="field" for="input-pos-y"><span>Posición Y</span><input type="number" id="input-pos-y" min="0" max="700" step="1"></label>
                            <label class="field" for="input-ancho"><span>Ancho</span><input type="number" id="input-ancho" min="20" max="1000" step="1"></label>
                            <label class="field" for="input-alto"><span>Alto</span><input type="number" id="input-alto" min="20" max="700" step="1"></label>
                        </div>
                        <label class="field" for="input-rotacion">
                            <span>Rotación exacta</span>
                            <span class="rotation-control"><input type="range" id="slider-rotacion" min="0" max="359" step="1"><input type="number" id="input-rotacion" min="0" max="359" step="1"></span>
                        </label>
                        <div class="inspector-actions">
                            <button type="button" class="button" id="btn-duplicar">Duplicar</button>
                            <button type="button" class="button" id="btn-frente">Traer al frente</button>
                            <button type="button" class="button" id="btn-fondo">Enviar atrás</button>
                            <button type="button" class="button button-danger" id="btn-eliminar">Eliminar</button>
                        </div>
                    </div>
                </section>
            </aside>
        </div>
    </main>

    <script src="assets/js/editor-konva.js"></script>
</body>
</html>
