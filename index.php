<?php
/**
 * CONECTA — Plataforma de portfólio e gestão
 * Ponto de entrada único (front controller).
 */
declare(strict_types=1);

// Servidor embutido do PHP (php -S): entrega arquivos estáticos diretamente.
if (PHP_SAPI === 'cli-server') {
    $p = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    if (preg_match('#^/(app|storage)(/|$)#', $p) || preg_match('#\.(php|sqlite|log|json)$#i', $p) && $p !== '/index.php') {
        if (is_file(__DIR__ . $p)) { http_response_code(403); exit('Acesso negado'); }
    } elseif ($p !== '/' && is_file(__DIR__ . $p)) {
        return false;
    }
}

require __DIR__ . '/app/bootstrap.php';
app_run();
