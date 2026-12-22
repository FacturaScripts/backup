# 0006. Límite de copias por tipo en el cron

- Fecha: 2026-06-26 (campo en ajustes 2026-06-30)
- Commits: `9809496`, `0088889`
- Estado: vigente

## Contexto

Con copias diarias o semanales la carpeta `MyFiles/Backups` crece sin fin (roadmap 4772, citado en el commit).

## Decisión

`Cron::applyBackupLimit()` (`Cron.php:100`) conserva las `max_backups` copias más recientes de cada extensión (`sql` y
`zip` por separado) ordenando los nombres con `rsort`, y borra el resto con un `info` en el canal `monthly-backup`. Con
0 no hace nada, y es el valor por defecto. El ajuste está en `XMLView/SettingsBackup.xml`.

## Consecuencias

- Se aplica a todos los `.sql` y `.zip` de la carpeta, incluidas las copias manuales y las de nombre no válido.
- Solo se ejecuta si la copia automática ha creado los dos archivos. Antes también se aplicaba tras un fallo y podía
  borrar copias buenas sin sustituirlas.
- Tests: `CronApplyBackupLimitTest` y `CronScheduleTest`.
