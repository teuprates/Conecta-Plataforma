<?php
/** @var ?array $pf @var array $selected @var array $plist */
$link = $pf ? abs_url('p/' . $pf['token']) : '';
?>
<?php if ($pf): ?>
  <section class="panel sharebox">
    <div>
      <h2>Link para enviar</h2>
      <p class="sharebox__url"><span data-share-url><?= e($link) ?></span></p>
      <p class="muted small"><?= (int)$pf['views'] ?> <?= (int)$pf['views'] === 1 ? 'visualização' : 'visualizações' ?><?= $pf['last_viewed_at'] ? ' · última em ' . e(fmt_date($pf['last_viewed_at'], true)) : '' ?></p>
    </div>
    <div class="sharebox__btns">
      <button class="btn btn--sm" type="button" data-copy="<?= e($link) ?>"><?= icon('copy', 16) ?><span>Copiar link</span></button>
      <a class="btn btn--sm btn--ghost" href="<?= e('https://wa.me/?text=' . rawurlencode('Olá' . ($pf['recipient'] ? ', ' . $pf['recipient'] : '') . '! Separamos alguns projetos da Conecta para você: ' . $link)) ?>" target="_blank" rel="noopener"><?= icon('whatsapp', 16) ?><span>Enviar por WhatsApp</span></a>
      <a class="btn btn--sm btn--ghost" href="<?= e(url('p/' . $pf['token'])) ?>" target="_blank" rel="noopener"><?= icon('eye', 16) ?><span>Abrir</span></a>
    </div>
  </section>
<?php endif; ?>

<form class="editor" method="post" action="<?= e(url($pf ? 'admin/portfolios/' . (int)$pf['id'] : 'admin/portfolios/novo')) ?>" data-portfolio-form>
  <?= csrf_field() ?>
  <input type="hidden" name="projects" value="<?= e(json_encode($selected)) ?>" data-pf-input>
  <div class="editor__grid">
    <div class="editor__main">
      <section class="panel">
        <?= field_text('title', 'Nome interno da seleção', $pf['title'] ?? '', ['required' => true, 'placeholder' => 'Ex.: Proposta — Rede de clínicas', 'help' => 'Só aparece no painel.']) ?>
        <?= field_text('recipient', 'Para quem é', $pf['recipient'] ?? '', ['placeholder' => 'Ex.: Clínica Bem Viver', 'help' => 'Aparece no título: “Preparado para …”.']) ?>
        <?= field_text('message', 'Mensagem de apresentação', $pf['message'] ?? '', ['type' => 'textarea', 'rows' => 4, 'optional' => true, 'placeholder' => 'Uma mensagem curta sobre por que escolhemos estes projetos.']) ?>
      </section>

      <section class="panel">
        <div class="panel__head"><h2>Projetos da seleção</h2><span class="muted small" data-pf-count></span></div>
        <p class="help help--top">Toque para adicionar. Na lista de selecionados, arraste para definir a ordem.</p>
        <ol class="pfsel" data-pf-selected></ol>
        <label class="search search--block"><?= icon('search', 16) ?><input type="search" placeholder="Filtrar projetos" data-pf-q aria-label="Filtrar projetos"></label>
        <ul class="pfall" data-pf-all></ul>
      </section>
    </div>
    <aside class="editor__side">
      <section class="panel panel--sticky">
        <div class="panel__head"><h2>Disponibilidade</h2></div>
        <label class="chk"><input type="checkbox" name="active" value="1"<?= !$pf || $pf['active'] ? ' checked' : '' ?>><span>Link ativo</span></label>
        <?= field_text('expires_at', 'Válido até', $pf['expires_at'] ?? '', ['type' => 'date', 'optional' => true, 'help' => 'Depois desta data o link mostra uma mensagem de indisponível.']) ?>
        <div class="savebtns"><button class="btn btn--block" type="submit"><span><?= $pf ? 'Salvar' : 'Criar e gerar link' ?></span></button></div>
        <?php if ($pf): ?><button class="lnk lnk--danger" type="submit" form="delete-pf"><?= icon('trash', 14) ?> Excluir seleção</button><?php endif; ?>
      </section>
    </aside>
  </div>
</form>
<?php if ($pf): ?>
<form id="delete-pf" method="post" action="<?= e(url('admin/portfolios/' . (int)$pf['id'] . '/excluir')) ?>" data-confirm="Excluir esta seleção? O link deixará de funcionar."><?= csrf_field() ?></form>
<?php endif; ?>
<script type="application/json" id="pf-projects"><?= json_encode($plist, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
