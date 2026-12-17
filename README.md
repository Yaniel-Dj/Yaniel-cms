# Yaniel CMS MVC — PHP + MySQL para AzerothCore

Este paquete se extrae directamente en `public_html`: `index.php` y `install.php` están en la raíz. Usa MVC propio en PHP y no requiere Composer ni frameworks.

## Instalación / actualización

1. Haz copia de seguridad del sitio y de las bases de datos antes de reemplazar archivos.
2. Extrae el ZIP en la raíz del dominio.
3. Para una instalación nueva, abre `/install.php` y configura las bases `acore_auth`, `acore_characters`, `acore_world`, `acore_shop`, el servidor y SOAP.
4. Para actualizar una instalación MVC anterior, conserva `.env`, `storage/content/` y `uploads/tienda/`; reemplaza el código y abre `/install.php` → **Actualizar tablas del CMS**.
5. En el instalador prueba **bases MySQL** y **SOAP**. Después cierra sesión y vuelve a entrar con la cuenta GM.
6. No importes el volcado histórico `acore_shop.sql` sobre una base que ya contenga datos: ese archivo incluye `DROP TABLE`.

## Módulos

- Inicio, registro e inicio de sesión SRP6 compatible con AzerothCore.
- Mi cuenta con cinco pestañas: personajes, cambio de contraseña, historial, canjear código y rifa actual; la recuperación de personajes ya no forma parte del apartado.
- Tienda con pago en oro del personaje desconectado, correo de entrega por SOAP y reembolso ante un fallo de entrega confirmado.
- Panel GM: artículos e imágenes, noticias y reglas ES/EN con alta/edición/eliminación, cuentas, rangos GM, baneos de cuentas y personajes, códigos de canje y rifas.
- Canje de códigos en oro u objetos.
- 14 guías de profesiones WotLK 1–450 en español e inglés.
- Facciones, ranking, sanciones públicas, perfil y armería 2D con equipo, estadísticas y reputaciones.
- Temporizador de Conquista del Invierno sincronizado con los estados de batalla de AzerothCore.

## Requisitos

PHP 8.1+, `pdo_mysql`, `gmp`, `soap`, `gd`, `mbstring`, `fileinfo`, `json` y `session`; Apache con `mod_rewrite`; permisos de escritura en `storage/` y `uploads/tienda/`. Para fotos, configura `upload_max_filesize` y `post_max_size` en al menos 5 MB (8 MB recomendado).

SOAP de AzerothCore debe estar habilitado, permitir la IP del hosting y utilizar una cuenta GM de servicio con permisos de administrador y `RealmID = -1`. `SOAP_HOST` debe ser accesible desde el servidor donde corre PHP.

## Límites conocidos y seguridad

- La armería incluida muestra equipo, item level, estadísticas y reputaciones; no incluye el visor 3D original porque el repositorio público recuperable no contiene los modelos GLTF ni sus texturas.
- El tema MVC no es una reproducción píxel por píxel del diseño original.
- La integración debe probarse en staging contra tu MySQL y AzerothCore real. El entorno que generó el ZIP no tiene `pdo_mysql`, `gmp`, `soap` ni `gd`, así que no afirmamos haber ejecutado compras/canjes/baneos/subidas contra tu reino.
- Conserva el sitio PHP original como respaldo. No subas `.env` a Git y cambia cualquier credencial que haya sido expuesta anteriormente.


### Mi cuenta

La ruta `/cuenta` conserva cinco pestañas: personajes, cambio de contraseña, historial de compras, canje de código y rifa actual. La recuperación de personajes se retiró de la interfaz y de sus acciones. La presentación está en `app/Views/account/index.php`, los estilos en `assets/css/account.css` y el contador de la rifa en `assets/js/account.js`. Las operaciones usan `AccountController`, `AccountService`, `RaffleService` y `GiftCodeService`.

### Temporizador de Conquista del Invierno

El inicio muestra la cuenta atrás que guarda AzerothCore en `acore_world.worldstates`: `entry=3781` contiene el tiempo restante en milisegundos y `entry=3801` indica si la batalla está activa. El reino debe tener `Wintergrasp.Enable = 1` y el usuario MySQL del CMS debe poder leer `worldstates`. No se añade ni modifica ninguna tabla.
