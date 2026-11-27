# 0004. ZipStream con ZipArchive de respaldo

- Fecha: 2026-03-26 (respaldo 2026-11-04)
- Commits: `451dce8`, `e223c4f`, `fab95a1`, `6468d78`
- Estado: vigente

## Contexto

Comprimir la instalación entera cargando el zip en memoria agotaba `memory_limit` (aviso `f13c97e`, 2023). ZipStream
3.x exige PHP de 64 bits, y algunas instalaciones usan 32 bits.

## Decisión

`BackupFile::zipFolder()` (`Lib/BackupFile.php:159`) usa ZipStream escribiendo directo al archivo
(`zipFolderWithZipStream`, compatible con 2.x y 3.x). Si PHP es de 32 bits o ZipStream falla, usa `ZipArchive`
(`zipFolderWithZipArchive`), cuya extensión es requisito del plugin (`require_php = 'zip'`). El recorrido de archivos es
un generador para no guardar la lista completa (`fab95a1`). `composer.json` desactiva `platform-check`.

## Alternativas

La versión de ZipStream se detectó antes con `class_exists(Archive::class)` y en `6468d78` se propuso
`enum_exists('\ZipStream\OperationMode')`; el código actual vuelve a usar `class_exists(Archive::class)`
(`Lib/BackupFile.php:238`).

## Consecuencias

- Dos caminos de código que hay que probar (`BackupFileZipArchiveTest` fuerza el respaldo).
- Un fallo de ZipStream es solo un aviso en el log, no un error, porque se reintenta.
