<?php
/**
 * app/Views/cliente/mapa_qr.php
 * Vista pública de consulta del plano abierto desde el QR de una tienda.
 */
$codigoQr = trim((string) ($_GET['qr'] ?? ''));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#2563eb">
    <title>Mapa de tienda · SuperMaps</title>
    <link rel="stylesheet" href="<?= $versionedCss('base.css') ?>">
    <link rel="stylesheet" href="<?= $versionedCss('cliente.css') ?>">
    <script src="https://unpkg.com/konva@9/konva.min.js"></script>
</head>
<body class="client-page">
    <header class="client-header">
        <div class="brand-lockup">
            <span class="brand-icon" aria-hidden="true">SM</span>
            <span>SuperMaps</span>
        </div>
        <span class="badge" id="nombre-supermercado">Mapa público</span>
    </header>
    <main class="client-shell" id="mapa-publico" data-qr="<?= htmlspecialchars($codigoQr, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
        <section class="client-intro">
            <p class="eyebrow">Mapa de tienda</p>
            <h1>Encuentra tu camino</h1>
            <p>Consulta la distribución del supermercado y localiza sus zonas principales.</p>
        </section>
        <section class="client-map-card" aria-label="Plano público del supermercado">
            <div class="client-map-heading">
                <strong>Plano de la tienda</strong>
                <span>Vista de referencia · 1000 × 700 px</span>
            </div>
            <form class="client-product-search" id="form-buscar-producto" role="search">
                <label for="input-buscar-producto">Buscar producto</label>
                <div class="client-search-row">
                    <input type="search" id="input-buscar-producto" placeholder="Ej. leche, carnes, limpieza" autocomplete="off">
                    <button type="submit" class="button button-primary">Buscar</button>
                </div>
                <div id="resultados-productos" class="client-product-results" aria-live="polite"></div>
            </form>
            <div id="mapa-cliente" role="img" aria-label="Distribución de estanterías, cajas, entradas y baños"></div>
            <p class="client-map-status" id="estado-mapa" role="status" aria-live="polite">Cargando plano...</p>
        </section>
    </main>
    <script src="assets/js/cliente-mapa.js"></script>
</body>
</html>
