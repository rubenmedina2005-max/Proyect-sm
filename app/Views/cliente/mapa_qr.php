<?php
/**
 * app/Views/cliente/mapa_qr.php
 * Interfaz móvil del cliente tras escanear el QR: buscador de productos en tiempo real,
 * contenedor del plano interactivo 2D, pin de posición del usuario y tarjeta textual accesible.
 */
?>

<!DOCTYPE html>
<html lang="es">

<head> <!--Cabecera SuperMaps-->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>SuperMaps - Mapa del supermercado</title>

    <link rel="stylesheet" href="/assets/css/cliente.css">
</head>

<body>

    <header>
        <h1>SuperMaps</h1>
        <p>Encuentra tus productos fácilmente</p>
    </header>

    <main> <!--Contenido principal de la página.-->

        <section id="buscador"> <!-- Dividir la página en zonas.-->
            <h2>¿Qué producto buscas?</h2>

            <input  
                type="text"
                id="buscar-producto"
                placeholder="Escribe el nombre del producto:"
            > <!-- escribir el producto.-->
        </section>

        <section id="contenedor-mapa">
            <h2>Mapa del supermercado</h2>

            <div id="mapa"> <!-- espacio del mapa interactivo-->
                Aquí aparecerá el mapa del supermercado.
            </div>
        </section>

        <section id="informacion-ubicacion">
            <h2>Ubicación del producto</h2>

            <p id="resultado-ubicacion"> <!--Mostrará dónde está el producto.-->
                Busca un producto para consultar su ubicación.
            </p>
        </section>
    </main>
    <script src="/assets/js/cliente-mapa.js"></script>
</body>
</html>
