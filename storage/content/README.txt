El instalador usa las semillas bilingües incluidas en database/seeds/ para
crear el contenido inicial cuando faltan estos archivos o cuando encuentra
los antiguos placeholders vacíos [] de versiones MVC previas:

- noticias_es.json / noticias_en.json
- reglas_es.json / reglas_en.json
- guias_es.json / guias_en.json

La inicialización se ejecuta una sola vez y no reemplaza contenido que ya
haya sido creado o editado por un GM. No borres la marca .seeds_initialized
salvo que quieras volver a ejecutar deliberadamente esta compatibilidad.
