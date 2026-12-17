# Yaniel CMS

Portal web MVC en PHP para un reino **World of Warcraft: Wrath of the Lich King 3.3.5a** basado en AzerothCore.

## Módulos
- Inicio con estado del reino, uptime y temporizador de Conquista del Invierno.
- Registro e inicio de sesión compatibles con SRP6 de AzerothCore.
- Mi cuenta: personajes, cambio de contraseña, historial de compras, canje de códigos y rifas. La recuperación de personajes no forma parte de esta versión.
- Tienda con catálogo, imágenes, compras y entrega mediante SOAP.
- Armería pública con equipo, estadísticas y reputaciones.
- Noticias, reglas, guías bilingües, facciones, rankings y sanciones.
- Panel GM para administrar contenido, tienda, cuentas, rangos, sanciones, códigos y rifas.

## Estructura real del repositorio

El punto de entrada (index.php), el instalador (install.php) y el router (router.php) están en la **raíz del repositorio**. No se utiliza una carpeta www/.

- **app/**: controladores, núcleo, modelos, servicios, soporte y vistas MVC.
- **assets/**: CSS y JavaScript.
- **database/**: migraciones y datos iniciales JSON.
- **storage/**: contenido, registros y copias de seguridad.
- **tests/**: pruebas de humo, cuenta, armería, contenido y Wintergrasp.
- **Img/**: recursos gráficos originales, iconos de razas y clases y recursos de armería. **Conservar esta carpeta y su contenido.**
- **uploads/tienda/**: imágenes subidas para los productos. **Conservar esta carpeta y sus imágenes.**

Los archivos históricos SQL que ya existan en el repositorio deben conservarse. Las migraciones nuevas del CMS se mantienen separadas en database/migrations/.

## Requisitos
- PHP 8.1 o superior.
- MySQL o MariaDB.
- Extensiones PHP: pdo_mysql, gmp, soap, gd, mbstring, fileinfo, json y session.
- Apache con mod_rewrite.
- Permisos de escritura sólo en los directorios que la aplicación necesita, especialmente storage/ y uploads/tienda/.
- Acceso a las bases de datos de AzerothCore: auth, characters, world y la base configurada para la tienda.
- SOAP habilitado y accesible desde el servidor web para las funciones que interactúan con el reino.

## Instalación y actualización
1. Haz una copia de seguridad de los archivos y las bases de datos.
2. Configura las variables de entorno usando .env.example como referencia; guarda las credenciales reales en .env y nunca las publiques.
3. Sube el contenido del proyecto manteniendo la estructura de carpetas de este repositorio.
4. Para una instalación nueva, abre /install.php y configura las conexiones, el servidor y SOAP.
5. Ejecuta sólo las migraciones correspondientes a la versión instalada.
6. Prueba inicio de sesión, armería, tienda, SOAP, sanciones, panel GM y temporizador antes de habilitarlo en producción.

**Precaución SQL:** no importes volcados históricos sobre una base de datos que ya contenga información sin revisar su contenido; pueden incluir instrucciones destructivas como DROP TABLE.

## Temporizador de Conquista del Invierno

El contador lee los estados persistidos por AzerothCore en la tabla worldstates de la base World:
- **entry = 3781**: tiempo restante de la batalla, almacenado en milisegundos.
- **entry = 3801**: indica si la batalla está activa.

Conquista del Invierno debe estar habilitada en la configuración del reino (Wintergrasp.Enable = 1) y el usuario MySQL del CMS necesita permiso de lectura sobre worldstates. El contador refleja los valores del servidor; no reemplaza la configuración ni el sistema de eventos de AzerothCore.

## Seguridad y mantenimiento
- Usa HTTPS y contraseñas robustas.
- Mantén APP_DEBUG=false en producción.
- Usa credenciales MySQL con privilegios mínimos y una cuenta SOAP dedicada.
- No subas .env, contraseñas, tokens ni copias de seguridad.
- Conserva Img/ y uploads/tienda/ al actualizar el código.
- Haz respaldo y prueba los cambios en un entorno de pruebas antes de producción.

## Repositorio
[Yaniel-Dj/Yaniel-cms](https://github.com/Yaniel-Dj/Yaniel-cms)
