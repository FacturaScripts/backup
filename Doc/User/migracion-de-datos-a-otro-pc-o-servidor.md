Para llevar los datos del programa a otro PC, servidor o hosting necesitas una **copia de seguridad**. Con el plugin Backup copias la base de datos y los archivos en el sitio de origen y los restauras en el de destino. Funciona con bases de datos **MySQL** y **PostgreSQL**.

## ⚙️ Antes de empezar

- Instala el plugin Backup en el sitio de origen y en el de destino, desde el **menú Administrador** → **Plugins**. El plugin necesita la extensión `zip` de PHP.
- Instala el programa en el nuevo PC, servidor o hosting.
- Para restaurar necesitas permiso para importar en la pantalla **Copia de seguridad**. Sin él verás un aviso de que no tienes permiso.

## 📤 Descargar las copias en el sitio de origen

En **menú Administrador** → **Copia de seguridad**, pestaña **Descargar**, crea una copia de **Base de datos** y otra de **Archivos** y descárgalas desde el **Historial** (1). Necesitas esos dos archivos, el `.sql` y el `.zip`. El detalle está en [Cómo hacer una copia de seguridad](como-hacer-una-copia-de-seguridad.md).

![Historial de copias de la pestaña Descargar con los archivos sql y zip](../Assets/migracion-de-datos-a-otro-pc-o-servidor/01-descargar-las-copias.png)

## 🗄️ Restaurar la base de datos en el sitio de destino

1. En el sitio nuevo, abre **Administrador** → **Copia de seguridad** y entra en la pestaña **Restaurar** (1).
2. En **Restaurar base de datos**, elige en **Base de datos** (2) el archivo `.sql` de la copia. También acepta archivos `.sql.gz`.
3. Decide el **Acceso del administrador** (3). Con la primera opción no cambia nada y conservas los usuarios de la copia. Hay otras dos, que se explican más abajo.
4. Pulsa **Restaurar**.

![Pestaña Restaurar con el archivo de la base de datos y las opciones de acceso del administrador marcados](../Assets/migracion-de-datos-a-otro-pc-o-servidor/02-restaurar-la-base-de-datos.png)

⚠️ Restaurar es como volver al pasado: el programa borra todas las tablas de la base de datos actual antes de importar la copia, y se pierde todo lo que no estuviera en ella. Hazlo en una instalación nueva o con una copia previa de lo que haya.

Al terminar, el programa cierra la sesión. Inicia sesión de nuevo con el usuario y la contraseña que tenías en el sitio de origen, o con los del acceso del administrador que hayas elegido.

### Acceso del administrador

Sirve para garantizar que puedes entrar después de restaurar. Tiene tres opciones:

- **Sin cambios (conservar credenciales del backup)**.
- **Cambiar contraseña del administrador existente** (1): escribe la **Nueva contraseña del administrador** (2) y repítela en **Confirmar contraseña** (3). Tiene que tener al menos 8 caracteres, con letras y números. Si la cuenta tenía la autenticación en dos pasos y no puedes usarla, marca **Desactivar la autenticación en dos pasos del administrador** (4).
- **Crear nuevo usuario administrador**: indica su nick y su contraseña, dos veces.

![Opciones de acceso del administrador desplegadas, con la contraseña nueva, su confirmación y la casilla de la autenticación en dos pasos marcadas](../Assets/migracion-de-datos-a-otro-pc-o-servidor/03-acceso-del-administrador.png)

### Si hay un error al restaurar

- **El archivo es demasiado grande**: la pantalla indica el tamaño máximo que acepta el servidor (por ejemplo, 128 MB). Si el archivo lo supera, verás **El archivo de copia de seguridad es demasiado grande para subirlo al servidor**. Aumenta el límite de subida de archivos de PHP o importa el `.sql` desde el panel de tu hosting.
- **La codificación no coincide**: si la copia está en una codificación distinta de la de `config.php`, verás **La codificación de la copia de seguridad es ..., mientras que en el config.php es ...**. Ve a la pestaña **Ajustes**, elige la codificación de la copia en **Cambiar codificación** y pulsa **Guardar**. El programa cambia la codificación en `config.php`. Después vuelve a restaurar.

## 🗂️ Restaurar los archivos

Cuando la base de datos esté restaurada y hayas vuelto a entrar, vuelve a la pestaña **Restaurar**, baja a **Restaurar archivos**, elige el archivo `.zip` (1) y pulsa **Restaurar**.

![Sección Restaurar archivos con el archivo zip marcado](../Assets/migracion-de-datos-a-otro-pc-o-servidor/04-restaurar-los-archivos.png)

El programa extrae el `.zip` y copia los plugins y los archivos de `MyFiles` que **todavía no existen** en el sitio de destino. No sobrescribe nada de lo que ya hay, y no restaura el núcleo del programa ni el archivo `config.php`.

- **Archivos de `MyFiles`**: si una carpeta ya existe, se añaden solo los archivos que faltan. En versiones anteriores a la 3.9, esa carpeta se salta entera: actualiza el plugin antes de restaurar.
- **Plugins**: si un plugin ya está instalado, se deja como está. Desde la versión 3.9 verás el aviso **Estos plugins ya estaban instalados y no se han restaurado**, con sus nombres. Es normal que aparezca el propio plugin Backup.

Los plugins restaurados quedan **desactivados**. Cuando termine, ve al **menú Administrador** → **Plugins** y activa los que usabas. La lista de plugins activos, con su versión, está al principio del archivo `.sql` si lo creaste con la versión 3.9 del plugin o posterior.

## 💾 Restaurar a mano en un hosting

Si prefieres no usar el plugin, sigue estos pasos:

1. Importa el archivo `.sql` en la base de datos del nuevo servidor, desde la sección de bases de datos de tu hosting.
2. Descomprime el archivo `.zip` en el nuevo servidor.
3. Elimina las carpetas `MyFiles/Cache` y `MyFiles/Tmp`.
4. Edita el archivo `config.php` y cambia los datos de conexión a la base de datos: el servidor nuevo suele tener otra dirección, otro usuario y otra contraseña.
5. Abre en el navegador la dirección de tu web terminada en `/deploy`, por ejemplo `https://tudominio.com/deploy`. El programa genera la carpeta `Dinamic`, que no va en la copia: sin ella, la web muestra un error. Cuando veas **Deploy finished**, pulsa **Reload**.

## 💻 Copiar los datos de un Windows a otro

Si usas XAMPP, puedes copiar la carpeta `xampp` entera de un Windows a otro. Cierra XAMPP antes de copiar: si no, la base de datos MySQL puede corromperse y restaurarla será más complejo. Después, haz doble clic en el archivo `setup_xampp.bat` y sigue las instrucciones para asignar las rutas correctas, y abre `xampp-control.exe`.

## 📤 Datos desde o hacia un servicio gestionado

- **Desde un servicio que ya hace copias diarias**: no hace falta el plugin Backup en el origen. Descarga la última copia del servicio, instala el programa en el nuevo sitio con el plugin Backup, y restaura primero la base de datos y después los archivos. La copia de archivos del servicio no incluye el núcleo ni los plugins del programa, solo los archivos que hayas añadido tú.
- **Hacia un servicio gestionado**: haz una copia con el plugin Backup y sube esos archivos al asistente de importación del servicio.

## Ver también

- [Cómo hacer una copia de seguridad](como-hacer-una-copia-de-seguridad.md)
- [Copias de seguridad automáticas](copias-de-seguridad-automaticas.md)
- [Copias de seguridad grandes: memoria, espacio y tamaño](la-copia-de-seguridad-ocupa-mas-memoria-de-la-disponible.md)
