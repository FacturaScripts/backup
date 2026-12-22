# 0008. Excluir carpetas y saltar lo ilegible en la copia de archivos

- Fecha: 2026-11-04
- Commits: `826ca6a`, `fab95a1`, `cfa7ef4`
- Estado: vigente

## Contexto

La copia fallaba al tropezar con carpetas sin permisos o fuera de `open_basedir` (`mysql/`, `@eaDir` de Synology,
enlaces rotos), según el README. Además, el zip podía incluir las copias anteriores, la caché y lo generado en
`Dinamic`.

## Decisión

`BackupFile::EXCLUDED_FOLDERS` (`Lib/BackupFile.php:49`) lista `MyFiles/Backups/`, `MyFiles/Cache/`, `MyFiles/Tmp/` y
`Dinamic/` y se podan sin entrar. Se saltan carpetas y archivos no legibles y lo que no sea archivo normal;
`SKIP_DOTS` evita comprobar `..` bajo `open_basedir`. Los `.zip` del usuario sí se incluyen (`cfa7ef4`): antes se
excluía por extensión.

## Consecuencias

- La copia de archivos no es una copia exacta si hay carpetas ilegibles: se omiten sin error.
- Todo lo demás entra, incluido `config.php`.
- Al descomprimir el zip a mano en otro servidor falta `Dinamic` y toda la web da error 500: hay que abrir `/deploy` para
  generarla (comprobado; está en `Doc/User/migracion-de-datos-a-otro-pc-o-servidor.md`).
- Tests: `BackupFileUnreadableFoldersTest`, `BackupFileTest`.
