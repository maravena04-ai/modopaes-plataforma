# CLAUDE.md · plataforma PHP de ModoPAESMate

- Dueño: marcelo (docente, no programador). Escríbele en español de Chile y explica resultados, no código.
- PHP 8.1+ sin Composer, MVC propio (ver README). Debe correr en un hosting compartido con cPanel y MySQL 5.7/MariaDB 10.3.
- El banco de contenidos se mantiene en el repositorio **guias** y se exporta con `herramientas/web/exportar_mysql.py`.
- Seguridad que no se rompe: todo POST lleva CSRF; consultas preparadas; nombres de tabla/columna solo desde
  `app/Config/modulos.php`; imprimir siempre con `e()`; cada acción del CRUD revisa `Auth::exigir(modulo, accion)`.
- Módulo nuevo: tabla en `database/`, entrada en `app/Config/modulos.php` y fila en `modulos` (+ permisos).
- Antes de cada commit: `php -l` en los archivos cambiados y `sh tests/correr.sh` (todo «OK»).
- Trabaja en una rama y abre un PR; marcelo fusiona. `config/config.php` nunca va a Git.
