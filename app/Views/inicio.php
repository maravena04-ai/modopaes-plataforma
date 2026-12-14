<?php $titulo = 'Inicio'; $u = App\Core\Auth::usuario(); ?>
<h1 class="h4 mb-3">Hola, <?= e($u['nombre']) ?></h1>
<?php if (!$cifras): ?>
  <p class="text-secondary">Tu rol todavía no tiene módulos asignados. Pide al administrador que te dé acceso.</p>
<?php else: ?>
<div class="row g-3">
  <?php foreach ($cifras as $c): ?>
  <div class="col-6 col-md-4 col-xl-2">
    <a class="card text-decoration-none h-100 cifra" href="<?= e(url($c['modulo'])) ?>">
      <div class="card-body"><div class="display-6 fw-semibold"><?= number_format($c['total'], 0, ',', '.') ?></div><div class="text-secondary"><?= e($c['nombre']) ?></div></div>
    </a>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
