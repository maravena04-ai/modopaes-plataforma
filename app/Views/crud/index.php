<?php
use App\Core\Auth;

$titulo = $m->def['titulo'];
$cols = $m->columnasLista();
$puedeEditar = Auth::puede($m->slug, 'editar') && empty($m->def['solo_lectura']);
$puedeEliminar = Auth::puede($m->slug, 'eliminar') && empty($m->def['solo_lectura']);
$extra = [];
foreach ($m->def['acciones_extra'] ?? [] as $x) {
    if (Auth::puede($m->slug, $x['permiso'])) {
        $extra[] = ['url' => url($x['ruta']), 'texto' => $x['texto']];
    }
}
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
  <h1 class="h4 m-0"><?= e($titulo) ?></h1>
  <?php if (Auth::puede($m->slug, 'crear') && empty($m->def['solo_lectura'])): ?>
    <a class="btn btn-primary" href="<?= e(url($m->slug . '/nuevo')) ?>"><i class="bi bi-plus-lg"></i> Nuevo <?= e($m->def['singular']) ?></a>
  <?php endif; ?>
</div>
<div class="card"><div class="card-body">
<table class="table table-striped table-hover w-100 tabla-crud"
       data-url="<?= e(url($m->slug . '/datos')) ?>"
       data-base="<?= e(url($m->slug)) ?>"
       data-ver="1" data-editar="<?= $puedeEditar ? 1 : 0 ?>" data-eliminar="<?= $puedeEliminar ? 1 : 0 ?>"
       data-extra="<?= e(json_encode($extra, JSON_UNESCAPED_UNICODE)) ?>"
       data-orden="<?= (int)max(0, (int)array_search($m->def['orden'][0] ?? '', $cols, true)) ?>"
       data-dir="<?= e($m->def['orden'][1] ?? 'asc') ?>">
  <thead><tr>
    <?php foreach ($cols as $c): ?><th><?= e($m->def['campos'][$c]['etiqueta']) ?></th><?php endforeach; ?>
    <th class="text-end">Acciones</th>
  </tr></thead>
</table>
</div></div>
<form method="post" id="form-eliminar" class="d-none"><?= csrf_campo() ?></form>
