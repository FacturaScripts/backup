# 0003. Ajustes propios de la copia automática en EditSettings

- Fecha: 2026-02-02 (primera versión 2025-09-05)
- Commits: `996fd4b`, `b0cbb8a`, `b1ca880`
- Estado: vigente

## Contexto

El cron era semanal y fijo (`94cb2db`). Se quiso que el usuario decidiera cuándo se hace la copia (`996fd4b`),
que entonces extendía la vista `SettingsDefault` y guardaba los valores en el grupo `default`.

## Decisión

`XMLView/SettingsBackup.xml` crea una pestaña propia en `EditSettings` con frecuencia, día de la semana, día del mes,
hora y límite de copias, guardados en el grupo `backup` (`b0cbb8a`). `Extension/Controller/EditSettings.php` carga
`Assets/JS/BackupSettings.js` para mostrar solo el día que corresponde. `Cron.php` lee del grupo `backup`.
`Init::update()` fija los valores por defecto. La página `Backup` muestra un resumen (`b1ca880`).

## Consecuencias

- Los valores de la versión anterior en `default` ya no se leen.
- Cualquier ajuste nuevo debe añadirse en cuatro sitios (ver [07](../07-ajustes.md)).
- El JS depende de los id de columna `backup_frequency`, `backup_weekly_day` y `backup_monthly_day`.
