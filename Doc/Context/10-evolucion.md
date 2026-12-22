# Evolución

Etapas según los 124 commits del historial (2021-06-29 a 2026-12-21). Manda el código actual.

## Etapas

1. **2021-2023, versión mínima** (`c7dd8b6`, `a312049`): un controlador que descarga la BD (con la librería
   `coderatio/simple-backup`) y los archivos. 2022: aviso de que PostgreSQL no estaba soportado (`7514313`), fecha y
   hora en las descargas (`e8efd17`), comprobación de `pdo_mysql` (`87f8203`). 2023: aviso de memoria insuficiente
   (`f13c97e`, `0bfa017`).
2. **Junio 2024, restauración** (`f99c1cb` a `f271214`): se restauran también los archivos, se comprueba el charset,
   se borran las tablas antes de importar (`a031d6d`), se aceptan `.sql.gz` (`f0d06d7`), descargas con token y
   botones bloqueados (`6530898`), arreglos en Windows (`602969b`).
3. **Enero 2025, copias guardadas y cron** (`94cb2db`, `187b01b`, `aa073b3`): las copias se guardan en
   `MyFiles/Backups`, se listan, descargan y borran; aparece `Cron.php` (semanal) y el aviso de 30 días en
   `ListFacturaCliente`.
4. **2025, ajustes y compatibilidad**: charset de `config.php` (`912a862`, `89208c1`), refactor del controlador
   (`17b11d5`, `41b1869`), versión 3.4 (`b1057c9`), frecuencia configurable (`996fd4b`), comprobación de `zip`
   (`856b5e1`).
5. **Febrero 2026, ajustes propios**: sección `SettingsBackup` en `EditSettings` (`b0cbb8a`), UI Bootstrap 5 y detección
   de varios charsets (`8f7af66`), resumen de la copia automática (`b1ca880`), desactivación con `SpaceInstance` o
   `CityInstance` (`cc3132b`).
6. **Marzo 2026, refactor y tests**: se cambia la librería de volcado (`dd3ee81`, a `julio101290/mysql-backup`), una
   sola clase para controlador y cron (`bf6bd17`), primeros tests y CI (`488033b`), gestión del admin al restaurar
   (`f6b7a72`), ZipStream (`451dce8`), listado por días (`ccd1023`), versión 3.5 (`4d06fd3`).
7. **Junio-julio 2026, volcado y restauración propios**: límite de copias (`9809496`, `0088889`), importador propio y
   fuera la librería (`15292d0`, `f2010bd`), soporte PostgreSQL (`976676a`, `00fc843`), copias antiguas (`dc28b35`),
   streaming y volcado determinista (`e9b0e6e`, `0407dea`), seguridad (`cfa7ef4`), nombres no válidos ignorados
   (`6ae0b9a`).
8. **Agosto-noviembre 2026, robustez**: descarga sin petición duplicada (`a6c06b8`), `SECURITY.md` (`e793c30`),
   extracción en `MyFiles/Tmp` (`85c7b1a`), PHP 8.5 en CI (`582795c`), ZipArchive de respaldo y exclusiones
   (`826ca6a`, `e223c4f`, `fab95a1`), arreglo de `stat failed` (`1923021`), versión 3.8 (`242d30e`), claves
   `backup-` (`0fd592d`), CI solo con cambios de código (`7d54905`).
9. **Noviembre-diciembre 2026, versión 3.9** (`7989fab`): los avisos de restauración y de copia no encontrada nombran el
   archivo (`87c224c`, `21091ac`), actualizador de traducciones que valida lo descargado (`bdf67a6`), documentación en
   `Doc/` (`196bfd7`, `4b9eb58`) y versiones del core y de los plugins en la cabecera del `.sql` (`073e4f5`).
10. **Diciembre 2026, después de la 3.9**: la copia mensual respeta los meses cortos, el límite no borra si falla la copia
   nueva y la restauración de archivos completa las carpetas de `MyFiles` que ya existen.

## Partes abandonadas

- Las librerías `coderatio/simple-backup` y `julio101290/mysql-backup` ya no están (ver
  [0007](Decisiones/0007-volcado-y-restauracion-propios.md)).
- El aviso de memoria insuficiente (`defaultChecks()`) se eliminó en `d0f494c`; quedan `getMemoryLimitMb()` y la
  traducción `backup-memory-warning` sin uso.
- La extensión `Extension/XMLView/SettingsDefault.xml` y `Assets/JS/EditSettings.js` de `996fd4b` ya no existen: se
  sustituyeron por `XMLView/SettingsBackup.xml` y `BackupSettings.js`.

## Qué el historial no explica

- Por qué se eligió el listado de facturas de cliente para el aviso de 30 días.
- Por qué la constante del cron se llama `monthly-backup` siendo la frecuencia configurable.
- Por qué la copia de archivos incluye `config.php` y todo `Core/` (no hay commit que lo discuta).
