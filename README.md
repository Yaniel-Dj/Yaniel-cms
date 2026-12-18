# Yaniel CMS MVC — PHP + MySQL para AzerothCore

Este paquete se extrae directamente en `public_html`: `index.php` y `install.php` están en la raíz. Usa MVC propio en PHP y no requiere Composer ni frameworks.

## Instalación / actualización

1. Haz copia de seguridad del sitio y de las bases de datos antes de reemplazar archivos.
2. Extrae el ZIP en la raíz del dominio.
3. Para una instalación nueva, abre `/install.php` y configura las cuatro conexiones: `acore_auth`, `acore_characters`, `acore_world` y `acore_shop`, además del servidor y SOAP.
4. El instalador solo crea/modifica `acore_shop`. Las bases `acore_auth`, `acore_characters` y `acore_world` se comprueban, pero nunca se crean ni se modifican.
5. Si `acore_shop` no existe o está vacía, el instalador la crea e importa la copia saneada del SQL original incluida en `database/install/acore_shop.sql`. Se quitaron los `DROP TABLE` y las instrucciones de selección de base de datos.
6. Si `acore_shop` ya contiene tablas, el instalador detecta la instalación y no vuelve a importar el SQL original. Solo ejecuta migraciones aditivas pendientes y verifica las tablas requeridas; no borra compras, canjes, puntos ni artículos.
7. Para actualizar una instalación MVC anterior, conserva `.env`, `storage/content/` y `uploads/tienda/`; reemplaza el código y abre `/install.php` → **Actualizar tablas del CMS**.
8. En el instalador prueba **bases MySQL** y **SOAP**. Después cierra sesión y vuelve a entrar con la cuenta GM.
9. El usuario MySQL necesita permiso `CREATE DATABASE` si `acore_shop` todavía no existe, además de permisos para crear tablas e insertar/consultar en esa base.
10. No ejecutes manualmente el SQL original de SQLyog sobre una base con datos: el volcado original contiene `DROP TABLE`. Usa el instalador, que solo lo importa en una base nueva/vacía.

## Módulos

- Inicio, registro e inicio de sesión SRP6 WotLK compatible con AzerothCore y TrinityCore LK.
- Mi cuenta con cinco pestañas: personajes, cambio de contraseña, historial, canjear código y rifa actual; la recuperación de personajes ya no forma parte del apartado.
- Tienda con pago en oro del personaje desconectado, correo de entrega por SOAP y reembolso ante un fallo de entrega confirmado.
- Panel GM: artículos e imágenes, noticias y reglas ES/EN con alta/edición/eliminación, cuentas, rangos GM, baneos de cuentas y personajes, códigos de canje y rifas.
- Canje de códigos en oro u objetos.
- 14 guías de profesiones WotLK 1–450 en español e inglés.
- Facciones, ranking, sanciones públicas, perfil y armería 2D con equipo, estadísticas y reputaciones.
- Temporizador de Conquista del Invierno sincronizado con los estados de batalla de AzerothCore.

## Requisitos

PHP 8.1+, `pdo_mysql`, `gmp`, `soap`, `gd`, `mbstring`, `fileinfo`, `json` y `session`; Apache con `mod_rewrite`; permisos de escritura en `storage/` y `uploads/tienda/`. Para fotos, configura `upload_max_filesize` y `post_max_size` en al menos 5 MB (8 MB recomendado).

El servicio SOAP del emulador seleccionado debe estar habilitado, permitir la IP del hosting y utilizar una cuenta GM de servicio con permisos suficientes (normalmente acceso global `RealmID = -1`). Usa `urn:AC` para AzerothCore o `urn:TC` para TrinityCore LK. `SOAP_HOST` debe ser accesible desde el servidor donde corre PHP.

## Límites conocidos y seguridad

- La armería incluida muestra equipo, item level, estadísticas y reputaciones; no incluye el visor 3D original porque el repositorio público recuperable no contiene los modelos GLTF ni sus texturas.
- El tema MVC no es una reproducción píxel por píxel del diseño original.
- La integración debe probarse en staging contra tu MySQL y AzerothCore real. El entorno que generó el ZIP no tiene `pdo_mysql`, `gmp`, `soap` ni `gd`, así que no afirmamos haber ejecutado compras/canjes/baneos/subidas contra tu reino.
- Conserva el sitio PHP original como respaldo. No subas `.env` a Git y cambia cualquier credencial que haya sido expuesta anteriormente.


### Mi cuenta

La ruta `/cuenta` conserva cinco pestañas: personajes, cambio de contraseña, historial de compras, canje de código y rifa actual. La recuperación de personajes se retiró de la interfaz y de sus acciones. La presentación está en `app/Views/account/index.php`, los estilos en `assets/css/account.css` y el contador de la rifa en `assets/js/account.js`. Las operaciones usan `AccountController`, `AccountService`, `RaffleService` y `GiftCodeService`.

### Temporizador de Conquista del Invierno

El inicio muestra la cuenta atrás que guarda AzerothCore en `acore_characters.worldstates`: `entry=3781` contiene el tiempo restante en milisegundos y `entry=3801` indica si la batalla está activa. El reino debe tener `Wintergrasp.Enable = 1` y el usuario MySQL del CMS debe poder leer `worldstates`. No se añade ni modifica ninguna tabla.

## Emuladores compatibles (WotLK 3.3.5a)

El instalador permite seleccionar **AzerothCore** o **TrinityCore LK 3.3.5a**. En ambos casos se configuran por separado las bases `auth`, `characters`, `world` y la base propia del CMS `acore_shop`. El instalador solo comprueba las bases del emulador; no importa ni modifica sus esquemas.

La capa de compatibilidad inspecciona el esquema real en tiempo de ejecución: reconoce variantes de `account_access` (`id/gmlevel` y `AccountID/SecurityLevel`), limita la lectura de rangos al acceso global y al reino principal, y al cambiar un rango GM solo modifica el permiso global `RealmID = -1`, conservando los permisos de otros reinos. La lista de cuentas agrega los permisos y detecta las columnas disponibles de `account_banned` sin asumir un único nombre para el identificador.\n\nEl cambio de contraseña mantiene SRP6 WotLK y limpia las claves de sesión que existan en la tabla `account`: `session_key` (AzerothCore) y/o `session_key_auth` / `session_key_bnet` (TrinityCore). SOAP usa llamadas RPC con usuario y contraseña configurados, además del namespace correspondiente (`urn:AC` / `urn:TC`). Las consultas compartidas de personajes, profesiones, oro, inventario, tienda y teletransporte se mantienen sobre las tablas WotLK comunes; la armería adapta la lectura de hechizos de montura y el ranking de arena tiene alternativa para `arena_team_member` / `arena_team`. El orden de personajes recientes usa `creation_date` si existe y GUID como fallback.

Para TrinityCore LK, usa el URI SOAP `urn:TC`; para AzerothCore, `urn:AC`. El instalador ajusta el valor predeterminado al cambiar el emulador. La cuenta SOAP debe tener permisos suficientes para los comandos que utilizará el CMS.

**Alcance y validación:** esta compatibilidad está dirigida exclusivamente a TrinityCore LK 3.3.5a y AzerothCore WotLK. No incluye TrinityCore Master ni otras expansiones. Los checks automatizados verifican sintaxis y contratos estáticos; no sustituyen una prueba de integración. Antes de fusionar a `main`, hay que probar login, cambio de contraseña, rangos GM por reino, baneos, tienda/correo SOAP, teletransporte, armería, profesiones y monturas contra una instancia real de cada emulador.
