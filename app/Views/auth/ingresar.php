<?php $titulo = 'Ingresar'; ?>
<div class="row justify-content-center">
  <div class="col-sm-9 col-md-6 col-lg-4">
    <div class="card shadow-sm">
      <div class="card-body p-4">
        <h1 class="h4 mb-1"><?= e(App\Core\App::config('app.nombre')) ?></h1>
        <p class="text-secondary mb-4">Ingresa con tu correo y contraseña.</p>
        <?php foreach (App\Core\Sesion::avisos() as $a): ?>
          <div class="alert alert-<?= e($a['tipo']) ?>"><?= e($a['texto']) ?></div>
        <?php endforeach; ?>
        <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
        <form method="post" action="<?= e(url('ingresar')) ?>" autocomplete="on" novalidate>
          <?= csrf_campo() ?>
          <div class="mb-3">
            <label class="form-label" for="email">Correo</label>
            <input class="form-control" type="email" id="email" name="email" value="<?= e($email) ?>" required autofocus autocomplete="username" maxlength="190">
          </div>
          <div class="mb-4">
            <label class="form-label" for="clave">Contraseña</label>
            <input class="form-control" type="password" id="clave" name="clave" required autocomplete="current-password" maxlength="200">
          </div>
          <button class="btn btn-primary w-100" type="submit">Ingresar</button>
        </form>
      </div>
    </div>
  </div>
</div>
