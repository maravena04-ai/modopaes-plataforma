<?php $titulo = 'Permisos de ' . $rol['nombre']; ?>
<h1 class="h4">Permisos del rol «<?= e($rol['nombre']) ?>»</h1>
<p class="text-secondary">Marca los módulos a los que entra este rol y qué puede hacer en cada uno. Al marcar crear, editar o eliminar se marca también ver.</p>
<form method="post" action="<?= e(url('roles/permisos/' . (int)$rol['id'])) ?>" class="card">
  <?= csrf_campo() ?>
  <div class="card-body table-responsive">
  <table class="table align-middle tabla-permisos">
    <thead><tr><th>Módulo</th><th>Grupo</th>
      <?php foreach ($acciones as $a => $t): ?><th class="text-center"><?= e($t) ?><br>
        <input class="form-check-input marcar-columna" type="checkbox" data-accion="<?= e($a) ?>" aria-label="Marcar toda la columna <?= e($t) ?>"></th><?php endforeach; ?>
    </tr></thead>
    <tbody>
    <?php foreach ($modulos as $mo): ?>
      <tr<?= (int)$mo['activo'] ? '' : ' class="text-secondary"' ?>>
        <td><?= e($mo['nombre']) ?><?= (int)$mo['activo'] ? '' : ' <span class="badge text-bg-secondary">inactivo</span>' ?></td>
        <td><?= e($mo['grupo']) ?></td>
        <?php foreach ($acciones as $a => $t): ?>
        <td class="text-center"><input class="form-check-input permiso" type="checkbox" data-accion="<?= e($a) ?>"
            name="p[<?= (int)$mo['id'] ?>][<?= e($a) ?>]" value="1" <?= (int)$mo[$a] ? 'checked' : '' ?> aria-label="<?= e($t . ' ' . $mo['nombre']) ?>"></td>
        <?php endforeach; ?>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <div class="card-footer d-flex gap-2">
    <button class="btn btn-primary">Guardar permisos</button>
    <a class="btn btn-outline-secondary" href="<?= e(url('roles')) ?>">Cancelar</a>
  </div>
</form>
