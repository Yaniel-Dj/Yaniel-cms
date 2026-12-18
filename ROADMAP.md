# Hoja de ruta de Yaniel CMS

Este documento reúne las líneas de trabajo del proyecto. No representa una promesa de fecha de entrega: cada cambio se prioriza según su impacto, estabilidad y pruebas disponibles.

## Automatización ya configurada

Los siguientes flujos y documentos ya están añadidos al repositorio. Su funcionamiento queda pendiente de confirmarse con las primeras ejecuciones de GitHub Actions:

- Comparación de archivos entre Releases consecutivas y aviso en Discord.
- Validación de sintaxis PHP en cada Push y Pull Request.
- Análisis CodeQL para el código PHP y actualizaciones semanales de GitHub Actions mediante Dependabot.
- Informe semanal de actividad y métricas del repositorio.
- Registro de descargas de los ZIP adjuntos a Releases.
- Notificaciones de actividad: Issues, comentarios, revisiones, ramas y resultados de los análisis.

## Próximas áreas de mejora

- [ ] Ampliar las pruebas funcionales cuando existan entornos reproducibles para AzerothCore y MySQL.
- [ ] Mantener documentación de instalación y actualización sincronizada con el código.
- [ ] Revisar periódicamente alertas de seguridad y actualizaciones automáticas.
- [ ] Añadir métricas adicionales cuando aporten información útil y verificable.

## Cómo proponer una mejora

Abre un Issue usando la plantilla **Propuesta para la hoja de ruta**. Describe el problema que resuelve, el resultado esperado y, si aplica, los módulos afectados.

## Estados

- **Propuesto:** idea registrada, todavía sin compromiso de implementación.
- **En evaluación:** se está revisando alcance, compatibilidad y prioridad.
- **En curso:** trabajo iniciado.
- **Completado:** implementado y validado en el entorno correspondiente.

Las tareas solo se marcarán como completadas cuando el trabajo esté realmente verificado.
