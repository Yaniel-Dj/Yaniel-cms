YANIEL CMS - MODULO DE PROFESIONES
=================================

INTEGRACION
-----------
- Añade el directorio público /profesiones y el enlace en el menú principal.
- Conserva compatibilidad con la direccion antigua /profesiones.php.
- Muestra un directorio compacto con una tarjeta por personaje.
- Al abrir un personaje muestra todas sus profesiones en cuadros, con nivel
  actual/máximo, barra de progreso y porcentaje.
- Agrupa profesiones principales y secundarias; incluye búsqueda, filtros,
  paginación y enlace a ��Armería.

ARCHIVOS
--------
app/Controllers/ProfessionsController.php
app/Models/ProfessionRepository.php
app/Views/professions/index.php
app/Views/layouts/main.php (enlace del menú)
assets/css/professions.css
index.php (ruta y compatibilidad antigua)
tests/professions.php

DATOS Y SEGURIDAD
----------------
Lee datos locales de acore_characters (characters, character_skills,
guild_member y guild). No crea ni modifica tablas, no ejecuta migraciones y
no escribe en las bases de datos. No altera acore_shop, Img/ ni uploads/tienda/.
No usa APIs ni descargas externas. Las consultas con filtros usan parámetros
preparados.

VALIDACION
----------
Ejecutar desde la raíz:
  php tests/professions.php
  php -l index.php
  php -l app/Controllers/ProfessionsController.php
  php -l app/Models/ProfessionRepository.php
  php -l app/Views/professions/index.php
