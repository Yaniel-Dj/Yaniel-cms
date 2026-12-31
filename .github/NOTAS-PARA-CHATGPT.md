# Cambios preparados con Claude para Yaniel CMS (rama `pruebas`)

Ninguno está subido al repo (GitHub dio error 403 al escribir) ni probado en ejecución.
Por favor revisa cada archivo antes de integrarlo.

## 1. Ruleta (se paga con oro del juego)
- `ruleta.php` y `ruleta-admin.php`: raíz del proyecto.
- `app/Support/ruleta_config.php`: configuración (se guarda en `storage/ruleta.json`, requiere permiso de escritura).
- `app/Views/roulette/index.php` y `admin.php`. No reemplazar el `index.php` de la raíz.
- Revisar: cobro, reembolso si falla SOAP, `.character level` y `.send money`, IDs de ítems (41599, 49426).

## 2. Menú de tres rayitas
- `main.php` reemplaza `app/Views/layouts/main.php`.
- Ya incluye los enlaces Ruleta y Ruleta GM: **no pegar** las líneas de `LEEME-ruleta.txt`.
- Revisar: estilos en celular y que `site.js` / CSS no dependan de `.main-nav`.

## 3. Mapa
- Pegar al final de `assets/js/world-map.js`: `world-map-vuelos.js` (39 puntos en Rasganorte) y `world-map-transportes.js` (barcos y zepelines en Azeroth).
- Posiciones medidas sobre capturas; verificar visualmente. Lo ideal es integrarlas en el propio código del mapa.

## 4. Fuera de la web (opcional, Windows)
- `gestor-servidor.zip`: reinicio de procesos, copias de la base y reinicio diario.
- `voz-servidor.zip`: anuncios automáticos y saludos por SOAP.
- Contienen claves: no subirlos a GitHub ni ponerlos dentro de la web.

## Pendiente
- El último commit visto indica que no hay límite de intentos de login: conviene restaurarlo.
- El asistente/IA de la página solo se habló; no se construyó.
