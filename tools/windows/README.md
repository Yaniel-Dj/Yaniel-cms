# Herramientas Windows opcionales

Estas utilidades se ejecutan fuera de Yaniel CMS y no forman parte de las páginas web.

## Preparación

1. Copia config.example.ps1 como config.local.ps1 y ajusta rutas, nombres de bases de datos y SOAP.
2. Copia mysql.cnf.example como mysql.cnf y configura las credenciales MySQL.
3. Comprueba primero las rutas, permisos y copias de seguridad en un entorno de prueba.

Los archivos config.local.ps1 y mysql.cnf están excluidos de Git para evitar subir credenciales.

## Gestor del servidor

El script gestor-servidor/gestor.ps1 supervisa authserver/worldserver y realiza copias SQL. El reinicio diario está desactivado por defecto; solo se activa si configuras HoraReinicio.

No ejecutes instalar.ps1 sin revisar primero la configuración. Registra una tarea programada de Windows que puede arrancar el gestor al iniciar sesión.

## Anuncios automáticos

El script anuncios-servidor/voz.ps1 envía anuncios y saludos mediante SOAP. Ejecútalo manualmente después de verificar la URI SOAP, los permisos de la cuenta GM y la consulta a las bases de datos.

Los ejemplos vienen orientados a AzerothCore. Para TrinityCore LK, ajusta SoapUri y los nombres de las bases según tu instalación.
