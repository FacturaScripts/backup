# Puntos delicados

Lo que se rompe con facilidad, las trampas que el historial muestra y los fallos que se han visto al revisar el
código (no corregidos).

## Trampas que el historial muestra

- **Restauración y volcados antiguos**: el troceado del SQL por `;\n` de la librería anterior corrompía valores con
  HTML/CSS/multilínea (`15292d0`); inyectar `ROW_FORMAT` en cualquier línea con `ENGINE=InnoDB` rompía datos con SQL
  embebido (`dc28b35`); los volcados antiguos venían en latin1 (error 1366 al insertar en utf8mb4) (`dc28b35`). Por eso
  `fixSqlFile` solo toca líneas estructurales y `restore()` detecta la codificación.
- **PostgreSQL**: el backslash no escapa (`a5e7d9d`), las secuencias hay que reajustarlas (`00fc843`) y los índices y
  claves compuestos salen una fila por columna (`a5e7d9d`).
- **Memoria**: el parser leía el volcado entero con `file_get_contents` y agotaba `memory_limit` justo después de
  borrar las tablas (`e9b0e6e`); el zip se pasó a streaming y a un generador de archivos (`fab95a1`).
- **`stat failed` (errorcode 5431)**: `filesize()` sobre una copia borrada o ilegible entre el escaneo y la lectura
  (`1923021`); `loadBackupFiles` la ignora ahora.
- **Archivos ilegibles** (`open_basedir`, `mysql/`, `@eaDir`, enlaces rotos) hacían fallar el zip (`826ca6a`,
  `fab95a1`).
- **Charset**: errores al leer `config.php` para el charset (`912a862`, `89208c1`); la pestaña `settings` reescribe
  `FS_MYSQL_CHARSET` y `FS_MYSQL_COLLATE` en `config.php` (`switchDbCharsetAction`, `Controller/Backup.php:757`).

## Pérdida de datos y seguridad

- **La restauración borra primero y no es atómica** (`Controller/Backup.php:621-631`). Si `BackupSQL::restore()` falla,
  la BD queda vacía o parcial (el controlador solo reconecta y muestra el error, `:646-660`). No se hace copia previa.
- **El zip incluye `config.php`** (credenciales de la BD) y todo `Plugins/` y `Core/`, y se guarda en
  `MyFiles/Backups/`. Su protección depende del token de `MyFiles` del core y de que el servidor no sirva esa carpeta
  directamente (punto 3 de `SECURITY.md`).
- **Restaurar archivos puede copiar PHP a `Plugins/`**; con permiso `allowImport` equivale a ejecutar código. Es una
  decisión declarada en `SECURITY.md` (fuera de alcance).
- **El cambio de charset reescribe `config.php`** desde una petición GET con token (`switchDbCharsetAction`, `:757`);
  solo acepta `utf8` y `utf8mb4`.

## Fallos y deuda vistos al revisar

| Dónde | Qué pasa |
|---|---|
| `Translation/es_ES.json:30` | `mysql-support-only` dice «Este plugin solamente funciona sobre MySQL», pero el plugin soporta MySQL y PostgreSQL (`Lib/BackupSQL.php:105` solo se alcanza con otro motor). Texto desfasado. |
| `Controller/Backup.php:371` | `getMemoryLimitMb()` ya no se usa desde que se eliminó `defaultChecks()` (`d0f494c`). Tampoco se usa la traducción `backup-memory-warning` (`Translation/es_ES.json:13`). |
| `Extension/Controller/ListFacturaCliente.php:38` | Lee `Cache::get('latest-backup-date')` pero ningún código del plugin lo guarda; en la práctica cada carga del listado escanea `MyFiles/Backups`. |
| `Extension/Controller/ListFacturaCliente.php:38` (aviso) | El texto del aviso `last-backup-more-30d` dice «Copias de seguridad» pero la opción del menú se llama **Copia de seguridad**. |
| `Controller/Backup.php:371` | Además de no usarse, `getMemoryLimitMb()` hace que las páginas de ayuda antiguas sobre el aviso de memoria (`backup-memory-warning`) describan un mensaje que ya no sale. |
| `Cron.php:30` | La constante se llama `monthly-backup` aunque la frecuencia es configurable (diaria, semanal o mensual). Es también el nombre del canal de log y del trabajo; cambiarlo duplicaría el trabajo. |
| `Cron.php:46-47` y `XMLView/SettingsBackup.xml` | `monthly_day` admite hasta 31 y se pasa a `CronJob::everyDay()`, que construye `date('Y-m-31')`. Por el código del core (`Core/Model/CronJob.php:181-184`), en meses de menos días parece que la fecha se desborda al mes siguiente; no está comprobado con una ejecución. |
| `Cron.php:94-123` | `applyBackupLimit()` borra por extensión todos los `.sql` y `.zip` de `MyFiles/Backups` (no solo los de nombre válido) y también las copias hechas a mano. Se ejecuta aunque `createBackup()` haya fallado. |
| `Cron.php:125-138` | Si la copia SQL falla no se hace la de archivos, pero el límite se aplica igualmente y puede borrar copias buenas sin sustituirlas. |
| `Lib/BackupSQL.php:94-155` | `generate()` no captura excepciones: un fallo a mitad deja un `.sql` incompleto en la carpeta que el listado muestra como una copia válida. |
| `Controller/Backup.php:287-298` | En `deleteBackupAction`, si se borra el `.sql` y el `.zip` no existe, se avisa de error pero el `.sql` ya está borrado. |
| `Controller/Backup.php:98`, `:186`, `Lib/BackupSQL.php:188`, `:428` | El valor por defecto de `mysql_charset` es `utf8` en unos sitios y `utf8mb4` en otro (`restore()`). |
| `Lib/BackupSQL.php:563-642` | En PostgreSQL no se vuelcan restricciones UNIQUE ni CHECK. Por el código, `DbUpdater::rebuild()` posterior (`Controller/Backup.php:664`) puede reconstruirlas desde las tablas XML, pero no está verificado. |
| `Controller/Backup.php:495` | Comentario con errata («xip»); `:682` línea con espacios al final. Sin efecto. |
| `Lib/BackupSQL.php:647-706` | La paginación con `OFFSET` sobre tablas grandes se hace más lenta a medida que avanza (deducción por el patrón; no medido). |

## Al cambiarlo

- Prueba copia y restauración en MySQL y en PostgreSQL (el workflow ejecuta ambas).
- Cualquier cambio en el nombre de los archivos (`Y-m-d_H-i-s`) afecta a `parseBackupFileName`, a
  `ListFacturaCliente`, al orden de `applyBackupLimit` (`rsort` por nombre) y a las copias ya existentes.
