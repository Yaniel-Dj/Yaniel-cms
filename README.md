# Yaniel CMS MVC

CMS en PHP + MySQL para servidores **World of Warcraft: Wrath of the Lich King 3.3.5a**, compatible con **AzerothCore**.

Esta edición utiliza una arquitectura MVC propia, sin Composer ni frameworks externos. El punto de entrada de la aplicación es `index.php`, ubicado en la raíz del sitio.

> **Sobre esta documentación:** la estructura descrita corresponde al paquete instalable **Yaniel CMS MVC v2**. Los archivos PHP originales que ya estaban publicados en `www/` se mantienen sin modificaciones en este repositorio; esta actualización cambia únicamente este README.

---

## Características

- Registro e inicio de sesión con autenticación SRP6 compatible con AzerothCore.
- Gestión de cuenta, personajes e historial de compras.
- Tienda con pagos en oro del personaje desconectado y entrega mediante SOAP.
- Panel GM para administrar artículos, imágenes, noticias, reglas, cuentas, rangos GM, sanciones, códigos y rifas.
- Canje de códigos por oro u objetos.
- Guías de profesiones WotLK 1–450 en español e inglés.
- Ranking, facciones, sanciones públicas, perfiles y armería 2D.
- Traducciones español/inglés.
- Instalador y actualización de tablas del CMS.
- Registro de operaciones y protecciones CSRF y de sesión.

La disponibilidad de cada función depende de la configuración de MySQL y de los servicios de AzerothCore.

## Tecnologías

- PHP 8.1 o superior.
- MySQL / MariaDB mediante PDO.
- HTML, CSS y JavaScript.
- MVC propio: controladores, modelos/repositorios, servicios y vistas.
- SRP6 mediante GMP.
- SOAP para operaciones con AzerothCore.
- Apache con `mod_rewrite`.

No requiere Composer.

## Requisitos del servidor

Extensiones PHP:

- `pdo_mysql`
- `gmp`
- `soap`
- `gd`
- `mbstring`
- `fileinfo`
- `json`
- `session`

También se necesita:

- Apache con `mod_rewrite` habilitado.
- Permisos de escritura para `storage/` y `uploads/tienda/`.
- Para subir imágenes: `upload_max_filesize` y `post_max_size` de al menos 5 MB (8 MB recomendado).
- SOAP de AzerothCore habilitado y accesible desde el servidor web. Se recomienda una cuenta GM de servicio dedicada con los permisos necesarios y `RealmID = -1`.

---

## Estructura del paquete MVC v2

El ZIP se extrae directamente en la raíz del dominio o en la carpeta pública configurada en el hosting. El archivo `index.php` queda en esa raíz.

```text
YanielCMS/
├── index.php                    # Entrada principal y enrutamiento
├── router.php                   # Enrutador para servidor PHP integrado
├── .htaccess                    # Reglas Apache y URLs amigables
├── .env.example                 # Plantilla de configuración
├── install.php                  # Instalador y actualización de tablas
├── favicon.svg                  # Icono del sitio
├── README.md
├── README-INSTALACION.md
├── MIGRATION_STATUS.md
├── ESTADO-MIGRACION.md
│
├── app/
│   ├── bootstrap.php             # Inicialización de la aplicación
│   ├── Core/                     # Núcleo MVC y componentes comunes
│   │   ├── Auth.php
│   │   ├── Csrf.php
│   │   ├── Database.php
│   │   ├── Env.php
│   │   ├── Flash.php
│   │   ├── Guard.php
│   │   ├── Http.php
│   │   ├── JsonStore.php
│   │   ├── Router.php
│   │   ├── Session.php
│   │   ├── Translator.php
│   │   └── View.php
│   ├── Controllers/              # Controladores de cada módulo
│   │   ├── AccountController.php
│   │   ├── AdminController.php
│   │   ├── AuthController.php
│   │   ├── HomeController.php
│   │   ├── PublicPageController.php
│   │   ├── RaffleController.php
│   │   ├── RedeemController.php
│   │   └── ShopController.php
│   ├── Models/                   # Repositorios y acceso a datos
│   │   ├── AccountRepository.php
│   │   ├── CharacterRepository.php
│   │   ├── ContentRepository.php
│   │   ├── GuideRepository.php
│   │   ├── RaffleRepository.php
│   │   └── ShopRepository.php
│   ├── Services/                 # Lógica de negocio e integraciones
│   │   ├── AccountService.php
│   │   ├── ContentSeedService.php
│   │   ├── GameStatusService.php
│   │   ├── GiftCodeService.php
│   │   ├── ImageUploadService.php
│   │   ├── OperationLedger.php
│   │   ├── RaffleService.php
│   │   ├── ShopPurchaseService.php
│   │   ├── SoapService.php
│   │   └── Srp6Service.php
│   └── Views/                   # Plantillas de presentación
│       ├── account/
│       ├── admin/
│       ├── armory/
│       ├── content/
│       ├── errors/
│       ├── guides/
│       ├── home/
│       ├── layouts/
│       ├── news/
│       ├── ranking/
│       ├── raffle/
│       ├── redeem/
│       ├── rules/
│       ├── sanctions/
│       └── shop/
│
├── assets/
│   ├── css/
│   │   └── site.css
│   └── js/
│       └── site.js
│
├── database/
│   ├── migrations/               # Cambios incrementales del esquema
│   │   ├── 001_operation_ledger.sql
│   │   └── 002_shop_runtime.sql
│   └── seeds/                    # Contenido inicial ES/EN
│       ├── guias_en.json
│       ├── guias_es.json
│       ├── noticias_en.json
│       ├── noticias_es.json
│       ├── reglas_en.json
│       └── reglas_es.json
│
├── storage/
│   ├── backups/
│   ├── cache/
│   ├── content/                  # Contenido administrable
│   └── logs/
│
├── uploads/
│   └── tienda/                   # Imágenes subidas para la tienda
│
└── tests/
    ├── admin_content.php
    ├── seeds.php
    └── smoke.php
```

### Responsabilidad de las carpetas

| Ruta | Función |
|---|---|
| `app/Core/` | Sesiones, seguridad, base de datos, rutas, vistas y traducciones. |
| `app/Controllers/` | Recibe las solicitudes y coordina cada módulo. |
| `app/Models/` | Consulta y organiza los datos de MySQL. |
| `app/Services/` | Ejecuta reglas de negocio, SRP6, SOAP, tienda y rifas. |
| `app/Views/` | Contiene las plantillas HTML/PHP. |
| `assets/` | CSS y JavaScript del sitio. |
| `database/` | Migraciones SQL y datos iniciales en español e inglés. |
| `storage/` | Contenido, caché, registros y copias de seguridad. |
| `uploads/` | Archivos cargados desde el panel, como imágenes de tienda. |
| `tests/` | Pruebas de humo y comprobaciones internas. |

---

## Instalación

1. Haz una copia de seguridad de los archivos y de todas las bases de datos.
2. Sube y extrae el paquete MVC v2 en la raíz pública del dominio. Deben quedar `index.php` e `install.php` directamente en esa carpeta.
3. Configura Apache para permitir las reglas de `.htaccess` y habilita `mod_rewrite`.
4. Abre `/install.php` desde el navegador y completa la configuración de las bases de datos `acore_auth`, `acore_characters`, `acore_world` y `acore_shop), además de los datos del servidor y SOAP.
5. Comprueba desde el instalador la conexión MySQL y la conexión SOAP.
6. Inicia sesión con una cuenta GM autorizada y verifica los módulos que vayas a utilizar.

Para actualizar una instalación MVC anterior, conserva el archivo `.env`, `storage/content/` y `uploads/tienda/`; reemplaza el código y utiliza la opción **Actualizar tablas del CMS** del instalador.

No sobrescribas una base de datos que ya tenga información con volcados SQL históricos sin revisar primero su contenido. Algunos volcados pueden contener instrucciones destructivas como `DROP TABLE`.

## Configuración y seguridad

- Copia `.env.example` como `.env` y configura allí los valores privados que solicite el instalador.
- No publiques `.env`, contraseñas, claves ni credenciales SOAP.
- Utiliza HTTPS en producción.
- Utiliza un usuario MySQL con privilegios mínimos; no uses `root` desde la aplicación.
- Limita los permisos de escritura a `storage/` y `uploads/tienda/`.
- Restringe el acceso al panel GM y utiliza una cuenta de servicio SOAP dedicada.
- Mantén copias de seguridad antes de actualizar.
- Cambia inmediatamente cualquier credencial que haya sido expuesta.

## Integración con AzerothCore

La aplicación está orientada a AzerothCore WotLK 3.3.5a. Las operaciones que requieren comunicación con el reino dependen de que SOAP esté habilitado, que el hosting pueda alcanzar `SOAP_HOST` y que la cuenta de servicio tenga los permisos adecuados.

La tienda realiza operaciones relacionadas con el oro del personaje y la entrega por SOAP. Debe probarse primero en un entorno de pruebas para verificar la configuración y el comportamiento de entrega y reembolso.

## Limitaciones conocidas

- La armería MVC v2 presenta personajes, equipo, nivel de objeto, estadísticas y reputaciones en 2D. No incorpora el visor 3D original porque el paquete de recursos GLTF y texturas no está incluido.
- El tema MVC no es una reproducción exacta píxel por píxel del diseño PHP original.
- La integración debe validarse en un entorno de pruebas contra las bases MySQL y el servidor AzerothCore reales. Las pruebas locales del paquete no sustituyen esa validación.
- La carpeta de imágenes original `Img/` no forma parte de este paquete MVC v2; si se reutilizan esos recursos, deben copiarse por separado y sus rutas deben estar configuradas en las vistas correspondientes.

## Pruebas recomendadas

- Registro, inicio y cierre de sesión.
- Consulta de cuenta y personajes.
- Ranking, facciones, sanciones, perfil y armería.
- Navegación y compra de artículos en un reino de pruebas.
- Canje de códigos y participación en rifas.
- Gestión de noticias y reglas en ambos idiomas.
- Administración GM y operaciones SOAP.
- Carga de imágenes y permisos de escritura.
- Rutas amigables, CSS, JavaScript y favicon.

## Créditos

- [AzerothCore](https://www.azerothcore.org/) — emulador del servidor.
- [PHP](https://www.php.net/) — lenguaje de la aplicación.
- [Three.js](https://threejs.org/) — proyecto original, cuando corresponda a recursos externos reutilizados.

---

**Yaniel CMS** — plataforma web para tu comunidad de World of Warcraft. 🐉
