Al hacer la copia de seguridad de los archivos con el plugin Backup, en versiones anteriores a la 3.8 podía aparecer este error:

```
SplFileInfo::isDir(): open_basedir restriction in effect.
File(/..) is not within the allowed path(s):
(/php_sessions:/home/uploads:/tmp:/var/www/errors:)
```

No era un fallo de la copia en sí, sino una restricción de seguridad de PHP. PHP tiene activada la directiva `open_basedir`, que limita los directorios a los que pueden acceder los scripts, y el plugin intentaba comprobar una ruta que queda fuera de los directorios permitidos.

## ✅ Qué hace el plugin desde la versión 3.8

Desde la versión 3.8, la copia de archivos **salta las carpetas y los archivos que no puede leer**, ya sea por `open_basedir` o por falta de permisos, y también los enlaces rotos. La copia ya no falla por ellos y termina con normalidad.

Lo que no se puede leer no entra en el `.zip`. Si esperabas que la copia incluyera esos archivos, hay que dar acceso al programa a esa ruta, como se explica más abajo. Si todavía ves este error, actualiza el plugin a la versión 3.8 o posterior.

## 🔍 Cómo comprobar si `open_basedir` está activo

Puedes comprobarlo de dos formas:

### Opción 1: phpinfo()

Crea un archivo `phpinfo.php` con este contenido:

```php
<?php phpinfo();
```

Ábrelo en el navegador y busca el valor **open_basedir**. Borra el archivo cuando termines.

### Opción 2: desde la línea de comandos

```bash
php -i | grep open_basedir
```

## 🛠️ Cómo dar acceso a las carpetas

### Servidores propios o VPS

Añade el directorio del programa a `open_basedir`. Por ejemplo, en `php.ini` o en la configuración del pool de PHP-FPM:

```
open_basedir = /var/www:/tmp:/home/uploads:/php_sessions:/var/www/errors
```

Después de modificarlo, reinicia el servicio:

```bash
systemctl restart php-fpm
# o
systemctl restart apache2
```

### Hosting compartido

En muchos hostings compartidos no se puede modificar `open_basedir`. Puedes pedir al proveedor que añada la ruta del programa, usar un hosting que permita cambiarlo, o ejecutar el programa en un VPS o servidor propio.

### No recomendado

Desactivar `open_basedir` por completo, con `open_basedir = none`, quita una capa importante de seguridad. No lo hagas en producción.

## Ver también

- [Cómo hacer una copia de seguridad](como-hacer-una-copia-de-seguridad.md)
- [Copias de seguridad grandes: memoria, espacio y tamaño](la-copia-de-seguridad-ocupa-mas-memoria-de-la-disponible.md)
