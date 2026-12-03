<?php
/** @var array $services */
$s = settings_all();
?>
<section class="pagehead">
  <div class="wrap">
    <?= section_label('—', 'Serviços') ?>
    <h1 class="display display--page" data-split><?= rich_headline($s['solutions_headline']) ?></h1>
    <?php if ($s['solutions_text']): ?><p class="lead"><?= e($s['solutions_text']) ?></p><?php endif; ?>
  </div>
</section>

<section class="sec sec--tight services">
  <div class="wrap">
    <?php foreach ($services as $i => $sv): $det = lines($sv['details']); ?>
      <article class="service" data-reveal id="<?= e(slugify($sv['title'])) ?>">
        <span class="service__n"><?= sprintf('%02d', $i + 1) ?></span>
        <div class="service__main">
          <h2 class="h2 h2--sm"><?= e($sv['title']) ?></h2>
          <?php if ($sv['summary']): ?><p class="lead"><?= e($sv['summary']) ?></p><?php endif; ?>
        </div>
        <div class="service__side">
          <?php if ($det): ?><ul class="ticks"><?php foreach ($det as $d): ?><li><?= e($d) ?></li><?php endforeach; ?></ul><?php endif; ?>
          <?php if ($sv['category_slug']): ?><a class="link" href="<?= e(url('portfolio/' . $sv['category_slug'])) ?>">Ver projetos em <?= e($sv['category_name']) ?><?= arrow() ?></a><?php endif; ?>
          <a class="link link--muted" href="<?= e(url('contato?servico=' . rawurlencode($sv['title']))) ?>">Solicitar proposta<?= arrow() ?></a>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<section class="sec sec--roxo cta">
  <?= lambda_svg('cta__lambda') ?>
  <div class="wrap cta__in">
    <?= section_label('—', $s['cta_kicker']) ?>
    <h2 class="display display--cta"><?= rich_headline($s['cta_headline']) ?></h2>
    <p class="lead cta__text"><?= e($s['cta_text']) ?></p>
    <div class="cta__btns"><?= btn(url('contato'), $s['cta_button'], 'light') ?></div>
  </div>
</section>
