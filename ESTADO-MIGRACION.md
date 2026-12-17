# Yaniel CMS — estado del paquete MVC

Base examinada: `Yaniel-Dj/Yaniel-cms`, rama `main`, commit `b06a6b65ba261c452f2cba344f100881204c675e`.

## Funciones incluidas en esta versión

- Front controller y router MVC propio, sin Composer ni frameworks.
- Instalador `install.php` que guarda `.env`, comprueba requisitos PHP y conexiones, y permite aplicar migraciones seguras sobre la base de tienda existente.
- Login y registro SRP6; sesiones protegidas y tokens CSRF.
- Tienda con compra, validación de propietario/personaje desconectado, registro de pedido, envío SOAP e intento de reembolso ante fallo de entrega.
- Panel GM para artículos, fotografía con validación del archivo, vista previa, cambio y eliminación de imagen; noticias y reglas ES/EN; cuentas/rango GM; sanciones de cuenta y personaje; códigos de canje; rifas.
- Guías de las 14 profesiones hasta 450 en español e inglés.
- Armería de personaje con equipo, nivel medio de objeto, estadísticas y reputación; búsqueda pública.
- Noticias, reglas, ranking, facciones, sanciones públicas paginadas, cuenta y perfil público por GUID.
- Iconos originales centralizados: avatar de raza/género, icono de clase, emblema de facción y arte de cada ranura de equipo. Las rutas apuntan a la carpeta `Img/` que el usuario ya posee y debe colocar junto a `index.php`.
- Redirecciones de compatibilidad para las rutas PHP antiguas del sitio y las pestañas independientes del panel GM.

## Cambios de reparación en esta versión

- El panel GM abre únicamente la base requerida por la pestaña; los fallos de la base de tienda ya no impiden abrir las pestañas de contenido o moderación.
- La autenticación GM ya no limita `RealmID` a valores fijos; vuelve a consultar el nivel GM al iniciar sesión.
- El JavaScript conserva el botón de envío con nombre/valor para que el panel reciba la acción seleccionada en baneos, rangos, códigos y rifas.
- Las noticias y reglas aceptan alta, edición y eliminación bilingüe, conservando el ID original.
- Los códigos de canje verifican tipo y valor de recompensa, límites de oro y existencia del objeto.
- Los baneos permanentes guardan `unbandate = bandate`, conservan el historial y, en los baneos de cuenta/personaje, intentan expulsar del juego a los personajes conectados mediante SOAP.
- La subida de imágenes valida MIME y dimensiones, redimensiona a JPG y conserva la fotografía anterior si la actualización falla.
- Las migraciones de tienda crean las tablas runtime/códigos/operaciones que faltan sin importar el dump SQL destructivo ni borrar las tablas originales.
- El instalador incluye pruebas de conexión para las cuatro bases y para SOAP con el comando no destructivo `server info`.
- La compatibilidad de semillas repone archivos MVC antiguos vacíos (`[]`) una sola vez y no reemplaza contenido real de GM.

## Límites de verificación

- Se ha pasado `php -l` en los archivos PHP, la prueba local de CSRF/sesión/escape HTML y la validación JSON del contenido.
- El entorno local de empaquetado no tiene `pdo_mysql`, `gmp`, `soap` ni `gd`; no se puede afirmar que el login SRP6, los cobros, el canje, los baneos, SOAP o la subida de imágenes se hayan ejecutado contra AzerothCore real.
- El sitio tiene armería 2D funcional para datos/equipo; el visor 3D no se incluye porque los modelos GLTF y sus texturas no están en el repositorio público de origen.
- Los recursos CSS/imágenes originales completos no están todos en la fuente pública recuperable; la interfaz MVC no es una reproducción píxel a píxel del sitio antiguo.

## Despliegue

Haz backup, reemplaza los archivos MVC anteriores sin sobrescribir `.env`, y ejecuta `install.php` → **Actualizar tablas del CMS**. Prueba en staging antes de cambiar el dominio de producción.
