El instalador usa las semillas en español incluidas en database/seeds/
para crear el contenido inicial cuando faltan estos archivos o cuando
encuentra los antiguos placeholders vacíos [] de versiones MVC previas:

- noticias_es.json
- reglas_es.json
- guias_es.json

La inicialización se ejecuta una sola vez y no reemplaza contenido que ya
haya sido creado o editado por un GM. No borres la marca .seeds_initialized
salvo que quieras volver a ejecutar deliberadamente esta compatibilidad.
