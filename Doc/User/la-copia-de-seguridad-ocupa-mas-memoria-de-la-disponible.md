La copia de seguridad de los archivos comprime la carpeta del programa, que puede ser muy grande si tienes muchos archivos adjuntos. En versiones anteriores a la 3.8, este proceso se hacía en memoria y, si la memoria de PHP no bastaba, aparecía un mensaje como este:

```
Advertencia: la copia de seguridad ocupa XXX MB, pero solamente tienes YYY MB de memoria RAM disponible.
Insuficiente para realizar la copia de seguridad.
```

## ✅ Qué hace el plugin desde la versión 3.8

Desde la versión 3.8, la copia de archivos se crea archivo a archivo, sin cargar la lista completa ni los archivos en memoria, así que ese aviso ya no aparece y no hace falta ampliar `memory_limit`. Si lo ves, actualiza el plugin a la versión 3.8 o posterior.

Lo mismo ocurre con la base de datos: el volcado se hace por partes y, al restaurar, el archivo `.sql` se lee poco a poco, sin cargarlo entero. Por eso no importa que el archivo ocupe varios gigas.

## ⚠️ Lo que sí limita las copias grandes

### Espacio en disco

Las copias se guardan en la carpeta `MyFiles/Backups` del servidor, así que necesitas espacio libre para ellas. Una copia de archivos puede ocupar cientos de megas, o más, y con las copias automáticas se van acumulando. Fija un **Máximo de copias** como se explica en [Copias de seguridad automáticas](copias-de-seguridad-automaticas.md).

### Tamaño al subir una copia para restaurarla

En la pestaña **Restaurar**, la pantalla indica el tamaño máximo que acepta el servidor, por ejemplo **Este servidor admite un tamaño máximo de 128 MB.** Si el archivo lo supera, verás **El archivo de copia de seguridad es demasiado grande para subirlo al servidor** y no se sube.

Tienes dos opciones:

- Aumentar el límite de subida de archivos de PHP en el `php.ini`, con las directivas `upload_max_filesize` y `post_max_size`. No todos los servidores lo permiten, y puede que haya que reiniciar el servicio.
- Restaurar a mano, importando el archivo `.sql` desde el panel de tu hosting y descomprimiendo el `.zip` en el servidor, como se explica en [Migración de datos a otro PC o servidor](migracion-de-datos-a-otro-pc-o-servidor.md).

## Ver también

- [Migración de datos a otro PC o servidor](migracion-de-datos-a-otro-pc-o-servidor.md)
- [Error open_basedir restriction in effect](error-open-basedir-restriction-in-effect.md)
