# ModoPAESMate · Plataforma

Plataforma web en **PHP (MVC, sin Composer)** con **MySQL/MariaDB** para administrar el banco de guías de matemática
(currículo, teoría, ejercicios, preguntas y figuras). Tiene usuarios, roles con módulos asignables y permisos CRUD por
módulo (ver, crear, editar, eliminar), tablas con DataTables y está pensada para correr en un hosting con **cPanel**.

## Qué trae

| Parte | Detalle |
|---|---|
| MVC | `public/index.php` (controlador frontal) → `app/Core/Router.php` → `app/Controllers` → `app/Models` → `app/Views` |
| CRUD modular | Un solo controlador (`CrudController`) para todos los módulos definidos en `app/Config/modulos.php`. Un módulo nuevo = una tabla + una entrada en ese archivo + una fila en la tabla `modulos`. |
| Listas | DataTables en modo servidor (búsqueda, orden y paginación en MySQL): sirve para los 23.000 ejercicios. |
| Roles | Administrador, Directivo, Docente y Alumno (se pueden crear más). En **Roles y permisos → Permisos** se marca, por módulo, ver / crear / editar / eliminar. |
| Autenticación | `password_hash` (bcrypt/argon), bloqueo de la cuenta tras intentos fallidos, límite por IP, sesión con cookie HttpOnly + SameSite + Secure (HTTPS), cierre por inactividad, regeneración del id de sesión al ingresar, cambio de clave obligatorio opcional. |
| Seguridad web | Token CSRF en todo POST, consultas preparadas PDO (sin emulación), nombres de tabla/columna solo desde la configuración, todo el texto escapado (`e()` y en DataTables), cabeceras CSP, X-Frame-Options, HSTS, nosniff; carpetas internas bloqueadas por `.htaccess`. |
| Auditoría | Ingresos, salidas, creación, edición, eliminación y cambios de permisos, con usuario, IP y fecha. |

## Instalación en cPanel (paso a paso)

1. **Base de datos.** En cPanel → *Bases de datos MySQL*: crea una base, un usuario con contraseña segura y asígnale
   *todos los privilegios* sobre esa base.
2. **Tablas.** En *phpMyAdmin*, elige la base → *Importar*, en este orden:
   1. `database/01_esquema.sql`
   2. `database/02_semilla.sql` (roles, módulos y permisos iniciales)
   3. `banco_datos.sql.gz` (el banco; se genera en el repositorio **guias** con `python3 herramientas/web/exportar_mysql.py`)
3. **Archivos.** Sube el proyecto con el *Administrador de archivos* (o Git de cPanel):
   - **Mejor opción:** súbelo fuera de `public_html` (por ejemplo `/home/usuario/modopaes`) y en *Dominios* apunta la
     raíz del dominio o subdominio a `/home/usuario/modopaes/public`.
   - **Si no puedes cambiar la raíz:** súbelo completo dentro de `public_html`; el `.htaccess` de la raíz envía todo a
     `public/` y bloquea `app/`, `config/` y `database/`.
4. **Figuras.** Descomprime `figuras.zip` (también sale del exportador) dentro de `public/figuras/`.
5. **Configuración.** Copia `config/config.example.php` como `config/config.php` y completa la URL, la base, el usuario
   y la contraseña. Deja `debug` en `false`.
6. **PHP.** En *Seleccionar versión de PHP* usa PHP 8.1 o superior, con las extensiones `pdo_mysql` y `mbstring`.
7. **Primer administrador.** Abre `https://tudominio/instalar.php`, crea el administrador y **borra
   `public/instalar.php`** del servidor (deja de funcionar solo cuando ya hay un usuario, pero es mejor borrarlo).
8. **SSL.** Activa el certificado (AutoSSL de cPanel). El `.htaccess` de `public/` fuerza HTTPS; si aún no tienes
   certificado, comenta esas dos líneas mientras tanto.

## Actualizar el banco

En el repositorio **guias**: `python3 herramientas/web/exportar_mysql.py` → importa de nuevo `banco_datos.sql.gz`
(borra y vuelve a cargar solo las tablas del banco; los usuarios, roles y permisos no se tocan) y reemplaza
`public/figuras/` con el nuevo `figuras.zip`. Los cambios hechos en la plataforma sobre el banco se pierden al
reimportar: mientras el banco se mantenga en el repositorio **guias**, edita allá.

## Pruebas

`sh tests/correr.sh` levanta el servidor de PHP con SQLite y revisa 35 casos: instalación, ingreso, bloqueo por
intentos, CRUD, DataTables, permisos por rol, CSRF y escape de HTML. No reemplaza una prueba en el hosting real con MySQL.

## Estructura

```
app/
  Config/modulos.php     definición de los módulos CRUD
  Controllers/           Auth, Inicio, Crud (genérico), Roles (matriz de permisos)
  Core/                  App, Router, Request, Sesion, Csrf, Database, Auth, Auditoria, View
  Models/Modulo.php      consultas del CRUD genérico y de DataTables
  Views/                 plantillas (Bootstrap 5)
config/config.example.php
database/01_esquema.sql, 02_semilla.sql
public/                  raíz web: index.php, instalar.php, assets/, figuras/
tests/                   pruebas de humo
```
