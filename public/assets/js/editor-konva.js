/**
 * Editor Konva 2D limpio de SuperMaps.
 * Coordenadas base fijas: 1000 x 700 px.
 */
function iniciarEditorSuperMaps() {
    const WIDTH = 1000;
    const HEIGHT = 700;
    const MAX_ELEMENTS = 500;
    const CATEGORIES = ["Carnes", "Pescados", "Lácteos", "Fruta y verdura", "Bebidas", "Panadería", "Despensa", "Limpieza", "Otro"];
    const COLORS = {
        "Carnes": "#dc2626",
        "Pescados": "#0891b2",
        "Lácteos": "#2563eb",
        "Fruta y verdura": "#16a34a",
        "Bebidas": "#7c3aed",
        "Panadería": "#d97706",
        "Despensa": "#78716c",
        "Limpieza": "#0e7490",
        "Otro": "#64748b"
    };
    const TYPES = {
        estanteria: { width: 320, height: 48, color: "#3b82f6", label: "Estantería" },
        stand: { width: 120, height: 90, color: "#7c3aed", label: "Stand" },
        caja: { width: 90, height: 50, color: "#d97706", label: "CAJA" },
        entrada: { width: 110, height: 36, color: "#059669", label: "ENTRADA →" },
        bano: { width: 48, height: 48, color: "#64748b", label: "Baño" }
    };

    const root = document.getElementById("editor-app");
    const container = document.getElementById("lienzo-konva");
    if (!root) {
        console.warn("[SuperMaps] Falta #editor-app; no se puede iniciar el editor.");
        return;
    }
    if (!container) {
        console.warn("[SuperMaps] Falta #lienzo-konva; no se puede crear el lienzo.");
        return;
    }

    const storeId = Number(root.dataset.supermercadoId) || 0;
    const draftKey = `supermaps:${storeId}:draft-v2`;
    const appearanceKey = `supermaps:${storeId}:appearance-v2`;
    const warnedMissingIds = new Set();
    const $ = (id) => {
        const element = document.getElementById(id);
        if (!element && !warnedMissingIds.has(id)) {
            warnedMissingIds.add(id);
            console.warn(`[SuperMaps] Falta #${id} en editor_plano.php; se omite la función asociada.`);
        }
        return element;
    };
    const bind = (id, eventName, handler) => {
        const element = $(id);
        if (!element) return false;
        element.addEventListener(eventName, handler);
        return true;
    };

    const requiredIds = [
        "estado-cambios", "btn-guardar-plano", "lienzo-konva", "inspector-vacio",
        "inspector-contenido", "input-etiqueta", "select-tipo", "controles-estanteria",
        "select-nevera", "select-tramos", "btn-aplicar-tramos", "lista-tramos",
        "input-pos-x", "input-pos-y", "input-ancho", "input-alto", "input-rotacion",
        "btn-exportar", "input-importar-json", "btn-deshacer", "btn-rehacer",
        "btn-eliminar", "btn-duplicar", "btn-tema", "btn-modo-pan",
        "btn-zoom-mas", "btn-zoom-menos", "btn-resetear-vista", "btn-restaurar-borrador"
    ];
    requiredIds.forEach((id) => $(id));

    if (typeof Konva === "undefined") {
        console.warn("[SuperMaps] Konva.js no está disponible.");
        if ($("estado-cambios")) $("estado-cambios").textContent = "No se pudo cargar Konva.js";
        showToast("No se pudo cargar Konva.js.", "error");
        return;
    }

    const stage = new Konva.Stage({
        container,
        width: container.clientWidth || WIDTH,
        height: container.clientHeight || HEIGHT
    });
    let baseScaleX = stage.width() / WIDTH;
    let baseScaleY = stage.height() / HEIGHT;
    const layer = new Konva.Layer();
    const gridWorld = new Konva.Group({ name: "editor-grid", listening: false });
    for (let x = 0; x <= WIDTH; x += 20) {
        const major = x % 100 === 0;
        gridWorld.add(new Konva.Line({
            points: [x, 0, x, HEIGHT],
            stroke: major ? "#cbd5e1" : "#e8edf4",
            strokeWidth: major ? 1.2 : 1,
            listening: false
        }));
    }
    for (let y = 0; y <= HEIGHT; y += 20) {
        const major = y % 100 === 0;
        gridWorld.add(new Konva.Line({
            points: [0, y, WIDTH, y],
            stroke: major ? "#cbd5e1" : "#e8edf4",
            strokeWidth: major ? 1.2 : 1,
            listening: false
        }));
    }
    layer.add(gridWorld);
    const world = new Konva.Group();
    layer.add(world);

    const transformer = new Konva.Transformer({
        nodes: [],
        enabledAnchors: [
            "top-left", "top-right", "bottom-left", "bottom-right",
            "middle-left", "middle-right", "top-center", "bottom-center"
        ],
        rotateEnabled: true,
        ignoreStroke: true,
        keepRatio: false,
        flipEnabled: false,
        rotationSnaps: [0, 90, 180, 270],
        rotationSnapTolerance: 6,
        borderStroke: "#2563eb",
        borderStrokeWidth: 2,
        anchorStroke: "#2563eb",
        anchorStrokeWidth: 2,
        anchorFill: "#ffffff",
        anchorSize: 14,
        rotateAnchorOffset: 48,
        padding: 2
    });
    transformer.boundBoxFunc((oldBox, newBox) => {
        if (newBox.width < 32 * baseScaleX * zoom ||
            newBox.height < 32 * baseScaleY * zoom) return oldBox;
        return newBox;
    });
    layer.add(transformer);
    stage.add(layer);

    let selected = [];
    let history = [];
    let historyIndex = -1;
    let savedSnapshot = { elementos: [] };
    let draftTimer = null;
    let historyTimer = null;
    let toastTimer = null;
    let zoom = 1;
    let pan = { x: 0, y: 0 };
    let panMode = false;
    let panGesture = null;
    let appearance = readJSON(appearanceKey, {});

    function readJSON(key, fallback) {
        try {
            const value = JSON.parse(localStorage.getItem(key) || "null");
            return value && typeof value === "object" ? value : fallback;
        } catch {
            return fallback;
        }
    }

    function safeInt(value, fallback, min, max) {
        const number = Number(value);
        if (!Number.isFinite(number)) return fallback;
        return Math.max(min, Math.min(max, Math.round(number)));
    }

    function normalizeRotation(value) {
        const number = Number(value);
        if (!Number.isFinite(number)) return 0;
        return ((Math.round(number) % 360) + 360) % 360;
    }

    function makeSectionId(index) {
        return `tramo-${Date.now().toString(36)}-${index}-${Math.random().toString(36).slice(2, 7)}`;
    }

    function normalizeMetadata(tipo, metadata) {
        if (tipo === "stand") {
            return { version: 1, subtipo: "stand" };
        }
        if (tipo !== "estanteria") {
            return { version: 1, subtipo: tipo };
        }
        if (typeof metadata === "string") {
            try { metadata = JSON.parse(metadata); } catch { metadata = {}; }
        }
        if (!metadata || typeof metadata !== "object" || Array.isArray(metadata)) metadata = {};

        const nevera = ["ninguno", "lado_a", "lado_b", "ambos"].includes(metadata.nevera)
            ? metadata.nevera
            : ["ninguno", "lado_a", "lado_b", "ambos"].includes(metadata.nevera_lado)
                ? metadata.nevera_lado
                : "ninguno";
        let sections = Array.isArray(metadata.secciones) ? metadata.secciones.slice(0, 6) : [];
        if (sections.length === 0) {
            sections = [{
                id: "tramo-1",
                etiqueta: "General",
                categoria: "Otro",
                color: COLORS.Otro
            }];
        }
        sections = sections.map((section, index) => ({
            id: typeof section?.id === "string" && section.id ? section.id.slice(0, 40) : makeSectionId(index),
            etiqueta: typeof section?.etiqueta === "string" && section.etiqueta.trim()
                ? section.etiqueta.trim().slice(0, 80)
                : `Tramo ${index + 1}`,
            categoria: typeof section?.categoria === "string" && CATEGORIES.includes(section.categoria)
                ? section.categoria
                : "Otro",
            color: /^#[0-9a-f]{6}$/i.test(section?.color || "")
                ? section.color
                : (COLORS[section?.categoria] || COLORS.Otro)
        }));

        return {
            version: 1,
            subtipo: "estanteria",
            nevera,
            secciones: sections
        };
    }

    function normalizeElement(data) {
        if (!data || typeof data !== "object" || Array.isArray(data)) {
            throw new Error("Cada elemento debe ser un objeto.");
        }
        let tipo = data.tipo;
        if (tipo === "nevera" || tipo === "pasillo" || tipo === "pasillo_info") {
            console.warn(`[SuperMaps] Elemento heredado '${tipo}' migrado a estantería.`);
            tipo = "estanteria";
        }
        if (!Object.hasOwn(TYPES, tipo)) tipo = "estanteria";
        if (tipo === "stand" && data.metadata?.subtipo !== "stand") {
            console.warn("[SuperMaps] Tipo stand convertido a stand con estilo propio.");
        }
        const style = TYPES[tipo];
        const id = Number(data.id_elemento);
        return {
            id_elemento: Number.isInteger(id) && id > 0 ? id : null,
            tipo,
            etiqueta: typeof data.etiqueta === "string" && data.etiqueta.trim()
                ? data.etiqueta.trim().slice(0, 80)
                : style.label,
            pos_x: safeInt(data.pos_x, 100, 0, WIDTH),
            pos_y: safeInt(data.pos_y, 100, 0, HEIGHT),
            ancho: safeInt(data.ancho, style.width, 32, WIDTH),
            alto: safeInt(data.alto, style.height, 32, HEIGHT),
            rotacion: normalizeRotation(data.rotacion),
            metadata: normalizeMetadata(tipo, data.metadata)
        };
    }

    function showToast(message, kind = "info") {
        const toast = $("estado-toast");
        if (!toast) return;
        toast.textContent = message;
        toast.dataset.kind = kind;
        toast.hidden = false;
        window.clearTimeout(toastTimer);
        toastTimer = window.setTimeout(() => { toast.hidden = true; }, 4200);
    }

    function syncView() {
        world.scale({ x: zoom * baseScaleX, y: zoom * baseScaleY });
        world.position({ x: pan.x * baseScaleX, y: pan.y * baseScaleY });
        gridWorld.scale({ x: zoom * baseScaleX, y: zoom * baseScaleY });
        gridWorld.position({ x: pan.x * baseScaleX, y: pan.y * baseScaleY });
        if ($("texto-zoom")) $("texto-zoom").textContent = `${Math.round(zoom * 100)}%`;
        layer.batchDraw();
    }

    function resizeStage() {
        const width = Math.max(1, container.clientWidth);
        const height = Math.max(1, container.clientHeight);
        stage.size({ width, height });
        baseScaleX = width / WIDTH;
        baseScaleY = height / HEIGHT;
        limitPan();
        syncView();
        transformer.forceUpdate();
    }

    function limitPan() {
        const minX = Math.min(0, WIDTH - WIDTH * zoom);
        const maxX = Math.max(0, WIDTH - WIDTH * zoom);
        const minY = Math.min(0, HEIGHT - HEIGHT * zoom);
        const maxY = Math.max(0, HEIGHT - HEIGHT * zoom);
        pan.x = Math.max(minX, Math.min(maxX, pan.x));
        pan.y = Math.max(minY, Math.min(maxY, pan.y));
    }

    function applyZoom(nextZoom) {
        zoom = Math.max(.5, Math.min(2.5, nextZoom));
        limitPan();
        syncView();
    }

    function getMetadata(group) {
        return normalizeMetadata(group.getAttr("tipo"), group.getAttr("metadata"));
    }

    function clearInternalParts(group) {
        group.find(".base-interior").forEach((node) => node.destroy());
        group.find(".fridge-side").forEach((node) => node.destroy());
    }

    function redrawInternal(group) {
        clearInternalParts(group);
        const rect = group.findOne(".element-bg");
        if (!rect) return;
        const tipo = group.getAttr("tipo");
        const width = rect.width();
        const height = rect.height();

        if (tipo === "estanteria") {
            const metadata = getMetadata(group);
            const fridgeWidth = Math.min(14, Math.max(8, Math.round(height * .24)));

            if (metadata.nevera === "lado_a" || metadata.nevera === "ambos") {
                group.add(new Konva.Rect({
                    name: "fridge-side",
                    x: 0, y: 0, width: fridgeWidth, height,
                    fill: "#67e8f9", stroke: "#0891b2", strokeWidth: 1,
                    opacity: .95, listening: false
                }));
            }
            if (metadata.nevera === "lado_b" || metadata.nevera === "ambos") {
                group.add(new Konva.Rect({
                    name: "fridge-side",
                    x: width - fridgeWidth, y: 0, width: fridgeWidth, height,
                    fill: "#67e8f9", stroke: "#0891b2", strokeWidth: 1,
                    opacity: .95, listening: false
                }));
            }

            const sections = metadata.secciones;
            sections.forEach((section, index) => {
                const sectionWidth = width / sections.length;
                const x = index * sectionWidth;
                if (index > 0) {
                    group.add(new Konva.Line({
                        name: "base-interior",
                        points: [x, 0, x, height],
                        stroke: "#172033",
                        strokeWidth: 1,
                        listening: false
                    }));
                }
                group.add(new Konva.Rect({
                    name: "base-interior",
                    x: x + 1, y: 1,
                    width: Math.max(1, sectionWidth - 2),
                    height: height - 2,
                    fill: section.color,
                    opacity: .22,
                    listening: false
                }));
                group.add(new Konva.Text({
                    name: "base-interior",
                    x: x + 2, y: 0,
                    width: sectionWidth - 4, height,
                    text: section.etiqueta,
                    align: "center",
                    verticalAlign: "middle",
                    fill: "#172033",
                    fontSize: 9,
                    fontStyle: "bold",
                    listening: false
                }));
            });
        }

        if (tipo === "stand") {
            group.add(new Konva.Rect({
                name: "base-interior",
                x: 8, y: 7, width: Math.max(16, width - 16), height: 18,
                fill: "#ede9fe",
                cornerRadius: 9,
                listening: false
            }));
            group.add(new Konva.Text({
                name: "base-interior",
                x: 8, y: 7, width: Math.max(16, width - 16), height: 18,
                text: "STAND",
                align: "center",
                verticalAlign: "middle",
                fill: "#6d28d9",
                fontSize: 10,
                fontStyle: "bold",
                listening: false
            }));
        }

        if (tipo === "caja") {
            const text = group.findOne(".element-label");
            if (text) text.text("CAJA");
        }
        if (tipo === "entrada") {
            const text = group.findOne(".element-label");
            if (text) text.text("ENTRADA →");
        }
        layer.batchDraw();
    }

    function limitGroup(group) {
        let box = group.getClientRect({ relativeTo: world });
        let dx = 0;
        let dy = 0;
        if (box.x < 0) dx = -box.x;
        else if (box.x + box.width > WIDTH) dx = WIDTH - box.x - box.width;
        if (box.y < 0) dy = -box.y;
        else if (box.y + box.height > HEIGHT) dy = HEIGHT - box.y - box.height;
        if (dx || dy) group.position({ x: group.x() + dx, y: group.y() + dy });
    }

    function createElement(data) {
        const element = normalizeElement(data);
        const style = TYPES[element.tipo];
        const group = new Konva.Group({
            name: "elemento-plano",
            x: element.pos_x,
            y: element.pos_y,
            rotation: element.rotacion,
            draggable: true
        });
        group.setAttrs({
            id_elemento: element.id_elemento,
            tipo: element.tipo,
            etiqueta: element.etiqueta,
            metadata: element.metadata
        });

        const background = new Konva.Rect({
            name: "element-bg",
            width: element.ancho,
            height: element.alto,
            fill: element.tipo === "stand"
                ? "#ede9fe"
                : element.tipo === "bano"
                    ? "#e2e8f0"
                    : style.color,
            stroke: element.tipo === "stand" ? "#7c3aed" : "#172033",
            strokeWidth: element.tipo === "stand" ? 3 : 2,
            cornerRadius: element.tipo === "entrada" ? 18 : element.tipo === "bano" ? 6 : 8,
            opacity: element.tipo === "bano" ? .92 : .96
        });
        const label = new Konva.Text({
            name: "element-label",
            width: element.ancho,
            height: element.alto,
            text: element.tipo === "caja"
                ? "CAJA"
                : element.tipo === "entrada"
                    ? "ENTRADA →"
                    : element.tipo === "estanteria"
                        ? ""
                        : element.tipo === "stand"
                            ? "STAND"
                            : element.etiqueta,
            align: "center",
            verticalAlign: "middle",
            fill: element.tipo === "estanteria" ? "#172033" : "#ffffff",
            fontSize: element.tipo === "bano" ? 10 : 12,
            fontStyle: "bold",
            padding: 4,
            listening: false
        });

        group.add(background, label);
        redrawInternal(group);

        group.on("click tap", (event) => {
            event.cancelBubble = true;
            selectGroup(group, Boolean(event.evt?.shiftKey));
        });

        group.on("dragmove", () => {
            limitGroup(group);
            updateInspector();
            layer.batchDraw();
        });
        group.on("dragend", (event) => {
            if (!event.evt.altKey) {
                const snap = 20;
                group.position({
                    x: Math.round(group.x() / snap) * snap,
                    y: Math.round(group.y() / snap) * snap
                });
            }
            limitGroup(group);
            updateInspector();
            rememberHistory(true);
        });

        world.add(group);
        limitGroup(group);
        return group;
    }

    function selectGroup(group, additive = false) {
        if (!group) {
            selected = [];
        } else if (additive) {
            selected = selected.includes(group)
                ? selected.filter((item) => item !== group)
                : [...selected, group];
        } else {
            selected = [group];
        }

        transformer.nodes(selected);
        selected.forEach((item) => item.moveToTop());
        transformer.moveToTop();

        const unique = selected.length === 1;
        if ($("inspector-vacio")) $("inspector-vacio").hidden = selected.length > 0;
        if ($("inspector-contenido")) $("inspector-contenido").hidden = !unique;
        if ($("estado-seleccion")) {
            $("estado-seleccion").textContent = selected.length === 0
                ? "Sin selección"
                : selected.length === 1
                    ? selected[0].getAttr("etiqueta")
                    : `${selected.length} elementos seleccionados`;
        }
        if (unique) updateInspector();
        layer.batchDraw();
    }

    function updateInspector() {
        if (selected.length !== 1) return;
        const group = selected[0];
        const rect = group.findOne(".element-bg");
        const tipo = group.getAttr("tipo");
        if ($("input-etiqueta")) $("input-etiqueta").value = group.getAttr("etiqueta");
        if ($("select-tipo")) $("select-tipo").value = tipo;
        if ($("input-pos-x")) $("input-pos-x").value = Math.round(group.x());
        if ($("input-pos-y")) $("input-pos-y").value = Math.round(group.y());
        if ($("input-ancho")) $("input-ancho").value = Math.round(rect.width());
        if ($("input-alto")) $("input-alto").value = Math.round(rect.height());
        const rotation = normalizeRotation(group.rotation());
        if ($("input-rotacion")) $("input-rotacion").value = rotation;

        const shelf = tipo === "estanteria";
        if ($("controles-estanteria")) $("controles-estanteria").hidden = !shelf;
        if (shelf) {
            const metadata = getMetadata(group);
            if ($("select-nevera")) $("select-nevera").value = metadata.nevera;
            if ($("select-tramos")) $("select-tramos").value = String(metadata.secciones.length);
            renderSections(metadata.secciones);
        }
    }

    function renderSections(sections) {
        const list = $("lista-tramos");
        if (!list) return;
        list.replaceChildren();
        sections.forEach((section, index) => {
            const row = document.createElement("div");
            row.className = "section-row";

            const name = document.createElement("input");
            name.type = "text";
            name.maxLength = 80;
            name.value = section.etiqueta;
            name.dataset.sectionId = section.id;

            const category = document.createElement("select");
            category.dataset.sectionId = section.id;
            CATEGORIES.forEach((item) => {
                const option = document.createElement("option");
                option.value = item;
                option.textContent = item;
                category.appendChild(option);
            });
            category.value = CATEGORIES.includes(section.categoria) ? section.categoria : "Otro";

            const color = document.createElement("input");
            color.type = "color";
            color.value = /^#[0-9a-f]{6}$/i.test(section.color) ? section.color : COLORS.Otro;
            color.dataset.sectionId = section.id;

            name.addEventListener("input", updateSection);
            category.addEventListener("change", updateSection);
            color.addEventListener("input", updateSection);
            row.append(name, category, color);
            list.appendChild(row);
        });
    }

    function updateSection(event) {
        if (selected.length !== 1) return;
        const group = selected[0];
        const metadata = getMetadata(group);
        const section = metadata.secciones.find((item) => item.id === event.currentTarget.dataset.sectionId);
        if (!section) return;

        if (event.currentTarget.type === "color") {
            section.color = event.currentTarget.value;
        } else if (event.currentTarget.tagName === "SELECT") {
            section.categoria = event.currentTarget.value;
            section.color = COLORS[event.currentTarget.value] || section.color;
        } else {
            section.etiqueta = event.currentTarget.value.slice(0, 80);
        }
        group.setAttr("metadata", metadata);
        redrawInternal(group);
        rememberHistory();
    }

    function applyGeometry(group) {
        const rect = group.findOne(".element-bg");
        const label = group.findOne(".element-label");
        rect.size({
            width: safeInt($("input-ancho")?.value, rect.width(), 32, WIDTH),
            height: safeInt($("input-alto")?.value, rect.height(), 32, HEIGHT)
        });
        label.size({ width: rect.width(), height: rect.height() });
        group.position({
            x: safeInt($("input-pos-x")?.value, group.x(), 0, WIDTH),
            y: safeInt($("input-pos-y")?.value, group.y(), 0, HEIGHT)
        });
        group.rotation(normalizeRotation($("input-rotacion")?.value || 0));
        redrawInternal(group);
        limitGroup(group);
        updateInspector();
        rememberHistory();
    }

    function applyType(group, tipo) {
        if (!Object.hasOwn(TYPES, tipo)) return;
        group.setAttrs({
            tipo,
            metadata: normalizeMetadata(tipo, group.getAttr("metadata"))
        });
        const rect = group.findOne(".element-bg");
        const label = group.findOne(".element-label");
        rect.fill(tipo === "stand"
            ? "#ede9fe"
            : tipo === "bano"
                ? "#e2e8f0"
                : TYPES[tipo].color);
        rect.stroke(tipo === "stand" ? "#7c3aed" : "#172033");
        rect.strokeWidth(tipo === "stand" ? 3 : 2);
        rect.cornerRadius(tipo === "entrada" ? 18 : tipo === "bano" ? 6 : 8);
        label.fill(tipo === "estanteria" ? "#172033" : "#ffffff");
        label.text(tipo === "caja"
            ? "CAJA"
            : tipo === "entrada"
                ? "ENTRADA →"
                : tipo === "stand"
                    ? "STAND"
                    : tipo === "bano"
                        ? "Baño"
                        : tipo === "estanteria"
                            ? ""
                            : group.getAttr("etiqueta"));
        redrawInternal(group);
        updateInspector();
        rememberHistory(true);
    }

    transformer.on("transform", () => {
        layer.batchDraw();
    });

    transformer.on("transformend", () => {
        selected.forEach((group) => {
            const rect = group.findOne(".element-bg");
            const label = group.findOne(".element-label");
            const nuevoAncho = Math.max(32, Math.round(rect.width() * group.scaleX()));
            const nuevoAlto = Math.max(32, Math.round(rect.height() * group.scaleY()));
            rect.size({
                width: Math.min(WIDTH, Math.max(32, nuevoAncho)),
                height: Math.min(HEIGHT, Math.max(32, nuevoAlto))
            });
            label.size({ width: rect.width(), height: rect.height() });
            group.scale({ x: 1, y: 1 });
            group.rotation(normalizeRotation(group.rotation()));
            redrawInternal(group);
            limitGroup(group);
            updateInspector();
        });
        transformer.forceUpdate();
        rememberHistory(true);
    });

    function exportElements() {
        return world.find(".elemento-plano").map((group) => {
            const rect = group.findOne(".element-bg");
            return {
                id_elemento: group.getAttr("id_elemento"),
                tipo: group.getAttr("tipo"),
                etiqueta: group.getAttr("etiqueta"),
                pos_x: Math.round(group.x()),
                pos_y: Math.round(group.y()),
                ancho: Math.round(rect.width()),
                alto: Math.round(rect.height()),
                rotacion: normalizeRotation(group.rotation()),
                metadata: normalizeMetadata(group.getAttr("tipo"), group.getAttr("metadata"))
            };
        });
    }

    function snapshot() {
        return { elementos: exportElements() };
    }

    function serialize(value) {
        return JSON.stringify(value);
    }

    function updateIndicators() {
        const pending = serialize(snapshot()) !== serialize(savedSnapshot);
        if ($("estado-cambios")) {
            $("estado-cambios").textContent = pending ? "Cambios pendientes" : "Todo guardado";
            $("estado-cambios").classList.toggle("is-pending", pending);
            $("estado-cambios").classList.toggle("is-saved", !pending);
        }
        if ($("btn-deshacer")) $("btn-deshacer").disabled = historyIndex <= 0;
        if ($("btn-rehacer")) $("btn-rehacer").disabled = historyIndex < 0 || historyIndex >= history.length - 1;
    }

    function saveDraft() {
        const current = snapshot();
        if (serialize(current) === serialize(savedSnapshot)) {
            try { localStorage.removeItem(draftKey); } catch {}
            if ($("texto-borrador")) $("texto-borrador").textContent = "Sin cambios locales pendientes.";
            if ($("btn-restaurar-borrador")) $("btn-restaurar-borrador").hidden = true;
            updateIndicators();
            return;
        }
        try {
            localStorage.setItem(draftKey, JSON.stringify({
                version: 2,
                updated_at: new Date().toISOString(),
                snapshot: current
            }));
            if ($("texto-borrador")) $("texto-borrador").textContent = "Hay cambios sin guardar en este dispositivo.";
            if ($("btn-restaurar-borrador")) $("btn-restaurar-borrador").hidden = false;
        } catch {
            showToast("No se pudo guardar el respaldo local.", "error");
        }
        updateIndicators();
    }

    function rememberHistory(immediate = false) {
        const current = snapshot();
        if (historyIndex >= 0 && serialize(history[historyIndex]) === serialize(current)) {
            window.clearTimeout(draftTimer);
            draftTimer = window.setTimeout(saveDraft, 350);
            updateIndicators();
            return;
        }
        const register = () => {
            history = history.slice(0, historyIndex + 1);
            history.push(current);
            if (history.length > 60) history.shift();
            historyIndex = history.length - 1;
            updateIndicators();
            window.clearTimeout(draftTimer);
            draftTimer = window.setTimeout(saveDraft, 350);
        };
        window.clearTimeout(historyTimer);
        if (immediate) register();
        else historyTimer = window.setTimeout(register, 220);
    }

    function replacePlan(snapshotValue) {
        selected = [];
        transformer.nodes([]);
        world.destroyChildren();
        const elements = Array.isArray(snapshotValue.elementos) ? snapshotValue.elementos : [];
        elements.slice(0, MAX_ELEMENTS).forEach((element) => createElement(element));
        selectGroup(null);
        layer.batchDraw();
    }

    function lightDemo() {
        return {
            elementos: [
                { tipo: "entrada", etiqueta: "Entrada", pos_x: 40, pos_y: 620, ancho: 110, alto: 36, rotacion: 0, metadata: { version: 1, subtipo: "entrada" } },
                { tipo: "caja", etiqueta: "Caja", pos_x: 760, pos_y: 600, ancho: 90, alto: 50, rotacion: 0, metadata: { version: 1, subtipo: "caja" } },
                { tipo: "bano", etiqueta: "Baño", pos_x: 920, pos_y: 620, ancho: 48, alto: 48, rotacion: 0, metadata: { version: 1, subtipo: "bano" } },
                {
                    tipo: "estanteria", etiqueta: "Estantería 1",
                    pos_x: 220, pos_y: 160, ancho: 320, alto: 48, rotacion: 0,
                    metadata: normalizeMetadata("estanteria", { nevera: "ninguno", secciones: [{ id: "tramo-1", etiqueta: "General", categoria: "Otro", color: COLORS.Otro }] })
                },
                {
                    tipo: "estanteria", etiqueta: "Estantería 2",
                    pos_x: 220, pos_y: 280, ancho: 320, alto: 48, rotacion: 0,
                    metadata: normalizeMetadata("estanteria", { nevera: "ninguno", secciones: [{ id: "tramo-2", etiqueta: "General", categoria: "Otro", color: COLORS.Otro }] })
                }
            ]
        };
    }

    function loadDraft() {
        try {
            const draft = JSON.parse(localStorage.getItem(draftKey) || "null");
            if (!draft || draft.version !== 2 || !draft.snapshot || !Array.isArray(draft.snapshot.elementos)) return null;
            if (draft.snapshot.elementos.length > MAX_ELEMENTS) return null;
            return { elementos: draft.snapshot.elementos.map(normalizeElement) };
        } catch (error) {
            console.warn("[SuperMaps] Borrador local descartado:", error);
            return null;
        }
    }

    async function loadInitialPlan() {
        const localDraft = loadDraft();
        try {
            const response = await fetch("api.php?action=obtener_plano_admin", {
                headers: { Accept: "application/json" }
            });
            const data = await response.json();
            if (!response.ok || !data.ok || !Array.isArray(data.elementos)) {
                throw new Error(data.mensaje || "No se pudo cargar el plano.");
            }
            const initial = data.elementos.length
                ? { elementos: data.elementos.map(normalizeElement) }
                : lightDemo();
            replacePlan(initial);
            savedSnapshot = data.elementos.length ? initial : { elementos: [] };
            history = [savedSnapshot];
            historyIndex = 0;
            if ($("estado-cambios")) {
                $("estado-cambios").textContent = data.elementos.length ? "Plano cargado" : "Demo ligera cargada";
            }
            if (localDraft && serialize(localDraft) !== serialize(initial)) {
                if ($("btn-restaurar-borrador")) $("btn-restaurar-borrador").hidden = false;
                if ($("texto-borrador")) $("texto-borrador").textContent = "Hay cambios locales sin guardar.";
            }
        } catch (error) {
            if (localDraft) {
                replacePlan(localDraft);
                savedSnapshot = { elementos: [] };
            } else {
                replacePlan(lightDemo());
                savedSnapshot = { elementos: [] };
            }
            history = [savedSnapshot];
            historyIndex = 0;
            showToast(`${error.message} Se conserva el respaldo local si existe.`, "error");
        }
        updateIndicators();
    }

    async function savePlan() {
        if (world.find(".elemento-plano").length > MAX_ELEMENTS) {
            showToast("El plano admite hasta 500 elementos.", "error");
            return;
        }
        if ($("btn-guardar-plano")) $("btn-guardar-plano").disabled = true;
        if ($("estado-cambios")) $("estado-cambios").textContent = "Guardando plano...";
        try {
            const response = await fetch("api.php?action=guardar_plano", {
                method: "POST",
                headers: {
                    Accept: "application/json",
                    "Content-Type": "application/json"
                },
                body: JSON.stringify({ elementos: exportElements() })
            });
            const data = await response.json();
            if (!response.ok || !data.ok) throw new Error(data.mensaje || "No se pudo guardar el plano.");
            if (!Array.isArray(data.elementos) || data.elementos.length !== world.find(".elemento-plano").length) {
                throw new Error("Respuesta incompleta del servidor.");
            }
            replacePlan({ elementos: data.elementos.map(normalizeElement) });
            savedSnapshot = snapshot();
            history[historyIndex] = savedSnapshot;
            try { localStorage.removeItem(draftKey); } catch {}
            if ($("btn-restaurar-borrador")) $("btn-restaurar-borrador").hidden = true;
            if ($("texto-borrador")) $("texto-borrador").textContent = "Sin cambios locales pendientes.";
            updateIndicators();
            showToast("Plano guardado correctamente.");
        } catch (error) {
            saveDraft();
            showToast(`${error.message} El borrador local se conserva.`, "error");
        } finally {
            if ($("btn-guardar-plano")) $("btn-guardar-plano").disabled = false;
        }
    }

    function deleteSelected() {
        if (!selected.length) return;
        selected.forEach((group) => group.destroy());
        selectGroup(null);
        rememberHistory(true);
    }

    function duplicateSelected() {
        if (!selected.length) return;
        const copies = [];
        selected.forEach((group) => {
            const rect = group.findOne(".element-bg");
            const copy = createElement({
                tipo: group.getAttr("tipo"),
                etiqueta: `${group.getAttr("etiqueta")} copia`,
                pos_x: group.x() + 30,
                pos_y: group.y() + 30,
                ancho: rect.width(),
                alto: rect.height(),
                rotacion: group.rotation(),
                metadata: getMetadata(group)
            });
            copies.push(copy);
        });
        selectGroup(copies[0] || null);
        rememberHistory(true);
    }

    function applySections() {
        if (selected.length !== 1) return;
        const group = selected[0];
        if (group.getAttr("tipo") !== "estanteria") return;
        const count = safeInt($("select-tramos")?.value, 1, 1, 6);
        const metadata = getMetadata(group);
        const sections = [];
        for (let index = 0; index < count; index++) {
            sections.push(metadata.secciones[index] ? { ...metadata.secciones[index] } : {
                id: makeSectionId(index),
                etiqueta: `Tramo ${index + 1}`,
                categoria: "Otro",
                color: COLORS.Otro
            });
        }
        metadata.secciones = sections;
        group.setAttr("metadata", metadata);
        redrawInternal(group);
        renderSections(sections);
        rememberHistory(true);
    }

    function undo(redo = false) {
        const next = historyIndex + (redo ? 1 : -1);
        if (next < 0 || next >= history.length) return;
        historyIndex = next;
        replacePlan(history[historyIndex]);
        updateIndicators();
    }

    function exportJSON() {
        const url = URL.createObjectURL(new Blob([JSON.stringify(exportElements(), null, 2)], { type: "application/json" }));
        const link = document.createElement("a");
        link.href = url;
        link.download = `plano-supermercado-${storeId}.json`;
        link.click();
        window.setTimeout(() => URL.revokeObjectURL(url), 1000);
    }

    async function importJSON(file) {
        if (!file) return;
        try {
            const parsed = JSON.parse(await file.text());
            const elements = Array.isArray(parsed) ? parsed : parsed?.elementos;
            if (!Array.isArray(elements) || elements.length > MAX_ELEMENTS) throw new Error("JSON inválido.");
            replacePlan({ elementos: elements.map(normalizeElement) });
            rememberHistory(true);
            showToast("JSON importado.");
        } catch (error) {
            showToast(`No se pudo importar: ${error.message}`, "error");
        }
    }

    const addButtons = document.querySelectorAll("[data-add]");
    if (addButtons.length === 0) console.warn("[SuperMaps] No hay botones [data-add] en la biblioteca.");
    addButtons.forEach((button) => {
        button.addEventListener("click", () => {
            if (world.find(".elemento-plano").length >= MAX_ELEMENTS) return;
            const tipo = button.dataset.add;
            const style = TYPES[tipo];
            const index = world.find(".elemento-plano").length;
            const metadata = tipo === "estanteria"
                ? normalizeMetadata("estanteria", {
                    nevera: "ninguno",
                    secciones: [{ id: makeSectionId(0), etiqueta: "General", categoria: "Otro", color: COLORS.Otro }]
                })
                : tipo === "stand"
                    ? { version: 1, subtipo: "stand" }
                    : { version: 1, subtipo: tipo };
            const group = createElement({
                tipo,
                etiqueta: style.label,
                pos_x: 40 + (index % 5) * 180,
                pos_y: 40 + (Math.floor(index / 5) % 5) * 120,
                ancho: style.width,
                alto: style.height,
                rotacion: 0,
                metadata
            });
            selectGroup(group);
            rememberHistory(true);
        });
    });

    bind("input-etiqueta", "input", () => {
        if (selected.length !== 1) return;
        const group = selected[0];
        group.setAttr("etiqueta", $("input-etiqueta").value.slice(0, 80));
        const label = group.findOne(".element-label");
        if (group.getAttr("tipo") === "stand") {
            label.text("STAND");
        } else if (group.getAttr("tipo") !== "caja" &&
                   group.getAttr("tipo") !== "entrada" &&
                   group.getAttr("tipo") !== "estanteria") {
            label.text(group.getAttr("etiqueta"));
        }
        if ($("estado-seleccion")) $("estado-seleccion").textContent = group.getAttr("etiqueta");
        rememberHistory();
    });

    bind("select-tipo", "change", () => {
        if (selected.length === 1) applyType(selected[0], $("select-tipo").value);
    });

    ["input-pos-x", "input-pos-y", "input-ancho", "input-alto", "input-rotacion"].forEach((id) => {
        bind(id, "input", () => {
            if (selected.length === 1) applyGeometry(selected[0]);
        });
    });

    bind("select-nevera", "change", () => {
        if (selected.length !== 1) return;
        const group = selected[0];
        const metadata = getMetadata(group);
        metadata.nevera = $("select-nevera").value;
        group.setAttr("metadata", metadata);
        redrawInternal(group);
        rememberHistory(true);
    });

    bind("btn-aplicar-tramos", "click", applySections);
    bind("btn-eliminar", "click", deleteSelected);
    bind("btn-duplicar", "click", duplicateSelected);
    bind("btn-guardar-plano", "click", savePlan);
    bind("btn-exportar", "click", exportJSON);
    bind("input-importar-json", "change", (event) => importJSON(event.target.files?.[0]));
    bind("btn-deshacer", "click", () => undo(false));
    bind("btn-rehacer", "click", () => undo(true));

    const rotationButtons = document.querySelectorAll("[data-rotacion]");
    if (rotationButtons.length === 0) console.warn("[SuperMaps] No hay botones [data-rotacion] en el inspector.");
    rotationButtons.forEach((button) => {
        button.addEventListener("click", () => {
            if (selected.length !== 1) return;
            const group = selected[0];
            const delta = Number(button.dataset.rotacion);
            group.rotation(delta === 0 ? 0 : normalizeRotation(group.rotation() + delta));
            limitGroup(group);
            updateInspector();
            redrawInternal(group);
            rememberHistory(true);
        });
    });

    bind("btn-restaurar-borrador", "click", () => {
        const draft = loadDraft();
        if (!draft) return;
        replacePlan(draft);
        rememberHistory(true);
        $("btn-restaurar-borrador").hidden = true;
        showToast("Borrador local restaurado.");
    });

    bind("btn-tema", "click", () => {
        appearance.theme = document.documentElement.dataset.theme === "dark" ? "light" : "dark";
        document.documentElement.dataset.theme = appearance.theme;
        $("btn-tema").textContent = appearance.theme === "dark" ? "Tema claro" : "Tema oscuro";
        try { localStorage.setItem(appearanceKey, JSON.stringify(appearance)); } catch {}
    });

    bind("btn-modo-pan", "click", () => {
        panMode = !panMode;
        world.find(".elemento-plano").forEach((group) => group.draggable(!panMode));
        $("btn-modo-pan").setAttribute("aria-pressed", String(panMode));
        container.style.cursor = panMode ? "grab" : "default";
    });
    bind("btn-zoom-mas", "click", () => applyZoom(zoom * 1.2));
    bind("btn-zoom-menos", "click", () => applyZoom(zoom / 1.2));
    bind("btn-resetear-vista", "click", () => {
        zoom = 1;
        pan = { x: 0, y: 0 };
        syncView();
    });

    container.addEventListener("pointerdown", (event) => {
        if (!panMode) return;
        panGesture = {
            point: { x: event.offsetX / baseScaleX, y: event.offsetY / baseScaleY },
            origin: { ...pan }
        };
        container.style.cursor = "grabbing";
    });
    container.addEventListener("pointermove", (event) => {
        if (!panGesture) return;
        pan = {
            x: panGesture.origin.x + event.offsetX / baseScaleX - panGesture.point.x,
            y: panGesture.origin.y + event.offsetY / baseScaleY - panGesture.point.y
        };
        limitPan();
        syncView();
    });
    container.addEventListener("pointerup", () => {
        panGesture = null;
        container.style.cursor = panMode ? "grab" : "default";
    });

    stage.on("wheel", (event) => {
        event.evt.preventDefault();
        applyZoom(zoom * (event.evt.deltaY > 0 ? .9 : 1.1));
    });
    stage.on("click tap", (event) => {
        if (event.target === stage) selectGroup(null);
    });

    document.addEventListener("keydown", (event) => {
        const target = event.target;
        const field = target instanceof HTMLElement &&
            (["INPUT", "TEXTAREA", "SELECT"].includes(target.tagName) || target.isContentEditable);
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === "z" && !field) {
            event.preventDefault();
            undo(event.shiftKey);
        } else if ((event.key === "Delete" || event.key === "Backspace") && !field) {
            event.preventDefault();
            deleteSelected();
        }
    });

    appearance.theme = appearance.theme === "dark" ? "dark" : "light";
    document.documentElement.dataset.theme = appearance.theme;
    if ($("btn-tema")) $("btn-tema").textContent = appearance.theme === "dark" ? "Tema claro" : "Tema oscuro";
    resizeStage();
    if (typeof ResizeObserver !== "undefined") {
        new ResizeObserver(resizeStage).observe(container);
    } else {
        window.addEventListener("resize", resizeStage);
    }
    loadInitialPlan();
}

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", iniciarEditorSuperMaps, { once: true });
} else {
    iniciarEditorSuperMaps();
}
