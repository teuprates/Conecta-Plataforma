<?php
/** @var array $r */
$st = request_statuses();
$first = explode(' ', trim((string)$r['name']))[0];
?>
<p><a class="lnk" href="<?= e(url('admin/solicitacoes')) ?>">← Voltar às solicitações</a></p>
<div class="editor__grid">
  <div class="editor__main">
    <section class="panel">
      <div class="panel__head"><h2><?= e($r['name']) ?></h2><span class="tag tag--<?= e($r['status']) ?>"><?= e($st[$r['status']] ?? $r['status']) ?></span></div>
      <dl class="dl">
        <?php if ($r['company']): ?><div><dt>Empresa</dt><dd><?= e($r['company']) ?></dd></div><?php endif; ?>
        <?php if ($r['email']): ?><div><dt>E-mail</dt><dd><a class="lnk" href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a></dd></div><?php endif; ?>
        <?php if ($r['phone']): ?><div><dt>WhatsApp</dt><dd><?= e(format_phone($r['phone'])) ?></dd></div><?php endif; ?>
        <div><dt>Interesse</dt><dd><?= e($r['service'] ?: '—') ?></dd></div>
        <?php if ($r['origin']): ?><div><dt>Origem</dt><dd><?= e($r['origin']) ?></dd></div><?php endif; ?>
        <div><dt>Recebida em</dt><dd><?= e(fmt_date($r['created_at'], true)) ?></dd></div>
      </dl>
      <h3 class="subh">Mensagem</h3>
      <div class="msg"><?= paragraphs($r['message']) ?></div>
      <div class="reply">
        <?php if ($r['phone']): ?><a class="btn btn--sm" href="<?= e(whatsapp_link($r['phone'], 'Olá, ' . $first . '! Aqui é da Conecta. Recebemos sua mensagem pelo site e gostaríamos de conversar.')) ?>" target="_blank" rel="noopener"><?= icon('whatsapp', 16) ?><span>Responder no WhatsApp</span></a><?php endif; ?>
        <?php if ($r['email']): ?><a class="btn btn--sm btn--ghost" href="mailto:<?= e($r['email']) ?>?subject=<?= rawurlencode('Conecta — sua solicitação') ?>"><?= icon('mail', 16) ?><span>Responder por e-mail</span></a><?php endif; ?>
      </div>
    </section>
  </div>
  <aside class="editor__side">
    <form class="panel" method="post" action="<?= e(url('admin/solicitacoes/' . (int)$r['id'])) ?>">
      <?= csrf_field() ?>
      <div class="panel__head"><h2>Acompanhamento</h2></div>
      <div class="fld"><label for="f-status">Status</label>
        <select id="f-status" name="status"><?php foreach ($st as $k => $label): ?><option value="<?= e($k) ?>"<?= $r['status'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
      </div>
      <?= field_text('notes', 'Anotações internas', $r['notes'], ['type' => 'textarea', 'rows' => 6, 'placeholder' => 'Próximos passos, valores combinados, observações…']) ?>
      <button class="btn btn--block" type="submit"><span>Salvar</span></button>
      <button class="lnk lnk--danger" type="submit" form="delete-req"><?= icon('trash', 14) ?> Excluir solicitação</button>
    </form>
  </aside>
</div>
<form id="delete-req" method="post" action="<?= e(url('admin/solicitacoes/' . (int)$r['id'] . '/excluir')) ?>" data-confirm="Excluir esta solicitação definitivamente?"><?= csrf_field() ?></form>
