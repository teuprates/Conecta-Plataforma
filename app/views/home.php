<?php
/** @var array $projects @var array $items @var array $services @var array $clients @var ?array $showreel @var ?array $poster @var ?array $heroVideo @var array $cats */
$s = settings_all();
$wa = $s['whatsapp'] ? whatsapp_link($s['whatsapp'], $s['whatsapp_message']) : '';
$pillars = pairs($s['pillars']);
$n = 2; // a apresentação (hero) é a seção 01
$num = function () use (&$n) { return sprintf('%02d', $n++); };
?>
<section class="hero" aria-labelledby="hero-title">
  <div class="wrap hero__grid">
    <div class="hero__copy">
      <img class="hero__logo" src="<?= e(asset('brand/logo-conecta.png')) ?>" alt="Conecta — Agência de Marketing" width="1212" height="262" fetchpriority="high">
      <h1 id="hero-title" class="display hero__title" data-split><?= rich_headline($s['hero_headline']) ?></h1>
      <p class="lead hero__text"><?= e($s['hero_text']) ?></p>
      <div class="hero__ctas">
        <?= btn(url('portfolio'), $s['hero_cta_primary']) ?>
        <?= btn(url('contato'), $s['hero_cta_secondary'], 'ghost') ?>
      </div>
    </div>
    <div class="hero__reel">
      <svg class="hero__line" viewBox="0 0 100 125" preserveAspectRatio="none" aria-hidden="true">
        <defs><linearGradient id="hl" x1="0" y1="1" x2="1" y2="0"><stop offset="0" stop-color="#5404C5"/><stop offset=".7" stop-color="#8A11FF"/></linearGradient></defs>
        <path pathLength="1" d="M-5.3 34.7 L17.5 -8 L31.5 -8 L102.4 125" fill="none" stroke="url(#hl)" stroke-width="1.6" vector-effect="non-scaling-stroke"/>
        <rect class="hero__node" x="-6.6" y="33.4" width="2.6" height="2.6" fill="#5404C5"/>
      </svg>
      <div class="reel-frame">
        <?php if ($heroVideo || ($showreel && $poster)): ?>
          <?php $loop = $heroVideo ?: $showreel; $pp = $heroVideo ? media_poster($heroVideo) : $poster; ?>
          <?php if ($pp): ?><?= img_tag($pp, '(max-width: 760px) 100vw, 42vw', 'reel-frame__poster', false) ?><?php endif; ?>
          <video class="reel-frame__video" muted loop playsinline preload="none" data-autoplay="<?= e(media_url($loop)) ?>"<?= $heroVideo ? '' : ' data-desktop-only' ?> aria-hidden="true"></video>
        <?php else: ?>
          <?= reel_fallback() ?>
        <?php endif; ?>
      </div>
      <?php if ($showreel): ?>
        <a class="hero__watch" href="#showreel"><span class="hero__watch-i"><?= play_glyph() ?></span><span>Assistir ao showreel<?php if ($d = fmt_duration($showreel['duration'] ?? 0)): ?> <b><?= e($d) ?></b><?php endif; ?></span></a>
      <?php endif; ?>
    </div>
  </div>
  <?php if ($cats): ?>
  <nav class="wrap hero__band" aria-label="Áreas de atuação">
    <?php foreach ($cats as $c): ?>
      <a href="<?= e(category_url($c)) ?>">
        <span class="hero__band-t"><?= brand_name($c['name']) ?></span>
        <span class="hero__band-s"><?= e($c['subtitle']) ?></span>
        <?= arrow() ?>
      </a>
    <?php endforeach; ?>
  </nav>
  <?php endif; ?>
</section>

<?php if ($showreel): ?>
<section class="sec sec--dark reel" id="showreel" data-spine aria-labelledby="reel-title">
  <div class="wrap">
    <div class="sec-head sec-head--split">
      <div>
        <?= section_label($num(), 'Showreel') ?>
        <h2 id="reel-title" class="h2" data-split><?= rich_headline($s['showreel_headline']) ?></h2>
      </div>
      <p class="reel__tag"><?= e($s['showreel_text']) ?></p>
    </div>
    <?= video_player($showreel, $poster, 'player--reel wipe', 'Assistir ao showreel') ?>
  </div>
</section>
<?php endif; ?>

<?php if ($projects): ?>
<section class="sec projects" id="projetos" data-spine aria-labelledby="pj-title">
  <div class="wrap">
    <div class="sec-head sec-head--split">
      <div>
        <?= section_label($num(), 'Projetos selecionados') ?>
        <h2 id="pj-title" class="h2" data-split><?= rich_headline($s['projects_headline']) ?></h2>
      </div>
      <div class="sec-head__side">
        <p class="lead"><?= e($s['projects_text']) ?></p>
        <?= btn(url('portfolio'), 'Ver portfólio completo', 'ghost') ?>
      </div>
    </div>
    <?= editorial_grid($projects, $items) ?>
  </div>
</section>
<?php endif; ?>

<?php if ($services): ?>
<section class="sec sec--lav solutions" id="solucoes" data-spine aria-labelledby="sv-title">
  <div class="wrap">
    <div class="sec-head">
      <?= section_label($num(), 'Soluções') ?>
      <h2 id="sv-title" class="h2" data-split><?= rich_headline($s['solutions_headline']) ?></h2>
      <?php if ($s['solutions_text']): ?><p class="lead"><?= e($s['solutions_text']) ?></p><?php endif; ?>
    </div>
    <ol class="svc-list">
      <?php foreach ($services as $i => $sv): ?>
        <li data-reveal style="--d:<?= $i * 60 ?>ms">
          <a class="svc" href="<?= e($sv['category_slug'] ? url('portfolio/' . $sv['category_slug']) : url('servicos')) ?>">
            <span class="svc__n"><?= sprintf('%02d', $i + 1) ?></span>
            <span class="svc__t"><?= e($sv['title']) ?></span>
            <span class="svc__d"><?= e($sv['summary']) ?></span>
            <span class="svc__go"><?= e($sv['category_name'] ?: 'Saiba mais') ?><?= arrow() ?></span>
          </a>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>
<?php endif; ?>

<?php if ($clients): ?>
<section class="sec clients" id="clientes" data-spine aria-labelledby="cl-title">
  <div class="wrap">
    <div class="sec-head sec-head--split">
      <div>
        <?= section_label($num(), 'Clientes') ?>
        <h2 id="cl-title" class="h2 h2--sm"><?= rich_headline($s['clients_headline']) ?></h2>
      </div>
    </div>
    <ul class="logos" role="list">
      <?php foreach ($clients as $c): $lg = media_get((int)$c['logo_id']); ?>
        <li data-reveal>
          <?php $u = safe_url($c['website']); ?>
          <?php if ($u): ?><a href="<?= e($u) ?>" target="_blank" rel="noopener" title="<?= e($c['name']) ?>"><?php endif; ?>
          <img src="<?= e(media_src($lg, 480)) ?>" alt="<?= e($c['name']) ?>" loading="lazy" decoding="async">
          <?php if ($u): ?></a><?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
<?php endif; ?>

<section class="sec sec--dark inst" id="institucional" data-spine aria-labelledby="in-title">
  <svg class="inst__fold" viewBox="0 0 600 120" preserveAspectRatio="none" aria-hidden="true">
    <defs><linearGradient id="fg" x1="0" x2="1"><stop offset="0" stop-color="#5404C5"/><stop offset="1" stop-color="#8A11FF"/></linearGradient></defs>
    <path d="M0 0H600V120H120Z" fill="url(#fg)"/>
  </svg>
  <div class="wrap inst__grid">
    <div>
      <?= section_label($num(), 'Institucional') ?>
      <h2 id="in-title" class="h2" data-split><?= rich_headline($s['institutional_headline']) ?></h2>
    </div>
    <div class="inst__body">
      <?= paragraphs($s['institutional_text'], 'inst__p') ?>
      <?php if ($pillars): ?>
      <ul class="pillars" role="list">
        <?php foreach ($pillars as $i => [$t, $d]): ?>
          <li data-reveal style="--d:<?= $i * 90 ?>ms"><span class="pillars__n"><?= sprintf('%02d', $i + 1) ?></span><h3><?= e($t) ?></h3><p><?= e($d) ?></p></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
      <?= btn(url('sobre'), 'Conheça a Conecta', 'ghost') ?>
    </div>
  </div>
</section>

<section class="sec sec--roxo cta" id="contato" aria-labelledby="cta-title">
  <?= lambda_svg('cta__lambda') ?>
  <div class="wrap cta__in">
    <?= section_label($num(), $s['cta_kicker']) ?>
    <h2 id="cta-title" class="display display--cta" data-split><?= rich_headline($s['cta_headline']) ?></h2>
    <p class="lead cta__text"><?= e($s['cta_text']) ?></p>
    <div class="cta__btns">
      <?= btn(url('contato'), $s['cta_button'], 'light') ?>
      <?php if ($wa): ?><?= btn($wa, 'Conversar no WhatsApp', 'ghost') ?><?php endif; ?>
    </div>
  </div>
</section>
