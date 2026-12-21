# Log de analisis de SuperMaps

Fecha: 2026-12-21

## Alcance y metodo

Se revisaron los 28 archivos fuente presentes en el repositorio: PHP, JavaScript, CSS, SQL y Markdown. Tambien se ejecutaron las comprobaciones de sintaxis disponibles con PHP 8.2.12 y se probo la conexion local a Apache/MySQL.

Resultados de la revision:

- Todos los archivos PHP pasan `php -l`.
- No hay Node.js disponible en el PATH para ejecutar `node --check`.
- Apache no responde en `http://localhost:80`.
- MySQL no acepta conexiones en `127.0.0.1:3306`.
- El arbol Git estaba limpio antes de crear este informe.

## Resumen ejecutivo

El proyecto tiene una interfaz de editor y visor avanzada, pero todavia no constituye una aplicacion autenticada ni completamente integrada. Los bloqueos principales son:

1. Configuracion incompatible de nombres de base de datos.
2. Sistemas de login, CRUD de productos y controladores incompletos.
3. El front controller permite abrir el editor y el dashboard sin comprobar sesion.
4. Algunas consultas SQL hacen referencia a columnas que no existen en el esquema.
5. La busqueda publica de productos devuelve siempre una lista vacia.

## Hallazgos

### Criticos

#### [C1] Base de datos configurada con dos nombres distintos

- `config/config.php` define `DB_NAME` como `supermarkets_db`.
- `database/supermaps.sql` crea y usa `supermaps_db`.
- El fallback de `config/Database.php` tambien usa `supermarkets_db`.

Al importar el SQL tal como esta, el modelo PDO intentara conectarse a una base inexistente. En una instalacion nueva, las rutas que consultan la BD terminan con `SQLSTATE[HY000] [1049] Unknown database`.

Accion recomendada: elegir un unico nombre y usarlo en los tres puntos.

#### [C2] No existe autenticacion real

- `app/Controllers/AuthController.php` contiene solamente documentacion.
- `app/Controllers/PlanoController.php` posee comprobaciones de sesion, pero no participa en `public/index.php`.
- `public/index.php` abre directamente dashboard y editor con valores de prueba.
- `r=login` no tiene una rama que cargue `app/Views/admin/login.php`; cae en el dashboard.
- Las vistas de login, usuarios, productos y layout estan vacias o son marcadores.

Consecuencia: no hay forma segura de establecer `id_usuario`, `id_supermercado` o `rol`, y el editor puede quedar inutil en API aunque el HTML se muestre.

#### [C3] Contrato SQL y PHP incompatible en ProductoModel

`elementos_plano` no tiene `id_supermercado`, pero `app/Models/ProductoModel.php` usa este join:

- `AND e.id_supermercado = p.id_supermercado`

Las consultas afectadas son:

- `listarPorSupermercado()`
- `buscarPorQrYTexto()`

Esto produce `Unknown column 'e.id_supermercado' in 'on clause'` al ejecutarse. `ProductoModel.php` no esta integrado en el API actual.

#### [C4] La busqueda publica de productos no esta implementada

- `public/api.php?action=buscar_productos` valida QR y texto, pero devuelve `productos: []` sin consultar base de datos.
- El comentario indica que debe delegarse a `ProductoModel::buscarPorQrYTexto()`, pero no carga ni instancia ese modelo.
- `ProductoModel.php` existe, pero no corrige por si solo el fallo de columnas `C3`.

La busqueda anunciada por el flujo funcional no devuelve resultados reales.

### Altos

#### [A1] La ruta publica no protege las vistas administrativas

`public/index.php` no usa `PlanoController`, `AuthController` ni cualquier comprobacion de permisos. Cualquier visitante puede solicitar:

- `public/index.php?r=editor`
- `public/index.php?r=dashboard`

Las vistas usan sesiones o datos de prueba por defecto. Esto falla el control exclusivo para `encargado` descrito en los comentarios.

#### [A2] No hay almacenamiento persistente del color personalizado

- El editor guarda el color de elementos solo en `localStorage`.
- `elementos_plano` no tiene una columna de color en el SQL.
- `PlanoPayload` tampoco acepta ni devuelve `color`.
- El visor publico usa siempre la paleta fija por tipo.

El color personalizado puede verse distinto en otro dispositivo o en el visor publico.

#### [A3] No se limita el numero de elementos al anadir desde la interfaz

El editor impone un maximo conceptual de 500 elementos y el backend lo rechaza, pero los botones "Anadir" no comprueban ese limite antes de crear un elemento. Al superar 500, el siguiente guardado devuelve 400 y conserva el borrador local.

#### [A4] Los controladores de producto y cliente son vacios

- `app/Controllers/ProductoController.php`
- `app/Controllers/ClienteController.php`
- `app/Models/SupermercadoModel.php`
- `app/Models/UsuarioModel.php`
- `app/Controllers/AuthController.php`

La primera de estos tres controladores esta solo documentada; los modelos de supermercado y usuario estan tambien como archivos sin implementacion. Por lo tanto, no hay CRUD operativo de productos ni gestion de supermercados.

#### [A5] No hay proteccion CSRF en el guardado

`public/api.php` exige sesion para `guardar_plano`, pero no valida un token CSRF. Al existir autenticacion real, una pagina externa podria intentar enviar una peticion POST si el navegador mantiene las cookies de la sesion.

### Medios

#### [M1] No hay configuracion explicita de cookies de sesion

El proyecto inicia sesiones con valores PHP por defecto y no configura:

- `session.cookie_httponly`
- `session.cookie_secure`
- `session.cookie_samesite`
- regeneracion de ID tras login

Esto debe corregirse cuando exista el login real.

#### [M2] Las dimensiones no son configurables desde el supermercado

El sistema usa valores fijos de `1000 x 700` en PHP y JavaScript, aunque la tabla `supermercados` contiene `ancho_plano` y `alto_plano`.

Consecuencia: no se aprovecha la configuracion de dimensiones del establecimiento y los calculos pueden divergir si se cambia la BD.

#### [M3] El flujo QR depende de recursos externos

El dashboard carga la libreria QR de jsDelivr y, como respaldo, consulta `api.qrserver.com`. El editor y el visor cargan Konva desde unpkg.

Si no hay internet o la CDN falla:

- El QR puede usar el fallback remoto o mostrar el enlace.
- El editor no se inicia si Konva no carga.
- El visor publico muestra un error claro.

Esto no impide el funcionamiento offline si se incluyen dependencias locales.

#### [M4] El dashboard declara datos vivos aunque no exista sesion

`public/index.php` crea un supermercado de prueba por defecto. El dashboard intenta cargar el resumen desde API, que exige sesion. El codigo muestra datos de enlace del QR aunque no haya sesion real y el mensaje de fallo indica iniciar sesion.

No es un fallo de renderizado, pero crea una falsa expectativa de datos conectados.

#### [M5] Faltan cabeceras de seguridad adicionales

Los endpoints JSON fijan `Content-Type` y `X-Content-Type-Options`, pero no incluyen:

- `Cache-Control: no-store`
- `Referrer-Policy`
- Cabeceras CSP/HSTS a nivel HTML

Las respuestas de productos e identificadores de tienda no deben cachearse innecesariamente.

#### [M6] No se valida la integridad de todos los IDs al guardar

`PlanoPayload` valida tipos, etiquetas y geometria. `PlanoModel` tambien comprueba que los IDs existentes pertenezcan al plano. Sin embargo, no se usa una constraint de unicidad en `planos` para evitar varios planos principales por supermercado.

El modelo elige siempre el plan con menor `id_plano`, mientras el SQL permite varios planos. Si se crean varios publicados, el publicador elige el menor publicado.

### Observaciones menores

1. `ProductoModel::escaparLike()` escapa los comodines, pero MySQL sigue mostrando el ESCAPE como implícito. Para LIKE con backslash, conviene usar `ESCAPE '\\\\'` y probar distintos motores/modos.
2. `PlanoModel::obtenerElementosPorSupermercado()` devuelve el primer plano, sin filtrar por estado publicado.
3. `PlanoModel::guardarElementosPlano()` actualiza `actualizado_en`, pero no fija el plano como publicado.
4. `public/api.php` y `PlanoController.php` tienen dos implementaciones duplicadas de guardar plano.
5. La vista dashboard enlaza `index.php?r=productos`, pero el front controller no reconoce `productos`.
6. `supermaps.sql` usa IDs preestablecidos para elementos y productos. Una base con datos existentes puede tener IDs diferentes y las filas de ejemplo pueden asignarse a elementos incorrectos.
7. La contraseña sembrada no parece ser `1234`; falta verificarla contra el hash real antes de documentarla como credencial de ejemplo.
8. `PlanoPayload` recorta etiquetas, pero `PlanoModel::guardarElementosPlano()` reconfia en valores normalizados. Esta defensa es suficiente mientras la llamada pase por `normalizar()`.
9. La vista cliente no permite buscar productos aunque el API reserve una accion `buscar_productos`.
10. Los layouts `header_publico.php` y `header_admin.php` no estan integrados en las vistas actuales.

## Riesgos de integridad y concurrencia

- El borrado masivo de elementos se ejecuta dentro de una transaccion y elimina los que no aparecen en el payload.
- Si un elemento existe en otro plano, el ID se trata como nuevo y no se modifica.
- Los productos asociados reciben `id_elemento = NULL` al borrar elementos mediante `ON DELETE SET NULL`.
- La actualizacion de elementos usa transaccion, bloqueo del supermercado y bloqueo de planos/elementos.
- No hay un control de version ni ETag para detectar cambios simultaneos entre dos editores.
- La ultima escritura sobre el payload completo puede reemplazar cambios hechos por otra sesion.

## Flujo funcional

### Acceso al panel

1. El navegador solicita `public/index.php`.
2. `index.php` inicia la sesion.
3. Lee `r`: si es `mapa`, carga la vista publica; si es `editor`, carga el editor; cualquier otro valor carga el dashboard.
4. Crea datos de supermercado de prueba si no existen variables de sesion.
5. El dashboard intenta consultar el resumen mediante `api.php?action=obtener_resumen_admin`.

### Editor administrativo

1. El navegador carga `editor_plano.php`.
2. La vista crea el lienzo Konva de `1000 x 700`.
3. `editor-konva.js` lee apariencia y borrador local desde `localStorage`.
4. Solicita `api.php?action=obtener_plano_admin`.
5. `api.php` exige sesion y rol encargado.
6. `PlanoModel::obtenerElementosPorSupermercado()` carga el primer plano del supermercado.
7. El usuario puede crear, mover, rotar, transformar, duplicar, importar o eliminar elementos.
8. Los cambios se conservan temporalmente en borrador local e historial JS.
9. Al guardar, se envia `{ elementos }` por POST.
10. `PlanoPayload::normalizar()` valida los tipos, IDs, etiqueta y geometria.
11. `PlanoModel::guardarElementosPlano()` abre transaccion, crea el plano si no existe, actualiza elementos existentes, inserta nuevos y elimina los ausentes.
12. El API devuelve los elementos normalizados y el JavaScript sincroniza los IDs creados por MySQL.

### Vista publica mediante QR

1. El dashboard construye una URL `index.php?r=mapa&qr=<codigo>`.
2. `mapa_qr.php` coloca el QR en el atributo `data-qr`.
3. `cliente-mapa.js` solicita `api.php?action=plano_publico&qr=<codigo>`.
4. `PlanoModel::obtenerPlanoPublicoPorQr()` busca el supermercado y su primer plano publicado.
5. Obtiene nombre, QR e elementos con coordenadas.
6. El visor crea figuras Konva sin controles de edicion.
7. Si falta QR, Konva o datos publicados, muestra un error en el estado del mapa.

### Borradores e historial

- La apariencia se guarda por tienda en `localStorage`.
- Los cambios pendientes se guardan como borrador tras 350 ms.
- El historial conserva hasta 60 estados.
- Deshacer rehace se limita a ese historial.
- Exportar genera JSON; importar reemplaza temporalmente el plano.
- Solo guardar o restaurar desde servidor sincroniza el estado real.

## Validaciones realizadas

- Sintaxis PHP: todos los archivos PHP revisados pasan.
- Sintaxis JavaScript: pendiente, porque Node.js no esta disponible en el entorno.
- Base de datos: no probada, porque MySQL no esta ejecutandose o no acepta conexion.
- Servidor HTTP: no probado end-to-end, porque Apache no responde en el puerto 80.
- Pruebas unitarias: no existen archivos de pruebas en el repositorio.
- Analisis SQL: realizado por revision estatica de esquema y consultas.

