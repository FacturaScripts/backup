# Copias automáticas (cron) y límite de copias

`Cron.php` programa un único trabajo, `monthly-backup`, que crea la copia SQL y la de archivos y después aplica el
límite de copias.

## Cómo es hoy

- `run()` (`Cron.php:32`) sale sin hacer nada si está activo el plugin `SpaceInstance` o `CityInstance` (entornos donde
  se supone que las copias se gestionan de forma centralizada; `cc3132b`).
- Lee los ajustes del grupo `backup` (ver [07](07-ajustes.md)) y configura el trabajo con el core:
  - `1 month`: `everyDay($dayOfMonth, $hour)`.
  - `1 week`: `everyMondayAt`... `everySundayAt` según `weekly_day` (1 a 7; otro valor cae en lunes).
  - `1 day`: `everyDayAt($hour)`.
  - Cualquier otra cosa: no programa nada.
- Los métodos del core se llaman sin `strict`, así que recuperan ejecuciones perdidas (estilo anacron:
  `Core/Model/CronJob.php`, `everyDayAux`).
- Al ejecutarse: `createBackup()` (`:125`) llama a `BackupSQL::generate('monthly-backup')` y, si va bien, a
  `BackupFile::generate('monthly-backup')`; registra `backup-sql-error`, `backup-zip-error` o `backup-created` en el
  canal `monthly-backup`. Después `applyBackupLimit()`.
- `applyBackupLimit()` (`:94`): si `max_backups` es 0 o menor no hace nada. Si no, para `sql` y `zip` por separado,
  ordena los nombres con `rsort` (más recientes primero, porque el nombre es la fecha), conserva los `max_backups`
  primeros y borra el resto, con un `info` `backup-deleted` por archivo. El límite es por tipo: 3 significa 3 SQL y
  3 zip (test `testLimiteSeAplicaASqlYZipPorSeparado`).

## Por qué

- Primera versión: cron semanal fijo (`94cb2db`, 2025-01-08). Frecuencia, día y hora configurables a partir de
  `996fd4b` y `b0cbb8a` (ver [0003](Decisiones/0003-ajustes-propios-en-editsettings.md)).
- Límite de copias: roadmap 4772 (`9809496`, 2026-06-26) y campo en los ajustes (`0088889`).

## Al cambiarlo

- Tests: `CronApplyBackupLimitTest` (sin límite, borrado por antigüedad, SQL y zip por separado).
- El nombre del trabajo es el del canal de log; ver [05](05-puntos-delicados.md) sobre su nombre desfasado y sobre
  los casos en que el límite borra aunque la copia nueva haya fallado.
