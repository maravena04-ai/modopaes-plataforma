<?php $titulo = 'Mi perfil'; ?>
<div class="row"><div class="col-lg-5">
  <h1 class="h4">Mi perfil</h1>
  <p class="text-secondary"><?= e($u['nombre']) ?> · <?= e($u['email']) ?> · <?= e($u['rol_nombre']) ?></p>
  <div class="card"><div class="card-body">
    <h2 class="h6">Cambiar contraseña</h2>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post" action="<?= e(url('perfil/clave')) ?>">
      <?= csrf_campo() ?>
      <div class="mb-2"><label class="form-label" for="actual">Contraseña actual</label>
        <input class="form-control" type="password" id="actual" name="actual" required autocomplete="current-password"></div>
      <div class="mb-2"><label class="form-label" for="nueva">Nueva contraseña</label>
        <input class="form-control" type="password" id="nueva" name="nueva" required autocomplete="new-password">
        <div class="form-text">Al menos <?= (int)App\Core\App::config('seguridad.largo_minimo_clave', 10) ?> caracteres, con letras y números.</div></div>
      <div class="mb-3"><label class="form-label" for="repetir">Repite la nueva contraseña</label>
        <input class="form-control" type="password" id="repetir" name="repetir" required autocomplete="new-password"></div>
      <button class="btn btn-primary">Guardar</button>
    </form>
  </div></div>
</div></div>
