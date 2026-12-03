<?php
/** @var array $p @var array $mediaItems @var array $clients @var array $cats @var ?array $cover */
$fmt = $p['format'];
$hints = [
    'video' => 'Envie o vídeo principal — horizontal ou vertical, direto do computador ou do celular. A capa é gerada no envio e pode ser trocada.',
    'estatico' => 'Envie as peças estáticas. Cada imagem vira uma publicação, com ampliação no site.',
    'carrossel' => 'Envie as lâminas na ordem do carrossel. Arraste para reordenar; no site, a navegação é por gestos.',
    'galeria' => 'Envie as fotografias da série. No site elas abrem ampliadas, com zoom e navegação por gestos.',
    'identidade' => 'Envie logomarca, aplicações e páginas do manual (imagens ou PDF).',
    'campanha' => 'Combine vídeos, peças e imagens da campanha.',
    'multimidia' => 'Combine livremente vídeos, imagens e PDFs.',
];
$metrics = project_json_list($p['metrics']);
if (!$metrics) $metrics = [['label' => '', 'value' => '']];
$palette = project_json_list($p['palette']);
$showMetrics = in_array($fmt, ['campanha', 'multimidia'], true) || array_filter($metrics, fn($m) => ($m['value'] ?? '') !== '');
$showIdentity = $fmt === 'identidade' || $palette || $p['typography'];
?>
<form class="editor" method="post" action="<?= e(url($p['id'] ? 'admin/projetos/' . (int)$p['id'] : 'admin/projetos/novo')) ?>" data-project-form>
  <?= csrf_field() ?>
  <input type="hidden" name="media_items" value="<?= e(json_encode($mediaItems, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>" data-media-items>
  <input type="hidden" name="after" value="" data-after>
  <div class="editor__grid">
    <div class="editor__main">
      <section class="panel">
        <?= field_text('title', 'Título do projeto', $p['title'], ['required' => true, 'maxlength' => 200, 'placeholder' => 'Ex.: Campanha de lançamento', 'data' => ['slug-source' => '']]) ?>
        <div class="fld">
          <label for="f-slug">Endereço</label>
          <div class="slug"><span><?= e(url('projeto/')) ?></span><input id="f-slug" name="slug" value="<?= e($p['slug']) ?>" data-slug-target<?= $p['id'] ? ' data-locked' : '' ?>></div>
        </div>
        <?= field_text('summary', 'Resumo', $p['summary'], ['type' => 'textarea', 'rows' => 2, 'maxlength' => 400, 'help' => 'Uma ou duas frases. Aparece no topo da página do projeto e na prévia do link.']) ?>
      </section>

      <section class="panel" id="midias">
        <div class="panel__head">
          <h2>Mídias</h2>
          <div class="panel__tools">
            <button class="btn btn--sm" type="button" data-items-upload><?= icon('upload', 16) ?><span>Enviar arquivos</span></button>
            <button class="btn btn--sm btn--ghost" type="button" data-items-pick><span>Da biblioteca</span></button>
          </div>
        </div>
        <p class="help help--top" data-format-hint><?= e($hints[$fmt] ?? $hints['multimidia']) ?></p>
        <div class="drop" data-dropzone>
          <?= icon('upload', 22) ?>
          <p><b>Solte vídeos e imagens aqui</b><span>ou toque em “Enviar arquivos”. Vídeos grandes são enviados em partes e o envio continua de onde parou se a conexão cair.</span></p>
        </div>
        <ul class="mlist" data-media-list></ul>
      </section>

      <section class="panel">
        <div class="panel__head"><h2>Conteúdo</h2></div>
        <?= field_text('body', 'Contexto', $p['body'], ['type' => 'textarea', 'rows' => 4, 'optional' => true, 'help' => 'Apresentação do projeto. Separe parágrafos com uma linha em branco.']) ?>
        <div class="fld-row">
          <?= field_text('challenge', 'Desafio', $p['challenge'], ['type' => 'textarea', 'rows' => 4, 'optional' => true]) ?>
          <?= field_text('solution', 'Estratégia', $p['solution'], ['type' => 'textarea', 'rows' => 4, 'optional' => true]) ?>
        </div>
        <?= field_text('results', 'Resultados', $p['results'], ['type' => 'textarea', 'rows' => 3, 'optional' => true, 'help' => 'Use apenas resultados reais e autorizados pelo cliente.']) ?>

        <details class="more"<?= $showMetrics ? ' open' : '' ?>>
          <summary>Indicadores em destaque <small>opcional · estudos de caso e campanhas</small></summary>
          <p class="help">Números reais exibidos em destaque, como “+38%” e “alcance orgânico”. Deixe vazio se não houver dados autorizados.</p>
          <div class="repeat" data-repeat="metric">
            <?php foreach ($metrics as $m): ?>
              <div class="repeat__row">
                <input type="text" name="metric_value[]" value="<?= e($m['value'] ?? '') ?>" placeholder="Valor" aria-label="Valor" maxlength="40">
                <input type="text" name="metric_label[]" value="<?= e($m['label'] ?? '') ?>" placeholder="Descrição" aria-label="Descrição" maxlength="80">
                <button class="iconbtn" type="button" data-repeat-remove aria-label="Remover"><?= icon('x', 16) ?></button>
              </div>
            <?php endforeach; ?>
          </div>
          <button class="lnk" type="button" data-repeat-add="metric"><?= icon('plus', 14) ?> Adicionar indicador</button>
        </details>

        <details class="more"<?= $showIdentity ? ' open' : '' ?>>
          <summary>Identidade visual <small>opcional · paleta e tipografia</small></summary>
          <div class="fld">
            <label>Paleta cromática</label>
            <div class="palette" data-palette>
              <?php foreach ($palette as $c): ?>
                <span class="palette__c"><input type="color" value="<?= e($c) ?>" aria-label="Cor"><input type="text" name="palette[]" value="<?= e($c) ?>" maxlength="7" aria-label="Código"><button class="iconbtn" type="button" data-palette-remove aria-label="Remover cor"><?= icon('x', 14) ?></button></span>
              <?php endforeach; ?>
              <button class="palette__add" type="button" data-palette-add><?= icon('plus', 16) ?><span>Cor</span></button>
            </div>
          </div>
          <?= field_text('typography', 'Tipografia', $p['typography'], ['placeholder' => 'Ex.: Manrope e Inter']) ?>
        </details>

        <?= field_text('credits', 'Créditos', $p['credits'], ['type' => 'textarea', 'rows' => 2, 'optional' => true, 'help' => 'Equipe, parceiros e produtora, se desejar exibir.']) ?>
      </section>
    </div>

    <aside class="editor__side">
      <section class="panel panel--sticky">
        <div class="panel__head"><h2>Publicação</h2></div>
        <div class="seg seg--full" role="radiogroup" aria-label="Status">
          <label><input type="radio" name="status" value="draft"<?= $p['status'] !== 'published' ? ' checked' : '' ?>><span>Rascunho</span></label>
          <label><input type="radio" name="status" value="published"<?= $p['status'] === 'published' ? ' checked' : '' ?>><span>Publicado</span></label>
        </div>
        <label class="chk"><input type="checkbox" name="featured" value="1"<?= $p['featured'] ? ' checked' : '' ?>><span>Destacar na página inicial</span></label>
        <div class="savebtns">
          <button class="btn btn--block" type="submit" data-save><span>Salvar</span></button>
          <button class="btn btn--block btn--ghost" type="submit" data-save data-save-list><span>Salvar e voltar à lista</span></button>
        </div>
        <p class="help" data-save-hint hidden>Aguarde o fim dos envios para salvar.</p>
        <?php if ($p['id']): ?><button class="lnk lnk--danger" type="submit" form="delete-project"><?= icon('trash', 14) ?> Excluir projeto</button><?php endif; ?>
      </section>

      <section class="panel">
        <div class="panel__head"><h2>Classificação</h2></div>
        <div class="fld">
          <label for="f-format">Formato</label>
          <select id="f-format" name="format" data-format-select>
            <?php foreach (project_formats() as $k => [$label]): ?><option value="<?= e($k) ?>"<?= $fmt === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="fld">
          <label for="f-cat">Categoria do portfólio</label>
          <select id="f-cat" name="category_id">
            <option value="">Sem categoria</option>
            <?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (int)$p['category_id'] === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?><?= $c['active'] ? '' : ' (inativa)' ?></option><?php endforeach; ?>
          </select>
        </div>
        <?= field_text('production_type', 'Tipo de produção', $p['production_type'], ['list' => 'motion-types', 'placeholder' => 'Ex.: Reels', 'help' => 'Vira filtro na página Conecta Motion.']) ?>
        <datalist id="motion-types"><?php foreach (motion_types() as $t): ?><option value="<?= e($t) ?>"><?php endforeach; ?></datalist>
        <div class="fld">
          <label for="f-client">Cliente</label>
          <select id="f-client" name="client_id" data-client-select>
            <option value="">— Digitar nome abaixo —</option>
            <?php foreach ($clients as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (int)$p['client_id'] === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
          </select>
          <input type="text" name="client_name" value="<?= e($p['client_name']) ?>" placeholder="Nome do cliente" aria-label="Nome do cliente" data-client-name<?= $p['client_id'] ? ' hidden' : '' ?>>
        </div>
        <div class="fld-row fld-row--tight">
          <?= field_text('year', 'Ano', $p['year'], ['maxlength' => 20, 'inputmode' => 'numeric']) ?>
        </div>
        <?= field_text('services', 'Entregas', $p['services'], ['placeholder' => 'Roteiro, captação, edição', 'help' => 'Separe por vírgulas.']) ?>
      </section>

      <section class="panel">
        <div class="panel__head"><h2>Capa</h2></div>
        <?= media_field('cover_id', $cover, 'image', 'Usada nas grades do portfólio e na prévia do link. Se vazio, usamos a primeira imagem ou a capa do vídeo.') ?>
      </section>
    </aside>
  </div>
</form>
<?php if ($p['id']): ?>
<form id="delete-project" method="post" action="<?= e(url('admin/projetos/' . (int)$p['id'] . '/excluir')) ?>" data-confirm="Excluir este projeto? As mídias continuam na biblioteca."><?= csrf_field() ?></form>
<?php endif; ?>
<script type="application/json" id="format-hints"><?= json_encode($hints, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
