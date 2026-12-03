<?php
/** @var array $stats @var array $checklist @var array $requests @var array $recent @var array $top @var array $user */
$pending = array_filter($checklist, fn($c) => !$c[1]);
$firstName = explode(' ', trim($user['name'] ?? ''))[0];
$st = request_statuses();
?>
<section class="hello">
  <div>
    <h2 class="hello__t">Olá, <?= e($firstName) ?>.</h2>
    <p class="muted">Tudo o que aparece no site é gerenciado daqui — sem editar código.</p>
  </div>
  <div class="quick">
    <a class="quick__i" href="<?= e(url('admin/projetos/novo?formato=video')) ?>"><?= icon('film') ?><span>Publicar vídeo</span></a>
    <button class="quick__i" type="button" data-upload-trigger><?= icon('upload') ?><span>Enviar arquivos</span></button>
    <a class="quick__i" href="<?= e(url('admin/portfolios/novo')) ?>"><?= icon('link') ?><span>Portfólio para cliente</span></a>
  </div>
</section>

<?php if ($pending): ?>
<section class="panel setup">
  <div class="panel__head"><h2>Primeiros passos</h2><span class="muted"><?= count($checklist) - count($pending) ?> de <?= count($checklist) ?> concluídos</span></div>
  <div class="setup__bar"><i style="width:<?= round((count($checklist) - count($pending)) / count($checklist) * 100) ?>%"></i></div>
  <ul class="setup__list">
    <?php foreach ($checklist as [$label, $done, $href]): ?>
      <li class="<?= $done ? 'is-done' : '' ?>"><?= icon($done ? 'check' : 'plus', 16) ?><?php if ($done): ?><span><?= e($label) ?></span><?php else: ?><a href="<?= e($href) ?>"><?= e($label) ?></a><?php endif; ?></li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<section class="stats">
  <a class="stat" href="<?= e(url('admin/projetos?status=publicado')) ?>"><span class="stat__n"><?= $stats['published'] ?></span><span class="stat__l">projetos publicados</span><small><?= $stats['drafts'] ?> em rascunho</small></a>
  <a class="stat" href="<?= e(url('admin/audiovisual')) ?>"><span class="stat__n"><?= $stats['videos'] ?></span><span class="stat__l">vídeos enviados</span><small>Produções audiovisuais</small></a>
  <a class="stat" href="<?= e(url('admin/midias')) ?>"><span class="stat__n"><?= e(fmt_bytes($stats['storage'])) ?></span><span class="stat__l">em mídias</span><small><?= $stats['media'] ?> arquivos na biblioteca</small></a>
  <a class="stat<?= $stats['new_requests'] ? ' stat--hot' : '' ?>" href="<?= e(url('admin/solicitacoes?status=nova')) ?>"><span class="stat__n"><?= $stats['new_requests'] ?></span><span class="stat__l">solicitações novas</span><small>Formulário de contato</small></a>
  <a class="stat" href="<?= e(url('admin/portfolios')) ?>"><span class="stat__n"><?= $stats['portfolio_views'] ?></span><span class="stat__l">visualizações</span><small>em <?= $stats['portfolios'] ?> portfólios personalizados</small></a>
</section>

<div class="cols">
  <section class="panel">
    <div class="panel__head"><h2>Solicitações recentes</h2><a class="lnk" href="<?= e(url('admin/solicitacoes')) ?>">Ver todas</a></div>
    <?php if ($requests): ?>
      <ul class="rows">
        <?php foreach ($requests as $r): ?>
          <li><a class="row" href="<?= e(url('admin/solicitacoes/' . (int)$r['id'])) ?>">
            <span class="row__main"><b><?= e($r['name']) ?></b><small><?= e(trim(($r['company'] ? $r['company'] . ' · ' : '') . $r['service'], ' ·')) ?></small></span>
            <span class="tag tag--<?= e($r['status']) ?>"><?= e($st[$r['status']] ?? $r['status']) ?></span>
            <small class="muted"><?= e(fmt_date($r['created_at'])) ?></small>
          </a></li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <p class="muted empty-line">Nenhuma solicitação ainda. Elas chegam pelo formulário da página de contato.</p>
    <?php endif; ?>
  </section>

  <section class="panel">
    <div class="panel__head"><h2>Projetos recentes</h2><a class="lnk" href="<?= e(url('admin/projetos')) ?>">Ver todos</a></div>
    <?php if ($recent): $map = project_items_map($recent); ?>
      <ul class="rows">
        <?php foreach ($recent as $p): $cv = project_cover($p, $map[(int)$p['id']] ?? []); ?>
          <li><a class="row" href="<?= e(url('admin/projetos/' . (int)$p['id'])) ?>">
            <span class="thumb"><?php if ($cv): ?><img src="<?= e(media_thumb_url($cv)) ?>" alt="" loading="lazy"><?php endif; ?></span>
            <span class="row__main"><b><?= e($p['title']) ?></b><small><?= e(format_label($p['format'])) ?><?= $p['category_name'] ? ' · ' . e($p['category_name']) : '' ?></small></span>
            <span class="tag tag--<?= $p['status'] === 'published' ? 'pub' : 'draft' ?>"><?= $p['status'] === 'published' ? 'Publicado' : 'Rascunho' ?></span>
          </a></li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <p class="muted empty-line">Comece pelo botão “Novo projeto” e escolha o formato.</p>
    <?php endif; ?>
  </section>
</div>

<?php if ($top): ?>
<section class="panel">
  <div class="panel__head"><h2>Portfólios personalizados vistos recentemente</h2><a class="lnk" href="<?= e(url('admin/portfolios')) ?>">Gerenciar</a></div>
  <ul class="rows">
    <?php foreach ($top as $pf): ?>
      <li><a class="row" href="<?= e(url('admin/portfolios/' . (int)$pf['id'])) ?>">
        <span class="row__main"><b><?= e($pf['title']) ?></b><small><?= e($pf['recipient']) ?></small></span>
        <span class="muted"><?= (int)$pf['views'] ?> <?= (int)$pf['views'] === 1 ? 'visualização' : 'visualizações' ?></span>
        <small class="muted">última em <?= e(fmt_date($pf['last_viewed_at'], true)) ?></small>
      </a></li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>
