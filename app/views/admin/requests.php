<?php
/** @var array $rows @var array $counts @var string $status @var string $q */
$st = request_statuses();
$active = array_sum($counts) - ($counts['arquivada'] ?? 0);
?>
<div class="tabs" role="tablist">
  <a href="<?= e(url('admin/solicitacoes')) ?>"<?= $status === '' ? ' aria-current="page"' : '' ?>>Em aberto <b><?= $active ?></b></a>
  <?php foreach ($st as $k => $label): ?>
    <a href="<?= e(url('admin/solicitacoes?status=' . $k)) ?>"<?= $status === $k ? ' aria-current="page"' : '' ?>><?= e($label) ?> <b><?= (int)($counts[$k] ?? 0) ?></b></a>
  <?php endforeach; ?>
</div>
<form class="filters" method="get" action="<?= e(url('admin/solicitacoes')) ?>">
  <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
  <label class="search"><?= icon('search', 16) ?><input type="search" name="q" value="<?= e($q) ?>" placeholder="Buscar por nome, empresa ou mensagem" aria-label="Buscar"></label>
</form>

<?php if (!$rows): ?>
  <div class="panel empty-state">
    <h2>Nenhuma solicitação aqui</h2>
    <p class="muted">Mensagens enviadas pelo formulário de contato aparecem nesta lista. Você também pode receber um aviso por e-mail (Configurações).</p>
  </div>
<?php else: ?>
  <div class="panel panel--flush">
    <table class="tbl tbl--req">
      <thead><tr><th>Contato</th><th>Interesse</th><th>Recebida</th><th>Status</th><th class="tbl__a"><span class="sr">Ações</span></th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr class="<?= $r['status'] === 'nova' ? 'is-new' : '' ?>">
            <td data-l="Contato"><a class="strong" href="<?= e(url('admin/solicitacoes/' . (int)$r['id'])) ?>"><?= e($r['name']) ?></a><br><small class="muted"><?= e(implode(' · ', array_filter([$r['company'], $r['email'], format_phone($r['phone'])]))) ?></small></td>
            <td data-l="Interesse"><?= e($r['service'] ?: '—') ?><br><small class="muted"><?= e(str_limit($r['message'], 70)) ?></small></td>
            <td data-l="Recebida"><?= e(fmt_date($r['created_at'], true)) ?></td>
            <td data-l="Status">
              <select class="status-select" data-request-status="<?= (int)$r['id'] ?>" aria-label="Status">
                <?php foreach ($st as $k => $label): ?><option value="<?= e($k) ?>"<?= $r['status'] === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
              </select>
            </td>
            <td class="tbl__a">
              <?php if ($r['phone']): ?><a class="iconbtn" href="<?= e(whatsapp_link($r['phone'], 'Olá, ' . explode(' ', $r['name'])[0] . '! Aqui é da Conecta. Recebemos sua mensagem pelo site.')) ?>" target="_blank" rel="noopener" title="Responder no WhatsApp" aria-label="Responder no WhatsApp"><?= icon('whatsapp') ?></a><?php endif; ?>
              <a class="iconbtn" href="<?= e(url('admin/solicitacoes/' . (int)$r['id'])) ?>" title="Abrir" aria-label="Abrir"><?= icon('eye') ?></a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
