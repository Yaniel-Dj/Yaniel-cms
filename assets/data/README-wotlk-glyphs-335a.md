# Catálogo de glifos WotLK 3.3.5a

El catálogo de ejecución es `wotlk-glyph-data-335a-es.json`. Contiene **344 glifos disponibles** para el cliente 3.3.5a: 281 sublimes y 63 menores.

## Conteo por clase

| Clase | Sublimes | Menores | Total |
|---|---:|---:|---:|
| Guerrero | 27 | 7 | 34 |
| Paladín | 28 | 6 | 34 |
| Cazador | 27 | 6 | 33 |
| Pícaro | 28 | 6 | 34 |
| Sacerdote | 27 | 6 | 33 |
| Caballero de la Muerte | 27 | 6 | 33 |
| Chamán | 28 | 7 | 35 |
| Mago | 29 | 6 | 35 |
| Brujo | 29 | 6 | 35 |
| Druida | 31 | 7 | 38 |
| **Total** | **281** | **63** | **344** |

## Criterio de versión

- Se validan los IDs de propiedad, hechizo, objeto e icono contra las estructuras de glifos del cliente 3.3.5a (`GlyphProperties.dbc`, `GlyphSlot.dbc` y su correspondencia de hechizos).
- Se excluyen entradas que no pertenecen al conjunto disponible de 3.3.5a: Glifo del pingüino (43361) y Glifo del cachorro de oso (43362), añadidos en WotLK Classic 3.4.0; Glifo de Envenom (45908), retirado antes de 3.3.5a; además de entradas posteriores y glifos obsoletos.
- No se importan datos de talentos ni glifos del cliente 3.4.5. Las pruebas comprueban versión, conteos, unicidad de IDs y correspondencia de tipo/icono.

## Iconos

`iconId` conserva el `GlyphIconId` de la DBC. Los 21 recursos de interfaz se enumeran en `wotlk-glyph-icon-map-335a.json` y en `assets/img/calculador-talentos/shared/global/glyphs/client-runes/README.md`.

Cuando estén disponibles, sube las texturas como `{iconId}.webp` o `{iconId}.png` en esa carpeta. El calculador busca WebP, luego PNG y finalmente usa `glyph-placeholder.svg`. Las imágenes de insignias de clase son recursos distintos y no sustituyen las runas de glifo.

## Runtime

El catálogo, las insignias de clase y los iconos son recursos locales. La interfaz no necesita CDN ni peticiones a Wowhead/WoWCalc para funcionar.
