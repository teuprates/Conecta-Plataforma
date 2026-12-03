<?php
/** @var array $c @var string $key @var ?array $row @var array $errors @var bool $isNew */
?>
<form class="panel form-narrow" method="post" action="<?= e(url('admin/' . $key . '/' . ($isNew ? 'novo' : (int)$row['id']))) ?>">
  <?= csrf_field() ?>
  <?php foreach ($c['fields'] as [$name, $label, $type, $o]):
    $v = $row[$name] ?? ($o['default'] ?? '');
    $err = $errors[$name] ?? '';
  ?>
    <?php if ($type === 'media'): ?>
      <div class="fld"><label><?= e($label) ?></label><?= media_field($name, media_get((int)$v), $o['accept'] ?? '', $o['help'] ?? '') ?></div>
    <?php elseif ($type === 'checkbox'): ?>
      <label class="chk chk--block"><input type="checkbox" name="<?= e($name) ?>" value="1"<?= (int)$v ? ' checked' : '' ?>><span><b><?= e($label) ?></b><?php if (!empty($o['help'])): ?><small><?= e($o['help']) ?></small><?php endif; ?></span></label>
    <?php elseif ($type === 'select'): ?>
      <div class="fld"><label for="f-<?= e($name) ?>"><?= e($label) ?></label>
        <select id="f-<?= e($name) ?>" name="<?= e($name) ?>">
          <?php foreach ($o['options'] as $ov => $ol): ?><option value="<?= e($ov) ?>"<?= (string)$v === (string)$ov ? ' selected' : '' ?>><?= e($ol) ?></option><?php endforeach; ?>
        </select>
        <?php if (!empty($o['help'])): ?><p class="help"><?= e($o['help']) ?></p><?php endif; ?>
      </div>
    <?php elseif ($type === 'slug'): ?>
      <div class="fld"><label for="f-slug"><?= e($label) ?></label>
        <div class="slug"><span><?= e(url(ltrim($o['prefix'], '/'))) ?></span><input id="f-slug" name="slug" value="<?= e($v) ?>" data-slug-target<?= $isNew ? '' : ' data-locked' ?>></div>
      </div>
    <?php else: ?>
      <?= field_text($name, $label, (string)$v, $o + ['type' => $type === 'textarea' ? 'textarea' : 'text', 'inputmode' => $type === 'url' ? 'url' : null, 'error' => $err, 'data' => ($c['fields'][0][0] === $name && isset($c['fields'][2]) && $c['fields'][2][2] === 'slug') ? ['slug-source' => ''] : []]) ?>
    <?php endif; ?>
  <?php endforeach; ?>
  <div class="form-actions">
    <button class="btn" type="submit"><span>Salvar</span></button>
    <a class="lnk" href="<?= e(url('admin/' . $key)) ?>">Cancelar</a>
  </div>
</form>
