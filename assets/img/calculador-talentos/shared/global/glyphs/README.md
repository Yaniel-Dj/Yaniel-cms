# Iconos de glifos

Recursos locales del Calculador de talentos de Yaniel CMS para WotLK 3.3.5a.

El catálogo contiene 344 glifos activos: 281 sublimes y 63 menores, distribuidos entre las diez clases.

## Emblemas aportados para cada clase

Se inspeccionaron las 20 imágenes que subiste. Forman diez parejas de emblemas con colores y símbolos propios de cada clase. Se renombraron y se integraron al selector con este criterio: la primera imagen de cada pareja identifica los glifos sublimes (mayores) y la segunda los glifos menores. El nombre incluye el tipo y una abreviatura de clase:

| Clase | Sublime / mayor | Menor |
|---|---|---|
| Guerrero | `glifo-mayor-g.webp` | `glifo-menor-g.webp` |
| Paladín | `glifo-mayor-p.webp` | `glifo-menor-p.webp` |
| Cazador | `glifo-mayor-c.webp` | `glifo-menor-c.webp` |
| Pícaro | `glifo-mayor-pi.webp` | `glifo-menor-pi.webp` |
| Sacerdote | `glifo-mayor-s.webp` | `glifo-menor-s.webp` |
| Caballero de la Muerte | `glifo-mayor-cm.webp` | `glifo-menor-cm.webp` |
| Chamán | `glifo-mayor-ch.webp` | `glifo-menor-ch.webp` |
| Mago | `glifo-mayor-m.webp` | `glifo-menor-m.webp` |
| Brujo | `glifo-mayor-b.webp` | `glifo-menor-b.webp` |
| Druida | `glifo-mayor-d.webp` | `glifo-menor-d.webp` |

Estos emblemas se reutilizan para todos los glifos de la misma clase y categoría. Identifican visualmente la clase y el tipo de glifo; no pretenden ser una ilustración individual del efecto de cada hechizo.

El manifiesto `assets/data/wotlk-glyph-class-icons.json` conecta cada clase con sus dos archivos. El selector usa el emblema correspondiente tanto en la lista de opciones como en las ranuras seleccionadas. Las builds publicadas también muestran el mismo recurso local.

## Texturas individuales del cliente 3.3.5a

El catálogo conserva el `iconId` exacto de `GlyphProperties.dbc`. La carpeta `client-runes` sigue preparada para los 21 recursos individuales extraídos del cliente; esos archivos pueden sustituir en el futuro los emblemas de categoría cuando estén disponibles y verificados. No se descargan imágenes de servicios externos.
