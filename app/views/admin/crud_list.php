<?php
/** @var array $c @var string $key @var array $rows */
$layouts = category_layouts();
$catNames = [];
foreach (categories(false) as $cat) $catNames[(int)$cat['id']] = $cat['name'];
?>
<p class="intro muted"><?= e($c['intro']) ?></p>
<?php if (!$rows): ?>
  <div class="panel empty-state">
    <h2>Nada cadastrado ainda</h2>
    <a class="btn btn--sm" href="<?= e(url('admin/' . $key . '/novo')) ?>"><?= icon('plus', 16) ?><span><?= e($c['new']) ?></span></a>
  </div>
<?php else: ?>
  <?php if (count($rows) > 1): ?><p class="hint"><?= icon('drag', 16) ?> Arraste pelas alças para mudar a ordem no site.</p><?php endif; ?>
  <div class="panel panel--flush">
    <table class="tbl">
      <thead><tr><th class="tbl__h"></th><?php foreach ($c['columns'] as $col => $label): ?><th><?= e($label) ?></th><?php endforeach; ?><th class="tbl__a"><span class="sr">Ações</span></th></tr></thead>
      <tbody data-sortable="<?= e($c['table']) ?>">
        <?php foreach ($rows as $r): ?>
          <tr data-id="<?= (int)$r['id'] ?>">
            <td class="tbl__h"><button class="handle" type="button" aria-label="Arrastar para reordenar" data-handle><?= icon('drag') ?></button></td>
            <?php foreach ($c['columns'] as $col => $label): ?>
              <td data-l="<?= e($label) ?>">
                <?php
                $v = $r[$col] ?? '';
                if ($col === 'logo_id' || $col === 'cover_id') {
                    $m = media_get((int)$v);
                    echo $m ? '<span class="logo-cell"><img src="' . e(media_src($m, 480)) . '" alt=""></span>' : '<span class="muted small">Sem logomarca</span>';
                } elseif (in_array($col, ['active', 'authorized'], true)) {
                    echo (int)$v ? '<span class="tag tag--pub">Sim</span>' : '<span class="tag tag--draft">Não</span>';
                } elseif ($col === 'layout') {
                    echo e(explode(' — ', $layouts[$v] ?? $v)[0]);
                } elseif ($col === 'category_id') {
                    echo e($catNames[(int)$v] ?? '—');
                } elseif (in_array($col, ['name', 'title'], true)) {
                    echo '<a class="strong" href="' . e(url('admin/' . $key . '/' . (int)$r['id'])) . '">' . e($v) . '</a>';
                } else {
                    echo e($v);
                }
                ?>
              </td>
            <?php endforeach; ?>
            <td class="tbl__a">
              <a class="iconbtn" href="<?= e(url('admin/' . $key . '/' . (int)$r['id'])) ?>" title="Editar" aria-label="Editar"><?= icon('edit') ?></a>
              <form method="post" action="<?= e(url('admin/' . $key . '/' . (int)$r['id'] . '/excluir')) ?>" data-confirm="Excluir este item?<?= $key === 'categorias' ? ' Os projetos da categoria ficarão sem categoria.' : '' ?>"><?= csrf_field() ?><button class="iconbtn iconbtn--danger" type="submit" title="Excluir" aria-label="Excluir"><?= icon('trash') ?></button></form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
