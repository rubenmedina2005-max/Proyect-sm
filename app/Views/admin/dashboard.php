<?php
/**
 * app/Views/admin/dashboard.php
 * Panel principal tras iniciar sesión: resumen del establecimiento, enlace/código QR
 * de la tienda y accesos rápidos al editor de planos y gestión de productos.
 */
<<<<<<< HEAD
=======
/**
 * @var array{
 *     id_supermercado: int|string,
 *     nombre: string,
 *     codigo_qr: string,
 *     rol: string
 * } $supermercado
 * @var string $urlClienteQr
 */
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard y Código QR - SuperMaps</title>
    <link rel="stylesheet" href="assets/css/base.css">
    <link rel="stylesheet" href="assets/css/admin.css">
    <!-- Librería ligera para generar código QR en canvas -->
    <script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.4/build/qrcode.min.js"></script>
    <style>
        .dashboard-grid {
            max-width: 1100px;
            margin: 24px auto;
            padding: 0 20px;
            display: grid;
            grid-template-columns: 1.3fr 1fr;
            gap: 24px;
        }
        .card-panel {
            background: #ffffff;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }
        .acciones-rapidas {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 16px;
        }
        .btn-link-card {
            display: inline-block;
            padding: 12px 16px;
            border-radius: 8px;
            background: #0284c7;
            color: #ffffff;
            text-decoration: none;
            font-weight: 600;
        }
        .btn-link-card.secundario {
            background: #e2e8f0;
            color: #0f172a;
        }
        .qr-box {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 12px;
            text-align: center;
        }
        .qr-url-texto {
            width: 100%;
            font-size: 12px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 8px;
            word-break: break-all;
        }
        .qr-botones {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            justify-content: center;
        }
        .qr-botones button {
            padding: 9px 14px;
            border-radius: 6px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            font-weight: 600;
            cursor: pointer;
        }
        @media (max-width: 820px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
        }
        @media print {
            .topbar-admin, .acciones-rapidas, .qr-botones, .qr-url-texto, .no-print {
                display: none !important;
            }
            .card-panel {
                box-shadow: none;
            }
        }
    </style>
</head>
<body>
    <header class="topbar-admin">
        <h1>SuperMaps · Panel de Tienda</h1>
        <nav>
            <a href="index.php?r=editor">Ir al Editor 2D</a>
        </nav>
    </header>

    <main class="dashboard-grid">
        <section class="card-panel">
            <h2><?= htmlspecialchars($supermercado['nombre'], ENT_QUOTES, 'UTF-8') ?></h2>
            <p class="no-print">
                <strong>Código de tienda:</strong> <?= htmlspecialchars($supermercado['codigo_qr'], ENT_QUOTES, 'UTF-8') ?> ·
                <strong>Rol:</strong> <?= htmlspecialchars($supermercado['rol'], ENT_QUOTES, 'UTF-8') ?>
            </p>
            <p>
                Gestiona la distribución de pasillos, estanterías y neveras en el editor 2D o descarga el código QR para colocarlo en la entrada del supermercado.
            </p>

            <div class="acciones-rapidas">
                <a class="btn-link-card" href="index.php?r=editor">Abrir Editor de Plano 2D</a>
                <a class="btn-link-card secundario" href="index.php?r=productos">Gestionar Productos</a>
                <a class="btn-link-card secundario" href="<?= htmlspecialchars($urlClienteQr, ENT_QUOTES, 'UTF-8') ?>" target="_blank">Probar Vista Cliente</a>
            </div>
        </section>

        <section class="card-panel qr-box">
            <h3>Código QR de acceso al mapa</h3>
            <canvas id="canvas-qr" width="220" height="220"></canvas>
            <div class="qr-url-texto" id="texto-url-qr"><?= htmlspecialchars($urlClienteQr, ENT_QUOTES, 'UTF-8') ?></div>

            <div class="qr-botones">
                <button type="button" id="btn-copiar-url">Copiar enlace</button>
                <button type="button" id="btn-descargar-qr">Descargar PNG</button>
                <button type="button" id="btn-imprimir-qr">Imprimir</button>
            </div>
            <p id="estado-qr" aria-live="polite"></p>
        </section>
    </main>

    <script>
        document.addEventListener("DOMContentLoaded", () => {
            const urlQr = <?= json_encode($urlClienteQr, JSON_UNESCAPED_SLASHES) ?>;
            const canvasQr = document.getElementById("canvas-qr");
            const estadoQr = document.getElementById("estado-qr");

            if (typeof QRCode !== "undefined" && canvasQr) {
                QRCode.toCanvas(canvasQr, urlQr, { width: 220, margin: 2 }, (err) => {
                    if (err) {
                        estadoQr.textContent = "No se pudo generar el QR.";
                    }
                });
            }

            document.getElementById("btn-copiar-url")?.addEventListener("click", async () => {
                try {
                    await navigator.clipboard.writeText(urlQr);
                    estadoQr.textContent = "Enlace copiado al portapapeles.";
                } catch {
                    estadoQr.textContent = "Copia el enlace manualmente desde el recuadro.";
                }
            });

            document.getElementById("btn-descargar-qr")?.addEventListener("click", () => {
                const enlace = document.createElement("a");
                enlace.download = "qr-supermercado.png";
                enlace.href = canvasQr.toDataURL("image/png");
                enlace.click();
            });

            document.getElementById("btn-imprimir-qr")?.addEventListener("click", () => {
                window.print();
            });
        });
        const urlQr = <?= json_encode($urlClienteQr, JSON_UNESCAPED_SLASHES) ?>;
const canvasQr = document.getElementById("canvas-qr");
const estadoQr = document.getElementById("estado-qr");

function pintarQrFallback() {
    const img = document.createElement("img");
    img.alt = "Código QR de acceso al mapa";
    img.width = 220;
    img.height = 220;
    img.src = "https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=" + encodeURIComponent(urlQr);
    canvasQr.replaceWith(img);
    estadoQr.textContent = "QR cargado en modo respaldo.";
}

if (typeof QRCode !== "undefined" && canvasQr) {
    QRCode.toCanvas(canvasQr, urlQr, { width: 220, margin: 2 }, (err) => {
        if (err) pintarQrFallback();
    });
} else {
    pintarQrFallback();
}
    </script>
</body>
</html>
>>>>>>> origin/feature-editor-konva
