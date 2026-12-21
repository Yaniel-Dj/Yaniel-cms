# Recursos del calculador de talentos WotLK 3.3.5a

Estructura basada en los nombres de directorio del repositorio original:
[CraftedRO/Offline-talent-calculator-for-WotLK-3.3.5a](https://github.com/CraftedRO/Offline-talent-calculator-for-WotLK-3.3.5a).

## Directorios originales

- `class-images/`: imágenes de selección de clase. El original utiliza, por ejemplo, `class-images/class/rogue.jpg`.
- `images/`: recursos generales, como `logo.png` y `favicon.ico`.
- `shared/`: recursos compartidos del calculador.
- `talents/`: recursos organizados por clase. El original carga archivos desde rutas como `talents/Rogue/` y hojas de estilo bajo `talents/rogue/`.

Se conservan deliberadamente los nombres y la capitalización del proyecto original para que, al integrar los archivos y adaptar sus rutas a `assets/img/calculador-talentos/`, no se rompan las referencias. No se han añadido todavía imágenes ni archivos del motor; estos directorios son la estructura preparada para recibirlos.

La carpeta se mantiene dentro de `assets/img/calculador-talentos/` en la rama `pruebas`; no modificar `main`.
