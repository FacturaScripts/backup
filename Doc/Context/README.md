# Backup: contexto del equipo

Esta carpeta guarda **por qué el código es como es**: las decisiones que no se ven leyendo una sola clase, para que
todo el equipo y los agentes trabajen con el mismo contexto. Lee este índice y abre solo el tema o la decisión que
necesites.

Se puede dividir en tantos archivos y subcarpetas como haga falta; este índice dice qué hay en cada uno y se actualiza
en el mismo trabajo que cambia el código.

## Temas

- [`01-arquitectura.md`](01-arquitectura.md): piezas del plugin (controlador, `Lib`, cron, extensiones) y sus dependencias.
- [`02-copia-base-de-datos.md`](02-copia-base-de-datos.md): cómo se vuelca la base de datos en MySQL y en PostgreSQL.
- [`03-copia-de-archivos.md`](03-copia-de-archivos.md): el zip de archivos, qué carpetas excluye y `MyFiles/Backups`.
- [`04-restauracion.md`](04-restauracion.md): restaurar la base de datos y los archivos, y el acceso del administrador.
- [`05-puntos-delicados.md`](05-puntos-delicados.md): trampas del historial, riesgos de pérdida de datos y fallos vistos.
- [`06-copias-automaticas.md`](06-copias-automaticas.md): el trabajo del cron, la frecuencia y el límite de copias.
- [`07-ajustes.md`](07-ajustes.md): ajustes del plugin y la extensión de `EditSettings`.
- [`08-extension-listfacturacliente.md`](08-extension-listfacturacliente.md): el aviso de copia de más de 30 días.
- [`09-seguridad.md`](09-seguridad.md): seguridad y datos sensibles de las copias.
- [`10-evolucion.md`](10-evolucion.md): etapas del plugin según el historial.

## Decisiones

- [`0001-borrar-todas-las-tablas-antes-de-restaurar.md`](Decisiones/0001-borrar-todas-las-tablas-antes-de-restaurar.md): la restauración borra primero.
- [`0002-copias-en-myfiles-backups.md`](Decisiones/0002-copias-en-myfiles-backups.md): dónde se guardan las copias.
- [`0003-ajustes-propios-en-editsettings.md`](Decisiones/0003-ajustes-propios-en-editsettings.md): ajustes de la copia automática en el Panel de control.
- [`0004-zipstream-con-ziparchive-de-respaldo.md`](Decisiones/0004-zipstream-con-ziparchive-de-respaldo.md): ZipStream con ZipArchive de respaldo.
- [`0005-gestion-de-admin-al-restaurar.md`](Decisiones/0005-gestion-de-admin-al-restaurar.md): acceso del administrador tras restaurar.
- [`0006-limite-de-copias-por-tipo.md`](Decisiones/0006-limite-de-copias-por-tipo.md): el límite de copias se aplica por tipo.
- [`0007-volcado-y-restauracion-propios.md`](Decisiones/0007-volcado-y-restauracion-propios.md): volcado y restauración con código propio.
- [`0008-exclusiones-y-carpetas-ilegibles.md`](Decisiones/0008-exclusiones-y-carpetas-ilegibles.md): carpetas excluidas y archivos ilegibles.
