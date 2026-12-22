# 0001. Borrar todas las tablas antes de restaurar

- Fecha: 2024-06-09
- Commits: `a031d6d` (después `00fc843` para PostgreSQL)
- Estado: vigente

## Contexto

Importar un volcado sobre una BD con datos mezclaba tablas existentes con las de la copia. El único mensaje del
commit es «Eliminamos todas las tablas antes de restaurar el backup».

## Decisión

`restoreBackupAction` (`Controller/Backup.php:633-643`) elimina todas las tablas de `getTables()` y cierra la conexión
del core antes de importar. En MySQL pone `FOREIGN_KEY_CHECKS=0`; en PostgreSQL los `DROP TABLE` llevan `CASCADE` y
los nombres van escapados (`00fc843`). Después se ejecuta `DbUpdater::rebuild()`.

## Consecuencias

- La restauración deja la BD igual que la copia, sin restos.
- No hay transacción ni copia previa: si la importación falla, la BD queda vacía o parcial (ver
  [05](../05-puntos-delicados.md)). Por eso el commit `15292d0` muestra el error real y `e9b0e6e` evita agotar la
  memoria después del borrado.
- La acción de restaurar exige `allowImport` y el aviso `restore-backup-warning` en la vista.
