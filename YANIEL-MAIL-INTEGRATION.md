# Integración Yaniel Mail dentro de YanielCMS

Yaniel Mail se publica en `/correo/`, mantiene su propia sesión y sus buzones, pero **comparte la conexión y base de datos `acore_shop`** de YanielCMS. No utiliza una base `yaniel_mail` separada ni necesita `config/config.php`.

## Direcciones
- YanielCMS: `https://localhost/`
- Yaniel Mail: `https://localhost/correo/`
- Registro: `https://localhost/correo/register.php`
- Acceso: `https://localhost/correo/login.php`
- API HMAC: `https://localhost/correo/api.php`

## Base de datos
La migración `database/migrations/019_yaniel_mail.sql` crea en `acore_shop` las tablas `yaniel_mail_users` y `yaniel_mail_messages`. Los nombres propios evitan colisiones con las tablas de YanielCMS. Esta migración se aplica en el segundo paso, cuando se pulsa «Instalar Yaniel Mail» después de terminar el asistente principal.

La sesión de correo es independiente (`yaniel_mail_session`), pero las credenciales MySQL se leen del `.env` principal mediante `Database::connection('shop')`.

## Configuración
En el `.env` de YanielCMS:
- `YANIEL_MAIL_API_URL=https://localhost/correo/api.php`
- `YANIEL_MAIL_API_SECRET`: secreto aleatorio de al menos 32 caracteres, idéntico en el CMS y el servicio API.
- `YANIEL_MAIL_DOMAIN=yaniel.mail`

No crees `storage/yaniel-mail/config/config.php` ni ejecutes un instalador de base independiente. `/correo/install.php` está deshabilitado deliberadamente.

## Instalación en dos pasos
1. Haz una copia de seguridad de `acore_shop`, del `.env` y de la antigua base `yaniel_mail`.
2. Actualiza los archivos de la rama `pruebas` y ejecuta el instalador principal de YanielCMS. Este instala únicamente las tablas y migraciones del CMS.
3. Al terminar, pulsa **Instalar Yaniel Mail**. El segundo paso reutiliza el `.env` y la conexión `shop`, crea únicamente las tablas `yaniel_mail_*` y registra la migración 019.
4. El segundo paso añade a `.env` solo las variables de Yaniel Mail que falten (`YANIEL_MAIL_API_URL`, `YANIEL_MAIL_API_SECRET` y `YANIEL_MAIL_DOMAIN`); conserva el resto del archivo y los secretos ya configurados.
5. Después de completar Mail, pulsa **Iniciar Yaniel CMS**. También puedes abrir `/correo/` para comprobar el buzón.
6. Comprueba el envío y recepción de mensajes automáticos, el registro y la recuperación de contraseña. Conserva la antigua base `yaniel_mail` hasta verificar los datos históricos. Si detecta las tablas antiguas `users` y `messages`, el segundo instalador copia las cuentas y mensajes una sola vez y deja intacta la base antigua como respaldo.

En una instalación ya existente, habilita temporalmente `storage/.allow-installer` para acceder al instalador de mantenimiento y mostrar el botón de instalación de Mail; elimina ese archivo al terminar. El botón del asistente inicial se autoriza mediante la sesión de esa instalación y no necesita dicho archivo.
