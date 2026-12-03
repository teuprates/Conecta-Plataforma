<?php
/** @var array $p @var array $items @var ?array $cover @var ?array $next @var array $nextItems @var string $client */
$video = project_video($items);
$isVideo = $video && ($p['format'] === 'video' || $p['category_layout'] === 'motion');
$images = array_values(array_filter($items, fn($i) => $i['kind'] === 'image'));
$metrics = array_values(array_filter(project_json_list($p['metrics']), fn($m) => trim((string)($m['value'] ?? '')) !== ''));
$palette = array_values(array_filter(project_json_list($p['palette']), fn($c) => preg_match('/^#[0-9a-f]{3,8}$/i', (string)$c)));
$services = array_filter(array_map('trim', explode(',', (string)$p['services'])));
$facts = array_filter([
    'Cliente' => $client,
    'Ano' => $p['year'],
    'Categoria' => $p['category_name'],
    'Formato' => format_label($p['format']) . ($p['production_type'] ? ' · ' . $p['production_type'] : ''),
]);
$texts = array_filter([
    'Contexto' => $p['body'],
    'Desafio' => $p['challenge'],
    'Estratégia' => $p['solution'],
    'Resultados' => $p['results'],
], fn($t) => trim((string)$t) !== '');
?>
<?php if ($p['status'] !== 'published'): ?>
  <div class="draft-bar">Pré-visualização de rascunho — visível apenas para você. <a href="<?= e(url('admin/projetos/' . (int)$p['id'])) ?>">Editar projeto</a></div>
<?php endif; ?>

<article class="pj<?= $isVideo ? ' pj--video' : '' ?>">
  <header class="pj-head">
    <div class="wrap">
      <nav class="crumbs" aria-label="Você está em">
        <a href="<?= e(url('portfolio')) ?>">Portfólio</a>
        <?php if ($p['category_slug']): ?><span aria-hidden="true">/</span><a href="<?= e(url('portfolio/' . $p['category_slug'])) ?>"><?= e($p['category_name']) ?></a><?php endif; ?>
      </nav>
      <h1 class="display display--pj" data-split><?= e($p['title']) ?></h1>
      <?php if ($p['summary']): ?><p class="lead pj-head__lead"><?= e($p['summary']) ?></p><?php endif; ?>
      <dl class="facts">
        <?php foreach ($facts as $k => $v): ?><div><dt><?= e($k) ?></dt><dd><?= e($v) ?></dd></div><?php endforeach; ?>
        <?php if ($services): ?><div class="facts__wide"><dt>Entregas</dt><dd><?= e(implode(' · ', $services)) ?></dd></div><?php endif; ?>
      </dl>
    </div>
  </header>

  <div class="pj-hero">
    <div class="wrap">
      <?php if ($isVideo): ?>
        <?= video_player($video, media_poster($video) ?: $cover, 'player--hero', 'Assistir') ?>
      <?php elseif ($p['format'] === 'carrossel' && count($images) > 1): ?>
        <?= carousel($images, 'pj' . (int)$p['id'], true) ?>
      <?php elseif ($cover): ?>
        <figure class="pj-cover wipe"><?= img_tag($cover, '100vw', '', false, $p['title']) ?></figure>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($texts || $metrics || $palette || $p['typography']): ?>
  <section class="pj-body">
    <div class="wrap">
      <?php foreach ($texts as $label => $t): ?>
        <div class="pj-text" data-reveal>
          <h2 class="pj-text__h"><?= e($label) ?></h2>
          <div class="pj-text__b"><?= paragraphs($t) ?></div>
        </div>
      <?php endforeach; ?>
      <?php if ($metrics): ?>
        <dl class="metrics" data-reveal>
          <?php foreach ($metrics as $m): ?><div><dd><?= e($m['value']) ?></dd><dt><?= e($m['label'] ?? '') ?></dt></div><?php endforeach; ?>
        </dl>
      <?php endif; ?>
      <?php if ($palette || $p['typography']): ?>
        <div class="pj-text" data-reveal>
          <h2 class="pj-text__h">Identidade</h2>
          <div class="pj-text__b">
            <?php if ($palette): ?><ul class="swatches swatches--lg" aria-label="Paleta cromática"><?php foreach ($palette as $c): ?><li style="--c:<?= e($c) ?>"><span><?= e(strtoupper($c)) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
            <?php if ($p['typography']): ?><p class="typo"><span>Tipografia</span><?= e($p['typography']) ?></p><?php endif; ?>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </section>
  <?php endif; ?>

  <section class="pj-media">
    <div class="wrap">
      <?php
      $rest = $items;
      if ($p['format'] === 'carrossel' && count($images) > 1 && !$isVideo) {
          $rest = array_values(array_filter($items, fn($i) => $i['kind'] !== 'image'));
      }
      if (!$isVideo && $cover && $p['format'] !== 'carrossel') {
          $rest = array_values(array_filter($rest, fn($i) => (int)$i['id'] !== (int)$cover['id'] || $i['kind'] !== 'image'));
      }
      echo project_media_blocks($p, $rest, $isVideo);
      ?>
      <?php if ($p['credits']): ?>
        <div class="credits"><h2 class="pj-text__h">Créditos</h2><div><?= paragraphs($p['credits']) ?></div></div>
      <?php endif; ?>
    </div>
  </section>
</article>

<?php if ($next): $nc = project_cover($next, $nextItems); ?>
<a class="next" href="<?= e(project_url($next)) ?>">
  <?php if ($nc): ?><span class="next__bg"><?= img_tag($nc, '100vw') ?></span><?php endif; ?>
  <span class="wrap next__in">
    <span class="next__k">Próximo projeto<?= arrow() ?></span>
    <span class="next__t"><?= e($next['title']) ?></span>
    <span class="next__c"><?= e(project_client($next) ?: $next['category_name']) ?></span>
  </span>
</a>
<?php endif; ?>

<section class="sec sec--roxo cta cta--compact">
  <?= lambda_svg('cta__lambda') ?>
  <div class="wrap cta__in">
    <h2 class="h2"><?= rich_headline(setting('cta_headline')) ?></h2>
    <div class="cta__btns"><?= btn(url('contato?origem=' . rawurlencode($p['title'])), setting('cta_button'), 'light') ?></div>
  </div>
</section>
