<?php
/** @var array $me @var array $users @var array $sys @var array $s */
?>
<div class="cols">
  <form class="panel" method="post" action="<?= e(url('admin/configuracoes')) ?>">
    <?= csrf_field() ?><input type="hidden" name="action" value="profile">
    <div class="panel__head"><h2>Seus dados</h2></div>
    <?= field_text('name', 'Nome', $me['name'], ['required' => true]) ?>
    <?= field_text('email', 'E-mail de acesso', $me['email'], ['type' => 'email', 'required' => true]) ?>
    <button class="btn btn--sm" type="submit"><span>Salvar dados</span></button>
  </form>
  <form class="panel" method="post" action="<?= e(url('admin/configuracoes')) ?>">
    <?= csrf_field() ?><input type="hidden" name="action" value="password">
    <div class="panel__head"><h2>Alterar senha</h2></div>
    <?= field_text('current_password', 'Senha atual', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'current-password']) ?>
    <?= field_text('new_password', 'Nova senha', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password', 'help' => 'Mínimo de 8 caracteres.']) ?>
    <?= field_text('new_password2', 'Repita a nova senha', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password']) ?>
    <button class="btn btn--sm" type="submit"><span>Alterar senha</span></button>
  </form>
</div>

<section class="panel">
  <div class="panel__head"><h2>Acessos ao painel</h2></div>
  <ul class="rows">
    <?php foreach ($users as $u): ?>
      <li><div class="row">
        <span class="side__avatar side__avatar--light" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($u['name'], 0, 1))) ?></span>
        <span class="row__main"><b><?= e($u['name']) ?><?= (int)$u['id'] === (int)$me['id'] ? ' (você)' : '' ?></b><small><?= e($u['email']) ?><?= $u['last_login_at'] ? ' · último acesso em ' . e(fmt_date($u['last_login_at'], true)) : '' ?></small></span>
        <?php if ((int)$u['id'] !== (int)$me['id']): ?>
          <form method="post" action="<?= e(url('admin/configuracoes')) ?>" data-confirm="Remover o acesso de <?= e($u['name']) ?>?"><?= csrf_field() ?><input type="hidden" name="action" value="user_delete"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><button class="lnk lnk--danger" type="submit">Remover</button></form>
        <?php endif; ?>
      </div></li>
    <?php endforeach; ?>
  </ul>
  <details class="more">
    <summary>Adicionar acesso</summary>
    <form method="post" action="<?= e(url('admin/configuracoes')) ?>" class="fld-row fld-row--3">
      <?= csrf_field() ?><input type="hidden" name="action" value="user_add">
      <?= field_text('name', 'Nome', '', ['required' => true]) ?>
      <?= field_text('email', 'E-mail', '', ['type' => 'email', 'required' => true]) ?>
      <?= field_text('password', 'Senha inicial', '', ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password']) ?>
      <div><button class="btn btn--sm" type="submit"><span>Criar acesso</span></button></div>
    </form>
  </details>
</section>

<div class="cols">
  <form class="panel" method="post" action="<?= e(url('admin/configuracoes')) ?>">
    <?= csrf_field() ?><input type="hidden" name="action" value="system">
    <div class="panel__head"><h2>Envios e avisos</h2></div>
    <?= field_text('notify_email', 'Receber aviso de novas solicitações em', $s['notify_email'], ['type' => 'email', 'placeholder' => $s['email'] ?: 'email@suaagencia.com.br', 'help' => 'Se vazio, usamos o e-mail comercial da Personalização. Depende do envio de e-mails da hospedagem.']) ?>
    <?= field_text('max_upload_mb', 'Tamanho máximo por arquivo (MB)', $s['max_upload_mb'], ['type' => 'number', 'help' => 'Vídeos são enviados em partes; o limite real é o espaço da hospedagem.']) ?>
    <button class="btn btn--sm" type="submit"><span>Salvar</span></button>
  </form>
  <section class="panel">
    <div class="panel__head"><h2>Sistema</h2></div>
    <dl class="dl dl--compact">
      <?php foreach ($sys as $k => $v): ?><div><dt><?= e($k) ?></dt><dd><?= e($v) ?></dd></div><?php endforeach; ?>
    </dl>
    <form method="post" action="<?= e(url('admin/configuracoes/backup')) ?>"><?= csrf_field() ?><button class="btn btn--sm btn--ghost" type="submit"><?= icon('download', 16) ?><span>Baixar cópia do banco de dados</span></button></form>
    <p class="help">Para uma cópia completa, guarde também a pasta <code>uploads</code> pelo gerenciador de arquivos da hospedagem.</p>
  </section>
</div>
