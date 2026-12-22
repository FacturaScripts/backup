# Restauración

Hay dos acciones independientes en la pestaña `restore`: restaurar la base de datos (`restore-backup`) y restaurar
archivos (`restore-files`). Ambas piden token de formulario y el permiso `allowImport`.

## Restaurar la base de datos (`restoreBackupAction`, `Controller/Backup.php:547`)

1. Recibe `db_file` por subida (`.sql` o `.sql.gz`; el `.gz` se descomprime con `unzipDatabase`, `:817`). La subida
   viene de la pestaña, no del historial: no se puede restaurar desde una copia guardada en `MyFiles/Backups`.
2. `BackupSQL::fixSqlFile()` (`Lib/BackupSQL.php:43`) copia el SQL a `MyFiles/Tmp/restore-<uniqid>.sql`, añadiendo el
   `;` a las líneas `SET time_zone` y forzando `ROW_FORMAT=DYNAMIC` solo en la línea de opciones de tabla (empieza por
   `)`). Las líneas de datos no se tocan.
3. `checkDbBackupCharset()` (`:148`) lee las primeras 1000 líneas, busca `CHARSET=utf8|utf8mb3|utf8mb4` y lo compara con
   `mysql_charset` del `config.php`; si no coincide, aborta. Con varios charsets mezclados avisa y recomienda el plugin
   Fixer. Sin `CHARSET=` (p. ej. un volcado de PostgreSQL) lo da por válido.
4. Valida los campos de gestión del admin (ver abajo) antes de tocar la BD.
5. **Borra todas las tablas** de la BD (`SET FOREIGN_KEY_CHECKS=0` en MySQL; `DROP TABLE ... CASCADE` en PostgreSQL) y
   cierra la conexión del core (`:633-643`).
6. Abre una conexión PDO propia con los datos de `config.php` y llama a `BackupSQL::restore()` (`:169`).
7. Si falla: muestra el error real (`backup-restore-error`), añade una pista si es «Row size too large», reconecta,
   limpia la caché y borra el temporal. Si va bien: `DbUpdater::rebuild()`, limpia caché, aplica la acción de admin,
   borra las cookies `fsNick` y `fsLogkey` y redirige a `login`.

### `BackupSQL::restore()`

Importa en streaming (trozos de 64 KB; solo se guarda en memoria la sentencia en curso) con un troceado propio que
respeta cadenas `'...'`, identificadores con acento grave y comentarios (`--`, `#`, `/* */`), y ejecuta cada sentencia
con `PDO::exec`. Antes detecta si el volcado es UTF-8 válido (`isUtf8File`, `:364`); si no, asume latin1 (copias de la
librería antigua) y ajusta `SET NAMES` o `client_encoding`. En MySQL intenta desactivar `innodb_strict_mode` y las
claves foráneas; en PostgreSQL pone `session_replication_role = 'replica'`. Cada ajuste ignora el fallo si faltan
privilegios. El backslash solo es escape en MySQL.

### Acceso del administrador tras restaurar

Opción `admin_action` (`none`, `update`, `create`): cambiar la contraseña del usuario `admin` (o el primer admin) con
opción de desactivar el 2FA, o crear un administrador nuevo. Se exige coincidencia y una contraseña de al menos 8
caracteres con letra y número (`:605`, `:626`). Ver [0005](Decisiones/0005-gestion-de-admin-al-restaurar.md).

## Restaurar archivos (`restoreFilesFromZip`, `:717`)

Extrae el zip en `MyFiles/Tmp/zip_backup` (lo vacía antes y lo borra si falla o al terminar) y `moveFiles()` (`:490`)
copia desde ahí: el contenido de `Plugins/` a `Plugins/` y el de `MyFiles/` a `MyFiles/`; si el zip no trae carpeta
`MyFiles`, copia todo a `MyFiles/`. **Nunca sobrescribe**:

- **`MyFiles`**: `copyMissing()` (`:216`) recorre también las carpetas que ya existen y añade solo los archivos que faltan
  (tests `testRestoreFilesFromZipKeepsExistingFolders` y `testRestoreFilesFromZipCompletesExistingFolders`). Se saltan
  `Cache` y `Tmp`, que pueden venir en un zip hecho a mano.
- **`Plugins`**: un plugin que ya existe se salta entero, para no mezclar archivos de versiones distintas, y se avisa con
  `restore-files-existing-plugins`. `Backup` sale siempre en ese aviso si está en la copia, porque hace falta para restaurar.

Tampoco sobrescribe `MyFiles/plugins.json`, así que los plugins restaurados quedan desactivados. Por tanto restaura lo
que falta, no devuelve los archivos al estado de la copia. No restaura `config.php`, `Core/` ni otras carpetas.

## Qué protege y qué no

- Protege: nombres de archivo (path traversal) en descarga y borrado; el temporal va en `MyFiles/Tmp` con nombre único
  y no en la raíz (`cfa7ef4`); limpieza si falla la extracción (`85c7b1a`).
- No protege: no hay copia previa automática ni transacción antes de borrar las tablas; si la importación falla, la
  base de datos queda vacía o a medias (ver [05](05-puntos-delicados.md)). Restaurar un zip puede copiar código PHP a
  `Plugins/`; `SECURITY.md` lo declara fuera de alcance para usuarios con acceso a la página.

## Al cambiarlo

Tests: `BackupSQLTest` (ciclo completo, `fixSqlFile`) y `BackupControllerTest` (restauración de archivos y
`parseBackupFileName`). No ejecutes la restauración sobre una instalación con datos que importen.
