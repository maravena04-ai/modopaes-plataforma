<?php
declare(strict_types=1);

/**
 * Crea el PRIMER administrador. Solo funciona mientras la tabla `usuarios` está vacía.
 * Cuando termines, BORRA este archivo desde el Administrador de archivos de cPanel.
 */
$raiz = dirname(__DIR__);
spl_autoload_register(static function (string $clase) use ($raiz): void {
    if (strncmp($clase, 'App\\', 4) === 0) {
        $f = $raiz . '/app/' . str_replace('\\', '/', substr($clase, 4)) . '.php';
        if (is_file($f)) {
            require $f;
        }
    }
});
require $raiz . '/app/helpers.php';

use App\Core\{App, Auth, Csrf, Database as DB, View};

App::iniciar($raiz);
header('X-Robots-Tag: noindex');

try {
    $hay = (int)DB::valor('SELECT COUNT(*) FROM usuarios');
} catch (\Throwable $e) {
    View::render('error', ['titulo' => 'Base de datos sin preparar', 'mensaje' => 'Importa database/01_esquema.sql y database/02_semilla.sql en phpMyAdmin, y revisa config/config.php.'], 'simple');
    exit;
}
if ($hay > 0) {
    http_response_code(403);
    View::render('error', ['titulo' => 'Instalación terminada', 'mensaje' => 'Ya existe un usuario. Borra el archivo public/instalar.php del servidor.'], 'simple');
    exit;
}

$error = '';
$nombre = $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::exigir();
    $nombre = trim((string)($_POST['nombre'] ?? ''));
    $email = mb_strtolower(trim((string)($_POST['email'] ?? '')));
    $clave = (string)($_POST['clave'] ?? '');
    if ($nombre === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Escribe un nombre y un correo válido.';
    } elseif ($clave !== (string)($_POST['repetir'] ?? '')) {
        $error = 'Las contraseñas no coinciden.';
    } else {
        $error = Auth::validarClave($clave);
    }
    if (!$error) {
        $rol = (int)DB::valor("SELECT id FROM roles WHERE slug = 'administrador'");
        DB::consulta('INSERT INTO usuarios (nombre, email, password_hash, rol_id, activo, creado_en) VALUES (?, ?, ?, ?, 1, ?)',
            [$nombre, $email, password_hash($clave, PASSWORD_DEFAULT), $rol, date('Y-m-d H:i:s')]);
        View::render('error', ['titulo' => 'Administrador creado', 'mensaje' => 'Ya puedes ingresar. IMPORTANTE: borra ahora el archivo public/instalar.php del servidor.'], 'simple');
        exit;
    }
}
ob_start(); ?>
<div class="row justify-content-center"><div class="col-md-6 col-lg-5"><div class="card shadow-sm"><div class="card-body p-4">
  <h1 class="h4">Crear el primer administrador</h1>
  <p class="text-secondary">Este paso se hace una sola vez. Después borra <code>public/instalar.php</code>.</p>
  <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_campo() ?>
    <div class="mb-2"><label class="form-label" for="nombre">Nombre</label><input class="form-control" id="nombre" name="nombre" value="<?= e($nombre) ?>" required maxlength="120"></div>
    <div class="mb-2"><label class="form-label" for="email">Correo</label><input class="form-control" type="email" id="email" name="email" value="<?= e($email) ?>" required maxlength="190"></div>
    <div class="mb-2"><label class="form-label" for="clave">Contraseña</label><input class="form-control" type="password" id="clave" name="clave" required autocomplete="new-password">
      <div class="form-text">Al menos <?= (int)App::config('seguridad.largo_minimo_clave', 10) ?> caracteres, con letras y números.</div></div>
    <div class="mb-3"><label class="form-label" for="repetir">Repite la contraseña</label><input class="form-control" type="password" id="repetir" name="repetir" required autocomplete="new-password"></div>
    <button class="btn btn-primary w-100">Crear administrador</button>
  </form>
</div></div></div></div>
<?php
$contenido = ob_get_clean();
$titulo = 'Instalación';
require $raiz . '/app/Views/layouts/simple.php';
