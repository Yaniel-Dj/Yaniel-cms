# Integración Yaniel Mail dentro de YanielCMS (rama pruebas)

Yaniel Mail se publica en el mismo sitio web, bajo `/correo/`, pero sigue siendo una aplicación independiente: conserva su propia sesión, base de datos, registro, acceso y buzones.

## Direcciones

- YanielCMS: `https://localhost/`
- Página de Yaniel Mail: `https://localhost/correo/`
- Crear buzón: `https://localhost/correo/register.php`
- Iniciar sesión: `https://localhost/correo/login.php`
- Bandeja: `https://localhost/correo/mailbox.php`
- API HMAC privada: `https://localhost/correo/api.php`

## Ubicación de archivos

- Los archivos públicos están en `correo/`.
- El código de aplicación, la configuración y el esquema SQL privados están en `storage/yaniel-mail/`.
- La raíz de YanielCMS bloquea el acceso HTTP a `storage/`; no muevas la configuración privada a `correo/`.

## Actualizar una instalación local existente

1. Haz copia de seguridad de la carpeta `C:\laragon\www\Yaniel-Mail` y de la base de datos `yaniel_mail`.
2. Actualiza YanielCMS desde la rama `pruebas` y conserva la carpeta antigua `Yaniel-Mail` durante la migración.
3. Abre una vez `https://localhost/correo/install.php`. Si encuentra `Yaniel-Mail/config/config.php`, trasladará una copia a `storage/yaniel-mail/config/config.php`, conservará las credenciales MySQL y el secreto HMAC, cambiará la URL base a `https://localhost/correo` y copiará el bloqueo de instalación. También actualizará solamente `YANIEL_MAIL_API_URL` dentro del `.env` de YanielCMS si el archivo existe.
4. La carpeta antigua se conserva intacta como respaldo. La base de datos `yaniel_mail`, los usuarios y los mensajes no se recrean ni se borran.
5. Comprueba el registro, acceso, bandeja, lectura de mensajes y recepción de un mensaje de prueba desde YanielCMS.
6. Solo después de verificar todo, puedes retirar la carpeta antigua `Yaniel-Mail` de `www`. Guarda antes una copia de respaldo.

## Instalación nueva

Si no existe una instalación previa, abre `/correo/install.php`, completa el instalador y guarda el secreto API que muestra al finalizar. Configura el mismo secreto en `YANIEL_MAIL_API_SECRET` del `.env` de YanielCMS y usa `YANIEL_MAIL_API_URL=https://localhost/correo/api.php`.

## Seguridad y compatibilidad

- Yaniel Mail usa una cookie/sesión propia (`yaniel_mail_session`), independiente de la sesión de YanielCMS.
- La API conserva la firma HMAC-SHA256 y su validación temporal.
- Los archivos sensibles permanecen fuera del directorio público.
- No se fusionan las bases de datos del CMS, AzerothCore y Yaniel Mail.
- No ejecutes otra vez el instalador si ya se encuentra `storage/yaniel-mail/config/config.php` o `storage/yaniel-mail/storage/installed.lock`.
