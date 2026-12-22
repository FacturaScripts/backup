El plugin Backup puede hacer las copias de seguridad solo, con la frecuencia que elijas. Cada copia automática incluye la base de datos y los archivos, y queda en la carpeta `MyFiles/Backups`, desde donde la puedes descargar en el **menú Administrador** → **Copia de seguridad**.

## ⚙️ Antes de empezar

Las copias automáticas las lanza la tarea programada del programa (cron), así que esta tiene que estar configurada y funcionando. Si el plugin SpaceInstance o CityInstance está activado, no se hacen copias automáticas, porque esos plugins gestionan las copias de otra forma.

## 🕒 Configurar la frecuencia

1. Abre el **menú Administrador** → **Panel de control**.
2. Entra en la pestaña **Copia de seguridad** (1).
3. Elige la **Frecuencia** (2): **Diario**, **Semanal** o **Mensual**.
4. Si es semanal, elige el día de la semana (3). Si es mensual, aparece en su lugar el **Día del mes**. Si eliges el 29, el 30 o el 31, desde la versión 3.9 del plugin, en los meses que no tienen ese día la copia se hace el último día del mes.
5. Indica la **Hora** (4), de 0 a 23, en la que se hace la copia. Conviene una hora de poca actividad.
6. Indica el **Máximo de copias** (5).
7. Pulsa **Guardar**.

![Pestaña Copia de seguridad del Panel de control con la frecuencia, el día, la hora y el máximo de copias marcados](../Assets/copias-de-seguridad-automaticas/01-ajustes-en-el-panel-de-control.png)

Con frecuencia mensual, el campo del día del mes (2) sustituye al del día de la semana:

![Pestaña Copia de seguridad con la frecuencia Mensual y el día del mes marcados](../Assets/copias-de-seguridad-automaticas/02-frecuencia-mensual.png)

Si no cambias nada, la copia se hace **cada lunes a las 3:00**.

## 🗂️ Número máximo de copias

El **Máximo de copias** evita que las copias antiguas llenen el disco. Después de cada copia automática, el programa se queda con las más recientes y borra el resto, y cuenta por separado los archivos `.sql` y los `.zip`. Con un máximo de **0** no se borra ninguna. Desde la versión 3.9 del plugin, si la copia nueva falla tampoco se borra ninguna antigua.

⚠️ El límite se aplica a todos los archivos `.sql` y `.zip` de la carpeta `MyFiles/Backups`, también a los que hayas creado a mano. Si quieres conservar una copia concreta, descárgala y guárdala fuera del servidor.

## 👀 Ver la configuración desde la pantalla de copias

En **Administrador** → **Copia de seguridad**, la pestaña **Ajustes** (1) muestra un resumen de la copia automática con la frecuencia, el día, la hora y el máximo de copias. Para cambiarlos, pulsa **Panel de control** (2).

![Pestaña Ajustes de la pantalla Copia de seguridad con el resumen de la copia automática y el botón Panel de control marcados](../Assets/copias-de-seguridad-automaticas/03-resumen-en-la-pantalla-copia-de-seguridad.png)

## ⚠️ Aviso de copia antigua

Para recordarte que hagas copias, el listado de facturas de venta (**menú Ventas** → **Facturas**) muestra un aviso cuando la última copia de la base de datos tiene más de 30 días, o cuando no hay ninguna.

![Listado de facturas con el aviso de que la última copia de seguridad tiene más de 30 días](../Assets/copias-de-seguridad-automaticas/04-aviso-de-copia-antigua.png)

El aviso mira la fecha que lleva en el nombre cada archivo `.sql` de la carpeta `MyFiles/Backups`.

## Ver también

- [Cómo hacer una copia de seguridad](como-hacer-una-copia-de-seguridad.md)
- [Trabajos programados (cron)](trabajos-programados-cron.md)
