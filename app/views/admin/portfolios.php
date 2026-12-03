<?php
/** @var array $rows */
?>
<p class="intro muted">Seleções de projetos montadas para um cliente ou prospect específico. Cada uma gera um link próprio, fora do menu do site e invisível para buscadores — ideal para enviar por WhatsApp.</p>
<?php if (!$rows): ?>
  <div class="panel empty-state">
    <h2>Nenhum portfólio personalizado</h2>
    <p class="muted">Escolha os projetos mais relevantes para o cliente, escreva uma mensagem e envie o link.</p>
    <a class="btn btn--sm" href="<?= e(url('admin/portfolios/novo')) ?>"><?= icon('plus', 16) ?><span>Novo portfólio</span></a>
  </div>
<?php else: ?>
  <div class="panel panel--flush">
    <table class="tbl">
      <thead><tr><th>Seleção</th><th>Projetos</th><th>Visualizações</th><th>Validade</th><th>Status</th><th class="tbl__a"><span class="sr">Ações</span></th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r):
          $link = abs_url('p/' . $r['token']);
          $expired = $r['expires_at'] && $r['expires_at'] < date('Y-m-d');
          $waText = 'Olá' . ($r['recipient'] ? ', ' . $r['recipient'] : '') . '! Separamos alguns projetos da Conecta para você: ' . $link;
        ?>
          <tr>
            <td data-l="Seleção"><a class="strong" href="<?= e(url('admin/portfolios/' . (int)$r['id'])) ?>"><?= e($r['title']) ?></a><br><small class="muted"><?= e($r['recipient'] ?: 'Sem destinatário') ?></small></td>
            <td data-l="Projetos"><?= (int)$r['n'] ?></td>
            <td data-l="Visualizações"><?= (int)$r['views'] ?><?php if ($r['last_viewed_at']): ?><br><small class="muted">última: <?= e(fmt_date($r['last_viewed_at'], true)) ?></small><?php endif; ?></td>
            <td data-l="Validade"><?= $r['expires_at'] ? e(fmt_date($r['expires_at'])) : '<span class="muted">Sem prazo</span>' ?></td>
            <td data-l="Status"><?php if (!$r['active']): ?><span class="tag tag--draft">Desativado</span><?php elseif ($expired): ?><span class="tag tag--warn">Expirado</span><?php else: ?><span class="tag tag--pub">Ativo</span><?php endif; ?></td>
            <td class="tbl__a">
              <button class="iconbtn" type="button" data-copy="<?= e($link) ?>" title="Copiar link" aria-label="Copiar link"><?= icon('copy') ?></button>
              <a class="iconbtn" href="<?= e('https://wa.me/?text=' . rawurlencode($waText)) ?>" target="_blank" rel="noopener" title="Enviar por WhatsApp" aria-label="Enviar por WhatsApp"><?= icon('whatsapp') ?></a>
              <a class="iconbtn" href="<?= e(url('p/' . $r['token'])) ?>" target="_blank" rel="noopener" title="Abrir" aria-label="Abrir"><?= icon('eye') ?></a>
              <a class="iconbtn" href="<?= e(url('admin/portfolios/' . (int)$r['id'])) ?>" title="Editar" aria-label="Editar"><?= icon('edit') ?></a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
