/**
 * public/assets/js/editor-konva.js
 * Motor del editor 2D con Konva.js: creación de figuras (estantería, nevera, caja...),
 * arrastrar con ajuste a cuadrícula, rotar, etiquetar y exportar JSON hacia api.php.
 */
<<<<<<< HEAD
=======
document.addEventListener("DOMContentLoaded", () => {
    const ANCHO_LIENZO = 1000;
    const ALTO_LIENZO = 700;
    const GRID = 20; // Tamaño de celda para imantar elementos

    // Colores por tipo de mueble
    const ESTILOS_TIPO = {
        estanteria: { color: "#3b82f6", nombre: "Estantería", ancho: 180, alto: 60 },
        nevera:     { color: "#06b6d4", nombre: "Nevera",     ancho: 180, alto: 60 },
        caja:       { color: "#f59e0b", nombre: "Caja",       ancho: 90,  alto: 60 },
        entrada:    { color: "#10b981", nombre: "Entrada",    ancho: 120, alto: 40 },
        stand:      { color: "#8b5cf6", nombre: "Stand",      ancho: 100, alto: 100 }
    };

    // 1. Inicializar Stage (lienzo) y Layer (capa)
    const stage = new Konva.Stage({
        container: "lienzo-konva",
        width: ANCHO_LIENZO,
        height: ALTO_LIENZO
    });

    const layer = new Konva.Layer();
    stage.add(layer);

    // 2. Transformer (tiradores para estirar/rotar el seleccionado)
    const transformer = new Konva.Transformer({
        rotateEnabled: true,
        enabledAnchors: ["top-left", "top-right", "bottom-left", "bottom-right"]
    });
    layer.add(transformer);

    let grupoSeleccionado = null;

    // Referencias del DOM
    const inputEtiqueta = document.getElementById("input-etiqueta");
    const btnRotar = document.getElementById("btn-rotar");
    const btnEliminar = document.getElementById("btn-eliminar");
    const btnGuardar = document.getElementById("btn-guardar-plano");
    const estadoGuardado = document.getElementById("estado-guardado");

    // Función para redondear al múltiplo de cuadrícula más cercano
    function ajustarCuadricula(valor) {
        return Math.round(valor / GRID) * GRID;
    }

    // 3. Crear un elemento visual (Rectángulo + Texto dentro de un Group)
    function crearElemento(datos) {
        const estilo = ESTILOS_TIPO[datos.tipo] || ESTILOS_TIPO.estanteria;
        const ancho = Number(datos.ancho) || estilo.ancho;
        const alto = Number(datos.alto) || estilo.alto;

        const grupo = new Konva.Group({
            x: Number(datos.pos_x) || 100,
            y: Number(datos.pos_y) || 100,
            rotation: Number(datos.rotacion) || 0,
            draggable: true
        });

        // Guardamos metadatos personalizados en el grupo para exportarlos luego
        grupo.setAttr("id_elemento", datos.id_elemento || null);
        grupo.setAttr("tipo", datos.tipo);
        grupo.setAttr("etiqueta", datos.etiqueta || estilo.nombre);

        const rect = new Konva.Rect({
            width: ancho,
            height: alto,
            fill: estilo.color,
            stroke: "#1e293b",
            strokeWidth: 2,
            cornerRadius: 4,
            opacity: 0.9
        });

        const texto = new Konva.Text({
            text: grupo.getAttr("etiqueta"),
            width: ancho,
            height: alto,
            align: "center",
            verticalAlign: "middle",
            fill: "#ffffff",
            fontSize: 13,
            fontStyle: "bold",
            padding: 6
        });

        grupo.add(rect);
        grupo.add(texto);

        // Ajuste a cuadrícula mientras se arrastra
        grupo.on("dragmove", () => {
            grupo.position({
                x: ajustarCuadricula(grupo.x()),
                y: ajustarCuadricula(grupo.y())
            });
        });

        // Al redimensionar con el Transformer, consolidamos escala en ancho/alto reales
        grupo.on("transformend", () => {
            const scaleX = grupo.scaleX();
            const scaleY = grupo.scaleY();

            grupo.scaleX(1);
            grupo.scaleY(1);

            const nuevoAncho = Math.max(40, ajustarCuadricula(rect.width() * scaleX));
            const nuevoAlto = Math.max(30, ajustarCuadricula(rect.height() * scaleY));

            rect.width(nuevoAncho);
            rect.height(nuevoAlto);
            texto.width(nuevoAncho);
            texto.height(nuevoAlto);
        });

        // Seleccionar al hacer clic
        grupo.on("click tap", (e) => {
            e.cancelBubble = true; // Evita que el clic llegue al fondo del stage
            seleccionarGrupo(grupo);
        });

        layer.add(grupo);
        transformer.moveToTop();
        layer.draw();
    }

    function seleccionarGrupo(grupo) {
        grupoSeleccionado = grupo;
        if (grupo) {
            transformer.nodes([grupo]);
            inputEtiqueta.disabled = false;
            inputEtiqueta.value = grupo.getAttr("etiqueta");
            btnRotar.disabled = false;
            btnEliminar.disabled = false;
        } else {
            transformer.nodes([]);
            inputEtiqueta.disabled = true;
            inputEtiqueta.value = "";
            btnRotar.disabled = true;
            btnEliminar.disabled = true;
        }
        layer.draw();
    }

    // Deseleccionar al pinchar en zona vacía del lienzo
    stage.on("click tap", (e) => {
        if (e.target === stage) {
            seleccionarGrupo(null);
        }
    });

    // Botones de añadir elemento
    document.querySelectorAll(".btn-add").forEach((boton) => {
        boton.addEventListener("click", () => {
            const tipo = boton.dataset.tipo;
            crearElemento({
                tipo: tipo,
                etiqueta: ESTILOS_TIPO[tipo].nombre,
                pos_x: 100,
                pos_y: 100
            });
        });
    });

    // Editar etiqueta en tiempo real
    inputEtiqueta.addEventListener("input", () => {
        if (!grupoSeleccionado) return;
        const nuevoTexto = inputEtiqueta.value;
        grupoSeleccionado.setAttr("etiqueta", nuevoTexto);
        const nodoTexto = grupoSeleccionado.findOne("Text");
        if (nodoTexto) {
            nodoTexto.text(nuevoTexto);
            layer.draw();
        }
    });

    // Botón rotar 45 grados
    btnRotar.addEventListener("click", () => {
        if (!grupoSeleccionado) return;
        const rotActual = grupoSeleccionado.rotation();
        grupoSeleccionado.rotation((rotActual + 45) % 360);
        layer.draw();
    });

    // Botón eliminar elemento
    btnEliminar.addEventListener("click", () => {
        if (!grupoSeleccionado) return;
        grupoSeleccionado.destroy();
        seleccionarGrupo(null);
    });

    // 4. Serializar todo el lienzo al formato JSON acordado
    function exportarPlanoJSON() {
        const elementos = [];
        layer.find("Group").forEach((grupo) => {
            const rect = grupo.findOne("Rect");
            elementos.push({
                id_elemento: grupo.getAttr("id_elemento"),
                tipo: grupo.getAttr("tipo"),
                etiqueta: grupo.getAttr("etiqueta"),
                pos_x: Math.round(grupo.x()),
                pos_y: Math.round(grupo.y()),
                ancho: Math.round(rect.width()),
                alto: Math.round(rect.height()),
                rotacion: Math.round(grupo.rotation())
            });
        });
        return elementos;
    }

    // Enviar plano al backend (api.php)
    btnGuardar.addEventListener("click", async () => {
        const elementos = exportarPlanoJSON();
        estadoGuardado.textContent = "Guardando plano...";

        try {
            const resp = await fetch("api.php?action=guardar_plano", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ elementos })
            });
            const data = await resp.json();

            if (data.ok) {
                if (Array.isArray(data.elementos)) {
                    layer.find("Group").forEach((grupo, index) => {
                        if (data.elementos[index]) {
                            grupo.setAttr("id_elemento", data.elementos[index].id_elemento);
                        }
                    });
                }
                estadoGuardado.textContent = "Plano guardado correctamente.";
            } else {
                estadoGuardado.textContent = "Error: " + (data.mensaje || "No se pudo guardar");
            }
        } catch (err) {
            console.log("JSON generado listo para enviar:", elementos);
            estadoGuardado.textContent = "Sin conexión con api.php todavía (revisa la consola F12 para ver el JSON).";
        }
    });

    // 5. Cargar plano guardado desde api.php (o cargar demo inicial si api.php aún está vacío)
    async function cargarPlanoInicial() {
        try {
            const resp = await fetch("api.php?action=obtener_plano_admin");
            const data = await resp.json();
            if (data.ok && Array.isArray(data.elementos)) {
                data.elementos.forEach(crearElemento);
                return;
            }
        } catch (e) {
            // Si api.php aún no devuelve nada, cargamos los mismos datos de prueba del SQL
        }

        const demo = [
            { id_elemento: 1, tipo: "entrada", etiqueta: "Entrada Principal", pos_x: 40, pos_y: 600, ancho: 120, alto: 40, rotacion: 0 },
            { id_elemento: 2, tipo: "estanteria", etiqueta: "Estantería 1 - Bebidas", pos_x: 220, pos_y: 140, ancho: 220, alto: 60, rotacion: 0 },
            { id_elemento: 3, tipo: "nevera", etiqueta: "Nevera 1 - Lácteos", pos_x: 220, pos_y: 320, ancho: 220, alto: 60, rotacion: 0 },
            { id_elemento: 4, tipo: "caja", etiqueta: "Caja 1", pos_x: 760, pos_y: 580, ancho: 100, alto: 60, rotacion: 0 }
        ];
        demo.forEach(crearElemento);
    }

    cargarPlanoInicial();
});
>>>>>>> origin/feature-editor-konva
