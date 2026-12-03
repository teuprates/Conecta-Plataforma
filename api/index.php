<?php
/**
 * CONECTA — ponto de entrada na Vercel (runtime vercel-php).
 * O vercel.json envia para cá todas as rotas, exceto /assets (servido como arquivo estático).
 * Os arquivos .php da plataforma nunca são entregues como texto: só são executados.
 */
declare(strict_types=1);

// A plataforma calcula os links a partir do script de entrada; na Vercel ele fica em /api,
// mas os endereços públicos continuam na raiz do domínio.
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = dirname(__DIR__) . '/index.php';

require dirname(__DIR__) . '/app/bootstrap.php';
app_run();
