<?php
/** @var array $cat @var array $projects @var array $items @var string $layout @var ?array $cover */
$dark = $layout === 'motion';
$count = count($projects);
?>
<section class="pagehead<?= $dark ? ' pagehead--dark' : '' ?> pagehead--<?= e($layout) ?>">
  <div class="wrap">
    <?= section_label('—', $cat['subtitle'] ?: 'Portfólio') ?>
    <h1 class="display display--page"><?= brand_name($cat['name']) ?></h1>
    <?php if ($cat['description']): ?><p class="lead"><?= e($cat['description']) ?></p><?php endif; ?>
    <nav class="filters" aria-label="Categorias do portfólio">
      <a href="<?= e(url('portfolio')) ?>">Todos</a>
      <?php foreach (categories() as $c): ?>
        <a href="<?= e(category_url($c)) ?>"<?= (int)$c['id'] === (int)$cat['id'] ? ' aria-current="page"' : '' ?>><?= e($c['name']) ?><?php if ((int)$c['id'] === (int)$cat['id']): ?> <sup><?= $count ?></sup><?php endif; ?></a>
      <?php endforeach; ?>
    </nav>
  </div>
</section>

<?php if (!$projects): ?>
<section class="sec sec--tight<?= $dark ? ' sec--dark' : '' ?>">
  <div class="wrap">
    <div class="empty">
      <?= lambda_svg('empty__lambda') ?>
      <h2 class="h3">Novos trabalhos em breve.</h2>
      <p>Esta seleção está sendo preparada. Veja outros projetos ou fale com a gente.</p>
      <?= btn(url('portfolio'), 'Ver todo o portfólio') ?>
    </div>
  </div>
</section>
<?php return; endif; ?>

<?php if ($layout === 'motion'): ?>
  <?php
  $types = [];
  foreach ($projects as $p) if ($p['production_type']) $types[$p['production_type']] = true;
  $withVideo = [];
  $without = [];
  foreach ($projects as $p) {
      $v = project_video($items[(int)$p['id']] ?? []);
      $v ? $withVideo[] = [$p, $v] : $without[] = $p;
  }
  ?>
  <section class="sec sec--dark sec--tight motion">
    <div class="wrap">
      <?php if (count($types) > 1): ?>
      <div class="chips" data-filter role="group" aria-label="Filtrar por tipo de produção">
        <button type="button" aria-pressed="true" data-value="">Todas</button>
        <?php foreach (array_keys($types) as $t): ?><button type="button" aria-pressed="false" data-value="<?= e($t) ?>"><?= e($t) ?></button><?php endforeach; ?>
      </div>
      <?php endif; ?>
      <div class="jgrid" data-filter-target>
        <?php foreach ($withVideo as [$p, $v]):
          $w = (int)($v['width'] ?: 1920); $h = (int)($v['height'] ?: 1080);
          $poster = media_poster($v) ?: project_cover($p, $items[(int)$p['id']] ?? []);
          $client = project_client($p);
        ?>
          <article class="jitem<?= media_is_vertical($v) ? ' is-v' : '' ?>" data-type="<?= e($p['production_type']) ?>" style="--w:<?= $w ?>;--h:<?= $h ?>" data-reveal>
            <button class="jitem__btn" type="button"<?= viewer_attrs($v, 'motion', $p['title'], ['data-title' => $p['title'], 'data-sub' => trim($client . ($p['production_type'] ? ' · ' . $p['production_type'] : ''), ' ·'), 'data-href' => project_url($p)]) ?> aria-label="Assistir: <?= e($p['title']) ?>">
              <?= $poster ? img_tag($poster, '(max-width: 760px) 50vw, 33vw') : '' ?>
              <span class="jitem__play"><?= play_glyph() ?></span>
              <?php if ($d = fmt_duration($v['duration'] ?? 0)): ?><span class="jitem__dur"><?= e($d) ?></span><?php endif; ?>
            </button>
            <div class="jitem__meta">
              <a href="<?= e(project_url($p)) ?>"><?= e($p['title']) ?></a>
              <span><?= e($client) ?><?= $client && $p['production_type'] ? ' · ' : '' ?><?= e($p['production_type']) ?></span>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      <?php if ($without): ?>
        <div class="motion__more"><?= editorial_grid($without, $items) ?></div>
      <?php endif; ?>
    </div>
  </section>

<?php elseif ($layout === 'social'): ?>
  <section class="sec sec--tight social">
    <div class="wrap">
      <div class="social-wall">
        <?php foreach ($projects as $p):
          $its = $items[(int)$p['id']] ?? [];
          $imgs = array_values(array_filter($its, fn($i) => $i['kind'] === 'image'));
          $vid = project_video($its);
          $group = 'sp' . (int)$p['id'];
          $client = project_client($p);
        ?>
          <article class="sp" data-reveal>
            <?php if (count($imgs) > 1 && $p['format'] === 'carrossel'): ?>
              <?= carousel($imgs, $group) ?>
            <?php elseif ($vid && (!$imgs || $p['format'] === 'video')): ?>
              <button class="sp__media sp__media--v" type="button" style="--r:<?= number_format(media_ratio($vid), 4, '.', '') ?>"<?= viewer_attrs($vid, $group, $p['title'], ['data-title' => $p['title'], 'data-sub' => $client, 'data-href' => project_url($p)]) ?> aria-label="Assistir: <?= e($p['title']) ?>">
                <?= img_tag(media_poster($vid), '(max-width: 760px) 100vw, 33vw') ?><span class="jitem__play"><?= play_glyph() ?></span>
              </button>
            <?php elseif ($imgs): ?>
              <a class="sp__media" href="<?= e(media_url($imgs[0])) ?>" style="--r:<?= number_format(media_ratio($imgs[0]), 4, '.', '') ?>"<?= viewer_attrs($imgs[0], $group, (string)$imgs[0]['caption']) ?>>
                <?= img_tag($imgs[0], '(max-width: 760px) 100vw, 33vw') ?>
                <?php if (count($imgs) > 1): ?><span class="badge"><?= count($imgs) ?> peças</span><?php endif; ?>
              </a>
              <?php foreach (array_slice($imgs, 1) as $extra): ?><a hidden href="<?= e(media_url($extra)) ?>"<?= viewer_attrs($extra, $group, (string)$extra['caption']) ?>></a><?php endforeach; ?>
            <?php endif; ?>
            <div class="sp__meta">
              <a href="<?= e(project_url($p)) ?>"><?= e($p['title']) ?></a>
              <span><?= e($client ?: format_label($p['format'])) ?></span>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

<?php elseif ($layout === 'studio'): ?>
  <section class="sec sec--tight studio">
    <div class="wrap">
      <?php foreach ($projects as $p):
        $its = $items[(int)$p['id']] ?? [];
        $imgs = array_values(array_filter($its, fn($i) => $i['kind'] === 'image'));
        $client = project_client($p);
        $group = 'st' . (int)$p['id'];
      ?>
        <article class="series">
          <header class="series__head" data-reveal>
            <h2 class="h3"><a href="<?= e(project_url($p)) ?>"><?= e($p['title']) ?></a></h2>
            <p><?= e(implode(' · ', array_filter([$client, $p['year'], count($imgs) ? count($imgs) . ' fotos' : '']))) ?></p>
            <a class="link" href="<?= e(project_url($p)) ?>">Ver série completa<?= arrow() ?></a>
          </header>
          <?php if ($imgs): ?>
          <div class="masonry">
            <?php foreach ($imgs as $k => $im): ?>
              <a class="masonry__item<?= $k >= 9 ? ' is-extra' : '' ?>" href="<?= e(media_url($im)) ?>"<?= viewer_attrs($im, $group, trim($p['title'] . ($im['caption'] ? ' — ' . $im['caption'] : ''))) ?>><?= img_tag($im, '(max-width: 760px) 50vw, 33vw') ?></a>
            <?php endforeach; ?>
          </div>
          <?php else: ?>
            <?= editorial_grid([$p], $items) ?>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  </section>

<?php elseif ($layout === 'branding'): ?>
  <section class="sec sec--tight branding">
    <div class="wrap">
      <?php foreach ($projects as $i => $p):
        $its = $items[(int)$p['id']] ?? [];
        $cv = project_cover($p, $its);
        $pal = array_slice(array_filter(project_json_list($p['palette']), fn($c) => preg_match('/^#[0-9a-f]{3,8}$/i', (string)$c)), 0, 6);
        $client = project_client($p);
      ?>
        <article class="bcase<?= $i % 2 ? ' is-rev' : '' ?>">
          <a class="bcase__media wipe" href="<?= e(project_url($p)) ?>" aria-label="<?= e($p['title']) ?>"><?= $cv ? img_tag($cv, '(max-width: 760px) 100vw, 62vw', '', $i > 0) : '<span class="card__empty">' . lambda_svg('card__lambda') . '</span>' ?></a>
          <div class="bcase__info" data-reveal>
            <p class="card__kicker"><?= e(format_label($p['format'])) ?><?php if ($client): ?><span aria-hidden="true">/</span><?= e($client) ?><?php endif; ?></p>
            <h2 class="h2 h2--sm"><a href="<?= e(project_url($p)) ?>"><?= e($p['title']) ?></a></h2>
            <?php if ($p['summary']): ?><p><?= e($p['summary']) ?></p><?php endif; ?>
            <?php if ($pal): ?><ul class="swatches" aria-label="Paleta"><?php foreach ($pal as $c): ?><li style="--c:<?= e($c) ?>"><span><?= e(strtoupper($c)) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
            <a class="link" href="<?= e(project_url($p)) ?>">Ver projeto<?= arrow() ?></a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>

<?php elseif ($layout === 'performance'): ?>
  <section class="sec sec--tight perf">
    <div class="wrap cases">
      <?php foreach ($projects as $i => $p):
        $its = $items[(int)$p['id']] ?? [];
        $cv = project_cover($p, $its);
        $metrics = array_slice(array_filter(project_json_list($p['metrics']), fn($m) => !empty($m['value'])), 0, 3);
        $client = project_client($p);
      ?>
        <article class="case" data-reveal>
          <a class="case__media" href="<?= e(project_url($p)) ?>" aria-label="<?= e($p['title']) ?>"><?= $cv ? img_tag($cv, '(max-width: 760px) 100vw, 40vw') : '<span class="card__empty">' . lambda_svg('card__lambda') . '</span>' ?></a>
          <div class="case__body">
            <p class="card__kicker"><?= e($client ?: 'Estudo de caso') ?><?php if ($p['year']): ?><span aria-hidden="true">/</span><?= e($p['year']) ?><?php endif; ?></p>
            <h2 class="h3"><a href="<?= e(project_url($p)) ?>"><?= e($p['title']) ?></a></h2>
            <p><?= e(str_limit($p['summary'] ?: ($p['challenge'] ?: $p['body']), 220)) ?></p>
            <?php if ($metrics): ?>
              <dl class="metrics metrics--sm"><?php foreach ($metrics as $m): ?><div><dd><?= e($m['value']) ?></dd><dt><?= e($m['label'] ?? '') ?></dt></div><?php endforeach; ?></dl>
            <?php endif; ?>
            <a class="link" href="<?= e(project_url($p)) ?>">Ler estudo de caso<?= arrow() ?></a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>

<?php else: ?>
  <section class="sec sec--tight">
    <div class="wrap"><?= editorial_grid($projects, $items, 2) ?></div>
  </section>
<?php endif; ?>

<section class="sec sec--roxo cta cta--compact">
  <?= lambda_svg('cta__lambda') ?>
  <div class="wrap cta__in">
    <h2 class="h2"><?= rich_headline(setting('cta_headline')) ?></h2>
    <div class="cta__btns"><?= btn(url('contato'), setting('cta_button'), 'light') ?></div>
  </div>
</section>
