<?php
/** @var array $groups @var array $s */
?>
<form class="custom" method="post" action="<?= e(url('admin/personalizacao')) ?>" data-tabs-form>
  <?= csrf_field() ?>
  <input type="hidden" name="tab" value="" data-tab-input>
  <nav class="tabs tabs--sticky" role="tablist" aria-label="Seções">
    <?php $first = true; foreach ($groups as $key => [$label]): ?>
      <button type="button" role="tab" data-tab="<?= e($key) ?>" aria-selected="<?= $first ? 'true' : 'false' ?>"><?= e($label) ?></button>
    <?php $first = false; endforeach; ?>
  </nav>
  <?php $first = true; foreach ($groups as $key => [$label, $fields]): ?>
    <section class="panel tabpanel" id="<?= e($key) ?>" data-tabpanel="<?= e($key) ?>"<?= $first ? '' : ' hidden' ?> role="tabpanel">
      <?php foreach ($fields as [$k, $flabel, $type, $help]):
        $v = $s[$k] ?? '';
      ?>
        <?php if (str_starts_with($type, 'media')): ?>
          <div class="fld"><label><?= e($flabel) ?></label><?= media_field($k, media_get((int)$v), substr($type, 6), $help) ?></div>
        <?php elseif ($type === 'checkbox'): ?>
          <label class="chk chk--block"><input type="hidden" name="<?= e($k) ?>" value="0"><input type="checkbox" name="<?= e($k) ?>" value="1"<?= $v === '1' ? ' checked' : '' ?>><span><b><?= e($flabel) ?></b><?php if ($help): ?><small><?= e($help) ?></small><?php endif; ?></span></label>
        <?php else: ?>
          <?= field_text($k, $flabel, $v, ['type' => $type === 'textarea' ? 'textarea' : ($type === 'url' ? 'text' : $type), 'inputmode' => $type === 'url' ? 'url' : ($k === 'whatsapp' ? 'tel' : null), 'placeholder' => $type === 'url' ? 'instagram.com/suaagencia' : null, 'rows' => in_array($k, ['institutional_text', 'about_body', 'pillars', 'process', 'motion_types'], true) ? 6 : 3, 'help' => $help]) ?>
        <?php endif; ?>
      <?php endforeach; ?>
    </section>
  <?php $first = false; endforeach; ?>
  <div class="savebar"><span class="muted small">As alterações são publicadas assim que você salva.</span><button class="btn" type="submit"><span>Salvar personalização</span></button></div>
</form>
