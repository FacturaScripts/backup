# 0005. Gestión del acceso del administrador al restaurar

- Fecha: 2026-03-26
- Commits: `f6b7a72`
- Estado: vigente

## Contexto

Quien restaura una copia puede no conocer las credenciales del administrador de la BD restaurada (issue 4070 de
FacturaScripts, citada en el asunto del commit).

## Decisión

El formulario de restauración ofrece `admin_action`: sin cambios, cambiar la contraseña del usuario `admin` (o el
primer administrador) con opción de desactivar el 2FA, o crear un administrador nuevo. Las contraseñas se validan
(coincidencia, 8 caracteres con letra y número) antes de borrar nada, para no restaurar sin poder acceder
(`Controller/Backup.php:582-619`). El cambio se aplica tras la restauración (`:668-677`).

## Consecuencias

- Quien tenga `allowImport` puede acceder como administrador. `SECURITY.md` lo declara por diseño.
- La validación de contraseña está duplicada en `update` y `create`, y es independiente de la política del core.
- Tras restaurar siempre se borran las cookies de sesión y se redirige a `login`.
