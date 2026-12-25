# Chat Global de Yaniel CMS

Guía de instalación y configuración del puente entre el canal personalizado **Global** de Worldserver y la página `/chat-global` de Yaniel CMS.

El puente está preparado para ZerothCore/AzerothCore y derivados con Eluna compatible. Como cada fork y revisión puede cambiar opciones de configuración y el esquema de canales, comprueba siempre las opciones de tu propio `worldserver.conf.dist` antes de añadirlas. La versión actual del puente es **1.4.0** e incorpora anuncios en pantalla con refresco de duración y una rotación continua de avisos del Panel GM.

## Qué hace

## Cómo se repiten los avisos del Panel GM

- El intervalo configurado es el tiempo entre avisos que salen en pantalla.
- Con un único texto, vuelve a mostrarse al cumplirse ese intervalo.
- Con varios textos, el sistema los muestra uno detrás de otro y vuelve al primero al terminar la lista. Cada texto vuelve a aparecer cuando le toca su turno en la rotación.
- El Lua refresca el mismo aviso en pantalla cada 2 segundos, hasta 5 veces y sin prolongarlo más allá del intervalo disponible. Esto compensa que `SendAreaTriggerMessage` no tenga un parámetro de duración.
- La rotación continúa hasta que se use **Detener secuencia** en el Panel GM. Al detenerla, los avisos dejan de repetirse y pueden eliminarse del historial.
- El estado **Activo · se repite** significa que la secuencia está en rotación, no que esté esperando un único envío.


- Lee los mensajes del canal personalizado del juego llamado `Global`.
- Guarda el nombre del personaje, el mensaje, el canal y la fecha en la base `characters`.
- Muestra los mensajes en `/chat-global` para los visitantes de Yaniel CMS.
- Actualiza la vista del navegador automáticamente cada 4 segundos.
- Mantiene el área del chat en un recuadro con desplazamiento interno: el historial no hace crecer toda la página y, si el visitante sube a leer mensajes anteriores, la actualización no lo fuerza al final.
- Elimina los mensajes del chat que tengan más de 24 horas.
- Permite que una sola cuenta web autorizada envíe anuncios del sistema a todos los jugadores conectados.
- Añade desde el Panel GM hasta 50 anuncios por secuencia y los difunde en orden con un intervalo configurable de 1 a 3600 segundos.
- Mantiene cada anuncio visible refrescando el mensaje de pantalla cada 2 segundos durante la mayor parte del intervalo configurado (hasta 5 refrescos).
- Repite continuamente la secuencia: con una línea, el mismo anuncio vuelve a salir en cada intervalo; con varias líneas, se muestran en orden y la lista vuelve a empezar al terminar.
- Mantiene la secuencia activa hasta que la cuenta autorizada pulse **Detener secuencia** en el Panel GM.
- Al añadir otra secuencia, se coloca detrás de las secuencias que ya están en rotación.
- No permite que los visitantes ni otros GM envíen anuncios desde la página.

**Importante:** los avisos del Panel GM se muestran en el centro de la pantalla mediante `Player:SendAreaTriggerMessage`, con formato rojo. El API de Eluna no acepta una duración personalizada para ese mensaje; por eso el Lua vuelve a enviarlo cada 2 segundos durante el intervalo disponible. No publica como personaje ni escribe dentro del canal `Global`.

## 1. Requisitos

- Worldserver compilado con Eluna habilitado.
- Eluna debe exponer `RegisterPlayerEvent`, `CharDBQueryAsync`, `CharDBExecute`, `CreateLuaEvent`, `GetPlayersInWorld` y `Player:SendAreaTriggerMessage`.
- Un canal personalizado llamado exactamente `Global` (la comparación de mayúsculas/minúsculas no importa).
- Yaniel CMS con los archivos PHP, CSS y JavaScript del Chat Global instalados.
- La conexión MySQL de Yaniel CMS debe apuntar a la misma base de datos de personajes que usa Worldserver.

El script utiliza el evento Eluna `PLAYER_EVENT_ON_CHANNEL_CHAT` (evento 22). En Eluna, el ID del canal personalizado llega como un número negativo; el script usa su valor absoluto para localizar el registro en `characters.channels`.

## 2. Editar worldserver.conf

1. Apaga `worldserver` antes de editar el archivo.
2. Haz una copia de seguridad de `worldserver.conf`.
3. Abre el archivo `worldserver.conf` que realmente utiliza el ejecutable, no solamente el archivo de ejemplo `.conf.dist`.
4. Busca estas opciones. Si tu `worldserver.conf.dist` incluye las mismas opciones, configura los valores indicados:

```ini
PreserveCustomChannels = 1
ChatLevelReq.Channel = 1
AllowTwoSide.Interaction.Channel = 1
```

### Qué hace cada opción

- `PreserveCustomChannels = 1`: conserva los ajustes de canales personalizados en la base de datos. Es importante cuando se desactiva la propiedad automática del canal para que no dependa de que su primer jugador siga conectado.
- `ChatLevelReq.Channel = 1`: establece el requisito mínimo de nivel 1 para escribir en canales. Si tu servidor tiene un valor superior, los personajes de nivel inferior no podrán hablar en canales.
- `AllowTwoSide.Interaction.Channel = 1`: en cores que todavía utilizan esta opción, permite la interacción de chat entre Alianza y Horda en canales. **Es una opción global del servidor, no exclusiva de Global.**

**Compatibilidad de configuración:** no todos los forks ni todas las revisiones tienen exactamente las mismas opciones. Si una opción no aparece en el `worldserver.conf.dist` de tu compilación, no la inventes ni la copies a ciegas. Algunas revisiones recientes gestionan permisos de interacción entre facciones mediante RBAC en lugar de la opción antigua. En ese caso, comprueba la descripción del permiso en la base `auth` de tu propia compilación y aplica el procedimiento de RBAC correspondiente a esa versión; no uses IDs de permisos de tutoriales sin verificarlos.

5. Guarda los cambios y vuelve a iniciar `worldserver`. Para evitar diferencias entre forks, reiniciar es la opción recomendada después de modificar estas opciones.

## 3. Crear y preparar el canal Global dentro del juego

El Lua de Yaniel CMS **no crea el canal**. El canal debe existir primero en el propio Worldserver.

1. Entra con un personaje GM.
2. Únete al canal:

```text
/join Global
```

3. Si tu core soporta el comando de canal de AzerothCore/TrinityCore, desactiva la propiedad automática del canal:

```text
.channel set ownership Global off
```

Este comando debe ejecutarlo un GM con el permiso correspondiente. Con `PreserveCustomChannels = 1`, el core puede conservar los ajustes del canal sin depender de un propietario conectado.

4. Comprueba que no tenga contraseña y que los personajes normales no estén baneados del canal.
5. Prueba `/join Global` con un personaje normal y después escribe un mensaje.

### Facciones

En las tablas de canales de los cores que guardan una fila por facción, los identificadores habituales son:

| Facción | Valor de `team` |
|---|---:|
| Horda | `67` |
| Alianza | `469` |

Para un canal accesible desde ambas facciones, sigue el modelo de canales de la versión concreta de tu core. Algunas implementaciones utilizan una fila por facción con el mismo nombre y los mismos ajustes, cambiando únicamente `team`; otras utilizan la opción de interacción entre facciones. No insertes filas duplicadas ni cambies `channelId` sin comprobar antes el esquema real de tu tabla `characters.channels`.

Consulta de diagnóstico:

```sql
SELECT channelId, name, team, announce, ownership, password
FROM channels
WHERE LOWER(name) = 'global';
```

La tabla `channels` pertenece a la base de personajes. El script necesita encontrar el nombre `Global` a partir del `channelId` recibido por Eluna.

## 4. Instalar el script Eluna

1. Copia `yaniel_global_chat.lua` a la carpeta `lua_scripts` que carga tu Worldserver.
2. Comprueba que solo exista **una copia activa** del script. No lo dupliques en otra subcarpeta que también cargue Eluna.
3. Usa la versión actual del repositorio: **1.2.0**.
4. Reinicia `worldserver` (recomendado) o usa el mecanismo de recarga de Lua que soporte tu compilación.

Archivo del puente:

- [Ver yaniel_global_chat.lua en GitHub](https://github.com/Yaniel-Dj/Yaniel-cms/blob/pruebas/deployment/eluna/yaniel_global_chat.lua)
- [Descargar el Lua sin formato](https://raw.githubusercontent.com/Yaniel-Dj/Yaniel-cms/pruebas/deployment/eluna/yaniel_global_chat.lua)

Al cargarse, el script crea automáticamente estas tablas en la base `characters`:

- `yaniel_global_chat_messages`: mensajes capturados del canal Global.
- `yaniel_server_announcement_queue`: avisos pendientes enviados desde la web.
- `yaniel_global_bridge_state`: estado y heartbeat del puente.
- `yaniel_server_announcement_schedule`: secuencias del Panel GM, sus mensajes, orden, intervalo y estado.

No tienes que importar un SQL manual para esas cuatro tablas.

En el registro de Worldserver deberías ver mensajes similares a:

```text
[Yaniel CMS] Script de Chat Global cargado; preparando tablas de integración.
[Yaniel CMS] Puente Global iniciado. Canal configurado: Global
```

El heartbeat se actualiza periódicamente. Si no se actualiza, la web mostrará el puente desconectado.

### Seguridad del objeto Player

La versión 1.0.1 y posteriores obtiene el nombre del personaje mientras el callback de chat todavía tiene un objeto `Player` válido. La consulta MySQL asíncrona recibe solamente texto y números; no conserva ni utiliza el objeto `Player` después del callback. Esto evita el error de Eluna `Player expected, got pointer to nonexisting (invalidated) object`.

## 5. Permisos MySQL

Worldserver usa las credenciales configuradas en su `worldserver.conf`, especialmente `CharacterDatabaseInfo`. El usuario MySQL de Worldserver necesita:

- Lectura de la tabla `channels`.
- Permiso para crear las cuatro tablas `yaniel_*`.
- `SELECT`, `INSERT`, `UPDATE` y `DELETE` sobre las tablas `yaniel_*` que utiliza el puente, incluida la cola de avisos programados.

Yaniel CMS usa la configuración de su archivo local `.env`. La conexión `characters` debe apuntar al mismo esquema de personajes:

```ini
DB_HOST=127.0.0.1
DB_PORT=3306
DB_USERNAME=usuario_mysql
DB_PASSWORD=contraseña_mysql
DB_CHARACTERS_DATABASE=nombre_real_de_characters
```

El usuario MySQL de Yaniel CMS necesita:

- `SELECT` sobre `yaniel_global_chat_messages` y `yaniel_global_bridge_state`.
- `SELECT` e `INSERT` sobre `yaniel_server_announcement_queue`.
- `SELECT`, `INSERT` y `UPDATE` sobre `yaniel_server_announcement_schedule` (leer la cola, insertar secuencias y cancelar mensajes pendientes).

Si utilizas `root` en un servidor local puede funcionar, pero para producción es preferible crear un usuario exclusivo con permisos mínimos. No publiques contraseñas en GitHub; el archivo `.env` debe permanecer fuera del repositorio.

## 6. Archivos y rutas de Yaniel CMS

Comprueba que estos archivos estén instalados respetando las rutas:

| Archivo | Ruta |
|---|---|
| Controlador | `app/Controllers/GlobalChatController.php` |
| Servicio | `app/Services/GlobalChatService.php` |
| Vista | `app/Views/global-chat/index.php` |
| Estilos | `assets/css/global-chat.css` |
| JavaScript | `assets/js/global-chat.js` |

El `index.php` principal debe importar e inicializar `GlobalChatController` y registrar estas rutas:

```php
$router->get('/chat-global', [$globalChat, 'index']);
$router->get('/chat-global/datos', [$globalChat, 'data']);
$router->post('/chat-global/anuncio', [$globalChat, 'announce']);
```

El menú principal se encuentra en `app/Views/layouts/main.php` y debe incluir un enlace a `/chat-global`.

Abre la página en:

```text
https://127.0.0.1/chat-global
```

Si el servidor local utiliza HTTP en vez de HTTPS, usa la dirección HTTP correspondiente.

## 7. Autorizar la cuenta que puede enviar anuncios

En el `.env` de Yaniel CMS define el nombre exacto de la cuenta con la que inicias sesión en la web:

```ini
GLOBAL_ANNOUNCE_USERNAME=YANIEL
```

Sustituye `YANIEL` por el nombre real de tu cuenta web. No uses el nombre del personaje ni el nombre visible del perfil.

- Esa cuenta es la única que ve y puede utilizar el formulario de anuncios.
- Los jugadores y los demás GM solo pueden consultar el chat.
- Ser GM o administrador no concede por sí solo permiso para enviar anuncios.
- La autorización se comprueba en PHP contra la sesión y el nombre de cuenta configurado.
- No hace falta que Calbincley ni otro personaje esté conectado para enviar un anuncio.

Los anuncios se encolan en `yaniel_server_announcement_queue`. El Lua los recoge y ejecuta `SendWorldMessage`, por lo que aparecen como mensajes del sistema para los jugadores conectados. No son mensajes normales del canal Global ni aparecen como escritos por un personaje.

## 8. Programar avisos secuenciales desde el Panel GM

La cuenta autorizada (la misma definida en `GLOBAL_ANNOUNCE_USERNAME`) verá una pestaña **Avisos en pantalla** dentro de `/admin`. Los demás GM no verán esa pestaña y tampoco podrán utilizar sus acciones mediante una petición directa.

1. Entra al Panel GM con la cuenta autorizada.
2. Abre **Avisos en pantalla**.
3. Escribe un aviso por línea. Cada línea se enviará como un mensaje independiente.
4. Elige el intervalo entre mensajes, de **1 a 3600 segundos**.
5. Pulsa **Añadir secuencia al servidor**.

Reglas de la secuencia:

- Se permiten hasta 50 anuncios por lote y hasta 240 caracteres por anuncio.
- Si no hay mensajes pendientes, el primer anuncio se publica en cuanto lo procesa Worldserver; los siguientes respetan el intervalo elegido.
- Si ya existe una secuencia pendiente, el nuevo lote se añade detrás de ella para evitar que se mezclen o se publiquen a la vez.
- La cola muestra el texto, el orden, la hora prevista y el estado de cada anuncio.
- Puedes cancelar un lote que todavía tenga avisos pendientes. Los mensajes ya publicados no se pueden retirar.
- El Lua revisa la cola aproximadamente una vez por segundo. Cada línea de la lista se muestra una sola vez; el intervalo define cuánto espera entre una línea y la siguiente. El momento real puede retrasarse ligeramente si Worldserver o MySQL están ocupados.
- Los avisos se muestran como notificaciones rojas en el centro de la pantalla de los jugadores conectados mediante `Player:SendNotification`. No aparecen en la ventana del chat, no se publican dentro del canal Global ni como mensaje de un personaje. El Lua obtiene los jugadores conectados con `GetPlayersInWorld()` y usa cada objeto `Player` inmediatamente, sin guardarlo en callbacks asíncronos.
- La programación queda guardada en MySQL. Si Worldserver se reinicia, los mensajes pendientes permanecen en la cola y se procesan al volver a iniciar el puente.

La tabla `yaniel_server_announcement_schedule` se crea automáticamente con el Lua 1.2.0. No hay que importar SQL manualmente. El usuario MySQL del CMS necesita `SELECT`, `INSERT` y `UPDATE` sobre esa tabla; Worldserver necesita leerla y actualizar el estado de cada mensaje.

## 9. Retención automática de 24 horas

La versión 1.2.0 del Lua elimina de `yaniel_global_chat_messages` los mensajes con más de 24 horas:

- Hace una limpieza al iniciar el puente.
- Después repite la limpieza cada 24 horas mientras Worldserver está funcionando.
- No necesita cron, tareas programadas ni SQL manual.
- Solo elimina mensajes del historial del chat; no elimina avisos pendientes ni tablas del servidor.

Esta retención es independiente de `PreserveCustomChannelDuration`, que pertenece al mantenimiento de canales personalizados del core y no al historial de mensajes de Yaniel CMS.

## 10. Prueba completa

Haz estas pruebas en orden:

1. Inicia Worldserver y confirma en el log que el puente Global se ha inicializado.
2. Entra con un personaje normal y ejecuta `/join Global`.
3. Escribe un mensaje en el canal.
4. En phpMyAdmin, selecciona la base `characters` y ejecuta:

```sql
SELECT id, channel_id, channel_name, character_name, message, created_at
FROM yaniel_global_chat_messages
ORDER BY id DESC
LIMIT 10;
```

5. Abre `/chat-global` y confirma que aparece el mensaje. La página actualiza los mensajes cada 4 segundos.
6. Inicia sesión en Yaniel CMS con la cuenta autorizada y envía un anuncio de prueba. Comprueba que los jugadores conectados lo reciben como mensaje del sistema.
7. Prueba la pestaña **Avisos en pantalla** con tu cuenta autorizada: programa tres mensajes con intervalo de 5 segundos y comprueba que aparezcan en orden.
8. Prueba con otra cuenta GM: debe poder leer el chat, pero no ver ni utilizar el programador de anuncios.

## 11. Diagnóstico de errores

### La página muestra 404

Comprueba que el `index.php` local registre las tres rutas y que Apache/Nginx envíe las rutas amigables al front controller. Comprueba también que los cinco archivos PHP/CSS/JS de la sección 6 estén en sus rutas.

### La página muestra “Puente desconectado”

Comprueba:

- Que Worldserver está ejecutándose.
- Que Eluna cargó el script sin errores.
- Que existe `yaniel_global_bridge_state` en la base `characters`.
- Que `heartbeat_at` se actualiza en los últimos 35 segundos.
- Que el CMS conecta con la misma base de datos de personajes.

Consulta:

```sql
SELECT * FROM yaniel_global_bridge_state WHERE id = 1;
```

### El jugador puede unirse, pero sus mensajes no aparecen

Comprueba que el canal sea personalizado y se llame `Global`, que el mensaje se haya enviado dentro de ese canal y no en General/Comercio, y que el evento 22 de Eluna esté disponible. Revisa también que el `channelId` recibido corresponda con el nombre `Global` de la tabla `channels`.

### Solo los GM pueden entrar

Revisa la configuración del canal, la contraseña, la lista de baneos y el valor `team`. Comprueba también que no exista una restricción de nivel o de facción en el core. No cambies filas de `channels` sin hacer una copia y verificar el esquema de tu versión.

### Error “Player expected, got pointer to nonexisting (invalidated) object”

Asegúrate de que estás usando la versión actual del Lua de Yaniel CMS (1.2.0). No uses copias anteriores que pasen el objeto `Player` a una consulta asíncrona.

### No aparece la pestaña Avisos en pantalla

Comprueba que has iniciado sesión con una cuenta GM cuyo nombre coincide con `GLOBAL_ANNOUNCE_USERNAME`. La comparación no distingue mayúsculas/minúsculas. Las otras cuentas GM no tienen acceso a esta herramienta.

### El programador dice que no está creado

Actualiza `yaniel_global_chat.lua` a la versión 1.2.0, reinicia Worldserver y comprueba que exista `yaniel_server_announcement_schedule` en la base `characters`. El usuario MySQL del CMS necesita `SELECT`, `INSERT` y `UPDATE` sobre esa tabla.

### Los avisos programados no aparecen

Comprueba que el heartbeat esté activo, que `yaniel_server_announcement_schedule` tenga filas con `status = 0` y que `send_at` sea igual o anterior a `NOW()`. El Lua publica un anuncio pendiente por ciclo de revisión, aproximadamente una vez por segundo.

### El aviso en pantalla no se muestra

Comprueba que el heartbeat del puente esté activo, que el usuario MySQL del CMS tenga `SELECT` e `INSERT` sobre `yaniel_server_announcement_queue`, y que `GLOBAL_ANNOUNCE_USERNAME` coincida con la cuenta de la sesión web.

## 12. Referencias técnicas

- [Eluna: RegisterPlayerEvent](https://www.azerothcore.org/eluna/Global/RegisterPlayerEvent.html) — evento `PLAYER_EVENT_ON_CHANNEL_CHAT` número 22.
- [AzerothCore: tabla channels](https://www.azerothcore.org/wiki/channels) — esquema y valores de facción en canales personalizados.
- [AzerothCore: configuración de worldserver](https://github.com/azerothcore/azerothcore-wotlk/blob/master/src/server/apps/worldserver/worldserver.conf.dist) — opciones de canales y chat para esa rama.
- [TrinityCore: tabla channels 3.3.5](https://trinitycore.info/database/335/characters/channels) — estructura y tratamiento de canales por facción.

El puente utiliza las bases de datos locales del servidor y Yaniel CMS. No depende de servicios de chat externos.
