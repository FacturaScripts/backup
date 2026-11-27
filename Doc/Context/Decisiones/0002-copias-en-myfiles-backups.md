# 0002. Guardar las copias en MyFiles/Backups

- Fecha: 2025-01-08
- Commits: `94cb2db`, `187b01b`, `aa073b3`, `6ae0b9a`, `1923021`
- Estado: vigente

## Contexto

Hasta entonces la copia se generaba y se descargaba en el momento. Para el cron hacía falta que las copias
persistieran en el servidor.

## Decisión

Las copias se guardan en `MyFiles/Backups/` con nombre `Y-m-d_H-i-s.sql` o `.zip` y se muestran en un historial desde
el que se descargan y se borran (`94cb2db`, `187b01b`, `aa073b3`). El listado agrupa por día y solo reconoce nombres
válidos (`6ae0b9a`, `parseBackupFileName`); ignora los archivos que desaparecen entre el escaneo y la lectura
(`1923021`).

## Consecuencias

- El nombre es la fecha: el orden del listado, `applyBackupLimit` y el aviso de 30 días dependen de él.
- Las copias (con credenciales y datos) viven en una carpeta del core servida con token; ver
  [09](../09-seguridad.md).
- El zip excluye `MyFiles/Backups/` para no incluir copias anteriores dentro de la nueva.
