El plugin Backup registra **un único trabajo programado**, que genera las copias de seguridad automáticas de la base de datos y de los archivos. Como lo lanza la tarea programada del programa (cron), esta tiene que estar funcionando.

## `monthly-backup`

**Qué hace**

Cada vez que se ejecuta, el trabajo hace esto, por este orden:

1. Genera una copia de seguridad de la base de datos, un archivo `.sql`.
2. Genera una copia de seguridad comprimida de los archivos, un archivo `.zip`. Si falla la copia de la base de datos, no se genera la de archivos.
3. Si hay configurado un número máximo de copias, borra las más antiguas que superen ese límite, tanto los `.sql` como los `.zip`, y deja siempre las más recientes. Desde la versión 3.9 del plugin, este paso solo se hace si las dos copias se han creado bien.

Todo el proceso queda registrado en el log del sistema, con el canal `monthly-backup`: la copia creada, los errores al generar el `.sql` o el `.zip` y las copias antiguas borradas.

**Cuándo se ejecuta**

La periodicidad no es fija: se configura en el **menú Administrador** → **Panel de control**, pestaña **Copia de seguridad**, donde puedes elegir:

- **Frecuencia**: diaria, semanal o mensual.
- **Día de la semana**, si la frecuencia es semanal.
- **Día del mes**, si la frecuencia es mensual.
- **Hora** a la que se ejecuta, de 0 a 23.
- **Máximo de copias** que se conservan. Con 0 no hay límite.

El trabajo se ejecuta a partir de la hora indicada, el día que toca. Si no has configurado nada, se ejecuta **cada lunes a las 3:00**. La pantalla de configuración está explicada en [Copias de seguridad automáticas](copias-de-seguridad-automaticas.md).

**Excepción importante**

Si en la instalación está activado el plugin SpaceInstance o CityInstance, este trabajo no hace nada: la copia automática se desactiva porque esos plugins gestionan las copias de otra forma.

## Ver también

- [Copias de seguridad automáticas](copias-de-seguridad-automaticas.md)
- [Cómo hacer una copia de seguridad](como-hacer-una-copia-de-seguridad.md)
