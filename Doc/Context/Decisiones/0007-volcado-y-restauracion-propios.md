# 0007. Volcado y restauración de la BD con código propio

- Fecha: 2026-06-30
- Commits: `15292d0`, `f2010bd`, `dc28b35`, `976676a`, `e9b0e6e`, `0407dea`, `00fc843`, `a5e7d9d`
- Estado: vigente (sustituye a las librerías `coderatio/simple-backup`, 2021, y `julio101290/mysql-backup`, `dd3ee81`,
  2026-03-11)

## Contexto

La restauración fallaba con un `TypeError` del core porque la librería no capturaba `PDOException` (`15292d0`), partía
el SQL por `;\n` y corrompía valores con HTML, CSS o varias líneas, y solo servía para MySQL.

## Decisión

`Lib/BackupSQL.php` genera el volcado (`generate`) y lo restaura (`restore`) con un troceado propio que respeta
cadenas, identificadores y comentarios, lee en streaming y soporta MySQL y PostgreSQL. `fixSqlFile` normaliza solo las
líneas estructurales. `restore()` detecta si el volcado es latin1 para poder restaurar copias de la librería antigua
(`dc28b35`). La dependencia se retiró de `composer.json` (`f2010bd`).

## Consecuencias

- El plugin es responsable del formato del volcado y de reconstruir el esquema en PostgreSQL (solo PK, índices y FK).
- Copias antiguas siguen siendo restaurables, pero hay que conservar la lógica de `fixSqlFile` y `isUtf8File`.
- `Init.php` sigue incluyendo `vendor/autoload.php`, ahora solo para ZipStream.
- Tests: `BackupSQLTest` (ciclo completo y regresión de `ENGINE=InnoDB` embebido).
