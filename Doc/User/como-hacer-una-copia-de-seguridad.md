El plugin Backup crea copias de seguridad de la base de datos y de los archivos del programa, y te deja descargarlas. Funciona con bases de datos **MySQL** y **PostgreSQL**. Para restaurarlas en otro sitio, mira [Migración de datos a otro PC o servidor](migracion-de-datos-a-otro-pc-o-servidor.md).

## ⚙️ Antes de empezar

- Instala y activa el plugin Backup desde el **menú Administrador** → **Plugins**.
- Para crear y descargar copias necesitas permiso para exportar en esa pantalla. Sin él verás un aviso de que no tienes permiso.

## 💾 Hacer una copia

1. Abre el **menú Administrador** (1).
2. Pulsa **Copia de seguridad** (2).

![Menú Administrador abierto con la opción Copia de seguridad marcada](../Assets/como-hacer-una-copia-de-seguridad/01-menu-copia-de-seguridad.png)

Se abre la pestaña **Descargar** (1). Hay dos botones, cada uno para un tipo de copia:

- **Base de datos** (2): crea un archivo `.sql` con todos los datos. Desde la versión 3.9 del plugin, al principio del archivo anota la versión del programa y de cada plugin activo, para que sepas qué versiones instalar si algún día restauras esa copia.
- **Archivos** (3): crea un archivo `.zip` con la carpeta del programa. Incluye el núcleo, los plugins, la carpeta `MyFiles` y el archivo `config.php`. No incluye las propias copias, ni la caché, ni los archivos temporales, ni la carpeta `Dinamic`, que genera el propio programa.

Cuando termina, el programa muestra **Archivo listo para descargar** y la copia aparece en el **Historial** (4).

![Pestaña Descargar con los botones Base de datos y Archivos y el historial de copias](../Assets/como-hacer-una-copia-de-seguridad/02-pestana-descargar.png)

⚠️ La copia de archivos puede ocupar cientos de megas, o varios gigas si tienes muchos archivos adjuntos, y tardar en crearse. Espera a ver el aviso antes de salir de la pantalla.

## 📥 Descargar y borrar copias

El **Historial** agrupa las copias por día. Cada fila tiene el nombre del archivo, con su fecha y hora, y su tamaño:

- Pulsa el nombre de un archivo `.sql` o `.zip` para descargarlo. Se descarga con el nombre de la base de datos delante.
- Pulsa la papelera de la fila para borrarla del servidor.

Las copias quedan guardadas en la carpeta `MyFiles/Backups` del servidor, así que también las puedes recoger de ahí.

## 💡 Consejos

- Haz una copia al menos una vez al mes y guárdala fuera del servidor, por ejemplo en un disco externo. También puedes dejar que el programa las haga solas: [Copias de seguridad automáticas](copias-de-seguridad-automaticas.md).
- La copia de archivos incluye `config.php`, que tiene los datos de conexión a la base de datos. Trátala como información confidencial y no la dejes en ordenadores inseguros.
- Si no usas el plugin, puedes hacer una copia a mano: exporta la base de datos desde el panel de control de tu hosting y comprime en ZIP la carpeta del programa.

## Ver también

- [Copias de seguridad automáticas](copias-de-seguridad-automaticas.md)
- [Migración de datos a otro PC o servidor](migracion-de-datos-a-otro-pc-o-servidor.md)
