<?php
/**
 * app/Views/cliente/mapa_qr.php
 * Interfaz móvil del cliente tras escanear el QR: buscador de productos en tiempo real,
 * contenedor del plano interactivo 2D, pin de posición del usuario y tarjeta textual accesible.
 */
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <!-- Cabecera de SuperMaps -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>SuperMaps - Mapa del supermercado</title>

    <!-- Conexión con los estilos CSS -->
    <link rel="stylesheet" href="/assets/css/cliente.css">
</head>

<body>

    <!-- Cabecera principal -->
    <header>
        <h1>SuperMaps</h1>
        <p>Encuentra tus productos fácilmente</p>
    </header>

    <!-- Contenido principal de la página -->
    <main>

        <!-- Buscador de productos -->
        <section id="buscador">
            <h2>¿Qué producto buscas?</h2>

            <label for="buscar-producto">Nombre del producto:</label>

            <input
                type="text"
                id="buscar-producto"
                placeholder="Escribe el nombre del producto..."
                autocomplete="off"
            >
        </section>

        <!-- Apartado del mapa del supermercado -->
        <section id="contenedor-mapa">
            <h2>Mapa del supermercado</h2>

            <div
                id="mapa"
                role="img"
                aria-label="Plano interactivo del supermercado"
            >
                Aquí aparecerá el mapa del supermercado.
            </div>
        </section>

        <!-- Información textual de la ubicación -->
        <section id="informacion-ubicacion">
            <h2>Ubicación del producto</h2>

            <p id="resultado-ubicacion" aria-live="polite">
                Busca un producto para consultar su ubicación.
            </p>
        </section>

    </main>

    <!-- Conexión con el JavaScript del cliente -->
    <script src="/assets/js/cliente-mapa.js"></script>

</body>
</html>

