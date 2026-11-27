# Seguridad y datos sensibles

Qué controla el plugin, qué da por supuesto y qué datos sensibles maneja.

## Cómo es hoy

- **Permisos**: la página usa los permisos del controlador. Crear y descargar piden `allowExport`; borrar,
  `allowDelete`; restaurar BD y archivos, `allowImport`; cambiar el charset, `allowUpdate`. Todas las acciones validan el
  token de formulario (`validateFormToken`). Las descargas y el cambio de charset van por GET con `multireqtoken`.
- **Nombres de archivo**: `getBackupFilePath()` (`Controller/Backup.php:357`) acepta solo nombres simples `sql` o `zip`
  en `MyFiles/Backups` (`cfa7ef4`).
- **Temporales**: `MyFiles/Tmp` con nombre único, no en la raíz de la instalación (`cfa7ef4`, `85c7b1a`).
- **Datos sensibles que contienen las copias**: el `.sql` lleva toda la BD (usuarios con su hash de contraseña, claves
  de 2FA si están guardadas, datos de clientes, ajustes) y el `.zip` lleva `config.php` (credenciales de la BD) y los
  plugins. Por eso la carpeta `MyFiles/Backups` solo debe ser accesible con el token del core.
- **Restauración y administradores**: restaurar sustituye toda la BD y puede crear un administrador o cambiar su
  contraseña y desactivar el 2FA (ver [04](04-restauracion.md)).
- **Contraseñas**: las de las acciones de admin viajan por POST, no se registran en logs y se validan con mínimo de 8
  caracteres, una letra y un número; `User::setPassword()` hace el cifrado.
- La restauración usa las credenciales de `config.php` (`db_user`, `db_pass`) para abrir su propia conexión PDO.

## Qué dice `SECURITY.md`

Política de reporte privado por GitHub (5 días hábiles). Dentro de alcance: acceso sin autenticación o sin permiso,
tokens, path traversal, CSRF, inyección SQL y XSS. Fuera de alcance: lo concedido por diseño a quien tiene acceso a la
página (descargar todo y restaurar), copias maliciosas subidas por un usuario de confianza (incluidos plugins con
PHP), servidores que sirvan `MyFiles` directamente, y agotamiento de memoria, tiempo o disco.

## Por qué

La política se añadió el 2026-09-28 (`e793c30`) y las correcciones de path traversal y temporales el 2026-07-16
(`cfa7ef4`), en una revisión de seguridad hecha con ayuda de asistentes (consta en el pie del commit).

## Al cambiarlo

- Una acción nueva sobre archivos de `MyFiles/Backups` debe pasar por `getBackupFilePath()` y validar token y permiso.
- No pongas rutas, credenciales ni nombres de la BD en mensajes de log: el `.sql` descargado ya lleva el nombre de la
  BD en la cabecera y en el nombre del archivo.
