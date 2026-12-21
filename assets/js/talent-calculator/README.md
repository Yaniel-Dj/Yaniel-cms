# Yaniel CMS — Calculador de talentos WotLK 3.3.5a

El calculador de Yaniel utiliza como fuente de datos y referencia funcional el proyecto **Offline talent calculator for WotLK 3.3.5a**, de CraftedRO:

- Repositorio original: https://github.com/CraftedRO/Offline-talent-calculator-for-WotLK-3.3.5a
- Revisión consultada: `4c8013cf40d0edf84625430eaf43b86d97880ae0`
- Licencia de la fuente: GNU General Public License v3.0. Se conserva una copia en este directorio.

## Adaptación a Yaniel CMS

Los datos de clases, árboles, talentos, rangos, posiciones, descripciones y prerrequisitos se preparan en `assets/data/wotlk-talent-data.json` a partir de la información del calculador original.

La lógica de selección, desbloqueo por niveles de árbol, prerrequisitos, asignación y retirada de puntos, reinicio y compartición de builds está adaptada al frontend de Yaniel en `assets/js/talent-calculator.js`. No se carga el HTML de CraftedRO ni se utiliza su diseño de página.

Los scripts de detección de navegadores antiguos y analítica del proyecto de referencia no son necesarios para el funcionamiento local del calculador moderno y no se ejecutan aquí.

Esta adaptación modifica la fecha de integración: 21 de diciembre de 2026.
