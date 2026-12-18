/**
 * public/assets/js/cliente-mapa.js
 * Renderiza el plano publicado conservando sus coordenadas 1000x700.
 */
document.addEventListener("DOMContentLoaded", async () => {
    const root = document.getElementById("mapa-publico");
    const status = document.getElementById("estado-mapa");
    const qr = root?.dataset.qr || "";
    const palette = {
        estanteria: "#3b82f6",
        nevera: "#0891b2",
        caja: "#d97706",
        entrada: "#059669",
        stand: "#7c3aed",
        pasillo_info: "#475569"
    };

    function mostrarError(mensaje) {
        status.textContent = mensaje;
        status.dataset.state = "error";
    }

    if (!qr) {
        mostrarError("Este enlace QR no contiene un código de tienda válido.");
        return;
    }
    if (typeof Konva === "undefined") {
        mostrarError("No se pudo cargar el visor del plano. Comprueba la conexión e inténtalo de nuevo.");
        return;
    }

    try {
        const response = await fetch(`api.php?action=plano_publico&qr=${encodeURIComponent(qr)}`, {
            headers: { "Accept": "application/json" }
        });
        const data = await response.json();
        if (!response.ok || !data.ok || !Array.isArray(data.elementos)) {
            throw new Error(data.mensaje || "No se encontró el plano publicado.");
        }

        document.getElementById("nombre-supermercado").textContent = data.nombre_supermercado || "Supermercado";
        const stage = new Konva.Stage({
            container: "mapa-cliente",
            width: 1000,
            height: 700
        });
        const layer = new Konva.Layer();
        stage.add(layer);
        layer.add(new Konva.Rect({
            width: 1000,
            height: 700,
            fill: "#ffffff",
            stroke: "#dfe5ee",
            strokeWidth: 1,
            listening: false
        }));

        for (let x = 20; x < 1000; x += 20) {
            layer.add(new Konva.Line({
                points: [x, 0, x, 700],
                stroke: "#edf0f5",
                strokeWidth: 1,
                listening: false
            }));
        }
        for (let y = 20; y < 700; y += 20) {
            layer.add(new Konva.Line({
                points: [0, y, 1000, y],
                stroke: "#edf0f5",
                strokeWidth: 1,
                listening: false
            }));
        }

        data.elementos.forEach((elemento) => {
            const x = Number(elemento.pos_x);
            const y = Number(elemento.pos_y);
            const width = Number(elemento.ancho);
            const height = Number(elemento.alto);
            const rotation = Number(elemento.rotacion);
            if (![x, y, width, height, rotation].every(Number.isFinite)) {
                throw new Error("El plano contiene un elemento con coordenadas no válidas.");
            }

            const grupo = new Konva.Group({
                x,
                y,
                rotation,
                listening: false
            });
            grupo.add(new Konva.Rect({
                width,
                height,
                fill: palette[elemento.tipo] || palette.estanteria,
                stroke: "#172033",
                strokeWidth: 2,
                cornerRadius: elemento.tipo === "pasillo_info" ? 14 : 6,
                opacity: 0.94
            }));
            grupo.add(new Konva.Text({
                text: String(elemento.etiqueta || "Elemento"),
                width,
                height,
                align: "center",
                verticalAlign: "middle",
                padding: 6,
                fill: "#ffffff",
                fontSize: Math.min(14, Math.max(10, Math.round(height / 4))),
                fontStyle: "bold",
                listening: false
            }));
            layer.add(grupo);
        });

        layer.draw();
        status.textContent = data.elementos.length
            ? `${data.elementos.length} elementos en el plano publicado.`
            : "El plano está publicado y aún no contiene elementos.";
        status.dataset.state = "ready";
    } catch (error) {
        mostrarError(error.message || "No se pudo cargar el plano publicado.");
    }
});
