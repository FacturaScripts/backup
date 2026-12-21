# Copia de la base de datos (MySQL y PostgreSQL)

`BackupSQL::generate()` (`Lib/BackupSQL.php:94`) escribe un único `.sql` en `MyFiles/Backups/` con nombre
`Y-m-d_H-i-s.sql`.

## Cómo es hoy

1. Crea la carpeta si falta (`backup-folder-create-error` si no puede). Usa `DataBase::type()`: solo `mysql` y
   `postgresql`; con otro motor registra `mysql-support-only` y devuelve `false` (`:105`).
2. Cabecera (`dumpHeader`, `:409`): comentarios con nombre de la BD, motor, versión, fecha, versión del core (`-- Core:`)
   y `-- Plugins:` con el nombre y la versión de cada plugin activo, separados por comas (sugerencia 4859), para saber con qué instalación
   restaurar una copia antigua. En MySQL añade
   `SET NAMES <mysql_charset>` y `SET FOREIGN_KEY_CHECKS = 0`.
3. Para cada tabla de `$db->getTables()`: estructura y datos.
   - **MySQL**: `DROP TABLE IF EXISTS` + `SHOW CREATE TABLE` (`mysqlTableStructure`, `:501`). Si es InnoDB y no trae
     `ROW_FORMAT`, añade `ROW_FORMAT=DYNAMIC` (evita el error 1118 «Row size too large» al restaurar). Si
     `SHOW CREATE TABLE` no devuelve `Create Table` (una vista), se omite la tabla y sus datos.
   - **PostgreSQL**: reconstruye el `CREATE TABLE` desde la introspección del core (`postgresqlTableStructure`, `:563`):
     columnas (las de tipo serie con `nextval(` se recrean como `SERIAL`/`BIGSERIAL`), clave primaria, índices
     agrupados por nombre y, al final del volcado, las claves foráneas y un `setval()` por cada columna serie. Por el
     código solo se emiten PRIMARY KEY, índices y FOREIGN KEY; no se emiten otras restricciones (UNIQUE, CHECK).
4. Datos (`tableData`, `:647`): `SELECT ... ORDER BY <clave primaria>` (o todas las columnas si no hay) paginado de
   1000 en 1000 con `selectLimit`; `INSERT` multifila que se parte al llegar a 1 000 000 de caracteres. Valores
   numéricos sin comillas, binarios en hexadecimal, resto con `escapeString`.
5. Escribe las sentencias diferidas y cierra. Si el archivo mide 0 avisa (`backup-empty-warning`), pero devuelve `true`.

## Por qué

- `ORDER BY` determinista: sin él la paginación podía duplicar u omitir filas (`0407dea`).
- Vistas excluidas: sus `INSERT` abortaban la restauración (`0407dea`).
- `setval()` al final: al recrear SERIAL la secuencia arrancaba en 1 y el primer `INSERT` tras restaurar colisionaba
  (`00fc843`).
- Soporte PostgreSQL añadido el 2026-06-30 (`976676a`); en 2022 el plugin mostraba que no estaba soportado (`7514313`).
- Volcado propio en lugar de librería: ver [0007](Decisiones/0007-volcado-y-restauracion-propios.md).

## Al cambiarlo

- `BackupSQLTest` hace un ciclo completo copia-restauración; necesita BD real y no usa una BD aislada.
- Cualquier cambio de formato debe seguir siendo restaurable por `BackupSQL::restore()` y por copias antiguas
  (ver [04](04-restauracion.md)).
- No hay tratamiento de excepciones en `generate()`: si algo lanza a mitad, queda un `.sql` incompleto en la carpeta
  (ver [05](05-puntos-delicados.md)).
