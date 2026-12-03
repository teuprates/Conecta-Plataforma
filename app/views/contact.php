<?php
/** @var array $errors @var array $old @var bool $sent @var array $services @var string $token */
$s = settings_all();
$wa = $s['whatsapp'] ? whatsapp_link($s['whatsapp'], $s['whatsapp_message']) : '';
$err = fn($k) => isset($errors[$k]) ? '<p class="field__err" id="err-' . $k . '">' . e($errors[$k]) . '</p>' : '';
$inv = fn($k) => isset($errors[$k]) ? ' aria-invalid="true" aria-describedby="err-' . $k . '"' : '';
?>
<section class="contact">
  <div class="wrap contact__grid">
    <div class="contact__intro">
      <?= section_label('—', 'Contato') ?>
      <h1 class="display display--page" data-split><?= rich_headline($s['contact_headline']) ?></h1>
      <p class="lead"><?= e($s['contact_text']) ?></p>
      <ul class="channels" role="list">
        <?php if ($wa): ?>
          <li><a class="channel" href="<?= e($wa) ?>" target="_blank" rel="noopener"><span class="channel__k">WhatsApp</span><span class="channel__v"><?= e(format_phone($s['whatsapp'])) ?></span><?= arrow() ?></a></li>
        <?php endif; ?>
        <?php if ($s['email']): ?>
          <li><a class="channel" href="mailto:<?= e($s['email']) ?>"><span class="channel__k">E-mail</span><span class="channel__v"><?= e($s['email']) ?></span><?= arrow() ?></a></li>
        <?php endif; ?>
        <?php foreach (social_links() as [$label, $u]): ?>
          <li><a class="channel" href="<?= e($u) ?>" target="_blank" rel="noopener"><span class="channel__k"><?= e($label) ?></span><span class="channel__v"><?= e(preg_replace('#^https?://(www\.)?#', '', rtrim($u, '/'))) ?></span><?= arrow() ?></a></li>
        <?php endforeach; ?>
      </ul>
    </div>

    <div class="contact__form">
      <?php if ($sent): ?>
        <div class="sent" role="status">
          <?= lambda_svg('sent__lambda') ?>
          <h2 class="h2 h2--sm">Mensagem recebida.</h2>
          <p class="lead">Obrigado pelo contato. Vamos analisar o que você enviou e retornar pelo canal informado.</p>
          <?php if ($wa): ?><?= btn($wa, 'Adiantar pelo WhatsApp', 'ghost') ?><?php endif; ?>
        </div>
      <?php else: ?>
        <form method="post" action="<?= e(url('contato')) ?>" class="form" novalidate data-form>
          <?php if (isset($errors['form'])): ?><p class="form__alert" role="alert"><?= e($errors['form']) ?></p><?php endif; ?>
          <input type="hidden" name="t" value="<?= e($token) ?>">
          <input type="hidden" name="origin" value="<?= e($old['origin']) ?>">
          <div class="hp" aria-hidden="true"><label>Site <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
          <div class="form__row">
            <div class="field">
              <label for="f-name">Nome</label>
              <input id="f-name" name="name" type="text" autocomplete="name" required value="<?= e($old['name']) ?>"<?= $inv('name') ?>>
              <?= $err('name') ?>
            </div>
            <div class="field">
              <label for="f-company">Empresa <small>opcional</small></label>
              <input id="f-company" name="company" type="text" autocomplete="organization" value="<?= e($old['company']) ?>">
            </div>
          </div>
          <div class="form__row">
            <div class="field">
              <label for="f-email">E-mail</label>
              <input id="f-email" name="email" type="email" autocomplete="email" inputmode="email" value="<?= e($old['email']) ?>"<?= $inv('email') ?>>
              <?= $err('email') ?>
            </div>
            <div class="field">
              <label for="f-phone">WhatsApp</label>
              <input id="f-phone" name="phone" type="tel" autocomplete="tel" inputmode="tel" placeholder="(00) 00000-0000" value="<?= e($old['phone']) ?>">
            </div>
          </div>
          <fieldset class="field field--chips">
            <legend>Interesse</legend>
            <div class="pick">
              <?php foreach ($services as $sv): ?>
                <label><input type="radio" name="service" value="<?= e($sv['title']) ?>"<?= $old['service'] === $sv['title'] ? ' checked' : '' ?>><span><?= e($sv['title']) ?></span></label>
              <?php endforeach; ?>
              <label><input type="radio" name="service" value="Outro"<?= $old['service'] === 'Outro' ? ' checked' : '' ?>><span>Outro</span></label>
            </div>
          </fieldset>
          <div class="field">
            <label for="f-msg">Sobre o projeto</label>
            <textarea id="f-msg" name="message" rows="5" required placeholder="Objetivo, prazo, o que você imagina…"<?= $inv('message') ?>><?= e($old['message']) ?></textarea>
            <?= $err('message') ?>
          </div>
          <label class="check">
            <input type="checkbox" name="consent" value="1"<?= isset($_POST['consent']) ? ' checked' : '' ?><?= $inv('consent') ?>>
            <span>Autorizo a Conecta a usar estes dados para responder ao meu contato.</span>
          </label>
          <?= $err('consent') ?>
          <button class="btn btn--block" type="submit"><span>Enviar mensagem</span><?= arrow() ?></button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</section>
