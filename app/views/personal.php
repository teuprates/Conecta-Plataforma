<?php
/** @var ?array $pf @var bool $valid @var array $projects @var array $items */
$s = settings_all();
$recipient = $valid ? trim((string)$pf['recipient']) : '';
$waText = 'Olá! Vi a seleção de projetos que vocês prepararam' . ($recipient ? ' para ' . $recipient : '') . ' e gostaria de conversar.';
$wa = $s['whatsapp'] ? whatsapp_link($s['whatsapp'], $waText) : '';
?>
<?php if (!$valid): ?>
<section class="pagehead pagehead--center">
  <div class="wrap">
    <?= lambda_svg('empty__lambda') ?>
    <h1 class="h2">Esta seleção não está mais disponível.</h1>
    <p class="lead">O link pode ter expirado. Fale com a gente para receber uma versão atualizada ou conheça o portfólio completo.</p>
    <div class="cta__btns cta__btns--center">
      <?= btn(url('portfolio'), 'Ver portfólio completo') ?>
      <?php if ($wa): ?><?= btn($wa, 'Falar no WhatsApp', 'ghost') ?><?php endif; ?>
    </div>
  </div>
</section>
<?php return; endif; ?>

<section class="pagehead pagehead--personal">
  <div class="wrap">
    <?= section_label('—', 'Seleção personalizada') ?>
    <h1 class="display display--page">
      <?php if ($recipient): ?>Preparado <span class="lt">para <?= e($recipient) ?>.</span><?php else: ?>Projetos <span class="lt">selecionados para você.</span><?php endif; ?>
    </h1>
    <?php if ($pf['message']): ?><div class="personal__msg"><?= paragraphs($pf['message']) ?></div><?php endif; ?>
    <p class="personal__count"><?= count($projects) ?> <?= count($projects) === 1 ? 'projeto' : 'projetos' ?> escolhidos pela equipe Conecta</p>
  </div>
</section>

<section class="sec sec--tight">
  <div class="wrap">
    <?= $projects ? editorial_grid($projects, $items, 2) : '<p class="lead">Os projetos desta seleção estão sendo atualizados.</p>' ?>
  </div>
</section>

<section class="sec sec--roxo cta">
  <?= lambda_svg('cta__lambda') ?>
  <div class="wrap cta__in">
    <?= section_label('—', $s['cta_kicker']) ?>
    <h2 class="display display--cta"><?= rich_headline($s['cta_headline']) ?></h2>
    <div class="cta__btns">
      <?php if ($wa): ?><?= btn($wa, 'Conversar no WhatsApp', 'light') ?><?php endif; ?>
      <?= btn(url('contato?origem=' . rawurlencode('Seleção: ' . $pf['title'])), 'Enviar mensagem', $wa ? 'ghost' : 'light') ?>
    </div>
  </div>
</section>
