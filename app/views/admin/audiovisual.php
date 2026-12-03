<?php
/** @var array $projects @var array $items @var array $loose @var ?array $showreel */
?>
<section class="panel reelbox">
  <div class="reelbox__media">
    <?php if ($showreel): $sp = media_get((int)setting('showreel_poster_id')) ?: media_poster($showreel); ?>
      <video controls preload="none" playsinline src="<?= e(media_url($showreel)) ?>"<?= $sp ? ' poster="' . e(media_src($sp, 960)) . '"' : '' ?>></video>
    <?php else: ?>
      <div class="reelbox__ph"><?= icon('film', 28) ?><span>Nenhum showreel definido</span></div>
    <?php endif; ?>
  </div>
  <div class="reelbox__info">
    <h2>Showreel da agência</h2>
    <p class="muted">Reproduzido na seção “A criatividade em movimento” da página inicial e no topo do site.</p>
    <?php if ($showreel): ?><p class="muted small"><?= e($showreel['original_name']) ?> · <?= e(fmt_duration($showreel['duration'] ?? 0)) ?> · <?= e(fmt_bytes((int)$showreel['size'])) ?></p><?php endif; ?>
    <a class="btn btn--sm" href="<?= e(url('admin/personalizacao#showreel')) ?>"><span><?= $showreel ? 'Trocar showreel' : 'Definir showreel' ?></span></a>
  </div>
</section>

<?php if (!$projects): ?>
  <div class="panel empty-state">
    <h2>Nenhuma produção audiovisual ainda</h2>
    <p class="muted">Crie um projeto no formato Vídeo e envie o arquivo direto do computador ou do celular. Verticais e horizontais mantêm a proporção original no site.</p>
    <a class="btn btn--sm" href="<?= e(url('admin/projetos/novo?formato=video')) ?>"><?= icon('plus', 16) ?><span>Nova produção</span></a>
  </div>
<?php else: ?>
  <div class="vgrid">
    <?php foreach ($projects as $p):
      $its = $items[(int)$p['id']] ?? [];
      $v = project_video($its);
      $cv = $v ? media_poster($v) : project_cover($p, $its);
      $vert = $v && media_is_vertical($v);
    ?>
      <article class="vcard">
        <a class="vcard__media<?= $vert ? ' is-v' : '' ?>" href="<?= e(url('admin/projetos/' . (int)$p['id'])) ?>">
          <?php if ($cv): ?><img src="<?= e(media_src($cv, 480)) ?>" alt="" loading="lazy"><?php endif; ?>
          <span class="vcard__badges">
            <span class="tag tag--<?= $p['status'] === 'published' ? 'pub' : 'draft' ?>"><?= $p['status'] === 'published' ? 'Publicado' : 'Rascunho' ?></span>
            <?php if ($v): ?><span class="tag tag--dark"><?= $vert ? 'Vertical' : 'Horizontal' ?> · <?= e(fmt_duration($v['duration'] ?? 0) ?: '—') ?></span><?php else: ?><span class="tag tag--warn">Sem vídeo</span><?php endif; ?>
          </span>
        </a>
        <div class="vcard__body">
          <a class="vcard__t" href="<?= e(url('admin/projetos/' . (int)$p['id'])) ?>"><?= e($p['title']) ?></a>
          <p class="muted small"><?= e(implode(' · ', array_filter([project_client($p), $p['production_type'], $p['category_name']]))) ?></p>
          <div class="vcard__act">
            <?php if ($v): ?><button class="lnk" type="button" data-set-showreel="<?= (int)$v['id'] ?>">Usar como showreel</button><?php endif; ?>
            <a class="lnk" href="<?= e(url('projeto/' . $p['slug'])) ?>" target="_blank" rel="noopener">Ver no site</a>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($loose): ?>
<section class="panel">
  <div class="panel__head"><h2>Vídeos na biblioteca sem projeto</h2><a class="lnk" href="<?= e(url('admin/midias')) ?>">Abrir biblioteca</a></div>
  <ul class="rows">
    <?php foreach ($loose as $v): $pp = media_get((int)$v['poster_id']); ?>
      <li><div class="row">
        <span class="thumb<?= media_is_vertical($v) ? ' thumb--v' : '' ?>"><?php if ($pp): ?><img src="<?= e(media_src($pp, 480)) ?>" alt="" loading="lazy"><?php endif; ?></span>
        <span class="row__main"><b><?= e($v['original_name']) ?></b><small><?= e(fmt_duration($v['duration'] ?? 0)) ?> · <?= e(fmt_bytes((int)$v['size'])) ?> · enviado em <?= e(fmt_date($v['created_at'])) ?></small></span>
        <button class="lnk" type="button" data-set-showreel="<?= (int)$v['id'] ?>">Usar como showreel</button>
      </div></li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>
