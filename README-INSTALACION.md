# Yaniel CMS MVC — paquete de instalación y actualización

Este paquete es una versión MVC propia en PHP + MySQL, sin Composer ni frameworks externos. Está organizada para extraerse directamente en `public_html`: `index.php` y `install.php` están en la raíz.

## Instalación inicial

1. Haz una copia de seguridad de los archivos actuales y de las cuatro bases de datos AzerothCore.
2. Extrae el ZIP directamente en `public_html` o en la raíz del dominio.
3. Comprueba que estén al mismo nivel `index.php`, `install.php`, `.htaccess`, `app/`, `assets/`, `database/`, `storage/` y `uploads/`. **Copia también tu carpeta `Img/` original junto a `index.php`** (no se sobrescribe ni se incluye en este ZIP).
4. Da permisos de escritura a `storage/`, `storage/logs/`, `storage/cache/`, `storage/content/` y `uploads/tienda/` para el usuario PHP.
5. Abre `https://tu-dominio/install.php`, introduce MySQL, el host del juego y las credenciales SOAP y pulsa **Guardar configuración e instalar**.
6. Si marcaste «Guardar sin probar conexiones», vuelve a `install.php` y pulsa **Actualizar tablas del CMS** cuando las bases estén accesibles.
7. Tras instalar, conserva `install.php` solo si necesitas utilizar su actualización protegida; usa una contraseña de administrador fuerte y limita el acceso a esa página mediante el hosting cuando sea posible.

## Actualizar una instalación MVC existente

1. Haz copia de seguridad de la carpeta y de `acore_shop`.
2. Sube el contenido de este ZIP reemplazando los archivos MVC anteriores, pero **no reemplaces tu `.env`**.
3. Abre `install.php` y pulsa **Actualizar tablas del CMS**. La actualización ejecuta las migraciones `001_operation_ledger.sql` y `002_shop_runtime.sql` de forma aditiva.
4. En esa misma página pulsa **Probar bases MySQL** y **Probar SOAP**. SOAP debe devolver información del servidor; si falla, revisa `SOAP.Enabled`, la IP autorizada, `RealmID = -1`, el nivel GM y las credenciales del usuario SOAP.
5. Cierra sesión y vuelve a entrar para actualizar la marca de permisos GM de tu sesión.
6. No importes `acore_shop.sql` sobre una base existente: el volcado histórico contiene `DROP TABLE`.

## Módulos que incluye esta versión

- Inicio, registro e inicio de sesión SRP6 compatible con AzerothCore.
- Mi cuenta conserva cinco pestañas: personajes, cambio de contraseña SRP6, historial de compras, canje de códigos y compra de boletos de la rifa actual. La recuperación de personajes se retiró de la interfaz y de las acciones del apartado.
- Tienda de objetos con pago en oro de personaje desconectado, envío por SOAP, registro de compra y reembolso cuando una entrega falla antes de confirmarse.
- Panel GM con administración de artículos y fotografía; noticias y reglas en español con alta, edición y eliminación; cuentas, rangos GM y sanciones; sanciones individuales de personajes; códigos de canje; rifas.
- Canje de códigos de recompensa en oro u objetos.
- Noticias y reglas disponibles únicamente en español. El instalador copia el contenido de inicio cuando faltan los archivos o cuando encuentra los antiguos archivos vacíos `[]`; conserva las noticias, reglas y guías que ya haya editado un GM. Esta compatibilidad se ejecuta una sola vez.
- 14 guías de profesiones WotLK 1–450: Minería, Herboristería, Peletería, Sastrería, Herrería, Joyería, Alquimia, Encantamiento, Ingeniería, Inscripción, Desuello, Cocina, Pesca y Primeros Auxilios.
- Facciones, ranking, sanciones públicas paginadas, perfil público por `?guid=` y armería con equipo, estadísticas y reputaciones.
- Mi cuenta: las tres acciones POST (cambio de contraseña, canje y compra de boletos) pasan por CSRF; descuentos y cobros reutilizan los servicios con control de repetición y comprobación de propiedad del personaje.
- Temporizador de Conquista del Invierno: lee el tiempo restante y el estado de batalla directamente desde `acore_characters.worldstates`.
- Armería pública migrada a MVC: `ArmoryController` gestiona la petición, `ArmoryRepository` consulta personajes/equipo/reputación, `ArmoryPresenter` concentra presentación y las vistas están divididas en parciales. Conserva búsqueda, ficha del personaje, gremio, título, equipo, tooltips, estadísticas, reputaciones y visor 3D original.
- Los iconos de clase usan el ID real de `characters.class` y la ruta exacta `Img/armeria/clases/{ID}.png`; los avatares usan `Img/armeria/avatares/{raza}-{género}.png`, sin sustituir una clase ausente por el icono de Guerrero.
- Compatibilidad de redirección para las antiguas rutas `.php` (incluidas las páginas del panel GM), conservando sus parámetros GET.

## Requisitos del hosting

- PHP 8.1 o superior.
- Extensiones: `pdo_mysql`, `gmp`, `soap`, `gd`, `mbstring`, `fileinfo`, `json` y `session`.
- MySQL/MariaDB con permisos para consultar las bases `acore_auth`, `acore_characters`, `acore_world` y para crear/actualizar las tablas del CMS en `acore_shop`. El temporizador de Wintergrasp necesita permiso de lectura sobre `acore_characters.worldstates` y que `Wintergrasp.Enable = 1` en `worldserver.conf`.
- Apache con `mod_rewrite` y `AllowOverride All`, o reglas equivalentes en el servidor.
- Worldserver SOAP accesible desde PHP. En AzerothCore, habilita `SOAP.Enabled`, permite la IP del hosting en la lista de IP autorizadas y configura una cuenta GM de servicio con permisos de administrador y `RealmID = -1`. `SOAP_HOST` debe apuntar al worldserver desde la máquina donde corre PHP; no uses `127.0.0.1` si el CMS y el worldserver están en servidores distintos.
- Para subir fotos, activa GD y Fileinfo, configura `upload_max_filesize` y `post_max_size` en al menos 5 MB (8 MB recomendado) y permite escribir en `uploads/tienda/`.
- Para comprar en la tienda, el personaje elegido debe estar desconectado y tener oro suficiente. El objeto se envía por correo del juego mediante SOAP.

## Carpeta Img original

La carpeta `Img/` se conserva fuera del paquete para no duplicar los recursos que ya tienes. Debe quedar en la raíz del sitio, al mismo nivel que `index.php`. La armería busca los recursos primero bajo el `DOCUMENT_ROOT` y después bajo la raíz del proyecto. Los iconos de clase solo se muestran cuando existe el PNG del ID exacto, para evitar enseñar por error el icono de otra clase. Para el visor 3D también deben estar las bibliotecas `/js/three.min.js`, `/js/GLTFLoader.js`, `/js/OrbitControls.js` y los modelos en `Img/armeria/3dmodels/character/`.

## Notas importantes

- La armería conserva la distribución del PHP original: cabecera del personaje, pestañas Equipo/Estadísticas/Reputación, ocho ranuras a cada lado del modelo y tres ranuras inferiores. La lógica está separada en controlador, repositorio, presentador y vistas parciales.
- El visor 3D se carga desde las bibliotecas y modelos locales ya instalados; estos recursos no se empaquetan ni se reemplazan en este ZIP. Si alguno falta, la página mostrará un aviso dentro del visor.
- La estructura y sintaxis PHP/JSON se validan en esta entrega. Ejecuta también `php tests/armory.php` para probar las rutas de imágenes, el mapeo de clase, los recursos de avatar y el renderizado de la ficha sin conectarse a MySQL. El entorno de construcción no tiene `pdo_mysql`, `gmp`, `soap` ni `gd`, por lo que las operaciones reales de MySQL, SRP6, SOAP, sanciones y subida de imágenes deben probarse en una copia de staging con las extensiones habilitadas.
- Las sanciones usan `account_banned` para cuentas y `character_banned` para personajes. La tabla `character_banned` pertenece a la base de personajes. Si tu compilación personalizada de AzerothCore no incluye esas tablas, el panel mostrará un aviso en lugar de fingir que el baneo se aplicó.
- La web original y el repositorio GitHub no se modifican con este paquete. Mantén una copia de seguridad hasta probar el nuevo sitio.

## Seguridad

- Cambia cualquier credencial que haya estado expuesta en un repositorio público. Usa credenciales MySQL de mínimo privilegio y un usuario SOAP dedicado.
- Mantén `APP_DEBUG=false` en producción y HTTPS activo.
- No publiques `.env`; `.htaccess` bloquea los directorios privados y archivos de configuración.
- `uploads/tienda/` permite imágenes, pero bloquea la ejecución de scripts.


## Instalación automática de `acore_shop`

- El instalador comprueba `acore_auth`, `acore_characters` y `acore_world`, pero no las crea ni modifica.
- `acore_shop` es la única base de datos que Yaniel CMS crea e instala.
- En una base nueva o vacía importa `database/install/acore_shop.sql`, una copia saneada del SQL original sin `DROP TABLE`, `CREATE DATABASE`, `USE` ni cambios de sesión.
- Si ya existen tablas, no reimporta los datos originales. Ejecuta migraciones idempotentes pendientes y verifica las tablas funcionales y las tablas internas de control.
- Las migraciones registradas se vuelven a comprobar contra las tablas reales para reparar tablas faltantes.
- No importes manualmente el volcado SQLyog original sobre una base con datos.
