# Extensión de ListFacturaCliente: aviso de copia antigua

`Extension/Controller/ListFacturaCliente.php` recuerda al usuario que haga una copia si la última tiene más de 30 días.

## Cómo es hoy

- En `createViews()` del listado de facturas de cliente llama a `checkLatestBackup()`.
- `checkLatestBackup()` (`:35`): intenta `Cache::get('latest-backup-date')`; si está vacío, crea o abre
  `MyFiles/Backups` y recorre solo los archivos `.sql` cuyo nombre sea `AAAA-MM-DD_HH-MM-SS`, quedándose con la fecha
  más reciente. Si no hay ninguna, o es anterior a `-30 days`, lanza el aviso `last-backup-more-30d` («Haga una nueva
  desde el menú Administrador, Copias de seguridad»). Si no puede crear la carpeta, también avisa.
- Solo cuenta copias SQL: una carpeta con solo zips muestra el aviso.

## Por qué

Añadido con el cron en `94cb2db` (2025-01-08). Se eligió el listado de facturas de cliente porque es una pantalla
que los usuarios abren a diario; el historial no lo explica y es una deducción.

## Al cambiarlo

- Ningún código del plugin guarda `latest-backup-date` en caché, así que esa lectura nunca acierta (ver
  [05](05-puntos-delicados.md)).
- El patrón del nombre es el mismo que `parseBackupFileName` (`Controller/Backup.php:512`), pero aquí no valida fecha ni
  hora reales.
