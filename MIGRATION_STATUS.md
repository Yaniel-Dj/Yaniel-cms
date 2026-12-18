# Estado de migración — Yaniel CMS MVC

Este archivo remite al estado actualizado del paquete. Consulta `ESTADO-MIGRACION.md` y `README-INSTALACION.md` para el inventario de módulos, correcciones aplicadas, requisitos y límites de verificación.

## Correcciones incluidas en esta revisión

- Panel GM: reconocimiento de nivel GM sin RealmID codificado y persistencia del valor de acción en los formularios que usan botones con `name`.
- Gestión bilingüe ES/EN de noticias y reglas: crear, editar y eliminar.
- Administración de cuentas y personajes: ban, desban, rangos GM y expulsión por SOAP cuando procede.
- Códigos de regalo: alta, activación/desactivación, eliminación y canje en oro u objetos.
- Tienda: compra con oro del personaje, reserva anti-repetición, envío SOAP y devolución cuando la entrega falla y se confirma el reembolso.
- Fotografías de artículos: validación MIME/tamaño/dimensiones, conversión JPG, previsualización, sustitución y eliminación.
- Mi cuenta: cinco pestañas funcionales (personajes, cambio de contraseña, historial, canjear código y rifa actual). La recuperación de personajes se eliminó de la interfaz y de las acciones.
- Guías bilingües de 14 profesiones, armería con equipo, estadísticas y reputaciones, y temporizador de Conquista del Invierno sincronizado con `acore_characters.worldstates`.
- Instalador de `acore_shop`: crea la base si falta, importa el SQL original saneado solo en una base nueva/vacía, detecta instalaciones existentes, evita reimportaciones y ejecuta migraciones aditivas pendientes con verificación de tablas. Las bases `acore_auth`, `acore_characters` y `acore_world` solo se comprueban; no se crean ni modifican.

## Límites conocidos

- La armería no incluye el visor 3D original porque el repositorio público recuperable no contiene los modelos GLTF y sus texturas.
- El tema MVC no es una reproducción píxel por píxel del sitio original.
- La entrega no puede afirmar una prueba de integración contra el AzerothCore real: el entorno de construcción no dispone de `pdo_mysql`, `gmp`, `soap` ni `gd`.

Haz copia de seguridad y ejecuta `install.php` → **Actualizar tablas del CMS** antes de probar. El SQL original está incluido en `database/install/acore_shop.sql` sin instrucciones destructivas; el instalador lo ejecuta únicamente cuando `acore_shop` es nueva o está vacía.
