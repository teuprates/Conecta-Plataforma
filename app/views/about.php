<?php
/** @var array $cats */
$s = settings_all();
$pillars = pairs($s['pillars']);
$process = pairs($s['process']);
?>
<section class="pagehead pagehead--about">
  <div class="wrap">
    <?= section_label('—', 'Sobre a Conecta') ?>
    <h1 class="display display--page" data-split><?= rich_headline($s['about_headline']) ?></h1>
    <p class="lead about__intro"><?= e($s['about_intro']) ?></p>
  </div>
</section>

<section class="sec sec--tight about">
  <div class="wrap about__grid">
    <div class="about__mark" aria-hidden="true">
      <img src="<?= e(asset('brand/simbolo-a.png')) ?>" alt="" width="222" height="173" loading="lazy">
    </div>
    <div class="about__body" data-reveal><?= paragraphs($s['about_body']) ?></div>
  </div>
</section>

<?php if ($pillars): ?>
<section class="sec sec--dark inst inst--about" data-spine>
  <div class="wrap">
    <?= section_label('—', 'O que nos move') ?>
    <ul class="pillars pillars--wide" role="list">
      <?php foreach ($pillars as $i => [$t, $d]): ?>
        <li data-reveal style="--d:<?= $i * 90 ?>ms"><span class="pillars__n"><?= sprintf('%02d', $i + 1) ?></span><h3><?= e($t) ?></h3><p><?= e($d) ?></p></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
<?php endif; ?>

<?php if ($process): ?>
<section class="sec process" data-spine>
  <div class="wrap">
    <?= section_label('—', 'Como trabalhamos') ?>
    <ol class="steps">
      <?php foreach ($process as $i => [$t, $d]): ?>
        <li data-reveal style="--d:<?= $i * 80 ?>ms"><span class="steps__n"><?= sprintf('%02d', $i + 1) ?></span><h3 class="h3"><?= e($t) ?></h3><p><?= e($d) ?></p></li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>
<?php endif; ?>

<?php if ($cats): ?>
<section class="sec sec--lav areas" data-spine>
  <div class="wrap">
    <?= section_label('—', 'Áreas de atuação') ?>
    <ul class="areas__list" role="list">
      <?php foreach ($cats as $c): ?>
        <li data-reveal><a href="<?= e(category_url($c)) ?>"><span class="areas__t"><?= brand_name($c['name']) ?></span><span class="areas__d"><?= e($c['description']) ?></span><?= arrow() ?></a></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
<?php endif; ?>

<section class="sec sec--roxo cta">
  <?= lambda_svg('cta__lambda') ?>
  <div class="wrap cta__in">
    <?= section_label('—', $s['cta_kicker']) ?>
    <h2 class="display display--cta"><?= rich_headline($s['cta_headline']) ?></h2>
    <p class="lead cta__text"><?= e($s['cta_text']) ?></p>
    <div class="cta__btns"><?= btn(url('contato'), $s['cta_button'], 'light') ?></div>
  </div>
</section>
