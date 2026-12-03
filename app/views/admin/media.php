<?php
/** @var int $used @var float|false $free */
?>
<div class="lib" data-library>
  <div class="lib__bar">
    <div class="seg" data-lib-kind role="group" aria-label="Tipo de mídia">
      <button type="button" data-kind="" aria-pressed="true">Todas</button>
      <button type="button" data-kind="image" aria-pressed="false">Imagens</button>
      <button type="button" data-kind="video" aria-pressed="false">Vídeos</button>
      <button type="button" data-kind="file" aria-pressed="false">PDFs</button>
    </div>
    <label class="search"><?= icon('search', 16) ?><input type="search" placeholder="Buscar por nome" data-lib-q aria-label="Buscar"></label>
    <p class="muted small lib__usage"><?= e(fmt_bytes($used)) ?> usados<?= $free ? ' · ' . e(fmt_bytes($free)) . ' livres no servidor' : '' ?></p>
  </div>
  <div class="drop drop--lib" data-dropzone>
    <?= icon('upload', 22) ?>
    <p><b>Solte arquivos aqui para enviar</b><span>Vídeos (MP4, MOV, WEBM), imagens (JPG, PNG, WEBP, GIF, SVG) e PDFs. Envio em partes, com retomada automática.</span></p>
  </div>
  <div class="lib__wrap">
    <div class="lib__grid" data-lib-grid></div>
    <aside class="lib__detail" data-lib-detail hidden></aside>
  </div>
  <div class="lib__more"><button class="btn btn--sm btn--ghost" type="button" data-lib-more hidden><span>Carregar mais</span></button></div>
</div>
