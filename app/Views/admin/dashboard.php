<?php
/**
 * app/Views/admin/dashboard.php
 * Resumen de tienda, métricas operativas y QR del mapa público.
 *
 * @var array $supermercado
 * @var string $urlClienteQr
 */
$storeId = (int) ($supermercado['id_supermercado'] ?? 0);
$storeName = (string) ($supermercado['nombre'] ?? 'Supermercado');
$storeQr = (string) ($supermercado['codigo_qr'] ?? '');
$storeRole = (string) ($supermercado['rol'] ?? 'encargado');
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$urlQrJson = json_encode(
    $urlClienteQr,
    JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#2563eb">
    <title>Panel de tienda · SuperMaps</title>
    <link rel="stylesheet" href="<?= $versionedCss('base.css') ?>">
    <link rel="stylesheet" href="<?= $versionedCss('admin.css') ?>">
    <script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.4/build/qrcode.min.js"></script>
</head>
<body class="admin-page">
    <header class="topbar-admin">
        <a class="brand-lockup" href="index.php?r=dashboard">
            <span class="brand-icon" aria-hidden="true">SM</span>
            <span>SuperMaps</span>
        </a>
        <nav class="breadcrumb" aria-label="Migas de pan">
            <span>Administración</span><span aria-hidden="true">/</span><strong>Panel de tienda</strong>
        </nav>
        <div class="topbar-meta">
            <span class="badge"><?= $escape($storeName) ?></span>
            <span class="badge badge-role"><?= $escape($storeRole) ?></span>
            <button type="button" class="button button-quiet" id="btn-tema" aria-label="Cambiar tema">Tema oscuro</button>
            <a class="button-link" href="index.php?r=editor">Abrir editor</a>
        </div>
    </header>

    <main class="page-shell" data-supermercado-id="<?= $storeId ?>">
        <div class="page-heading">
            <div>
                <p class="eyebrow">Vista general</p>
                <h1>Tu tienda, de un vistazo</h1>
                <p>Consulta el estado del plano y comparte el acceso público con un QR listo para imprimir.</p>
            </div>
        </div>

        <div class="dashboard-grid">
            <div class="dashboard-main">
                <section class="card-panel dashboard-intro">
                    <h1><?= $escape($storeName) ?></h1>
                    <div class="dashboard-store-meta">
                        <span class="badge">Tienda <?= $escape($storeQr ?: 'Sin código QR') ?></span>
                        <span class="badge badge-role"><?= $escape($storeRole) ?></span>
                    </div>
                    <p>Gestiona la distribución de estanterías, stands, cajas, entradas y baños. El plano conserva las coordenadas del mapa público y del localizador de productos.</p>
                    <div class="quick-actions">
                        <a class="button button-primary" href="index.php?r=editor">Editar plano</a>
                        <a class="button" href="index.php?r=productos">Gestionar productos</a>
                        <a class="button" href="<?= $escape($urlClienteQr) ?>" target="_blank" rel="noopener noreferrer">Probar vista cliente</a>
                    </div>
                </section>

                <section class="metric-grid" aria-label="Métricas de la tienda">
                    <article class="card-panel metric-card">
                        <span class="metric-label">Elementos en el plano</span>
                        <strong class="metric-value" id="metrica-elementos">—</strong>
                        <span class="metric-note">Muebles y accesos</span>
                    </article>
                    <article class="card-panel metric-card">
                        <span class="metric-label">Último guardado</span>
                        <strong class="metric-value" id="metrica-guardado">—</strong>
                        <span class="metric-note" id="nota-guardado">Sincronizado con MySQL</span>
                    </article>
                    <article class="card-panel metric-card">
                        <span class="metric-label">Estado del QR</span>
                        <strong class="metric-value" id="metrica-qr">Comprobando</strong>
                        <span class="metric-note" id="nota-qr">Acceso público de la tienda</span>
                    </article>
                </section>
            </div>

            <section class="card-panel qr-panel" aria-labelledby="titulo-qr">
                <h2 id="titulo-qr">Código QR del mapa</h2>
                <p class="panel-hint">Escanéalo para abrir el plano público de esta tienda.</p>
                <div class="qr-frame" id="contenedor-qr">
                    <canvas id="canvas-qr" width="220" height="220" aria-label="Código QR de acceso al mapa"></canvas>
                </div>
                <input class="qr-url" id="texto-url-qr" type="text" readonly value="<?= $escape($urlClienteQr) ?>" aria-label="Enlace del mapa">
                <div class="qr-actions no-print">
                    <button type="button" class="button" id="btn-copiar-url">Copiar enlace</button>
                    <button type="button" class="button" id="btn-descargar-qr">Descargar PNG</button>
                    <button type="button" class="button" id="btn-imprimir-qr">Imprimir QR</button>
                </div>
                <p id="estado-qr" class="status-message" role="status" aria-live="polite">Generando código QR...</p>
            </section>
        </div>
    </main>

    <script>
        document.addEventListener("DOMContentLoaded", () => {
            const urlQr = <?= $urlQrJson ?: '""' ?>;
            const storeId = <?= $storeId ?>;
            const canvas = document.getElementById("canvas-qr");
            const frame = document.getElementById("contenedor-qr");
            const statusQr = document.getElementById("estado-qr");

            function setQrStatus(text) {
                statusQr.textContent = text;
            }

            function showQrFallback() {
                const image = new Image();
                image.alt = "Código QR de acceso al mapa";
                image.width = 220;
                image.height = 220;
                image.src = "https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=" + encodeURIComponent(urlQr);
                image.addEventListener("load", () => {
                    frame.replaceChildren(image);
                    setQrStatus("QR de respaldo listo.");
                }, { once: true });
                image.addEventListener("error", () => {
                    const fallback = document.createElement("div");
                    fallback.className = "qr-fallback";
                    const message = document.createElement("strong");
                    message.textContent = "No se pudo generar la imagen del QR.";
                    const link = document.createElement("a");
                    link.href = urlQr;
                    link.textContent = "Abrir el mapa de la tienda";
                    fallback.append(message, link);
                    frame.replaceChildren(fallback);
                    setQrStatus("El enlace sigue disponible; revisa la conexión para generar el QR.");
                }, { once: true });
            }

            if (typeof QRCode !== "undefined" && canvas && urlQr) {
                QRCode.toCanvas(canvas, urlQr, { width: 220, margin: 2, color: { dark: "#172033", light: "#ffffff" } }, (error) => {
                    if (error) {
                        showQrFallback();
                    } else {
                        setQrStatus("QR listo para descargar o imprimir.");
                    }
                });
            } else {
                showQrFallback();
            }

            document.getElementById("btn-copiar-url").addEventListener("click", async () => {
                try {
                    await navigator.clipboard.writeText(urlQr);
                    setQrStatus("Enlace copiado al portapapeles.");
                } catch {
                    const input = document.getElementById("texto-url-qr");
                    input.focus();
                    input.select();
                    setQrStatus("Enlace seleccionado: cópialo con Ctrl+C.");
                }
            });

            document.getElementById("btn-descargar-qr").addEventListener("click", async () => {
                try {
                    let urlDescarga;
                    let revocarUrl = false;
                    if (typeof QRCode !== "undefined") {
                        urlDescarga = await QRCode.toDataURL(urlQr, { width: 440, margin: 3 });
                    } else {
                        const imagen = frame.querySelector("img");
                        if (!imagen) {
                            throw new Error("La imagen de respaldo todavía no está disponible.");
                        }
                        const response = await fetch(imagen.src);
                        if (!response.ok) {
                            throw new Error("No se pudo descargar la imagen de respaldo.");
                        }
                        urlDescarga = URL.createObjectURL(await response.blob());
                        revocarUrl = true;
                    }
                    const link = document.createElement("a");
                    link.download = "qr-supermercado.png";
                    link.href = urlDescarga;
                    link.click();
                    if (revocarUrl) window.setTimeout(() => URL.revokeObjectURL(urlDescarga), 1000);
                    setQrStatus("Descarga del QR iniciada.");
                } catch {
                    setQrStatus("No se pudo descargar el QR. Puedes imprimir esta tarjeta.");
                }
            });

            document.getElementById("btn-imprimir-qr").addEventListener("click", () => window.print());

            const storageKey = `supermaps:${storeId}:appearance`;
            const themeButton = document.getElementById("btn-tema");
            let appearance = {};
            try {
                appearance = JSON.parse(localStorage.getItem(storageKey) || "{}");
            } catch {
                appearance = {};
            }
            document.documentElement.dataset.theme = appearance.theme === "dark" ? "dark" : "light";
            if (/^#[0-9a-f]{6}$/i.test(appearance.colorMarca || "")) {
                document.documentElement.style.setProperty("--color-brand", appearance.colorMarca);
                document.documentElement.style.setProperty("--color-brand-hover", appearance.colorMarca);
            }
            themeButton.textContent = appearance.theme === "dark" ? "Tema claro" : "Tema oscuro";
            themeButton.addEventListener("click", () => {
                appearance.theme = document.documentElement.dataset.theme === "dark" ? "light" : "dark";
                document.documentElement.dataset.theme = appearance.theme;
                themeButton.textContent = appearance.theme === "dark" ? "Tema claro" : "Tema oscuro";
                try {
                    localStorage.setItem(storageKey, JSON.stringify(appearance));
                } catch {
                    setQrStatus("El tema cambió, pero no se pudo guardar en este dispositivo.");
                }
            });

            fetch("api.php?action=obtener_resumen_admin", { headers: { "Accept": "application/json" } })
                .then(async (response) => {
                    const data = await response.json();
                    if (!response.ok || !data.ok) {
                        throw new Error(data.mensaje || "No se pudo cargar el resumen.");
                    }
                    return data.resumen;
                })
                .then((resumen) => {
                    document.getElementById("metrica-elementos").textContent = resumen.total_elementos;
                    const ultimoGuardado = resumen.ultimo_guardado
                        ? new Date(resumen.ultimo_guardado.replace(" ", "T")).toLocaleString("es-ES", {
                            dateStyle: "medium",
                            timeStyle: "short"
                        })
                        : "Sin guardar";
                    document.getElementById("metrica-guardado").textContent = ultimoGuardado;
                    document.getElementById("metrica-qr").textContent = resumen.qr_activo ? "Activo" : "Pendiente";
                    document.getElementById("nota-qr").textContent = resumen.estado_plano || "Acceso público de la tienda";
                })
                .catch(() => {
                    document.getElementById("nota-guardado").textContent = "Inicia sesión como encargado para ver datos en vivo.";
                    document.getElementById("metrica-qr").textContent = urlQr ? "Enlace listo" : "Pendiente";
                    document.getElementById("nota-qr").textContent = "El QR se muestra aunque no haya sesión activa.";
                });
        });
    </script>
</body>
</html>
