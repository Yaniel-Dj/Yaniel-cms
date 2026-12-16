# Yaniel CMS

CMS web para administrar y ofrecer servicios a servidores privados de **World of Warcraft: Wrath of the Lich King 3.3.5a**, basado en **AzerothCore**.

El repositorio contiene la versión PHP publicada actualmente. La aplicación está dentro de `www/`; esa carpeta es el directorio público que debe servir Apache o Nginx. Este README distingue las funciones que ya aparecen en el código de las mejoras de arquitectura que están planificadas.

---

## Características actuales

- **Cuentas:** registro e inicio de sesión mediante autenticación SRP6 compatible con AzerothCore.
- **Panel de cuenta:** información de cuenta y personajes, funciones de gestión disponibles en la web e historial relacionado con la tienda.
- **Armería:** consulta de personajes y equipamiento, con visualización 3D y recursos gráficos propios.
- **Ranking:** página de clasificación de personajes.
- **Sanciones:** consulta de sanciones.
- **Facciones:** información y recuento de personajes por facción.
- **Tienda:** catálogo de artículos, imágenes y operaciones de compra integradas con la economía del servidor.
- **Noticias y reglas:** contenido en español e inglés.
- **Guías:** guías de profesiones.
- **Rifas y códigos:** páginas para participar en rifas y canjear códigos.
- **Administración GM:** herramientas para gestionar artículos, noticias, reglas, usuarios, códigos y rifas.
- **Idiomas:** sistema de traducciones español/inglés.
- **Estado del servidor:** indicador de disponibilidad y tiempo activo (uptime).
- **Interfaz:** estilos propios, recursos gráficos, cursores personalizados y diseño adaptable.

Las funciones concretas disponibles dependen también de la configuración de las bases de datos y de los servicios de AzerothCore.

---

## Tecnologías

- PHP puro.
- MySQL o MariaDB.
- HTML, CSS y JavaScript.
- PDO para el acceso a bases de datos.
- GMP para las operaciones criptográficas SRP6.
- SOAP para las operaciones que requieren comunicación con el servidor de juego.
- Three.js y sus controles/cargadores para la visualización 3D de la armería.

No se utiliza Composer en la estructura publicada actualmente.

## Requisitos

- PHP **8.0 o superior**.
- Extensiones PHP necesarias según las funciones habilitadas: `pdo_mysql`, `gmp`, `soap`, `json` y `session`.
- MySQL 5.7+ o MariaDB compatible.
- Apache o Nginx.
- Servidor AzerothCore WotLK 3.3.5a.
- SOAP habilitado y configurado en AzerothCore para las funciones administrativas que lo utilicen.

---

## Estructura publicada del repositorio

La estructura de GitHub está organizada de esta manera:

```text
Yaniel-cms/
├── README.md
├── Mantenimiento.html
├── acore_shop.sql
└── www/                         # Raíz pública de la aplicación
    ├── .htaccess
    ├── config.php
    ├── index.php
    ├── cuenta.php
    ├── perfil.php
    ├── armeria.php
    ├── ranking.php
    ├── sanciones.php
    ├── facciones.php
    ├── tienda.php
    ├── noticias.php
    ├── reglas.php
    ├── guias.php
    ├── rifa.php
    ├── canjear.php
    ├── lang.php
    ├── lang_es.php
    ├── lang_en.php
    ├── noticias_es.json
    ├── noticias_en.json
    ├── reglas_es.json
    ├── reglas_en.json
    ├── admin/
    │   ├── index.php
    │   ├── codigos.php
    │   ├── items.php
    │   ├── noticias.php
    │   ├── reglas.php
    │   ├── rifas.php
    │   └── usuarios.php
    ├── ccs/                     # Nombre actual de la carpeta de estilos
    │   ├── admin.css
    │   ├── armeria.css
    │   ├── base.css
    │   ├── forms.css
    │   ├── guias.css
    │   ├── layout.css
    │   ├── noticias.css
    │   └── tienda.css
    ├── js/
    │   ├── armeria.js
    │   ├── tabs.js
    │   ├── uptime.js
    │   ├── three.min.js
    │   ├── three.module.js
    │   ├── GLTFLoader.js
    │   └── OrbitControls.js
    ├── Img/
    │   ├── armeria/
    │   │   ├── 3dmodels/
    │   │   ├── avatares/
    │   │   ├── clases/
    │   │   ├── facciones/
    │   │   ├── fondo/
    │   │   └── slots/
    │   ├── cursor/
    │   ├── fondo.jpeg
    │   ├── Alianza.webp
    │   └── Horda.webp
    └── uploads/
        └── tienda/
```

**Importante:** los nombres `Img/` y `ccs/` respetan las mayúsculas y la escritura que existen actualmente en GitHub. En servidores Linux las rutas distinguen mayúsculas y minúsculas. No renombres estas carpetas sin actualizar también todas las referencias PHP, CSS y JavaScript.

---

## Instalación

1. Clona el repositorio:

   ```bash
   git clone https://github.com/Yaniel-Dj/Yaniel-cms.git
   ```

2. Configura Apache o Nginx para que el **document root** apunte a la carpeta `Yaniel-cms/www`. No publiques la raíz completa del repositorio como directorio web.

3. Crea o importa las bases de datos de AzerothCore que utiliza tu instalación: autenticación, personajes, mundo y la base de datos de tienda. Revisa `acore_shop.sql` para el esquema de la tienda.

4. Edita `www/config.php` y configura los datos de conexión de tu propio entorno:
   - Host y puerto MySQL.
   - Base de datos de autenticación.
   - Base de datos de personajes.
   - Base de datos del mundo.
   - Base de datos de tienda.
   - Parámetros de conexión SOAP y cuenta GM, cuando corresponda.

5. Configura los permisos de escritura únicamente para los directorios o archivos que la aplicación necesite modificar, como el área de cargas de imágenes y los archivos JSON de contenido, si se administran desde la web.

6. Habilita y configura SOAP en AzerothCore si vas a utilizar las funciones que dependen de él.

7. Abre el dominio o la dirección local configurada en tu servidor web.

No copies credenciales de ejemplo a producción. Usa las credenciales reales de tu instalación y evita publicar secretos.

---

## Configuración y seguridad

- `www/config.php` contiene configuración sensible. No lo expongas ni publiques contraseñas reales.
- Usa HTTPS en producción.
- Usa un usuario MySQL con los privilegios mínimos necesarios; evita usar `root` desde la aplicación.
- Protege el panel `www/admin/` y conserva las comprobaciones de permisos GM.
- Restringe los permisos de escritura a los directorios que realmente los necesiten.
- Mantén copias de seguridad de las bases de datos antes de actualizar.
- Si alguna contraseña o clave real estuvo comprometida o subida al repositorio, cámbiala; quitarla del código no invalida una credencial ya expuesta.
- Revisa las reglas de `.htaccess` al desplegar en Apache. Si usas Nginx, configura reglas equivalentes para impedir el acceso a archivos de configuración, copias de seguridad y datos privados.

---

## Arquitectura y evolución

La versión que está publicada en `main` sigue siendo la aplicación PHP existente, con páginas y módulos organizados en `www/`. La nueva organización modular se plantea como una evolución del proyecto y no debe confundirse con una migración ya terminada.

La dirección de trabajo prevista es:

- Separar configuración, núcleo común, rutas, controladores, modelos y vistas.
- Mantener cada módulo funcional independiente (cuentas, armería, tienda, ranking, sanciones, noticias, guías y administración).
- Centralizar autenticación, sesiones, permisos, conexión a bases de datos y traducciones.
- Mantener compatibilidad con AzerothCore WotLK 3.3.5a.
- Mejorar la seguridad de formularios y operaciones sensibles.
- Conservar las funciones existentes y aplicar cambios de base de datos mediante actualizaciones controladas y no destructivas.

Las mejoras visuales solicitadas —incluida la unificación de iconos usando como referencia la armería, las rutas de imágenes de `Img/` y la presentación del uptime en días y horas— deben documentarse como terminadas únicamente cuando estén incorporadas y verificadas en el código de la versión correspondiente.

---

## Pruebas recomendadas

Después de instalar o actualizar, comprueba:

1. Registro, inicio y cierre de sesión.
2. Consulta de cuenta y personajes.
3. Carga de la armería y visualización 3D.
4. Ranking, sanciones y facciones.
5. Navegación por tienda y flujo de compra en un entorno de pruebas.
6. Noticias, reglas y guías en español e inglés.
7. Canje de códigos y participación en rifas.
8. Acceso al panel GM con una cuenta autorizada.
9. Conexión SOAP, si está habilitada.
10. Rutas de imágenes, estilos, JavaScript y visualización del estado del servidor.

---

## Créditos

- [AzerothCore](https://www.azerothcore.org/) — emulador del servidor.
- [Three.js](https://threejs.org/) — renderizado 3D de la armería.
- [Font Awesome](https://fontawesome.com/) — iconografía, cuando se utiliza.
- [Wowhead](https://www.wowhead.com/) — referencia de recursos e iconos de objetos.

---

**Yaniel CMS** — herramientas web para tu comunidad de World of Warcraft. 🐉
