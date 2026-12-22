# Copia de archivos (zip) y carpeta MyFiles/Backups

`BackupFile::generate()` (`Lib/BackupFile.php:56`) comprime la instalación en `MyFiles/Backups/Y-m-d_H-i-s.zip`.

## Cómo es hoy

- **Qué entra**: todo `FS_FOLDER` (no solo `MyFiles`), salvo `EXCLUDED_FOLDERS` (`:49`): `MyFiles/Backups/`,
  `MyFiles/Cache/`, `MyFiles/Tmp/` y `Dinamic/`. Por el código, entran por tanto `config.php`, `Plugins/`, `Core/` y
  los `.zip` del usuario (`cfa7ef4`; test `testZipIncludesUserZipFiles`).
- **Recorrido** (`getFilesToZip`, `:103`): generador sobre `RecursiveDirectoryIterator` con `SKIP_DOTS`, que poda las
  carpetas excluidas sin entrar en ellas, salta lo que no es legible o no es archivo normal y usa `CATCH_GET_CHILD`
  para saltar subcarpetas que lancen excepción (`open_basedir`, carpetas como `mysql/` o `@eaDir`, según el README).
- **Escritura** (`zipFolder`, `:159`): `ZipStream` escribiendo a un stream de archivo (soporta 2.x y 3.x); si PHP es de
  32 bits (`canUseZipStream`, `:83`) o ZipStream falla, reintenta con `ZipArchive` (`:183`). Un fallo de ZipStream se
  registra como aviso, y uno de ZipArchive como error (`backup-files-error`).
- **Carpeta** `MyFiles/Backups/`: la crea la primera vez que se necesita. Los nombres válidos son
  `AAAA-MM-DD_HH-MM-SS.(sql|zip)` (`parseBackupFileName`, `Controller/Backup.php:524`); cualquier otro archivo se
  ignora en el listado. El listado agrupa por día y por marca de tiempo (`loadBackupFiles`, `:422`); si el `.sql` y el
  `.zip` se crean en segundos distintos, salen en filas distintas.
- **Descarga y borrado**: solo nombres simples con extensión `sql` o `zip` (`getBackupFilePath`, `:382`; rechaza `/`,
  `\` y `..`). La descarga lleva token en la URL (`multireqtoken`) y el nombre descargado lleva el prefijo
  `<db_name>_`.
- El core sirve `/MyFiles/*` por el controlador `Myfiles` con token por archivo (`SECURITY.md`); el plugin no añade
  protección propia a la carpeta.

## Por qué

- Guardar antes de descargar y poder ver, descargar y borrar copias antiguas desde la interfaz: ver
  [0002](Decisiones/0002-copias-en-myfiles-backups.md).
- ZipStream para no cargar el zip en memoria (antes había un aviso de memoria insuficiente, `f13c97e`, eliminado en
  `d0f494c`); ZipArchive de respaldo y exclusiones: ver [0004](Decisiones/0004-zipstream-con-ziparchive-de-respaldo.md)
  y [0008](Decisiones/0008-exclusiones-y-carpetas-ilegibles.md).

## Al cambiarlo

- Tests: `BackupFileTest`, `BackupFileUnreadableFoldersTest`, `BackupFileZipArchiveTest`.
- Las entradas de `EXCLUDED_FOLDERS` llevan `/` final para no excluir otras carpetas con el mismo prefijo (`cfa7ef4`).
