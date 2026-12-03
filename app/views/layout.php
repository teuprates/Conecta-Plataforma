<?php
/** @var string $content @var array $meta */
$s = settings_all();
$title = $meta['title'] ?? $s['seo_title'];
$desc = trim((string)($meta['description'] ?? '')) ?: $s['seo_description'];
$page = $meta['page'] ?? '';
$theme = $meta['theme'] ?? 'light';
$img = $meta['image'] ?? '';
if (!$img) {
    $si = media_get((int)$s['share_image_id']);
    $img = $si ? host_url(media_src($si, 1600)) : abs_url('assets/brand/og-conecta.jpg');
}
$canonical = $meta['canonical'] ?? abs_url(ltrim(request_path(), '/'));
$nav = [['', 'Início', 'home'], ['portfolio', 'Portfólio', 'portfolio'], ['servicos', 'Serviços', 'servicos'], ['sobre', 'Sobre a Conecta', 'sobre'], ['contato', 'Contato', 'contato']];
$wa = $s['whatsapp'] ? whatsapp_link($s['whatsapp'], $s['whatsapp_message']) : '';
$minimal = $page === 'personal';
?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e(str_limit($desc, 200)) ?>">
<?php if (!empty($meta['noindex'])): ?><meta name="robots" content="noindex, nofollow">
<?php endif; ?>
<link rel="canonical" href="<?= e($canonical) ?>">
<meta property="og:type" content="website">
<meta property="og:locale" content="pt_BR">
<meta property="og:site_name" content="Conecta — Agência de Marketing">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e(str_limit($desc, 200)) ?>">
<meta property="og:image" content="<?= e($img) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="<?= $theme === 'dark' ? '#100918' : '#ffffff' ?>">
<link rel="icon" type="image/png" sizes="32x32" href="<?= e(asset('brand/favicon-32.png')) ?>">
<link rel="icon" type="image/png" sizes="64x64" href="<?= e(asset('brand/favicon-64.png')) ?>">
<link rel="apple-touch-icon" href="<?= e(asset('brand/apple-touch-icon.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Manrope:wght@200;300;500;700;800&display=swap">
<link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
<script>document.documentElement.classList.add('js')</script>
</head>
<body class="pg-<?= e($page) ?> th-<?= e($theme) ?>">
<a class="skip" href="#conteudo">Pular para o conteúdo</a>

<header class="nav" data-nav>
  <div class="nav__in">
    <a class="nav__logo" href="<?= e(url('')) ?>" aria-label="Conecta — página inicial">
      <img class="logo-on-light" src="<?= e(asset('brand/logo-conecta-wordmark.png')) ?>" alt="Conecta" width="1208" height="184">
      <img class="logo-on-dark" src="<?= e(asset('brand/logo-conecta-wordmark-escuro.png')) ?>" alt="" width="1208" height="184">
    </a>
    <?php if (!$minimal): ?>
    <nav class="nav__links" aria-label="Navegação principal">
      <?php foreach ($nav as [$href, $label, $key]): ?>
        <a href="<?= e(url($href)) ?>"<?= $page === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <?php endif; ?>
    <a class="btn btn--sm nav__cta" href="<?= e($minimal && $wa ? $wa : url('contato')) ?>"<?= $minimal && $wa ? ' target="_blank" rel="noopener"' : '' ?>><span><?= $minimal ? 'Fale com a gente' : 'Vamos criar juntos' ?></span><?= arrow() ?></a>
    <?php if (!$minimal): ?>
    <button class="nav__toggle" type="button" aria-expanded="false" aria-controls="menu" data-menu-toggle>
      <span class="nav__bars" aria-hidden="true"><i></i><i></i></span><span class="sr">Abrir menu</span>
    </button>
    <?php endif; ?>
  </div>
</header>

<?php if (!$minimal): ?>
<div class="menu" id="menu" data-menu aria-hidden="true">
  <nav class="menu__links" aria-label="Menu">
    <?php foreach ($nav as $i => [$href, $label, $key]): ?>
      <a href="<?= e(url($href)) ?>" style="--i:<?= $i ?>"<?= $page === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="menu__foot">
    <?php if ($wa): ?><a class="btn" href="<?= e($wa) ?>" target="_blank" rel="noopener"><span>Conversar no WhatsApp</span><?= arrow() ?></a><?php endif; ?>
    <?php if ($s['email']): ?><p><?= e($s['email']) ?></p><?php endif; ?>
  </div>
</div>
<?php endif; ?>

<main id="conteudo"><?= $content ?></main>

<footer class="foot">
  <div class="wrap">
    <div class="foot__top">
      <a href="<?= e(url('')) ?>" class="foot__logo" aria-label="Conecta — página inicial"><img src="<?= e(asset('brand/logo-conecta-escuro.png')) ?>" alt="Conecta — Agência de Marketing" width="1212" height="262" loading="lazy"></a>
      <p class="foot__claim"><?= e($s['footer_text']) ?></p>
    </div>
    <div class="foot__cols">
      <div>
        <p class="foot__h">Navegação</p>
        <ul><?php foreach ($nav as [$href, $label]): ?><li><a href="<?= e(url($href)) ?>"><?= e($label) ?></a></li><?php endforeach; ?></ul>
      </div>
      <div>
        <p class="foot__h">Portfólio</p>
        <ul><?php foreach (categories() as $c): ?><li><a href="<?= e(category_url($c)) ?>"><?= e($c['name']) ?></a></li><?php endforeach; ?></ul>
      </div>
      <div>
        <p class="foot__h">Contato</p>
        <ul>
          <?php if ($wa): ?><li><a href="<?= e($wa) ?>" target="_blank" rel="noopener">WhatsApp <?= e(format_phone($s['whatsapp'])) ?></a></li><?php endif; ?>
          <?php if ($s['email']): ?><li><a href="mailto:<?= e($s['email']) ?>"><?= e($s['email']) ?></a></li><?php endif; ?>
          <?php if ($s['city']): ?><li><?= e($s['city']) ?></li><?php endif; ?>
          <li><a href="<?= e(url('contato')) ?>">Formulário de contato</a></li>
        </ul>
      </div>
      <?php if ($social = social_links()): ?>
      <div>
        <p class="foot__h">Redes</p>
        <ul><?php foreach ($social as [$label, $u]): ?><li><a href="<?= e($u) ?>" target="_blank" rel="noopener"><?= e($label) ?></a></li><?php endforeach; ?></ul>
      </div>
      <?php endif; ?>
    </div>
    <div class="foot__bottom">
      <p>© <?= date('Y') ?> Conecta — Agência de Marketing.</p>
      <p>Todos os direitos reservados.</p>
    </div>
  </div>
</footer>
<script src="<?= e(asset('js/site.js')) ?>" defer></script>
</body>
</html>
