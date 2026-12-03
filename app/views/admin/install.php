<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Instalação — Plataforma Conecta</title>
<link rel="icon" type="image/png" sizes="32x32" href="<?= e(asset('brand/favicon-32.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Manrope:wght@200;700;800&display=swap">
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="auth">
  <div class="auth__art" aria-hidden="true">
    <img class="auth__logo" src="<?= e(asset('brand/logo-conecta-escuro.png')) ?>" alt="" width="1212" height="262">
    <?= lambda_svg('auth__lambda') ?>
    <p class="auth__claim">Bem-vindo à <span>plataforma da Conecta.</span></p>
  </div>
  <main class="auth__main">
    <form class="auth__form" method="post" action="<?= e(url('instalar')) ?>">
      <?= csrf_field() ?>
      <h1>Instalação</h1>
      <p class="muted">Leva um minuto: verificamos o servidor e criamos o seu acesso de administrador.</p>
      <ul class="checks">
        <?php foreach ($checks as [$label, $ok, $hint, $required]): ?>
          <li class="<?= $ok ? 'ok' : ($required ? 'bad' : 'warn') ?>"><?= icon($ok ? 'check' : 'x', 16) ?><span><b><?= e($label) ?></b><small><?= e($hint) ?></small></span></li>
        <?php endforeach; ?>
      </ul>
      <?php foreach ($errors as $er): ?><p class="flash flash--err" role="alert"><?= e($er) ?></p><?php endforeach; ?>
      <label class="fld"><span>Seu nome</span><input type="text" name="name" required value="<?= e($old['name']) ?>" autocomplete="name"></label>
      <label class="fld"><span>E-mail de acesso</span><input type="email" name="email" required value="<?= e($old['email']) ?>" autocomplete="username"></label>
      <label class="fld"><span>Senha <small>mínimo de 8 caracteres</small></span><input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
      <label class="fld"><span>Repita a senha</span><input type="password" name="password2" required minlength="8" autocomplete="new-password"></label>
      <button class="btn btn--block" type="submit"<?= $ready ? '' : ' disabled' ?>><span>Instalar e entrar</span></button>
    </form>
  </main>
</body>
</html>
