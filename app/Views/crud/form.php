<?php
$titulo = ($esNuevo ? 'Nuevo ' : 'Editar ') . $m->def['singular'];
$pk = $m->pk();
$accion = $esNuevo ? url($m->slug . '/guardar') : url($m->slug . '/actualizar/' . rawurlencode((string)$r[$pk]));
?>
<h1 class="h4 mb-3"><?= e(ucfirst($titulo)) ?><?= $esNuevo ? '' : ' <small class="text-secondary">' . e($r[$pk]) . '</small>' ?></h1>
<?php if (!empty($errores['_'])): ?><div class="alert alert-danger"><?= e($errores['_']) ?></div>
<?php elseif ($errores): ?><div class="alert alert-danger">Revisa los campos marcados.</div><?php endif; ?>
<form method="post" action="<?= e($accion) ?>" class="card" novalidate>
  <div class="card-body row g-3">
  <?= csrf_campo() ?>
  <?php foreach ($m->camposFormulario() as $col => $c):
      if ($col === $pk && !$esNuevo) { continue; }
      $tipo = $c['tipo'] ?? 'text';
      $v = $r[$col] ?? '';
      if ($tipo === 'json' && is_string($v) && $v !== '') {
          $dec = json_decode($v, true);
          if (json_last_error() === JSON_ERROR_NONE) { $v = json_encode($dec, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE); }
      }
      $err = $errores[$col] ?? '';
      $ancho = in_array($tipo, ['textarea', 'json'], true) ? 'col-12' : 'col-md-6';
      $idc = 'f_' . $col;
  ?>
    <div class="<?= $ancho ?>">
    <?php if ($tipo === 'checkbox'): ?>
      <div class="form-check mt-4">
        <input class="form-check-input" type="checkbox" id="<?= e($idc) ?>" name="<?= e($col) ?>" value="1" <?= (int)$v ? 'checked' : '' ?>>
        <label class="form-check-label" for="<?= e($idc) ?>"><?= e($c['etiqueta']) ?></label>
      </div>
    <?php else: ?>
      <label class="form-label" for="<?= e($idc) ?>"><?= e($c['etiqueta']) ?><?= !empty($c['requerido']) ? ' <span class="text-danger">*</span>' : '' ?></label>
      <?php if ($tipo === 'select'): ?>
        <select class="form-select<?= $err ? ' is-invalid' : '' ?>" id="<?= e($idc) ?>" name="<?= e($col) ?>">
          <option value="">— Elige —</option>
          <?php foreach ($m->opcionesFuente($c) as $ov => $ot): ?>
            <option value="<?= e($ov) ?>" <?= (string)$ov === (string)$v ? 'selected' : '' ?>><?= e($ot) ?></option>
          <?php endforeach; ?>
        </select>
      <?php elseif ($tipo === 'textarea' || $tipo === 'json'): ?>
        <textarea class="form-control<?= $tipo === 'json' ? ' font-monospace' : '' ?><?= $err ? ' is-invalid' : '' ?>" id="<?= e($idc) ?>" name="<?= e($col) ?>" rows="<?= $tipo === 'json' ? 14 : 4 ?>"><?= e($v) ?></textarea>
      <?php else: ?>
        <input class="form-control<?= $err ? ' is-invalid' : '' ?>" id="<?= e($idc) ?>" name="<?= e($col) ?>"
               type="<?= e(['number' => 'number', 'email' => 'email', 'password' => 'password'][$tipo] ?? 'text') ?>"
               value="<?= $tipo === 'password' ? '' : e($v) ?>" <?= !empty($c['largo']) ? 'maxlength="' . (int)$c['largo'] . '"' : '' ?>
               <?= $tipo === 'password' ? 'autocomplete="new-password"' : '' ?>>
      <?php endif; ?>
      <?php if ($err): ?><div class="invalid-feedback d-block"><?= e($err) ?></div><?php endif; ?>
      <?php if (!empty($c['ayuda'])): ?><div class="form-text"><?= e($c['ayuda']) ?></div><?php endif; ?>
    <?php endif; ?>
    </div>
  <?php endforeach; ?>
  </div>
  <div class="card-footer d-flex gap-2">
    <button class="btn btn-primary" type="submit">Guardar</button>
    <a class="btn btn-outline-secondary" href="<?= e(url($m->slug)) ?>">Cancelar</a>
  </div>
</form>
