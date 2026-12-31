# Estado de las mejoras revisadas (rama pruebas)

Estas mejoras se revisaron y adaptaron para la estructura MVC actual de Yaniel CMS. No se han integrado en main.

## Integrado

- Ruleta: controladores en la raíz, configuración en app/Support, vistas en app/Views/roulette, rutas MVC y enlaces en el menú.
- Ruleta: validación de configuración, reserva idempotente, comprobación de personaje desconectado y exclusión de premios de nivel antes de cobrar.
- Ruleta: pruebas estáticas en tests/roulette.php, ejecutadas desde el workflow PHP checks.
- Menú: navegación convertida a botón desplegable; estilos añadidos a assets/css/nav-icons.css y acceso dinámico de jugadores conservado en assets/js/site.js.
- Mapa: ajuste de posiciones de barcos y zepelines integrado al final de assets/js/world-map.js; no se sustituyó el sistema de marcadores ni se borraron las rutas originales.
- Herramientas Windows: scripts movidos a tools/windows, con plantillas de configuración y credenciales locales excluidas de Git. El reinicio programado queda desactivado por defecto.

## Conservado como propuesta, no activado

- docs/propuestas/world-map-vuelos.js conserva los 39 puntos de vuelo de Rasganorte. No se activa porque anteriormente se pidió retirar los iconos y rutas de vuelo por problemas de posición y rendimiento.

## Seguridad y ejecución

- No se han ejecutado scripts PowerShell ni se ha instalado ninguna tarea programada.
- No se han guardado credenciales reales.
- La ruleta necesita que las migraciones existentes del registro de operaciones estén aplicadas en la base shop.
- Las pruebas PHP de integración de ruleta y mapa se ejecutan en GitHub Actions. Un fallo previo del workflow PHP checks fue en la prueba de imágenes de monturas, no en la ruleta ni en el mapa.

## Alcance

Todos los cambios se mantienen en la rama pruebas. La rama main no se ha modificado.
