<?php
/** @var array $projects @var array $items @var array $counts @var ?array $motion @var array $videos */
$s = settings_all();
$total = count($projects);
?>
<section class="pagehead">
  <div class="wrap">
    <?= section_label('—', 'Portfólio') ?>
    <h1 class="display display--page" data-split><?= rich_headline($s['projects_headline']) ?></h1>
    <p class="lead"><?= e($s['projects_text']) ?></p>
    <nav class="filters" aria-label="Categorias do portfólio">
      <a href="<?= e(url('portfolio')) ?>" aria-current="page">Todos <sup><?= $total ?></sup></a>
      <?php foreach (categories() as $c): ?>
        <a href="<?= e(category_url($c)) ?>"><?= e($c['name']) ?> <sup><?= (int)($counts[(int)$c['id']] ?? 0) ?></sup></a>
      <?php endforeach; ?>
    </nav>
  </div>
</section>

<?php if ($videos && $motion): ?>
<section class="sec sec--dark mo-band" data-spine aria-labelledby="mo-title">
  <div class="wrap">
    <div class="sec-head sec-head--split">
      <div>
        <?= section_label('—', $motion['subtitle'] ?: 'Produção Audiovisual') ?>
        <h2 id="mo-title" class="h2"><?= brand_name($motion['name']) ?></h2>
      </div>
      <div class="sec-head__side">
        <p class="lead"><?= e($motion['description']) ?></p>
        <?= btn(category_url($motion), 'Explorar produções', 'ghost') ?>
      </div>
    </div>
    <div class="strip" data-strip>
      <?php foreach ($videos as [$p, $v]): $vert = media_is_vertical($v); ?>
        <button class="strip__item<?= $vert ? ' is-v' : '' ?>" type="button" style="--r:<?= number_format(media_ratio($v), 4, '.', '') ?>"<?= viewer_attrs($v, 'band', $p['title'], ['data-title' => $p['title'], 'data-sub' => project_client($p), 'data-href' => project_url($p)]) ?>>
          <?= img_tag(media_poster($v), '(max-width: 760px) 60vw, 28vw') ?>
          <span class="strip__play"><?= play_glyph() ?></span>
          <span class="strip__meta"><b><?= e($p['title']) ?></b><?= e(project_client($p)) ?> <?php if ($d = fmt_duration($v['duration'] ?? 0)): ?><i><?= e($d) ?></i><?php endif; ?></span>
        </button>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="sec sec--tight" aria-label="Todos os projetos">
  <div class="wrap">
    <?php if ($projects): ?>
      <?= editorial_grid($projects, $items, 2) ?>
    <?php else: ?>
      <div class="empty">
        <?= lambda_svg('empty__lambda') ?>
        <h2 class="h3">Novos projetos chegando.</h2>
        <p>Estamos organizando os trabalhos mais recentes. Enquanto isso, fale com a gente.</p>
        <?= btn(url('contato'), 'Vamos criar juntos') ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="sec sec--roxo cta cta--compact">
  <?= lambda_svg('cta__lambda') ?>
  <div class="wrap cta__in">
    <h2 class="h2"><?= rich_headline($s['cta_headline']) ?></h2>
    <div class="cta__btns"><?= btn(url('contato'), $s['cta_button'], 'light') ?></div>
  </div>
</section>
