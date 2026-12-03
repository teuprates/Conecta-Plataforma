<?php
/** @var string $content @var string $title @var string $active @var string $actions */
$u = current_user();
$newReq = new_requests_count();
$menu = [
    ['admin', 'Visão geral', 'grid', 'dashboard'],
    ['admin/projetos', 'Projetos', 'folder', 'projetos'],
    ['admin/audiovisual', 'Produções audiovisuais', 'film', 'audiovisual'],
    ['admin/midias', 'Biblioteca de mídias', 'image', 'midias'],
    ['admin/clientes', 'Clientes', 'briefcase', 'clientes'],
    ['admin/categorias', 'Categorias', 'tag', 'categorias'],
    ['admin/servicos', 'Serviços', 'layers', 'servicos'],
    ['admin/portfolios', 'Portfólios personalizados', 'link', 'portfolios'],
    ['admin/solicitacoes', 'Solicitações comerciais', 'inbox', 'solicitacoes'],
    ['admin/personalizacao', 'Personalização do site', 'brush', 'personalizacao'],
    ['admin/configuracoes', 'Configurações', 'gear', 'configuracoes'],
];
$cfg = [
    'base' => base_path(),
    'csrf' => csrf_token(),
    'chunk' => upload_max_chunk(),
    'storage' => storage_remote() ? 'supabase' : 'local',
    'maxUpload' => (int)setting('max_upload_mb') * 1024 * 1024,
    'formats' => array_map(fn($f) => ['label' => $f[0], 'desc' => $f[1]], project_formats()),
];
?><!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> — Painel Conecta</title>
<link rel="icon" type="image/png" sizes="32x32" href="<?= e(asset('brand/favicon-32.png')) ?>">
<link rel="apple-touch-icon" href="<?= e(asset('brand/apple-touch-icon.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Manrope:wght@500;700;800&display=swap">
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="adm">
<aside class="side" id="side" data-side>
  <div class="side__head">
    <a class="side__logo" href="<?= e(url('admin')) ?>" aria-label="Painel Conecta"><img src="<?= e(asset('brand/logo-conecta-wordmark-escuro.png')) ?>" alt="Conecta" width="1208" height="184"></a>
    <span class="side__tag">Painel</span>
  </div>
  <a class="btn btn--block side__new" href="<?= e(url('admin/projetos/novo')) ?>" data-new-project><?= icon('plus', 16) ?><span>Novo projeto</span></a>
  <nav class="side__nav" aria-label="Menu do painel">
    <?php foreach ($menu as [$href, $label, $ic, $key]): ?>
      <a href="<?= e(url($href)) ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>>
        <?= icon($ic) ?><span><?= e($label) ?></span>
        <?php if ($key === 'solicitacoes' && $newReq): ?><b class="pill" data-new-count><?= $newReq ?></b><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="side__foot">
    <a class="side__site" href="<?= e(url('')) ?>" target="_blank" rel="noopener"><?= icon('external', 16) ?><span>Ver site</span></a>
    <div class="side__user">
      <span class="side__avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($u['name'] ?? 'C', 0, 1))) ?></span>
      <span class="side__who"><b><?= e($u['name'] ?? '') ?></b><small><?= e($u['email'] ?? '') ?></small></span>
      <form method="post" action="<?= e(url('admin/sair')) ?>"><?= csrf_field() ?><button class="iconbtn" type="submit" title="Sair" aria-label="Sair"><?= icon('logout') ?></button></form>
    </div>
  </div>
</aside>
<div class="scrim" data-scrim></div>

<div class="main">
  <header class="top">
    <button class="iconbtn top__menu" type="button" data-side-toggle aria-label="Abrir menu" aria-controls="side"><?= icon('menu', 22) ?></button>
    <h1 class="top__title"><?= e($title) ?></h1>
    <div class="top__actions"><?= $actions ?></div>
  </header>
  <?php $fl = flashes(); if ($fl): ?>
    <div class="flashes" role="status">
      <?php foreach ($fl as [$t, $m]): ?><p class="flash flash--<?= e($t) ?>"><?= icon($t === 'ok' ? 'check' : 'x', 16) ?><span><?= e($m) ?></span></p><?php endforeach; ?>
    </div>
  <?php endif; ?>
  <main class="page"><?= $content ?></main>
</div>

<div class="tray" data-tray hidden>
  <div class="tray__head"><b data-tray-title>Enviando arquivos</b><button class="iconbtn" type="button" data-tray-min aria-label="Minimizar"><?= icon('down', 16) ?></button></div>
  <ul class="tray__list" data-tray-list></ul>
</div>

<div class="modal" data-modal="formats" hidden>
  <div class="modal__box modal__box--md" role="dialog" aria-modal="true" aria-labelledby="fm-title">
    <div class="modal__head"><h2 id="fm-title">Novo projeto</h2><button class="iconbtn" type="button" data-modal-close aria-label="Fechar"><?= icon('x') ?></button></div>
    <p class="modal__intro">Escolha o formato. O editor se adapta ao tipo de conteúdo e sugere a categoria certa.</p>
    <div class="formats">
      <?php foreach (project_formats() as $k => [$label, $desc]): ?>
        <a class="format" href="<?= e(url('admin/projetos/novo?formato=' . $k)) ?>"><span class="format__ico" aria-hidden="true"><?= icon(['video' => 'film', 'estatico' => 'image', 'carrossel' => 'carousel', 'galeria' => 'grid', 'identidade' => 'lambda', 'campanha' => 'megaphone', 'multimidia' => 'stack'][$k] ?? 'folder', 22) ?></span><b><?= e($label) ?></b><small><?= e($desc) ?></small></a>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="modal" data-modal="picker" hidden>
  <div class="modal__box modal__box--lg" role="dialog" aria-modal="true" aria-labelledby="pk-title">
    <div class="modal__head"><h2 id="pk-title">Biblioteca de mídias</h2><button class="iconbtn" type="button" data-modal-close aria-label="Fechar"><?= icon('x') ?></button></div>
    <div class="picker__bar">
      <div class="seg" data-picker-kind role="group" aria-label="Tipo">
        <button type="button" data-kind="" aria-pressed="true">Todas</button><button type="button" data-kind="image" aria-pressed="false">Imagens</button><button type="button" data-kind="video" aria-pressed="false">Vídeos</button>
      </div>
      <label class="search"><?= icon('search', 16) ?><input type="search" placeholder="Buscar por nome" data-picker-q aria-label="Buscar"></label>
      <button class="btn btn--sm" type="button" data-picker-upload><?= icon('upload', 16) ?><span>Enviar do dispositivo</span></button>
    </div>
    <div class="picker__grid" data-picker-grid></div>
    <div class="picker__foot">
      <button class="btn btn--sm btn--ghost" type="button" data-picker-more hidden><span>Carregar mais</span></button>
      <span class="picker__sel" data-picker-sel></span>
      <button class="btn btn--sm" type="button" data-picker-confirm disabled><span>Usar selecionadas</span></button>
    </div>
  </div>
</div>

<div class="toast" data-toast role="status" aria-live="polite" hidden></div>
<script>window.CONECTA = <?= json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;</script>
<script src="<?= e(asset('js/admin.js')) ?>" defer></script>
</body>
</html>
