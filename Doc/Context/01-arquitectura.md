# Arquitectura

Plugin `Backup` (versión 3.8, `min_version = 2026.1`, PHP 8.1, requiere la extensión `zip`). Crea, descarga y restaura
copias de la base de datos (MySQL/MariaDB y PostgreSQL) y de los archivos de la instalación, y programa copias
automáticas con el cron del core. No declara otros plugins en `require`.

## Cómo es hoy

| Pieza | Qué hace |
|---|---|
| `Controller/Backup.php` | Página «Copia de seguridad» (menú `admin`). Una sola clase con todas las acciones: crear, descargar, borrar, restaurar BD, restaurar archivos y cambiar el charset de MySQL. Carga el listado de copias. |
| `View/Backup.html.twig` | Tres pestañas: `download` (crear + historial), `restore` (BD y archivos) y `settings` (charset + resumen de la copia automática). |
| `Lib/BackupSQL.php` | Volcado y restauración de la base de datos con código propio (sin librería de terceros). |
| `Lib/BackupFile.php` | Zip de los archivos de la instalación (ZipStream, con ZipArchive de respaldo). |
| `Cron.php` | Programa el trabajo `monthly-backup` según los ajustes y aplica el límite de copias. |
| `Init.php` | Carga `vendor/autoload.php`, registra las dos extensiones y fija los valores por defecto de los ajustes. |
| `Extension/Controller/EditSettings.php` | Añade `Assets/JS/BackupSettings.js` a la pantalla de ajustes. |
| `Extension/Controller/ListFacturaCliente.php` | Avisa en el listado de facturas de cliente si la última copia SQL tiene más de 30 días. |
| `XMLView/SettingsBackup.xml` | Campos de ajuste de la copia automática (se muestran en `EditSettings`). |
| `Test/main/` | Tests de PHPUnit; `.github/workflows/tests.yml` los lanza solo cuando cambia el código. |

El controlador y el cron usan las mismas clases (`BackupSQL::generate()` y `BackupFile::generate()`): se refactorizó
para eso (`bf6bd17`). El parámetro `$channel` solo cambia el canal de log (`monthly-backup` en el cron).

Las dependencias de Composer se reducen hoy a `maennchen/zipstream-php ^3.0` (más las extensiones `mbstring` y `zip`).
`composer.json` desactiva `platform-check` para que PHP de 32 bits no rompa la instalación (README).

## Por qué

El controlador y las librerías se referencian por `FacturaScripts\Dinamic\Lib\...`, así que otro plugin podría
sustituir `BackupSQL` o `BackupFile`. El historial no explica un motivo concreto; es la convención del core.

## Al cambiarlo

- `Controller/Backup.php` usa tabuladores como sangría y el resto de archivos usa espacios.
- Las claves de traducción propias llevan prefijo `backup-` desde `0fd592d`; las genéricas (`restore`, `database`...)
  vienen del core. Se comprobó que todas las claves usadas existen en `Translation/es_ES.json` o en el core.
- La documentación pública (README) enlaza artículos de facturascripts.com sobre memoria insuficiente y `open_basedir`.
