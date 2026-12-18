/**
 * public/assets/js/editor-konva.js
 * Editor Konva con plantillas, inspector, historial y borrador local por tienda.
 */
document.addEventListener("DOMContentLoaded", () => {
    const ANCHO_LIENZO = 1000;
    const ALTO_LIENZO = 700;
    const MAX_ELEMENTOS = 500;
    const estilosTipo = {
        estanteria: { color: "#3b82f6", nombre: "Estantería", ancho: 180, alto: 60 },
        nevera: { color: "#0891b2", nombre: "Nevera", ancho: 180, alto: 60 },
        caja: { color: "#d97706", nombre: "Caja", ancho: 90, alto: 60 },
        entrada: { color: "#059669", nombre: "Entrada", ancho: 120, alto: 40 },
        stand: { color: "#7c3aed", nombre: "Stand", ancho: 100, alto: 100 },
        pasillo_info: { color: "#475569", nombre: "Pasillo", ancho: 220, alto: 32 }
    };
    const plantillas = {
        pasillo: [
            { tipo: "estanteria", etiqueta: "Pasillo 1", pos_x: 120, pos_y: 120 },
            { tipo: "estanteria", etiqueta: "Pasillo 2", pos_x: 120, pos_y: 220 },
            { tipo: "estanteria", etiqueta: "Pasillo 3", pos_x: 120, pos_y: 320 },
            { tipo: "estanteria", etiqueta: "Pasillo 4", pos_x: 120, pos_y: 420 }
        ],
        pequeno: [
            { tipo: "entrada", etiqueta: "Entrada", pos_x: 40, pos_y: 610 },
            { tipo: "estanteria", etiqueta: "Pasillo 1", pos_x: 220, pos_y: 130 },
            { tipo: "estanteria", etiqueta: "Pasillo 2", pos_x: 220, pos_y: 250 },
            { tipo: "nevera", etiqueta: "Refrigerados", pos_x: 600, pos_y: 130 },
            { tipo: "caja", etiqueta: "Caja", pos_x: 790, pos_y: 570 }
        ],
        autoservicio: [
            { tipo: "entrada", etiqueta: "Entrada", pos_x: 40, pos_y: 610 },
            { tipo: "estanteria", etiqueta: "Pasillo 1", pos_x: 160, pos_y: 110 },
            { tipo: "estanteria", etiqueta: "Pasillo 2", pos_x: 160, pos_y: 230 },
            { tipo: "estanteria", etiqueta: "Pasillo 3", pos_x: 160, pos_y: 350 },
            { tipo: "nevera", etiqueta: "Refrigerados", pos_x: 570, pos_y: 110 },
            { tipo: "caja", etiqueta: "Caja 1", pos_x: 710, pos_y: 530 },
            { tipo: "caja", etiqueta: "Caja 2", pos_x: 810, pos_y: 530 },
            { tipo: "caja", etiqueta: "Caja 3", pos_x: 710, pos_y: 610 }
        ]
    };

    const root = document.getElementById("editor-app");
    const container = document.getElementById("lienzo-konva");
    const storeId = Number(root?.dataset.supermercadoId);
    const keyPrefix = `supermaps:${Number.isInteger(storeId) && storeId > 0 ? storeId : 0}`;
    const settingsKey = `${keyPrefix}:appearance`;
    const draftKey = `${keyPrefix}:draft`;
    const colorsKey = `${keyPrefix}:element-colors`;
    const $ = (id) => document.getElementById(id);
    const status = $("estado-cambios");
    const toast = $("estado-toast");

    if (typeof Konva === "undefined") {
        status.textContent = "No se pudo cargar Konva.js.";
        status.classList.add("is-pending");
        return;
    }

    const stage = new Konva.Stage({
        container,
        width: ANCHO_LIENZO,
        height: ALTO_LIENZO
    });
    const gridLayer = new Konva.Layer({ listening: false });
    const elementLayer = new Konva.Layer();
    const guideLayer = new Konva.Layer({ listening: false });
    const gridGroup = new Konva.Group({ listening: false });
    const guideGroup = new Konva.Group({ listening: false });
    const world = new Konva.Group();
    const transformer = new Konva.Transformer({
        rotateEnabled: true,
        rotationSnaps: [0, 90, 180, 270],
        rotationSnapTolerance: 6,
        enabledAnchors: ["top-left", "top-right", "bottom-left", "bottom-right"],
        borderStroke: "#2563eb",
        anchorStroke: "#2563eb",
        anchorFill: "#ffffff",
        anchorSize: 9,
        padding: 2
    });
    gridLayer.add(gridGroup);
    elementLayer.add(world, transformer);
    guideLayer.add(guideGroup);
    stage.add(gridLayer, elementLayer, guideLayer);

    const inspector = {
        empty: $("inspector-vacio"),
        content: $("inspector-contenido"),
        label: $("input-etiqueta"),
        type: $("select-tipo"),
        color: $("input-color-elemento"),
        x: $("input-pos-x"),
        y: $("input-pos-y"),
        width: $("input-ancho"),
        height: $("input-alto"),
        rotation: $("input-rotacion"),
        rotationSlider: $("slider-rotacion")
    };

    let selected = [];
    let gridSize = 20;
    let gridVisible = true;
    let snapToElements = true;
    let aisleStyle = "solid";
    let borderWidth = 2;
    let zoom = 1;
    let pan = { x: 0, y: 0 };
    let panMode = false;
    let spaceDown = false;
    let panGesture = null;
    let history = [];
    let historyIndex = -1;
    let savedSnapshot = { elementos: [], colores: [] };
    let saveTimer = null;
    let historyTimer = null;
    let toastTimer = null;
    let localDraft = null;
    let elementColors = loadElementColors();
    let appearance = loadAppearance();

    function loadAppearance() {
        try {
            const value = JSON.parse(localStorage.getItem(settingsKey) || "{}");
            return value && typeof value === "object" ? value : {};
        } catch {
            return {};
        }
    }

    function loadElementColors() {
        try {
            const value = JSON.parse(localStorage.getItem(colorsKey) || "{}");
            return value && typeof value === "object" ? value : {};
        } catch {
            return {};
        }
    }

    function guardarApariencia() {
        try {
            localStorage.setItem(settingsKey, JSON.stringify(appearance));
        } catch {
            mostrarToast("No se pudieron guardar las preferencias de marca en este dispositivo.", "error");
        }
    }

    function aplicarApariencia() {
        const color = /^#[0-9a-f]{6}$/i.test(appearance.colorMarca || "")
            ? appearance.colorMarca
            : "#2563eb";
        document.documentElement.style.setProperty("--color-brand", color);
        document.documentElement.style.setProperty("--color-brand-hover", color);
        document.documentElement.dataset.theme = appearance.theme === "dark" ? "dark" : "light";
        $("btn-tema").textContent = appearance.theme === "dark" ? "Tema claro" : "Tema oscuro";
        $("input-color-marca").value = color;
        $("selector-estilo-pasillos").value = appearance.aisleStyle === "dotted" ? "dotted" : "solid";
        $("input-grosor-borde").value = String(Math.max(1, Math.min(5, Number(appearance.borderWidth) || 2)));
        $("valor-grosor-borde").value = `${$("input-grosor-borde").value} px`;
        $("selector-cuadricula").value = ["0", "10", "20", "40"].includes(String(appearance.gridSize))
            ? String(appearance.gridSize)
            : "20";
        $("check-cuadricula").checked = appearance.gridVisible !== false;
        $("check-guias").checked = appearance.snapToElements !== false;
        gridSize = Number($("selector-cuadricula").value);
        gridVisible = $("check-cuadricula").checked;
        snapToElements = $("check-guias").checked;
        aisleStyle = $("selector-estilo-pasillos").value;
        borderWidth = Number($("input-grosor-borde").value);
        dibujarCuadricula();
    }

    function mostrarToast(mensaje, tipo = "info") {
        toast.textContent = mensaje;
        toast.dataset.kind = tipo;
        toast.hidden = false;
        window.clearTimeout(toastTimer);
        toastTimer = window.setTimeout(() => {
            toast.hidden = true;
        }, 4200);
    }

    function valorSeguro(valor, defecto, minimo, maximo) {
        const numero = Number(valor);
        if (!Number.isFinite(numero)) return defecto;
        return Math.max(minimo, Math.min(maximo, Math.round(numero)));
    }

    function normalizarElemento(datos) {
        if (!datos || typeof datos !== "object" || Array.isArray(datos)) {
            throw new Error("Cada elemento importado debe ser un objeto.");
        }
        const tipo = Object.hasOwn(estilosTipo, datos.tipo) ? datos.tipo : "estanteria";
        const estilo = estilosTipo[tipo];
        const id = Number(datos.id_elemento);
        const etiqueta = typeof datos.etiqueta === "string" ? datos.etiqueta.trim().slice(0, 80) : estilo.nombre;
        return {
            id_elemento: Number.isInteger(id) && id > 0 ? id : null,
            tipo,
            etiqueta: etiqueta || estilo.nombre,
            pos_x: valorSeguro(datos.pos_x, 100, 0, ANCHO_LIENZO),
            pos_y: valorSeguro(datos.pos_y, 100, 0, ALTO_LIENZO),
            ancho: valorSeguro(datos.ancho, estilo.ancho, 20, ANCHO_LIENZO),
            alto: valorSeguro(datos.alto, estilo.alto, 20, ALTO_LIENZO),
            rotacion: ((valorSeguro(datos.rotacion, 0, -3600, 3600) % 360) + 360) % 360
        };
    }

    function snapshotActual() {
        const grupos = world.find("Group");
        return {
            elementos: exportarPlanoJSON(),
            colores: grupos.map((grupo) => grupo.getAttr("color") || estilosTipo[grupo.getAttr("tipo")].color)
        };
    }

    function serializar(snapshot) {
        return JSON.stringify(snapshot);
    }

    function actualizarIndicadores() {
        const pendientes = serializar(snapshotActual()) !== serializar(savedSnapshot);
        status.textContent = pendientes ? "Cambios pendientes" : "Todo guardado";
        status.classList.toggle("is-pending", pendientes);
        status.classList.toggle("is-saved", !pendientes);
        $("btn-deshacer").disabled = historyIndex <= 0;
        $("btn-rehacer").disabled = historyIndex < 0 || historyIndex >= history.length - 1;
    }

    function guardarBorradorLocal() {
        const snapshot = snapshotActual();
        if (serializar(snapshot) === serializar(savedSnapshot)) {
            try {
                localStorage.removeItem(draftKey);
            } catch {
                mostrarToast("No se pudo borrar un borrador local ya sincronizado.", "error");
            }
            $("btn-restaurar-borrador").hidden = true;
            $("texto-borrador").textContent = "No hay cambios locales pendientes.";
            return;
        }
        const borrador = {
            version: 1,
            actualizado: new Date().toISOString(),
            snapshot
        };
        try {
            localStorage.setItem(draftKey, JSON.stringify(borrador));
            $("texto-borrador").textContent = `Borrador local actualizado ${new Date(borrador.actualizado).toLocaleTimeString("es-ES", { hour: "2-digit", minute: "2-digit" })}.`;
            $("btn-restaurar-borrador").hidden = false;
        } catch {
            mostrarToast("No se pudo guardar el borrador local. Exporta el JSON para conservar los cambios.", "error");
        }
    }

    function programarBorrador() {
        window.clearTimeout(saveTimer);
        saveTimer = window.setTimeout(guardarBorradorLocal, 350);
    }

    function recordarCambio(inmediato = false) {
        const snapshot = snapshotActual();
        if (historyIndex >= 0 && serializar(history[historyIndex]) === serializar(snapshot)) {
            actualizarIndicadores();
            return;
        }
        const registrar = () => {
            history = history.slice(0, historyIndex + 1);
            history.push(snapshot);
            if (history.length > 60) history.shift();
            historyIndex = history.length - 1;
            actualizarIndicadores();
            programarBorrador();
        };
        if (inmediato) {
            window.clearTimeout(historyTimer);
            registrar();
        } else {
            window.clearTimeout(historyTimer);
            historyTimer = window.setTimeout(registrar, 220);
        }
    }

    function sincronizarVista() {
        world.scale({ x: zoom, y: zoom });
        world.position(pan);
        gridGroup.scale({ x: zoom, y: zoom });
        gridGroup.position(pan);
        guideGroup.scale({ x: zoom, y: zoom });
        guideGroup.position(pan);
        $("texto-zoom").textContent = `${Math.round(zoom * 100)} %`;
        elementLayer.batchDraw();
        gridLayer.batchDraw();
        guideLayer.batchDraw();
    }

    function limitarPan() {
        const minX = Math.min(0, ANCHO_LIENZO - ANCHO_LIENZO * zoom);
        const maxX = Math.max(0, ANCHO_LIENZO - ANCHO_LIENZO * zoom);
        const minY = Math.min(0, ALTO_LIENZO - ALTO_LIENZO * zoom);
        const maxY = Math.max(0, ALTO_LIENZO - ALTO_LIENZO * zoom);
        pan.x = Math.max(minX, Math.min(maxX, pan.x));
        pan.y = Math.max(minY, Math.min(maxY, pan.y));
    }

    function dibujarCuadricula() {
        gridGroup.destroyChildren();
        const temaOscuro = document.documentElement.dataset.theme === "dark";
        const trazo = temaOscuro ? "#364155" : "#e4e9f1";
        gridGroup.add(new Konva.Rect({
            x: 0,
            y: 0,
            width: ANCHO_LIENZO,
            height: ALTO_LIENZO,
            fill: temaOscuro ? "#171d2b" : "#ffffff",
            stroke: trazo,
            strokeWidth: 1 / zoom,
            listening: false
        }));
        if (gridVisible && gridSize > 0) {
            for (let x = gridSize; x < ANCHO_LIENZO; x += gridSize) {
                gridGroup.add(new Konva.Line({
                    points: [x, 0, x, ALTO_LIENZO],
                    stroke: trazo,
                    strokeWidth: 0.7 / zoom,
                    dash: aisleStyle === "dotted" ? [2 / zoom, 5 / zoom] : [],
                    listening: false
                }));
            }
            for (let y = gridSize; y < ALTO_LIENZO; y += gridSize) {
                gridGroup.add(new Konva.Line({
                    points: [0, y, ANCHO_LIENZO, y],
                    stroke: trazo,
                    strokeWidth: 0.7 / zoom,
                    dash: aisleStyle === "dotted" ? [2 / zoom, 5 / zoom] : [],
                    listening: false
                }));
            }
        }
        gridLayer.batchDraw();
    }

    function colorDeElemento(datos) {
        const id = datos.id_elemento;
        const color = id !== null && id !== undefined ? elementColors[String(id)] : null;
        if (/^#[0-9a-f]{6}$/i.test(color || "")) {
            return color;
        }
        return estilosTipo[datos.tipo].color;
    }

    function crearElemento(datos, colorPersonalizado = undefined) {
        const normalizado = normalizarElemento(datos);
        const estilo = estilosTipo[normalizado.tipo];
        const ancho = normalizado.ancho;
        const alto = normalizado.alto;
        const color = /^#[0-9a-f]{6}$/i.test(colorPersonalizado || "")
            ? colorPersonalizado
            : colorPersonalizado === undefined
                ? colorDeElemento(normalizado)
                : estilo.color;
        const grupo = new Konva.Group({
            x: normalizado.pos_x,
            y: normalizado.pos_y,
            rotation: normalizado.rotacion,
            draggable: !panMode && !spaceDown
        });
        grupo.setAttr("id_elemento", normalizado.id_elemento);
        grupo.setAttr("tipo", normalizado.tipo);
        grupo.setAttr("etiqueta", normalizado.etiqueta);
        grupo.setAttr("color", color);

        const rect = new Konva.Rect({
            width: ancho,
            height: alto,
            fill: color,
            stroke: "#172033",
            strokeWidth: borderWidth,
            cornerRadius: normalizado.tipo === "pasillo_info" ? 14 : 6,
            opacity: 0.92
        });
        const texto = new Konva.Text({
            text: normalizado.etiqueta,
            width: ancho,
            height: alto,
            align: "center",
            verticalAlign: "middle",
            fill: "#ffffff",
            fontSize: Math.min(14, Math.max(10, Math.round(alto / 4))),
            fontStyle: "bold",
            padding: 6,
            listening: false
        });
        grupo.add(rect, texto);
        grupo.on("click tap", (evento) => {
            evento.cancelBubble = true;
            seleccionarGrupo(grupo, Boolean(evento.evt?.shiftKey));
        });
        grupo.on("dragmove", () => {
            ajustarDuranteArrastre(grupo);
            actualizarInspector();
        });
        grupo.on("dragend", () => {
            limpiarGuias();
            limitarElemento(grupo);
            actualizarInspector();
            recordarCambio(true);
        });
        world.add(grupo);
        limitarElemento(grupo);
        transformer.moveToTop();
        elementLayer.batchDraw();
        return grupo;
    }

    function limitarElemento(grupo) {
        let rect = grupo.getClientRect({ relativeTo: world });
        if (rect.width > ANCHO_LIENZO || rect.height > ALTO_LIENZO) {
            const factor = Math.min(ANCHO_LIENZO / rect.width, ALTO_LIENZO / rect.height);
            const forma = grupo.findOne("Rect");
            const texto = grupo.findOne("Text");
            forma.size({
                width: Math.max(20, Math.floor(forma.width() * factor)),
                height: Math.max(20, Math.floor(forma.height() * factor))
            });
            texto.size({ width: forma.width(), height: forma.height() });
            rect = grupo.getClientRect({ relativeTo: world });
        }
        let deltaX = 0;
        let deltaY = 0;
        if (rect.x < 0) deltaX = -rect.x;
        else if (rect.x + rect.width > ANCHO_LIENZO) deltaX = ANCHO_LIENZO - rect.x - rect.width;
        if (rect.y < 0) deltaY = -rect.y;
        else if (rect.y + rect.height > ALTO_LIENZO) deltaY = ALTO_LIENZO - rect.y - rect.height;
        if (deltaX || deltaY) grupo.position({ x: grupo.x() + deltaX, y: grupo.y() + deltaY });
    }

    function ajustarCuadricula(valor) {
        return gridSize > 0 ? Math.round(valor / gridSize) * gridSize : valor;
    }

    function limpiarGuias() {
        guideGroup.destroyChildren();
        guideLayer.batchDraw();
    }

    function mostrarGuias(x, y) {
        guideGroup.destroyChildren();
        const color = getComputedStyle(document.documentElement).getPropertyValue("--color-brand").trim() || "#2563eb";
        if (x !== null) {
            guideGroup.add(new Konva.Line({
                points: [x, 0, x, ALTO_LIENZO],
                stroke: color,
                strokeWidth: 1 / zoom,
                dash: [5 / zoom, 5 / zoom],
                listening: false
            }));
        }
        if (y !== null) {
            guideGroup.add(new Konva.Line({
                points: [0, y, ANCHO_LIENZO, y],
                stroke: color,
                strokeWidth: 1 / zoom,
                dash: [5 / zoom, 5 / zoom],
                listening: false
            }));
        }
        guideLayer.batchDraw();
    }

    function ajustarDuranteArrastre(grupo) {
        let xAlinear = null;
        let yAlinear = null;
        const limite = 8 / zoom;
        grupo.position({ x: ajustarCuadricula(grupo.x()), y: ajustarCuadricula(grupo.y()) });

        if (snapToElements) {
            const propio = grupo.getClientRect({ relativeTo: world });
            const puntosX = [propio.x, propio.x + propio.width / 2, propio.x + propio.width];
            const puntosY = [propio.y, propio.y + propio.height / 2, propio.y + propio.height];
            let mejorX = limite + 1;
            let mejorY = limite + 1;
            let correccionX = 0;
            let correccionY = 0;

            world.find("Group").forEach((otro) => {
                if (otro === grupo) return;
                const rect = otro.getClientRect({ relativeTo: world });
                const otrosX = [rect.x, rect.x + rect.width / 2, rect.x + rect.width];
                const otrosY = [rect.y, rect.y + rect.height / 2, rect.y + rect.height];
                for (const propioX of puntosX) {
                    for (const otroX of otrosX) {
                        const distancia = otroX - propioX;
                        if (Math.abs(distancia) < mejorX) {
                            mejorX = Math.abs(distancia);
                            xAlinear = otroX;
                            correccionX = distancia;
                        }
                    }
                }
                for (const propioY of puntosY) {
                    for (const otroY of otrosY) {
                        const distancia = otroY - propioY;
                        if (Math.abs(distancia) < mejorY) {
                            mejorY = Math.abs(distancia);
                            yAlinear = otroY;
                            correccionY = distancia;
                        }
                    }
                }
            });
            grupo.position({ x: grupo.x() + correccionX, y: grupo.y() + correccionY });
        }

        limitarElemento(grupo);
        mostrarGuias(xAlinear !== null && snapToElements ? xAlinear : null, yAlinear !== null && snapToElements ? yAlinear : null);
        elementLayer.batchDraw();
    }

    function seleccionarGrupo(grupo, agregar = false) {
        if (!grupo) {
            selected = [];
        } else if (agregar) {
            selected = selected.includes(grupo)
                ? selected.filter((item) => item !== grupo)
                : [...selected, grupo];
        } else {
            selected = [grupo];
        }
        transformer.nodes(selected);
        const unico = selected.length === 1;
        inspector.empty.hidden = selected.length > 0;
        $("inspector-multiple").hidden = selected.length < 2;
        inspector.content.hidden = !unico;
        if (selected.length > 1) {
            $("texto-seleccion-multiple").textContent = `${selected.length} elementos seleccionados. Puedes moverlos juntos o eliminarlos.`;
        }
        $("estado-seleccion").textContent = selected.length === 0
            ? "Sin selección"
            : selected.length === 1
                ? selected[0].getAttr("etiqueta")
                : `${selected.length} elementos seleccionados`;
        if (unico) actualizarInspector();
        elementLayer.batchDraw();
    }

    function actualizarInspector() {
        if (selected.length !== 1) return;
        const grupo = selected[0];
        const rect = grupo.findOne("Rect");
        inspector.label.value = grupo.getAttr("etiqueta");
        inspector.type.value = grupo.getAttr("tipo");
        inspector.color.value = grupo.getAttr("color");
        inspector.x.value = Math.round(grupo.x());
        inspector.y.value = Math.round(grupo.y());
        inspector.width.value = Math.round(rect.width());
        inspector.height.value = Math.round(rect.height());
        inspector.rotation.value = ((Math.round(grupo.rotation()) % 360) + 360) % 360;
        inspector.rotationSlider.value = inspector.rotation.value;
    }

    function setTipo(grupo, tipo) {
        if (!Object.hasOwn(estilosTipo, tipo)) return;
        const estilo = estilosTipo[tipo];
        const rect = grupo.findOne("Rect");
        const texto = grupo.findOne("Text");
        grupo.setAttr("tipo", tipo);
        grupo.setAttr("color", estilo.color);
        grupo.setAttr("etiqueta", grupo.getAttr("etiqueta") || estilo.nombre);
        rect.fill(estilo.color);
        rect.cornerRadius(tipo === "pasillo_info" ? 14 : 6);
        texto.text(grupo.getAttr("etiqueta"));
        actualizarInspector();
        elementLayer.batchDraw();
    }

    function aplicarGeometria(grupo) {
        const rect = grupo.findOne("Rect");
        const texto = grupo.findOne("Text");
        const width = valorSeguro(inspector.width.value, rect.width(), 20, ANCHO_LIENZO);
        const height = valorSeguro(inspector.height.value, rect.height(), 20, ALTO_LIENZO);
        rect.size({ width, height });
        texto.size({ width, height });
        grupo.position({
            x: valorSeguro(inspector.x.value, grupo.x(), 0, ANCHO_LIENZO),
            y: valorSeguro(inspector.y.value, grupo.y(), 0, ALTO_LIENZO)
        });
        grupo.rotation(((valorSeguro(inspector.rotation.value, grupo.rotation(), -360, 360) % 360) + 360) % 360);
        limitarElemento(grupo);
        actualizarInspector();
        elementLayer.batchDraw();
        recordarCambio();
    }

    function consolidarTransformacion() {
        selected.forEach((grupo) => {
            const rect = grupo.findOne("Rect");
            const texto = grupo.findOne("Text");
            const scaleX = grupo.scaleX();
            const scaleY = grupo.scaleY();
            rect.size({
                width: Math.max(20, Math.min(ANCHO_LIENZO, Math.round(rect.width() * scaleX))),
                height: Math.max(20, Math.min(ALTO_LIENZO, Math.round(rect.height() * scaleY)))
            });
            texto.size({ width: rect.width(), height: rect.height() });
            grupo.scale({ x: 1, y: 1 });
            grupo.rotation(((Math.round(grupo.rotation()) % 360) + 360) % 360);
            limitarElemento(grupo);
        });
        actualizarInspector();
        elementLayer.batchDraw();
        recordarCambio(true);
    }

    function setDraggableElementos() {
        world.find("Group").forEach((grupo) => grupo.draggable(!panMode && !spaceDown));
        container.style.cursor = panMode || spaceDown ? "grab" : "default";
        $("btn-modo-pan").setAttribute("aria-pressed", String(panMode));
    }

    function aplicarZoom(nuevoZoom, punto = { x: ANCHO_LIENZO / 2, y: ALTO_LIENZO / 2 }) {
        const escalaAnterior = zoom;
        const puntoMundo = {
            x: (punto.x - pan.x) / escalaAnterior,
            y: (punto.y - pan.y) / escalaAnterior
        };
        zoom = Math.max(0.5, Math.min(2.5, nuevoZoom));
        pan = {
            x: punto.x - puntoMundo.x * zoom,
            y: punto.y - puntoMundo.y * zoom
        };
        limitarPan();
        limpiarGuias();
        dibujarCuadricula();
        sincronizarVista();
    }

    function posicionEvento(evento) {
        const rect = container.getBoundingClientRect();
        return {
            x: ((evento.clientX - rect.left) / rect.width) * ANCHO_LIENZO,
            y: ((evento.clientY - rect.top) / rect.height) * ALTO_LIENZO
        };
    }

    function iniciarPan(evento) {
        if (!panMode && !spaceDown) return;
        evento.preventDefault();
        panGesture = { pointer: posicionEvento(evento), origen: { ...pan } };
        container.style.cursor = "grabbing";
        container.setPointerCapture?.(evento.pointerId);
    }

    function moverPan(evento) {
        if (!panGesture) return;
        evento.preventDefault();
        const actual = posicionEvento(evento);
        pan = {
            x: panGesture.origen.x + actual.x - panGesture.pointer.x,
            y: panGesture.origen.y + actual.y - panGesture.pointer.y
        };
        limitarPan();
        sincronizarVista();
    }

    function terminarPan() {
        if (!panGesture) return;
        panGesture = null;
        setDraggableElementos();
    }

    function crearSnapshotDesdeElementos(elementos, colores = []) {
        if (!Array.isArray(elementos) || elementos.length > MAX_ELEMENTOS) {
            throw new Error(`El plano admite hasta ${MAX_ELEMENTOS} elementos.`);
        }
        return {
            elementos: elementos.map(normalizarElemento),
            colores: elementos.map((_, indice) => /^#[0-9a-f]{6}$/i.test(colores[indice] || "") ? colores[indice] : null)
        };
    }

    function aplicarElementoGuardado(grupo, datos) {
        const elemento = normalizarElemento(datos);
        const rect = grupo.findOne("Rect");
        const texto = grupo.findOne("Text");
        grupo.setAttrs({
            id_elemento: elemento.id_elemento,
            tipo: elemento.tipo,
            etiqueta: elemento.etiqueta,
            rotation: elemento.rotacion
        });
        grupo.position({ x: elemento.pos_x, y: elemento.pos_y });
        rect.size({ width: elemento.ancho, height: elemento.alto });
        texto.size({ width: elemento.ancho, height: elemento.alto });
        texto.text(elemento.etiqueta);
        limitarElemento(grupo);
    }

    function reemplazarPlano(snapshot) {
        selected = [];
        transformer.nodes([]);
        world.destroyChildren();
        snapshot.elementos.forEach((elemento, indice) => {
            crearElemento(elemento, snapshot.colores[indice]);
        });
        actualizarInspector();
        $("inspector-vacio").hidden = false;
        $("inspector-contenido").hidden = true;
        $("estado-seleccion").textContent = "Sin selección";
        elementLayer.batchDraw();
    }

    function cargarBorradorLocal() {
        try {
            const guardado = localStorage.getItem(draftKey);
            if (!guardado) return null;
            const borrador = JSON.parse(guardado);
            if (!borrador || borrador.version !== 1 || !borrador.snapshot) return null;
            return crearSnapshotDesdeElementos(borrador.snapshot.elementos, borrador.snapshot.colores || []);
        } catch (error) {
            mostrarToast(`El borrador local no se pudo leer: ${error.message}`, "error");
            return null;
        }
    }

    function actualizarHistorialInicial(snapshot) {
        history = [snapshot];
        historyIndex = 0;
        actualizarIndicadores();
    }

    function aplicarBorrador() {
        if (!localDraft) return;
        reemplazarPlano(localDraft);
        recordarCambio(true);
        $("btn-restaurar-borrador").hidden = true;
        mostrarToast("Borrador local restaurado. Guarda el plano para sincronizarlo con la tienda.");
    }

    async function cargarPlanoInicial() {
        localDraft = cargarBorradorLocal();
        try {
            const response = await fetch("api.php?action=obtener_plano_admin", {
                headers: { "Accept": "application/json" }
            });
            const data = await response.json();
            if (!response.ok || !data.ok || !Array.isArray(data.elementos)) {
                throw new Error(data.mensaje || "No se pudo cargar el plano guardado.");
            }
            if (data.elementos.length > MAX_ELEMENTOS) {
                throw new Error(`El plano admite hasta ${MAX_ELEMENTOS} elementos.`);
            }
            const colores = data.elementos.map((elemento) => elementColors[String(elemento.id_elemento)] || null);
            const snapshot = crearSnapshotDesdeElementos(data.elementos, colores);
            reemplazarPlano(snapshot);
            savedSnapshot = snapshot;
            actualizarHistorialInicial(snapshot);
            status.textContent = "Plano cargado";
            if (localDraft && serializar(localDraft) !== serializar(snapshot)) {
                $("btn-restaurar-borrador").hidden = false;
                $("texto-borrador").textContent = "Hay cambios locales no sincronizados.";
            } else {
                $("btn-restaurar-borrador").hidden = true;
                $("texto-borrador").textContent = "No hay cambios locales pendientes.";
            }
        } catch (error) {
            if (localDraft) {
                savedSnapshot = { elementos: [], colores: [] };
                reemplazarPlano(localDraft);
                actualizarHistorialInicial(savedSnapshot);
                recordarCambio(true);
                $("btn-restaurar-borrador").hidden = true;
                mostrarToast("Sin conexión con el servidor: se restauró el borrador local.", "error");
            } else {
                savedSnapshot = { elementos: [], colores: [] };
                actualizarHistorialInicial(savedSnapshot);
                status.textContent = "No se pudo cargar el plano";
                status.classList.add("is-pending");
                mostrarToast(`${error.message} No se cargaron datos de ejemplo.`, "error");
            }
        }
    }

    function exportarPlanoJSON() {
        return world.find("Group").map((grupo) => {
            const rect = grupo.findOne("Rect");
            return {
                id_elemento: grupo.getAttr("id_elemento"),
                tipo: grupo.getAttr("tipo"),
                etiqueta: grupo.getAttr("etiqueta"),
                pos_x: Math.round(grupo.x()),
                pos_y: Math.round(grupo.y()),
                ancho: Math.round(rect.width()),
                alto: Math.round(rect.height()),
                rotacion: ((Math.round(grupo.rotation()) % 360) + 360) % 360
            };
        });
    }

    function actualizarColoresPersistidos() {
        const colores = {};
        world.find("Group").forEach((grupo) => {
            const id = grupo.getAttr("id_elemento");
            if (id !== null && id !== undefined) colores[String(id)] = grupo.getAttr("color");
        });
        elementColors = colores;
        try {
            localStorage.setItem(colorsKey, JSON.stringify(elementColors));
        } catch {
            mostrarToast("El plano se guardó, pero no se conservaron los colores personalizados localmente.", "error");
        }
    }

    async function guardarPlano() {
        const elementos = exportarPlanoJSON();
        $("btn-guardar-plano").disabled = true;
        status.textContent = "Guardando plano...";
        status.classList.remove("is-saved");
        try {
            const response = await fetch("api.php?action=guardar_plano", {
                method: "POST",
                headers: {
                    "Accept": "application/json",
                    "Content-Type": "application/json"
                },
                body: JSON.stringify({ elementos })
            });
            const data = await response.json();
            if (!response.ok || !data.ok) {
                throw new Error(data.mensaje || "No se pudo guardar el plano.");
            }
            const grupos = world.find("Group");
            if (!Array.isArray(data.elementos) || data.elementos.length !== grupos.length) {
                throw new Error("El servidor guardó el plano, pero devolvió una respuesta incompleta.");
            }
            grupos.forEach((grupo, indice) => aplicarElementoGuardado(grupo, data.elementos[indice]));
            actualizarColoresPersistidos();
            savedSnapshot = snapshotActual();
            history[historyIndex] = savedSnapshot;
            try {
                localStorage.removeItem(draftKey);
            } catch {
                mostrarToast("El plano se guardó, pero no se pudo borrar el borrador local.", "error");
            }
            $("btn-restaurar-borrador").hidden = true;
            $("texto-borrador").textContent = "No hay cambios locales pendientes.";
            actualizarIndicadores();
            mostrarToast("Plano guardado correctamente en la tienda.");
        } catch (error) {
            status.textContent = "Cambios pendientes";
            status.classList.add("is-pending");
            mostrarToast(`${error.message} El borrador local se conserva.`, "error");
        } finally {
            $("btn-guardar-plano").disabled = false;
        }
    }

    function eliminarSeleccion() {
        if (selected.length === 0) return;
        selected.forEach((grupo) => grupo.destroy());
        seleccionarGrupo(null);
        recordarCambio(true);
    }

    function duplicarSeleccion() {
        const copias = selected.map((grupo) => {
            const rect = grupo.findOne("Rect");
            return crearElemento({
                id_elemento: null,
                tipo: grupo.getAttr("tipo"),
                etiqueta: `${grupo.getAttr("etiqueta")} copia`,
                pos_x: grupo.x() + 30,
                pos_y: grupo.y() + 30,
                ancho: rect.width(),
                alto: rect.height(),
                rotacion: grupo.rotation()
            }, grupo.getAttr("color"));
        });
        seleccionarGrupo(copias[0] || null);
        copias.slice(1).forEach((grupo) => seleccionarGrupo(grupo, true));
        recordarCambio(true);
    }

    function aplicarPlantilla() {
        const key = $("selector-plantilla").value;
        const plantilla = plantillas[key];
        if (!plantilla) return;
        if (world.find("Group").length > 0 && !window.confirm("La plantilla sustituirá el contenido actual del plano. ¿Continuar?")) {
            return;
        }
        reemplazarPlano(crearSnapshotDesdeElementos(plantilla));
        seleccionarGrupo(null);
        recordarCambio(true);
        mostrarToast("Plantilla añadida. Revisa la distribución y guarda los cambios.");
    }

    function descargarJSON() {
        const contenido = JSON.stringify(exportarPlanoJSON(), null, 2);
        const url = URL.createObjectURL(new Blob([contenido], { type: "application/json" }));
        const enlace = document.createElement("a");
        enlace.href = url;
        enlace.download = `plano-supermercado-${storeId || "tienda"}.json`;
        enlace.click();
        window.setTimeout(() => URL.revokeObjectURL(url), 1000);
    }

    async function importarJSON(file) {
        if (!file) return;
        try {
            const parsed = JSON.parse(await file.text());
            const elementos = Array.isArray(parsed) ? parsed : parsed?.elementos;
            const snapshot = crearSnapshotDesdeElementos(elementos);
            reemplazarPlano(snapshot);
            seleccionarGrupo(null);
            recordarCambio(true);
            mostrarToast("JSON importado como cambios pendientes. Guarda para sincronizarlo.");
        } catch (error) {
            mostrarToast(`No se pudo importar el archivo: ${error.message}`, "error");
        } finally {
            $("input-importar-json").value = "";
        }
    }

    function deshacer(rehacer = false) {
        const siguiente = historyIndex + (rehacer ? 1 : -1);
        if (siguiente < 0 || siguiente >= history.length) return;
        historyIndex = siguiente;
        reemplazarPlano(history[historyIndex]);
        actualizarIndicadores();
        programarBorrador();
    }

    function aplicarEstiloElemento(grupo) {
        grupo.findOne("Rect").strokeWidth(borderWidth);
    }

    document.querySelectorAll(".btn-add").forEach((boton) => {
        boton.addEventListener("click", () => {
            const tipo = boton.dataset.tipo;
            if (!Object.hasOwn(estilosTipo, tipo)) return;
            const indice = world.find("Group").length;
            const estilo = estilosTipo[tipo];
            const grupo = crearElemento({
                tipo,
                etiqueta: estilo.nombre,
                pos_x: 50 + (indice % 5) * 145,
                pos_y: 50 + (Math.floor(indice / 5) % 5) * 105
            });
            seleccionarGrupo(grupo);
            recordarCambio(true);
        });
    });

    $("input-etiqueta").addEventListener("input", () => {
        if (selected.length !== 1) return;
        const grupo = selected[0];
        grupo.setAttr("etiqueta", inspector.label.value.slice(0, 80));
        grupo.findOne("Text").text(grupo.getAttr("etiqueta"));
        $("estado-seleccion").textContent = grupo.getAttr("etiqueta");
        elementLayer.batchDraw();
        recordarCambio();
    });

    $("select-tipo").addEventListener("change", () => {
        if (selected.length !== 1) return;
        setTipo(selected[0], inspector.type.value);
        recordarCambio(true);
    });

    $("input-color-elemento").addEventListener("input", () => {
        if (selected.length !== 1) return;
        const grupo = selected[0];
        grupo.setAttr("color", inspector.color.value);
        grupo.findOne("Rect").fill(inspector.color.value);
        elementLayer.batchDraw();
        recordarCambio();
    });

    ["input-pos-x", "input-pos-y", "input-ancho", "input-alto", "input-rotacion"].forEach((id) => {
        $(id).addEventListener("input", () => {
            if (selected.length === 1) aplicarGeometria(selected[0]);
        });
    });
    $("slider-rotacion").addEventListener("input", () => {
        if (selected.length !== 1) return;
        inspector.rotation.value = $("slider-rotacion").value;
        aplicarGeometria(selected[0]);
    });

    $("btn-eliminar").addEventListener("click", eliminarSeleccion);
    $("btn-eliminar-multiple").addEventListener("click", eliminarSeleccion);
    $("btn-duplicar").addEventListener("click", duplicarSeleccion);
    $("btn-frente").addEventListener("click", () => {
        selected.forEach((grupo) => grupo.moveToTop());
        transformer.moveToTop();
        recordarCambio(true);
    });
    $("btn-fondo").addEventListener("click", () => {
        [...selected].reverse().forEach((grupo) => grupo.moveToBottom());
        transformer.moveToTop();
        recordarCambio(true);
    });
    $("btn-aplicar-plantilla").addEventListener("click", aplicarPlantilla);
    $("btn-guardar-plano").addEventListener("click", guardarPlano);
    $("btn-exportar").addEventListener("click", descargarJSON);
    $("input-importar-json").addEventListener("change", (evento) => importarJSON(evento.target.files?.[0]));
    $("btn-restaurar-borrador").addEventListener("click", aplicarBorrador);
    $("btn-deshacer").addEventListener("click", () => deshacer(false));
    $("btn-rehacer").addEventListener("click", () => deshacer(true));

    $("selector-cuadricula").addEventListener("change", () => {
        gridSize = Number($("selector-cuadricula").value);
        appearance.gridSize = gridSize;
        guardarApariencia();
        dibujarCuadricula();
    });
    $("check-cuadricula").addEventListener("change", () => {
        gridVisible = $("check-cuadricula").checked;
        appearance.gridVisible = gridVisible;
        guardarApariencia();
        dibujarCuadricula();
    });
    $("check-guias").addEventListener("change", () => {
        snapToElements = $("check-guias").checked;
        appearance.snapToElements = snapToElements;
        guardarApariencia();
    });
    $("input-color-marca").addEventListener("input", () => {
        appearance.colorMarca = $("input-color-marca").value;
        aplicarApariencia();
        guardarApariencia();
    });
    $("selector-estilo-pasillos").addEventListener("change", () => {
        aisleStyle = $("selector-estilo-pasillos").value;
        appearance.aisleStyle = aisleStyle;
        guardarApariencia();
        dibujarCuadricula();
    });
    $("input-grosor-borde").addEventListener("input", () => {
        borderWidth = Number($("input-grosor-borde").value);
        appearance.borderWidth = borderWidth;
        $("valor-grosor-borde").value = `${borderWidth} px`;
        world.find("Group").forEach(aplicarEstiloElemento);
        elementLayer.batchDraw();
        guardarApariencia();
    });
    $("input-grosor-borde").addEventListener("change", () => recordarCambio(true));
    $("btn-tema").addEventListener("click", () => {
        appearance.theme = document.documentElement.dataset.theme === "dark" ? "light" : "dark";
        aplicarApariencia();
        guardarApariencia();
        dibujarCuadricula();
    });

    $("btn-modo-pan").addEventListener("click", () => {
        panMode = !panMode;
        setDraggableElementos();
    });
    $("btn-zoom-mas").addEventListener("click", () => aplicarZoom(zoom * 1.2));
    $("btn-zoom-menos").addEventListener("click", () => aplicarZoom(zoom / 1.2));
    $("btn-resetear-vista").addEventListener("click", () => {
        zoom = 1;
        pan = { x: 0, y: 0 };
        dibujarCuadricula();
        sincronizarVista();
    });

    container.addEventListener("pointerdown", iniciarPan);
    container.addEventListener("pointermove", moverPan);
    container.addEventListener("pointerup", terminarPan);
    container.addEventListener("pointercancel", terminarPan);
    stage.on("wheel", (evento) => {
        evento.evt.preventDefault();
        const puntero = stage.getPointerPosition();
        if (!puntero) return;
        aplicarZoom(zoom * (evento.evt.deltaY > 0 ? 0.9 : 1.1), puntero);
    });
    stage.on("click tap", (evento) => {
        if (evento.target === stage) seleccionarGrupo(null);
    });
    stage.on("mousemove", () => {
        const punto = world.getRelativePointerPosition();
        if (punto) {
            $("estado-seleccion").dataset.coordenadas = `${Math.round(punto.x)},${Math.round(punto.y)}`;
        }
    });
    transformer.on("transformend", consolidarTransformacion);

    document.addEventListener("keydown", (evento) => {
        const elemento = evento.target;
        const esCampo = elemento instanceof HTMLElement
            && (["INPUT", "TEXTAREA", "SELECT"].includes(elemento.tagName) || elemento.isContentEditable);
        if ((evento.ctrlKey || evento.metaKey) && evento.key.toLowerCase() === "z" && !esCampo) {
            evento.preventDefault();
            deshacer(evento.shiftKey);
            return;
        }
        if ((evento.ctrlKey || evento.metaKey) && evento.key.toLowerCase() === "y" && !esCampo) {
            evento.preventDefault();
            deshacer(true);
            return;
        }
        if (evento.code === "Space" && !esCampo) {
            evento.preventDefault();
            spaceDown = true;
            setDraggableElementos();
        } else if ((evento.key === "Delete" || evento.key === "Backspace") && !esCampo) {
            evento.preventDefault();
            eliminarSeleccion();
        }
    });
    document.addEventListener("keyup", (evento) => {
        if (evento.code === "Space") {
            spaceDown = false;
            setDraggableElementos();
        }
    });
    window.addEventListener("blur", () => {
        spaceDown = false;
        terminarPan();
    });

    aplicarApariencia();
    sincronizarVista();
    cargarPlanoInicial();
});
