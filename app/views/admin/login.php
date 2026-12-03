<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Entrar — Painel Conecta</title>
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
    <p class="auth__claim">Criando conexões <span>que vão além do digital.</span></p>
  </div>
  <main class="auth__main">
    <form class="auth__form" method="post" action="<?= e(url('admin/entrar')) ?>">
      <?= csrf_field() ?>
      <h1>Painel da Conecta</h1>
      <p class="muted">Entre para gerenciar projetos, vídeos e solicitações.</p>
      <?php if ($error): ?><p class="flash flash--err" role="alert"><?= e($error) ?></p><?php endif; ?>
      <label class="fld"><span>E-mail</span><input type="email" name="email" autocomplete="username" required value="<?= e($email) ?>" autofocus></label>
      <label class="fld"><span>Senha</span><input type="password" name="password" autocomplete="current-password" required></label>
      <label class="chk"><input type="checkbox" name="remember" value="1" checked><span>Manter conectado neste dispositivo</span></label>
      <button class="btn btn--block" type="submit"><span>Entrar</span></button>
      <a class="muted auth__back" href="<?= e(url('')) ?>">← Voltar ao site</a>
    </form>
  </main>
</body>
</html>
