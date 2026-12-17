# Yaniel CMS

Portal web para un reino **World of Warcraft: Wrath of the Lich King 3.3.5a**, basado en AzerothCore. El proyecto reúne las funciones públicas del servidor y las herramientas de administración de la comunidad.

## Contenido del portal

La versión MVC preparada para el portal incluye:

- **Inicio y estado del reino:** estado de conexión, uptime y acceso a las secciones principales.
- **Cuentas:** registro e inicio de sesión compatibles con SRP6 de AzerothCore.
- **Mi cuenta:** gestión de personajes, cambio de contraseña, historial de compras, canje de códigos y participación en rifas. La recuperación de personajes no forma parte de esta sección.
- **Tienda:** catálogo de servicios y artículos, compras con oro del personaje y entrega mediante SOAP.
- **Armería:** búsqueda y ficha pública de personajes, equipo, estadísticas y reputaciones.
- **Comunidad:** noticias, reglas, guías de profesiones, facciones, rankings y sanciones públicas.
- **Panel GM:** administración de contenido, artículos de tienda, cuentas, rangos, sanciones, códigos y rifas.
- **Conquista del Invierno:** contador basado en los estados de batalla almacenados por AzerothCore en la base de datos World.

## Estructura del repositorio

El sitio web se aloja dentro de `www/`. El código PHP, las vistas, los estilos, los scripts y los recursos del portal deben mantenerse dentro de esa carpeta.

Se deben conservar los recursos gráficos existentes:

- `www/Img/`: imágenes del portal, iconos de razas y clases, recursos de armería y demás gráficos originales.
- `www/uploads/tienda/`: imágenes cargadas para los productos de la tienda.

Los archivos SQL originales del repositorio también deben conservarse. Las migraciones nuevas del CMS se añaden de forma independiente y no sustituyen los volcados históricos.

## Requisitos técnicos

- PHP 8.1 o superior.
- MySQL o MariaDB.
- Extensiones PHP: `pdo_mysql`, `gmp`, `soap`, `gd`, `mbstring`, `fileinfo` y `json`.
- Apache con `mod_rewrite` y permisos de escritura en los directorios de almacenamiento y carga de imágenes.
- Acceso a las bases de datos de AzerothCore: autenticación, personajes, mundo y tienda.
- SOAP de AzerothCore habilitado y accesible desde el servidor web para las funciones que interactúan con el reino.

## Configuración e instalación

La aplicación MVC incluye un instalador web y un archivo de configuración de entorno. Antes de desplegar:

1. Realiza una copia de seguridad de los archivos del sitio y de las bases de datos.
2. Configura las conexiones MySQL, el host del servidor de juego y SOAP según tu instalación de AzerothCore.
3. Mantén las credenciales privadas fuera del repositorio. No publiques archivos `.env`.
4. Comprueba que el usuario de PHP tenga permisos de escritura únicamente donde la aplicación los necesita.
5. Ejecuta las migraciones previstas para la versión instalada y prueba el portal primero en un entorno de pruebas.
6. Verifica inicio de sesión, tienda, entregas SOAP, sanciones y temporizador de Conquista del Invierno antes de habilitar las funciones en producción.

**Importante:** no importes un volcado SQL histórico sobre una base de datos que ya contenga información sin revisar antes su contenido; algunos volcados pueden incluir instrucciones destructivas como `DROP TABLE`.

## Conquista del Invierno

El temporizador consulta los estados de batalla de AzerothCore en `worldstates`. Para que funcione, Conquista del Invierno debe estar habilitada en la configuración del reino y el usuario de base de datos utilizado por el CMS debe tener permiso de lectura sobre esos estados. El contador depende de los valores que mantenga el propio servidor; no sustituye la configuración ni el sistema de eventos de AzerothCore.

## Seguridad y mantenimiento

- Usa HTTPS y contraseñas robustas.
- Mantén `APP_DEBUG=false` en producción.
- Utiliza credenciales MySQL de privilegios mínimos y una cuenta SOAP dedicada.
- No subas contraseñas, tokens, archivos de entorno ni copias de seguridad al repositorio.
- Conserva copias de seguridad antes de cada actualización y valida los cambios en staging.

## Proyecto

Repositorio: [Yaniel-Dj/Yaniel-cms](https://github.com/Yaniel-Dj/Yaniel-cms)
