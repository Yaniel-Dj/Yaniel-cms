YANIEL CMS — COLECCIÓN LOCAL DE MONTURAS
=========================================

FUNCIONAMIENTO
--------------
La pestaña "Monturas" se incorpora a la ficha de cada personaje dentro de
/armeria?guid=GUID&tab=monturas.

La colección se calcula con:
- acore_characters.character_spell: hechizos aprendidos por el personaje.
- database/seeds/mounts_wotlk.json: catálogo local base compatible con WotLK 3.3.5a.

Cada montura se cuenta una sola vez aunque tenga varios hechizos alternativos.
Los hechizos se consideran aprendidos cuando specMask es mayor que cero.
La página muestra conseguidas, pendientes, porcentaje y filtros por nombre,
estado y tipo (terrestre, voladora y acuática).

LOCAL / SIN SERVICIOS EXTERNOS
------------------------------
No se consulta la API de Blizzard ni ningún servicio externo al abrir la página.
El CMS no crea, altera ni migra tablas. No modifica acore_shop ni realiza
escrituras en las bases de datos del emulador.

Las ilustraciones de categoría son SVG locales del propio CMS. No se usan
imágenes remotas. Los nombres del catálogo están en su denominación base WotLK.

MONTURAS PERSONALIZADAS
-----------------------
Para añadir una montura de un módulo custom, edita
database/seeds/mounts_wotlk.json y añade una entrada en "mounts":
- key: identificador único en minúsculas.
- name_es: nombre de la montura en español.
- spell_ids: uno o más spell IDs que enseñan la montura.
- type: ground, flying o aquatic.

Los spell IDs múltiples permiten agrupar variantes de la misma montura y evitar
que el contador las duplique.

MONTURAS CUSTOM DE YANIEL
-------------------------
Las 115 monturas personalizadas entregadas para este reino se guardan por separado
en `database/seeds/mounts_custom_yaniel.json`, sin alterar el catálogo base de 249.
La importación identifica cada montura mediante `item_template.entry` y el hechizo
que enseña el objeto (`spellid_2` con `spelltrigger_2 = 6`). Los objetos recibidos
son 445081–445195 y aportan 115 hechizos únicos (123456 y 150054–150167).
Los SQL confirman nivel requerido 70, equitación 300 y la descripción de invocación
limitada a Terrallende/Rasganorte; por eso se clasifican como voladoras. La velocidad
individual se deja como «Por verificar»: esos SQL no contienen el porcentaje real.

Los SQL `creature_template` y `creature_template_model` aportan 146 criaturas y
146 asignaciones de display model (122140–122285). No se fuerza una relación entre
esos modelos y los hechizos: los archivos entregados no incluyen el dato DBC que
permite confirmar qué criatura invoca cada hechizo. Esto no afecta al seguimiento
de propiedad; las imágenes de la web se pueden subir desde el Panel GM y se guardan
localmente en `uploads/monturas`.

VALIDACIÓN
----------
Desde la raíz del CMS:
  php tests/armory-mounts.php
  php -l app/Controllers/ArmoryController.php
  php -l app/Models/ArmoryRepository.php
  php -l app/Models/MountCatalog.php
  php -l app/Views/armory/partials/character.php
  php -l app/Views/armory/partials/mounts.php

El catálogo inicial se contrastó con la lista de hechizos de monturas de
azerothcore/mod-npc-all-mounts y se limitó a hechizos de montura, excluyendo
la habilidad de equitación. El catálogo es editable para adaptarse a mounts
custom del reino.
