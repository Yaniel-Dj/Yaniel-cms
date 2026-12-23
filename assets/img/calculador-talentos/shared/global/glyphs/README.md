# Iconos de glifos

Recursos locales del Calculador de talentos de YanielCMS para WotLK 3.3.5a.

El catálogo contiene 344 glifos activos de 3.3.5a: 281 sublimes y 63 menores. Se excluyen entradas no disponibles para jugadores en esa versión o retiradas antes de 3.3.5a.

## Imágenes subidas

Los archivos `IMG_3939.webp` a `IMG_3958.webp` forman diez parejas de emblemas visuales con el color de cada clase. El manifiesto `assets/data/wotlk-glyph-class-icons.json` conserva esa agrupación y la interfaz los muestra junto al encabezado de la clase.

Estas parejas **no se asignan a glifos individuales** porque no existe una correspondencia verificada entre cada imagen y los 345 registros del catálogo.

## Icono de cada glifo

Cada registro conserva su `iconId` exacto de `GlyphProperties.dbc` 3.3.5a. El archivo `assets/data/wotlk-glyph-icon-map-335a.json` relaciona esos 21 identificadores con sus rutas internas de `SpellIcon.dbc`. Mientras no se disponga de la imagen individual correcta extraída del cliente, la interfaz usa `glyph-placeholder.svg`, que es local y no depende de servicios externos.

Cuando se incorporen iconos individuales, deben guardarse aquí y enlazarse por identificador comprobado; no se deben asignar por aproximación.
