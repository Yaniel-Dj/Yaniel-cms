# Integración Yaniel Mail dentro de YanielCMS

Yaniel Mail se publica en `/correo/`, mantiene su propia sesión y sus buzones, pero **comparte la conexión y base de datos `acore_shop`** de YanielCMS. No utiliza una base `yaniel_mail` separada ni necesita `config/config.php`.

## Direcciones
- YanielCMS: `https://localhost/`
- Yaniel Mail: `https://localhost/correo/`
- Registro: `https://localhost/correo/register.php`
- Acceso: `https://localhost/correo/login.php`
- API HMAC: `https://localhost/correo/api.php`

## Base de datos
La migración `database/migrations/019_yaniel_mail.sql` crea en `acore_shop` las tablas `yaniel_mail_users` y `yaniel_mail_messages`. Los nombres propios evitan colisiones con las tablas de YanielCMS. El instalador de mantenimiento del CMS aplica y verifica esta migración.

La sesión de correo es independiente (`yaniel_mail_session`), pero las credenciales MySQL se leen del `.env` principal mediante `Database::connection('shop')`.

## Configuración
En el `.env` de YanielCMS:
- `YANIEL_MAIL_API_URL=https://localhost/correo/api.php`
- `YANIEL_MAIL_API_SECRET`: secreto aleatorio de al menos 32 caracteres, idéntico en el CMS y el servicio API.
- `YANIEL_MAIL_DOMAIN=yaniel.mail`

No crees `storage/yaniel-mail/config/config.php` ni ejecutes un instalador de base independiente. `/correo/install.php` está deshabilitado deliberadamente.

## Instalación/actualización
1. Haz una copia de seguridad de `acore_shop`, del `.env` y de la antigua base `yaniel_mail`.
2. Actualiza los archivos de la rama `pruebas`.
3. Crea temporalmente `storage/.allow-installer` y ejecuta el instalador de YanielCMS para aplicar la migración 019.
4. Comprueba registro, acceso, recepción de mensajes automáticos y recuperación de contraseña.
5. Conserva la antigua base `yaniel_mail` hasta verificar los datos históricos. La migración 019 prepara la nueva estructura en `acore_shop`. Si detecta la base antigua `yaniel_mail` y sus tablas `users` y `messages`, el instalador copia las cuentas y mensajes una sola vez, conserva sus identificadores y deja intacta la base antigua como respaldo.
