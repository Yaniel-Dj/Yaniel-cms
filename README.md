# Yaniel CMS MVC

Portal web para reinos **World of Warcraft: Wrath of the Lich King 3.3.5a**, desarrollado en PHP y MySQL con arquitectura MVC propia. El proyecto permite seleccionar **AzerothCore** o **TrinityCore LK** durante la instalación y mantiene separadas las bases de datos del emulador y la base de datos propia del CMS.

> La compatibilidad descrita corresponde a AzerothCore WotLK y TrinityCore LK 3.3.5a. No se declara compatibilidad con TrinityCore Master ni con otras expansiones.

## Características principales

### Cuentas y perfiles
- Registro e inicio de sesión mediante autenticación SRP6 WotLK.
- Panel **Mi cuenta** con seis secciones: perfil, personajes, cambio de contraseña, historial, canje de código y rifa.
- Foto de perfil configurable: admite JPG, PNG, GIF y WEBP como entrada, valida el archivo y guarda una versión JPG cuadrada de 256 × 256 píxeles. Límite de subida: 5 MB.
- El avatar se guarda por cuenta en la base de datos propia del CMS y se muestra como imagen circular en el perfil y la cabecera.
- Cambio de contraseña SRP6 con coste de 500 de oro, cobrado a un personaje desconectado. Al actualizarla, limpia las columnas de clave de sesión que existan en el esquema del emulador.

### Personajes, juego y comunidad
- Listado de personajes, facciones, rankings, logros del reino, sanciones públicas, perfiles y armería 2D.
- Armería con equipo, nivel de objeto, estadísticas y reputaciones.
- Guías de profesiones WotLK 1–450 en español.
- Temporizador de Conquista del Invierno basado en los estados de batalla guardados por AzerothCore.
- Tienda con pago en oro del personaje desconectado, entrega por correo mediante SOAP y gestión de reembolso cuando se confirma un fallo de entrega.
- Canje de códigos por oro u objetos y sistema de rifas.
- Foro comunitario con categorías, temas, respuestas, perfiles públicos, notificaciones por respuestas y reacciones, imágenes adjuntas JPG/PNG/GIF/WEBP, edición y moderación.

### Panel GM
- Gestión de artículos e imágenes de la tienda.
- Noticias, reglas y guías en español. La interfaz y el contenido del sitio se ofrecen únicamente en español.
- Búsqueda y moderación de cuentas y personajes.
- Gestión de rangos GM, baneos temporales/permanentes y silenciamientos (mutes) temporales/permanentes con retirada anticipada, códigos de canje y rifas.
- Catálogo y administración de monturas.
- Administración de destinos y acciones de teletransporte mediante SOAP.

## Emuladores compatibles y detección de esquemas

El instalador permite seleccionar:
- **AzerothCore WotLK**
- **TrinityCore LK 3.3.5a**

La capa `Yaniel\\Core\\GameCoreSchema` inspecciona las tablas y columnas disponibles para adaptarse a diferencias entre ambos esquemas. Entre las variantes contempladas están:

- `account_access.id / gmlevel` y `account_access.AccountID / SecurityLevel`.
- Detección de la columna `RealmID` cuando existe, para limitar la lectura y modificación de rangos GM al acceso global y al reino principal.
- Detección de columnas disponibles en `account_banned` y de la existencia de tablas opcionales.
- Limpieza de `session_key`, `session_key_auth` y `session_key_bnet` cuando esas columnas están presentes.
- Compatibilidad de SOAP con el namespace correspondiente: `urn:AC` para AzerothCore y `urn:TC` para TrinityCore LK.
- Consultas alternativas para monturas, ranking de arena y orden de personajes recientes cuando las columnas o tablas varían.

La introspección usa nombres de tablas internos y valida los identificadores antes de construir consultas. Las diferencias de esquema se detectan en tiempo de ejecución; esto no sustituye la validación contra una instalación real de cada emulador.

## Instalación

El paquete se extrae en la raíz del sitio web, por ejemplo `public_html`. Los archivos `index.php` e `install.php` están en la raíz. No requiere Composer ni frameworks externos.

1. Haz una copia de seguridad de los archivos y de todas las bases de datos.
2. Sube y extrae el paquete en la raíz del dominio.
3. Abre `/install.php` y completa el asistente: requisitos PHP, conexión MySQL (usuario/contraseña y cuatro bases), emulador y datos del servidor/SOAP, y confirmación final.
4. En el último paso se verifican `auth`, `characters` y `world`. Yaniel CMS crea o migra únicamente su propia base `shop`.
5. En actualizaciones, conserva `.env`, `storage/content/`, `uploads/tienda/` y `uploads/perfiles/`; reemplaza el código y utiliza **Verificar y aplicar migraciones** en `install.php`.

### Protección de las bases del emulador

- El instalador crea e instala únicamente la base de datos propia del CMS, configurada como `DB_SHOP_DATABASE` (por defecto, `acore_shop`).
- Las bases `auth`, `characters` y `world` del emulador se comprueban, pero el instalador no las crea, elimina ni modifica.
- El SQL histórico de la tienda solo se importa cuando la base del CMS es nueva/vacía o cuando se reanuda una importación interrumpida que el instalador había marcado.
- En una base del CMS ya existente se ejecutan migraciones aditivas pendientes; no se vuelve a importar el volcado histórico sobre datos existentes.
- No ejecutes manualmente el SQL original de SQLyog sobre una base que contenga datos: el volcado original puede incluir instrucciones destructivas. Utiliza el instalador.

### Migraciones del CMS

Las migraciones se aplican en la base propia del CMS, no en las bases del reino. Entre las migraciones incluidas están:

- `005_account_profiles.sql`: crea `web_account_profiles` para guardar el avatar de cada cuenta.
- `006_account_avatar_frames.sql`: migración histórica que conserva los datos de marcos de instalaciones anteriores; el selector ya no se muestra en Mi cuenta.
- `010_forum.sql`: crea las categorías, secciones, temas y respuestas del foro en la base propia del CMS.
- `011_forum_social.sql`: añade notificaciones, reacciones y metadatos de imágenes adjuntas del foro.

El instalador mantiene el registro de migraciones aplicadas para no repetirlas.

## Configuración

El instalador genera el archivo `.env`. También puedes partir de `.env.example`, guardándolo como `.env` en la raíz y sustituyendo todos los valores de ejemplo.

Variables principales:

| Variable | Descripción |
|---|---|
| `DB_HOST`, `DB_PORT` | Servidor y puerto MySQL |
| `DB_USERNAME`, `DB_PASSWORD` | Credenciales MySQL |
| `DB_AUTH_DATABASE` | Base de autenticación del emulador |
| `DB_CHARACTERS_DATABASE` | Base de personajes |
| `DB_WORLD_DATABASE` | Base de mundo |
| `DB_SHOP_DATABASE` | Base propia del CMS |
| `GAME_CORE` | `azerothcore` o `trinitycore` |
| `GAME_HOST`, `GAME_PORT` | Dirección y puerto del servidor de juego |
| `SOAP_HOST`, `SOAP_PORT` | Dirección y puerto SOAP |
| `SOAP_URI` | Namespace SOAP; `urn:AC` o `urn:TC` |
| `SOAP_USERNAME`, `SOAP_PASSWORD` | Credenciales de la cuenta de servicio GM |

El servicio SOAP del emulador debe estar habilitado, permitir conexiones desde la IP del hosting y utilizar una cuenta con permisos suficientes para las operaciones que ejecutará el CMS. `SOAP_HOST` debe ser accesible desde el servidor donde corre PHP.

No subas `.env` a Git. Usa credenciales propias y cambia cualquier contraseña que haya sido expuesta.

## Requisitos del servidor

- PHP 8.1 o superior.
- Extensiones PHP: `pdo_mysql`, `gmp`, `soap`, `gd`, `mbstring`, `fileinfo`, `json` y `session`.
- MySQL o MariaDB compatible con las tablas utilizadas por el emulador.
- Apache con `mod_rewrite`.
- Permisos de escritura en `storage/`, `uploads/tienda/` y `uploads/perfiles/`.
- Para fotos de perfil, configura `upload_max_filesize` y `post_max_size` en al menos 5 MB; se recomiendan 8 MB.

El usuario MySQL necesita permisos para crear la base del CMS si todavía no existe, además de permisos para crear y actualizar tablas e insertar y consultar datos en esa base. Para las bases del emulador, concede únicamente los permisos de lectura/escritura que las funciones activadas realmente necesiten.

## Pruebas y validación

El repositorio incluye comprobaciones automatizadas de sintaxis PHP y pruebas estáticas de compatibilidad para TrinityCore, además de los checks generales del proyecto. Estas pruebas verifican sintaxis y contratos del código; no simulan un reino completo ni prueban por sí solas las operaciones reales de MySQL o SOAP.

Antes de desplegar o fusionar cambios, valida en entornos de prueba independientes:

- Instalación nueva y actualización de una base del CMS existente.
- Inicio de sesión, registro y cambio de contraseña SRP6.
- Detección de columnas de `account_access`, alcance por reino y rangos GM.
- Lectura de cuentas, baneos y personajes.
- Tienda, cobro de oro, correo SOAP y reembolsos.
- Canje de códigos, rifas y teletransporte.
- Armería, profesiones, monturas y Conquista del Invierno.
- Subida/eliminación de fotos y selección de marcos de avatar.

Prueba cada flujo contra una instancia real de AzerothCore y otra de TrinityCore LK antes de considerar completa la compatibilidad.

## Limitaciones conocidas

- La armería disponible es 2D y muestra equipo, nivel de objeto, estadísticas y reputaciones. El visor 3D no está incluido porque el repositorio no contiene los modelos GLTF ni sus texturas requeridos.
- La interfaz MVC no es una reproducción píxel por píxel del diseño original.
- La disponibilidad de funciones depende de las tablas, columnas, permisos y servicios habilitados en el emulador.
- Las pruebas estáticas no sustituyen una prueba de integración en el hosting y contra los dos cores.

## Licencia

Yaniel CMS se distribuye bajo la licencia **GNU General Public License v3.0 (GPL-3.0)**. Puedes consultar los términos completos en el archivo [LICENSE](LICENSE).

## Contribuidores

Gracias a todas las personas que contribuyen al desarrollo, revisión, pruebas y mejora de Yaniel CMS.

La lista actualizada de contribuidores se puede consultar en la sección [Contributors de GitHub](https://github.com/Yaniel-Dj/Yaniel-cms/graphs/contributors). Si deseas colaborar, puedes abrir un *issue* o enviar un *pull request*.
