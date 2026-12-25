# Puente de Chat Global para Yaniel CMS

Este script integra el canal de chat **Global** de ZerothCore o AzerothCore cuando tienen una versión de Eluna compatible con la página /chat-global de Yaniel CMS. También permite que la cuenta web autorizada envíe anuncios del sistema al reino.

## 1. Instalar el script

1. Copia yaniel_global_chat.lua a la carpeta lua_scripts del servidor.
2. Comprueba que Eluna esté instalado y habilitado, y que el core exponga RegisterPlayerEvent, CharDBQueryAsync, CharDBExecute, CreateLuaEvent y SendWorldMessage.
3. Reinicia worldserver o recarga los scripts con el comando .reload eluna.
4. En los primeros segundos, el script crea tres tablas propias en la base characters:
   - yaniel_global_chat_messages
   - yaniel_server_announcement_queue
   - yaniel_global_bridge_state

El script no altera las tablas originales del emulador. Solo crea y utiliza las tres tablas con prefijo yaniel_.

## 2. Requisitos del canal Global

El script captura **canales personalizados** cuyo nombre sea exactamente Global (la comparación ignora mayúsculas/minúsculas). El canal debe aparecer en la tabla channels de la base characters.

Los canales integrados del cliente, como General o Comercio, no se capturan. Si tu canal Global es un canal personalizado creado por los jugadores o configurado por el reino, se detectará por su registro en characters.channels.


## 3. Retención del historial

El puente elimina automáticamente de `yaniel_global_chat_messages` los mensajes cuya fecha sea anterior a las últimas 24 horas. La limpieza se ejecuta al iniciar el puente y después cada 24 horas. No hace falta programar tareas externas ni ejecutar SQL manualmente.

## 4. Permisos de MySQL

El usuario MySQL de worldserver debe tener permisos para crear y modificar las tres tablas nuevas en la base characters.

El usuario MySQL configurado en Yaniel CMS necesita:
- SELECT sobre yaniel_global_chat_messages y yaniel_global_bridge_state.
- SELECT e INSERT sobre yaniel_server_announcement_queue.

No es necesario que el instalador de Yaniel CMS modifique las bases auth, characters o world. Las tablas de integración las crea el propio script Eluna usando la conexión de worldserver.

## 5. Autorizar una sola cuenta web

En el archivo .env de Yaniel CMS configura:

GLOBAL_ANNOUNCE_USERNAME=YANIEL

El valor debe ser el **nombre exacto de la cuenta del juego con la que inicias sesión en Yaniel CMS**, no el nombre de personaje ni el nombre visible del perfil. La comparación no distingue mayúsculas/minúsculas.

Solo esa cuenta ve el formulario de anuncios y puede insertar mensajes en la cola. Los permisos GM de otras cuentas no les conceden acceso. No se utiliza la contraseña SOAP para autorizar este formulario.

Si tu cuenta de acceso no se llama YANIEL, cambia el valor por su nombre real. Mantén .env fuera de Git.

## 6. Qué verá cada usuario

- Todos los visitantes pueden consultar los mensajes recientes del canal Global en /chat-global.
- Los mensajes del juego aparecen con el nombre del personaje que los escribió.
- Solo la cuenta web configurada puede usar **Anuncio del servidor**.
- Los anuncios se entregan mediante SendWorldMessage y aparecen como mensajes del sistema para todos los jugadores conectados. **No son mensajes de un personaje y no se publican dentro del canal Global.**
- Si el worldserver o el script Eluna se desconecta, la lectura histórica sigue disponible y el formulario de anuncios queda desactivado.

El puente se comunica únicamente mediante tablas locales de la base characters; no usa servicios externos ni requiere que un personaje esté conectado para los anuncios.
