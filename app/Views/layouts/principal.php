<?php
use App\Core\{App, Auth, Database as DB, Sesion};

$u = Auth::usuario();
$menu = [];
if ($u) {
    $filas = DB::filas('SELECT m.slug, m.nombre, m.grupo, m.icono FROM modulos m JOIN permisos p ON p.modulo_id = m.id
                        WHERE p.rol_id = ? AND p.ver = 1 AND m.activo = 1 ORDER BY m.orden', [$u['rol_id']]);
    foreach ($filas as $f) {
        if (\App\Models\Modulo::existe($f['slug'])) {
            $menu[$f['grupo']][] = $f;
        }
    }
}
$actual = explode('/', \App\Core\Request::ruta())[0] ?? '';
?><!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($titulo ?? '') ? $titulo . ' · ' : '') ?><?= e(App::config('app.nombre')) ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.css">
<link rel="stylesheet" href="<?= e(url('assets/app.css')) ?>">
</head>
<body data-csrf="<?= e(\App\Core\Csrf::token()) ?>">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary-subtle border-bottom barra">
  <div class="container-fluid">
    <a class="navbar-brand fw-semibold" href="<?= e(url('')) ?>"><i class="bi bi-journal-bookmark"></i> <?= e(App::config('app.nombre')) ?></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-label="Menú"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav me-auto">
        <?php foreach ($menu as $grupo => $items): ?>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown"><?= e($grupo) ?></a>
          <ul class="dropdown-menu">
            <?php foreach ($items as $i): ?>
            <li><a class="dropdown-item<?= $actual === $i['slug'] ? ' active' : '' ?>" href="<?= e(url($i['slug'])) ?>"><i class="bi bi-<?= e($i['icono'] ?: 'circle') ?>"></i> <?= e($i['nombre']) ?></a></li>
            <?php endforeach; ?>
          </ul>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php if ($u): ?>
      <div class="d-flex align-items-center gap-2 text-white">
        <a class="text-white text-decoration-none small" href="<?= e(url('perfil')) ?>"><i class="bi bi-person-circle"></i> <?= e($u['nombre']) ?> · <?= e($u['rol_nombre']) ?></a>
        <form method="post" action="<?= e(url('salir')) ?>" class="m-0"><?= csrf_campo() ?><button class="btn btn-sm btn-outline-light">Salir</button></form>
      </div>
      <?php endif; ?>
    </div>
  </div>
</nav>
<main class="container-fluid py-3">
  <?php foreach (Sesion::avisos() as $a): ?>
  <div class="alert alert-<?= e($a['tipo']) ?> alert-dismissible fade show" role="alert"><?= e($a['texto']) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button></div>
  <?php endforeach; ?>
  <?= $contenido ?>
</main>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/katex.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/katex@0.16.11/dist/contrib/auto-render.min.js"></script>
<script src="<?= e(url('assets/app.js')) ?>"></script>
</body>
</html>
