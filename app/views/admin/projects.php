<?php
/** @var array $projects @var array $items @var array $f @var bool $sortable */
?>
<form class="filters" method="get" action="<?= e(url('admin/projetos')) ?>">
  <label class="search"><?= icon('search', 16) ?><input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Buscar por título ou cliente" aria-label="Buscar"></label>
  <select name="status" aria-label="Status" data-autosubmit>
    <option value="">Todos os status</option>
    <option value="publicado"<?= $f['status'] === 'publicado' ? ' selected' : '' ?>>Publicados</option>
    <option value="rascunho"<?= $f['status'] === 'rascunho' ? ' selected' : '' ?>>Rascunhos</option>
  </select>
  <select name="categoria" aria-label="Categoria" data-autosubmit>
    <option value="">Todas as categorias</option>
    <?php foreach (categories(false) as $c): ?><option value="<?= (int)$c['id'] ?>"<?= $f['categoria'] === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
  </select>
  <select name="formato" aria-label="Formato" data-autosubmit>
    <option value="">Todos os formatos</option>
    <?php foreach (project_formats() as $k => [$label]): ?><option value="<?= e($k) ?>"<?= $f['formato'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
  </select>
  <?php if ($f['q'] !== '' || $f['status'] || $f['categoria'] || $f['formato']): ?><a class="lnk" href="<?= e(url('admin/projetos')) ?>">Limpar filtros</a><?php endif; ?>
</form>

<?php if (!$projects): ?>
  <div class="panel empty-state">
    <h2><?= $f['q'] !== '' || $f['status'] || $f['categoria'] || $f['formato'] ? 'Nenhum projeto com esses filtros' : 'Nenhum projeto ainda' ?></h2>
    <p class="muted">Cada projeto pode reunir vídeos, imagens, carrosséis e textos. Escolha o formato para começar.</p>
    <a class="btn btn--sm" href="<?= e(url('admin/projetos/novo')) ?>" data-new-project><?= icon('plus', 16) ?><span>Novo projeto</span></a>
  </div>
<?php else: ?>
  <?php if ($sortable && count($projects) > 1): ?><p class="hint"><?= icon('drag', 16) ?> Arraste pelas alças para definir a ordem de exibição no site. Projetos em destaque aparecem primeiro.</p><?php endif; ?>
  <ul class="plist"<?= $sortable ? ' data-sortable="projects"' : '' ?>>
    <?php foreach ($projects as $p):
      $its = $items[(int)$p['id']] ?? [];
      $cv = project_cover($p, $its);
      $vid = project_video($its);
      $client = project_client($p);
    ?>
      <li class="pitem" data-id="<?= (int)$p['id'] ?>">
        <?php if ($sortable): ?><button class="handle" type="button" aria-label="Arrastar para reordenar" data-handle><?= icon('drag') ?></button><?php endif; ?>
        <a class="pitem__thumb" href="<?= e(url('admin/projetos/' . (int)$p['id'])) ?>">
          <?php if ($cv): ?><img src="<?= e(media_thumb_url($cv)) ?>" alt="" loading="lazy"><?php endif; ?>
          <?php if ($vid): ?><span class="pitem__dur"><?= e(fmt_duration($vid['duration'] ?? 0) ?: 'Vídeo') ?></span><?php endif; ?>
        </a>
        <div class="pitem__main">
          <a class="pitem__t" href="<?= e(url('admin/projetos/' . (int)$p['id'])) ?>"><?= e($p['title']) ?></a>
          <p class="pitem__m"><?= e(implode(' · ', array_filter([$client, $p['category_name'], format_label($p['format']), (int)$p['media_count'] . ' ' . ((int)$p['media_count'] === 1 ? 'mídia' : 'mídias')]))) ?></p>
        </div>
        <button class="star<?= $p['featured'] ? ' on' : '' ?>" type="button" data-toggle="featured" data-id="<?= (int)$p['id'] ?>" title="Destaque na página inicial" aria-pressed="<?= $p['featured'] ? 'true' : 'false' ?>"><?= icon('star') ?><span class="sr">Destaque</span></button>
        <button class="tag tag--btn tag--<?= $p['status'] === 'published' ? 'pub' : 'draft' ?>" type="button" data-toggle="status" data-id="<?= (int)$p['id'] ?>" title="Clique para alternar"><?= $p['status'] === 'published' ? 'Publicado' : 'Rascunho' ?></button>
        <div class="pitem__act">
          <a class="iconbtn" href="<?= e(url('projeto/' . $p['slug'])) ?>" target="_blank" rel="noopener" title="Ver no site" aria-label="Ver no site"><?= icon('eye') ?></a>
          <a class="iconbtn" href="<?= e(url('admin/projetos/' . (int)$p['id'])) ?>" title="Editar" aria-label="Editar"><?= icon('edit') ?></a>
          <form method="post" action="<?= e(url('admin/projetos/' . (int)$p['id'] . '/duplicar')) ?>"><?= csrf_field() ?><button class="iconbtn" type="submit" title="Duplicar" aria-label="Duplicar"><?= icon('copy') ?></button></form>
          <form method="post" action="<?= e(url('admin/projetos/' . (int)$p['id'] . '/excluir')) ?>" data-confirm="Excluir o projeto “<?= e($p['title']) ?>”? As mídias continuam na biblioteca."><?= csrf_field() ?><button class="iconbtn iconbtn--danger" type="submit" title="Excluir" aria-label="Excluir"><?= icon('trash') ?></button></form>
        </div>
      </li>
    <?php endforeach; ?>
  </ul>
<?php endif; ?>
