YANIEL CMS - ARCHIVOS DBC DE VUELOS (WOTLK 3.3.5a)

Copia directamente en esta carpeta estos tres archivos originales:
- TaxiNodes.dbc
- TaxiPath.dbc
- TaxiPathNode.dbc

No los renombres y no los pongas dentro de otra subcarpeta.
YanielCMS busca aquí automáticamente cuando las tablas SQL taxi*_dbc están vacías.

No necesitas importar estos archivos a MySQL ni reiniciar WorldServer.
El usuario con el que se ejecuta PHP debe tener permiso de lectura sobre los tres archivos.

Si prefieres guardarlos en otra ubicación, configura WORLD_DBC_PATH en .env.
