# Catálogo de nombres de logros WotLK

La página /logros?guid=GUID muestra el historial de logros de un personaje, los puntos y la fecha guardada por el emulador.

El CMS obtiene los títulos en este orden:

1. world.achievement_dbc, si contiene columnas Title_Lang_esES o Title_Lang_esMX.
2. world.achievement, si esa tabla incluye columnas de nombre o título.
3. El archivo local Achievement.dbc del cliente WotLK 3.3.5a.

Para que aparezcan los nombres de todos los logros oficiales, copia el archivo original Achievement.dbc de tu cliente 3.3.5a a esta carpeta con este nombre exacto:

assets/data/achievements/Achievement.dbc

No hace falta importar el archivo a MySQL ni ejecutar migraciones. El CMS solo lo lee localmente. Los logros personalizados pueden obtener su nombre desde world.achievement_dbc cuando el texto esté guardado en sus columnas Title_Lang_*.

Las fechas proceden de characters.character_achievement.date, que el emulador guarda como marca de tiempo Unix. Se convierten usando la zona horaria configurada en APP_TIMEZONE.
