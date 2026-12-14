<div class="text-center py-5">
  <h1 class="h3"><?= e($titulo ?? 'Error') ?></h1>
  <p class="text-secondary"><?= e($mensaje ?? '') ?></p>
  <a class="btn btn-outline-primary" href="<?= e(url('')) ?>">Ir al inicio</a>
</div>
