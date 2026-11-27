# Ajustes del plugin y extensión de EditSettings

Los ajustes de la copia automática viven en el grupo `backup` de `Tools::settings()` y se editan en `EditSettings`
(pestaña `SettingsBackup`), no en la página del plugin. La pestaña `settings` de la página `Backup` solo los muestra
en lectura y enlaza a `EditSettings?activetab=SettingsBackup`.

## Cómo es hoy

| Ajuste | Valor por defecto (`Init.php:44-48`) | Efecto |
|---|---|---|
| `frequency` | `1 week` | `1 day`, `1 week` o `1 month` (`XMLView/SettingsBackup.xml`). |
| `weekly_day` | `1` | Día de la semana (1 lunes a 7 domingo); solo aplica con `1 week`. |
| `monthly_day` | `1` | Día del mes (1 a 31); solo aplica con `1 month`. |
| `hour` | `3` | Hora de ejecución (0 a 23). |
| `max_backups` | `0` | Copias a conservar por tipo; 0 = sin límite (la vista muestra «unlimited»). |

- `Init::update()` escribe esos valores por defecto con `Tools::settings()` y `settingsSave()` en cada actualización
  del plugin; `Init::init()` registra las extensiones y `uninstall()` está vacío.
- `Extension/Controller/EditSettings.php` solo añade `Assets/JS/BackupSettings.js` en `createViews`. El JS espera
  100 ms a que Select2 esté listo, comprueba que existen los contenedores `#backup_frequency`, `#backup_weekly_day` y
  `#backup_monthly_day` (si no, está en otra pestaña de ajustes) y muestra el día de la semana con `1 week`, el día
  del mes con `1 month` y ninguno con `1 day`.
- `XMLView/SettingsBackup.xml` tiene una columna `name` oculta y de solo lectura, como el resto de vistas de ajustes
  del core.
- La pestaña `settings` de la página `Backup` (`View/Backup.html.twig`) también permite cambiar el charset de MySQL
  (`utf8` o `utf8mb4`, ver [05](05-puntos-delicados.md)) y muestra si la copia automática está en 1 día, 1 semana o
  1 mes.

## Por qué

Los ajustes estaban primero en `default` (`996fd4b`, de un contribuidor externo) y se movieron a un grupo propio con
vista propia el 2026-02-02 (`b0cbb8a`). Ver [0003](Decisiones/0003-ajustes-propios-en-editsettings.md).

## Al cambiarlo

- Si añades un ajuste, ponlo también en `Init::update()`, en `XMLView/SettingsBackup.xml`, en `Cron.php` y en la
  pestaña `settings` del controlador (`privateCore`, `Controller/Backup.php:100-105`) y la vista.
- `Backup.php` pone `cron_frequency`, `cron_hour`, etc. como propiedades públicas solo para pintarlas en la vista.
