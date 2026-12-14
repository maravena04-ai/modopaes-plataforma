<?php
use App\Core\Auth;

$titulo = ucfirst($m->def['singular']) . ' ' . $r[$m->pk()];
$editable = Auth::puede($m->slug, 'editar') && empty($m->def['solo_lectura']);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
  <h1 class="h4 m-0"><?= e($titulo) ?></h1>
  <div class="d-flex gap-2">
    <?php if ($editable): ?><a class="btn btn-primary" href="<?= e(url($m->slug . '/editar/' . rawurlencode((string)$r[$m->pk()]))) ?>"><i class="bi bi-pencil"></i> Editar</a><?php endif; ?>
    <a class="btn btn-outline-secondary" href="<?= e(url($m->slug)) ?>">Volver</a>
  </div>
</div>
<div class="card"><div class="card-body">
<dl class="row mb-0">
<?php foreach ($m->def['campos'] as $col => $c):
    $tipo = $c['tipo'] ?? 'text';
    if ($tipo === 'password' || !array_key_exists($col, $r)) { continue; }
    $v = $r[$col];
    if ($tipo === 'checkbox') { $v = (int)$v ? 'Sí' : 'No'; }
    elseif ($tipo === 'select') { $ops = $m->opcionesFuente($c); $v = $ops[(string)$v] ?? $v; }
?>
  <dt class="col-sm-3"><?= e($c['etiqueta']) ?></dt>
  <dd class="col-sm-9">
  <?php if (!empty($c['imagen']) && $v): ?>
    <img class="figura" src="<?= e(url('figuras/' . $v)) ?>" alt="<?= e($r[$m->pk()]) ?>"><div class="small text-secondary"><?= e($v) ?></div>
  <?php elseif ($tipo === 'json' && $v): $dec = json_decode((string)$v, true); ?>
    <pre class="bg-light p-2 small mb-0"><?= e(json_encode($dec, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
  <?php else: ?>
    <div class="<?= !empty($c['matematica']) ? 'matematica' : '' ?> texto"><?= e($v) ?></div>
  <?php endif; ?>
  </dd>
<?php endforeach; ?>
</dl>
</div></div>
