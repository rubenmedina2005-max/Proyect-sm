/**
 * Visor público QR de SuperMaps.
 * Renderiza el catálogo limpio y las coordenadas base 1000 x 700.
 */
document.addEventListener("DOMContentLoaded", async () => {
    const root = document.getElementById("mapa-publico");
    const status = document.getElementById("estado-mapa");
    const qr = root?.dataset.qr || "";
    const COLORES = {
        estanteria: "#3b82f6",
        stand: "#7c3aed",
        caja: "#d97706",
        entrada: "#059669",
        bano: "#64748b"
    };
    const COLORES_CATEGORIA = {
        "Carnes": "#dc2626",
        "Pescados": "#0891b2",
        "Lacteos": "#3b82f6",
        "Fruta y verdura": "#16a34a",
        "Bebidas": "#7c3aed",
        "Panaderia": "#d97706",
        "Secos / Despensa": "#78716c",
        "Limpieza": "#2563eb",
        "Stand / Promo": "#db2777",
        "Personalizado": "#64748b"
    };
    const elementosPorId = new Map();
    const gruposPorId = new Map();
    let layer = null;

    function mostrarError(mensaje) {
        if (status) {
            status.textContent = mensaje;
            status.dataset.state = "error";
        }
    }

    function normalizarTipo(tipo) {
        if (tipo === "nevera" || tipo === "pasillo" || tipo === "pasillo_info") {
            console.warn(`[SuperMaps] Tipo heredado '${tipo}' migrado a estanteria.`);
            return "estanteria";
        }
        return ["estanteria", "stand", "caja", "entrada", "bano"].includes(tipo) ? tipo : "estanteria";
    }

    function normalizarMetadata(raw, tipoAntiguo = null) {
        let metadata = raw;
        if (typeof metadata === "string") {
            try { metadata = JSON.parse(metadata); } catch { metadata = {}; }
        }
        if (!metadata || typeof metadata !== "object" || Array.isArray(metadata)) metadata = {};
        let secciones = Array.isArray(metadata.secciones) ? metadata.secciones.slice(0, 8) : [];
        if (secciones.length === 0) {
            secciones = [{
                id: "tramo-1",
                etiqueta: "General",
                categoria: "General",
                color: "#64748b"
            }];
        }
        secciones = secciones.map((section, index) => ({
            id: typeof section?.id === "string" && section.id ? section.id.slice(0, 40) : `tramo-${index + 1}`,
            etiqueta: typeof section?.etiqueta === "string" && section.etiqueta.trim()
                ? section.etiqueta.trim().slice(0, 80)
                : `Tramo ${index + 1}`,
            categoria: typeof section?.categoria === "string" && section.categoria.trim()
                ? section.categoria.trim().slice(0, 80)
                : "General",
            color: /^#[0-9a-f]{6}$/i.test(section?.color || "")
                ? section.color
                : (COLORES_CATEGORIA[section?.categoria] || "#64748b")
        }));
        return {
            subtipo: metadata.subtipo === "stand" || tipoAntiguo === "stand" ? "stand" : "estanteria",
            nevera: ["ninguno", "lado_a", "lado_b", "ambos"].includes(metadata.nevera)
                ? metadata.nevera
                : ["ninguno", "lado_a", "lado_b", "ambos"].includes(metadata.nevera_lado)
                    ? metadata.nevera_lado
                : ["ninguno", "lado_a", "lado_b", "ambos"].includes(metadata.refrigeracion)
                    ? metadata.refrigeracion
                    : (tipoAntiguo === "nevera" ? "ambos" : "ninguno"),
            division: metadata.division === "vertical" ? "vertical" : "horizontal",
            secciones
        };
    }

    function limpiarResaltado() {
        gruposPorId.forEach((group) => {
            const rect = group.findOne("Rect");
            if (!rect) return;
            rect.stroke(group.getAttr("tipo") === "bano" ? "#64748b" : "#172033");
            rect.strokeWidth(group.getAttr("tipo") === "bano" ? 1 : 2);
            rect.shadowEnabled(false);
        });
        document.querySelectorAll(".product-result").forEach((item) => item.classList.remove("is-highlighted"));
        layer?.batchDraw();
    }

    function resaltarElemento(idElemento) {
        limpiarResaltado();
        if (!idElemento) return;
        const group = gruposPorId.get(Number(idElemento));
        if (!group) return;
        const rect = group.findOne("Rect");
        rect.stroke("#f59e0b");
        rect.strokeWidth(5);
        rect.shadowColor("#f59e0b");
        rect.shadowBlur(12);
        rect.shadowEnabled(true);
        layer.batchDraw();
        if (status) {
            const elemento = elementosPorId.get(Number(idElemento));
            status.textContent = `Producto localizado en ${elemento?.etiqueta || "la estantería seleccionada"}.`;
        }
    }

    function dibujarEstanteria(group, elemento, metadata) {
        const width = elemento.ancho;
        const height = elemento.alto;
        const franja = Math.min(14, Math.max(7, Math.round(height * 0.22)));

        if (metadata.nevera === "lado_a" || metadata.nevera === "ambos") {
            group.add(new Konva.Rect({
                name: "fridge",
                x: 0, y: 0, width: franja, height,
                fill: "#67e8f9", opacity: 0.95, listening: false
            }));
        }
        if (metadata.nevera === "lado_b" || metadata.nevera === "ambos") {
            group.add(new Konva.Rect({
                name: "fridge",
                x: width - franja, y: 0, width: franja, height,
                fill: "#67e8f9", opacity: 0.95, listening: false
            }));
        }

        const sections = metadata.secciones;
        sections.forEach((section, index) => {
            if (metadata.division === "vertical") {
                const y = (height / sections.length) * index;
                const sectionHeight = height / sections.length;
                if (index > 0) {
                    group.add(new Konva.Line({
                        points: [0, y, width, y],
                        stroke: "#172033", strokeWidth: 1, listening: false
                    }));
                }
                group.add(new Konva.Rect({
                    x: 0, y, width, height: sectionHeight,
                    fill: section.color, opacity: 0.20, listening: false
                }));
                group.add(new Konva.Text({
                    x: 4, y, width: width - 8, height: sectionHeight,
                    text: section.etiqueta || section.categoria,
                    align: "center", verticalAlign: "middle",
                    fill: "#ffffff", fontSize: 10, fontStyle: "bold", listening: false
                }));
            } else {
                const x = (width / sections.length) * index;
                const sectionWidth = width / sections.length;
                if (index > 0) {
                    group.add(new Konva.Line({
                        points: [x, 0, x, height],
                        stroke: "#172033", strokeWidth: 1, listening: false
                    }));
                }
                group.add(new Konva.Rect({
                    x, y: 0, width: sectionWidth, height,
                    fill: section.color, opacity: 0.20, listening: false
                }));
                group.add(new Konva.Text({
                    x: x + 2, y: 0, width: sectionWidth - 4, height,
                    text: section.etiqueta || section.categoria,
                    align: "center", verticalAlign: "middle",
                    fill: "#ffffff", fontSize: 10, fontStyle: "bold", listening: false
                }));
            }
        });

        if (metadata.nevera === "lado_a" || metadata.nevera === "ambos") {
            group.add(new Konva.Text({
                name: "fridge", x: 1, y: 1, width: franja - 2, height: height - 2,
                text: "N", align: "center", verticalAlign: "middle",
                fill: "#0e7490", fontSize: 8, fontStyle: "bold", listening: false
            }));
        }
        if (metadata.nevera === "lado_b" || metadata.nevera === "ambos") {
            group.add(new Konva.Text({
                name: "fridge", x: width - franja + 1, y: 1,
                width: franja - 2, height: height - 2,
                text: "N", align: "center", verticalAlign: "middle",
                fill: "#0e7490", fontSize: 8, fontStyle: "bold", listening: false
            }));
        }
    }

    if (!qr) {
        mostrarError("Este enlace QR no contiene un código de tienda válido.");
        return;
    }
    if (typeof Konva === "undefined") {
        mostrarError("No se pudo cargar el visor del plano.");
        return;
    }

    try {
        const response = await fetch(`api.php?action=plano_publico&qr=${encodeURIComponent(qr)}`, {
            headers: { Accept: "application/json" }
        });
        const data = await response.json();
        if (!response.ok || !data.ok || !Array.isArray(data.elementos)) {
            throw new Error(data.mensaje || "No se encontró el plano publicado.");
        }

        document.getElementById("nombre-supermercado").textContent = data.nombre_supermercado || "Supermercado";
        const stage = new Konva.Stage({ container: "mapa-cliente", width: 1000, height: 700 });
        layer = new Konva.Layer();
        stage.add(layer);
        layer.add(new Konva.Rect({
            width: 1000, height: 700,
            fill: "#ffffff", stroke: "#dfe5ee", strokeWidth: 1, listening: false
        }));
        for (let x = 20; x < 1000; x += 20) {
            layer.add(new Konva.Line({
                points: [x, 0, x, 700], stroke: "#edf0f5", strokeWidth: 1, listening: false
            }));
        }
        for (let y = 20; y < 700; y += 20) {
            layer.add(new Konva.Line({
                points: [0, y, 1000, y], stroke: "#edf0f5", strokeWidth: 1, listening: false
            }));
        }

        data.elementos.forEach((raw) => {
            const tipo = normalizarTipo(raw.tipo);
            const x = Number(raw.pos_x);
            const y = Number(raw.pos_y);
            const width = Math.max(20, Math.min(1000, Number(raw.ancho)));
            const height = Math.max(20, Math.min(700, Number(raw.alto)));
            const rotacion = Number(raw.rotacion);
            if (![x, y, width, height, rotacion].every(Number.isFinite)) {
                throw new Error("El plano contiene coordenadas no válidas.");
            }
            const elemento = { ...raw, tipo, ancho: width, alto: height };
            elementosPorId.set(Number(raw.id_elemento), elemento);
            const metadata = tipo === "estanteria"
                ? normalizarMetadata(raw.metadata, raw.tipo)
                : { subtipo: tipo, nevera: "ninguno", secciones: [] };

            const group = new Konva.Group({
                x: Math.max(0, Math.min(1000 - width, x)),
                y: Math.max(0, Math.min(700 - height, y)),
                rotation: ((Math.round(rotacion) % 360) + 360) % 360,
                listening: true
            });
            group.setAttr("tipo", tipo);

            const rect = new Konva.Rect({
                width,
                height,
                fill: tipo === "bano" ? "#e2e8f0" : (COLORES[tipo] || COLORES.estanteria),
                stroke: tipo === "bano" ? "#64748b" : "#172033",
                strokeWidth: tipo === "bano" ? 1 : 2,
                cornerRadius: tipo === "entrada" ? 18 : tipo === "bano" ? 5 : 6,
                opacity: tipo === "bano" ? 0.9 : 0.94
            });
            const text = new Konva.Text({
                text: tipo === "stand"
                    ? "STAND"
                    : String(raw.etiqueta || (tipo === "bano" ? "Baño" : "Elemento")),
                width,
                height,
                align: "center",
                verticalAlign: "middle",
                padding: 4,
                fill: tipo === "bano" ? "#475569" : "#ffffff",
                fontSize: tipo === "bano" ? 10 : 12,
                fontStyle: "bold",
                listening: false
            });
            group.add(rect, text);
            if (tipo === "estanteria") dibujarEstanteria(group, elemento, metadata);
            if (tipo === "stand") {
                group.add(new Konva.Text({
                    x: 8,
                    y: 7,
                    width: width - 16,
                    height: 18,
                    text: "STAND",
                    align: "center",
                    verticalAlign: "middle",
                    fill: "#6d28d9",
                    fontSize: 10,
                    fontStyle: "bold",
                    listening: false
                }));
            }

            group.on("click tap", () => resaltarElemento(Number(raw.id_elemento)));
            layer.add(group);
            gruposPorId.set(Number(raw.id_elemento), group);
        });

        layer.draw();
        if (status) {
            status.textContent = data.elementos.length
                ? `${data.elementos.length} elementos en el plano publicado.`
                : "El plano está publicado y aún no contiene elementos.";
            status.dataset.state = "ready";
        }
    } catch (error) {
        mostrarError(error.message || "No se pudo cargar el plano publicado.");
        return;
    }

    const form = document.getElementById("form-buscar-producto");
    form?.addEventListener("submit", async (event) => {
        event.preventDefault();
        const input = document.getElementById("input-buscar-producto");
        const results = document.getElementById("resultados-productos");
        if (results) results.replaceChildren();
        limpiarResaltado();
        try {
            const response = await fetch(
                `api.php?action=buscar_productos&qr=${encodeURIComponent(qr)}&q=${encodeURIComponent(input?.value.trim() || "")}`,
                { headers: { Accept: "application/json" } }
            );
            const data = await response.json();
            if (!response.ok || !data.ok) throw new Error(data.mensaje || "No se pudo realizar la búsqueda.");
            if (!Array.isArray(data.productos) || data.productos.length === 0) {
                if (results) {
                    const empty = document.createElement("span");
                    empty.className = "product-result";
                    empty.textContent = "Sin resultados.";
                    results.appendChild(empty);
                }
                if (status) status.textContent = "No se encontraron productos.";
                return;
            }
            data.productos.forEach((product) => {
                const item = document.createElement("button");
                item.type = "button";
                item.className = "product-result";
                item.textContent = `${product.nombre}${product.elemento_etiqueta ? ` · ${product.elemento_etiqueta}` : ""}`;
                item.addEventListener("click", () => {
                    document.querySelectorAll(".product-result").forEach((node) => node.classList.remove("is-highlighted"));
                    item.classList.add("is-highlighted");
                    resaltarElemento(product.id_elemento);
                });
                results?.appendChild(item);
            });
            if (status) status.textContent = `${data.productos.length} productos encontrados.`;
        } catch (error) {
            mostrarError(error.message || "No se pudo buscar el producto.");
        }
    });
});
