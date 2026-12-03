<?php
declare(strict_types=1);

function install_checks(): array
{
    if (db_is_pg() || storage_remote()) {
        $dbOk = false;
        try { db(); $dbOk = true; } catch (Throwable $e) { error_log('[conecta] banco: ' . $e->getMessage()); }
        return [
            ['PHP 8.0 ou superior', version_compare(PHP_VERSION, '8.0.0', '>='), 'Versão atual: ' . PHP_VERSION, true],
            ['Banco de dados Postgres (DATABASE_URL)', db_is_pg() && $dbOk, 'Banco de dados da plataforma no Supabase', true],
            ['Extensão Fileinfo', extension_loaded('fileinfo'), 'Validação dos arquivos enviados', true],
            ['Extensão cURL', extension_loaded('curl'), 'Comunicação com o Supabase Storage', true],
            ['Supabase Storage (SUPABASE_URL e chave de serviço)', storage_bucket_ok(), 'Bucket "' . SUPABASE_BUCKET . '" para vídeos e imagens', true],
            ['Chave pública do Supabase (SUPABASE_ANON_KEY)', storage_public_key() !== '', 'Envio direto dos arquivos pelo navegador', true],
        ];
    }
    return [
        ['PHP 8.0 ou superior', version_compare(PHP_VERSION, '8.0.0', '>='), 'Versão atual: ' . PHP_VERSION, true],
        ['Extensão PDO SQLite', extension_loaded('pdo_sqlite'), 'Banco de dados da plataforma', true],
        ['Extensão Fileinfo', extension_loaded('fileinfo'), 'Validação dos arquivos enviados', true],
        ['Pasta storage com permissão de escrita', is_writable(STORAGE_DIR), 'Banco, sessões e envios em andamento', true],
        ['Pasta uploads com permissão de escrita', is_writable(UPLOADS_DIR), 'Vídeos e imagens publicados', true],
        ['Extensão GD', extension_loaded('gd'), 'Versões otimizadas das imagens (recomendada)', false],
    ];
}

function install_dispatch(string $path, string $method): void
{
    if ($path !== '/instalar') {
        if (str_starts_with($path, '/assets/') || str_starts_with($path, '/uploads/')) abort(404);
        redirect('/instalar');
    }
    session_boot();
    $checks = install_checks();
    $ready = !in_array(false, array_map(fn($c) => $c[1] || !$c[3], $checks), true);
    $errors = [];
    $old = ['name' => '', 'email' => ''];

    if ($method === 'POST') {
        csrf_check();
        $old['name'] = mb_substr(post('name'), 0, 120);
        $old['email'] = mb_strtolower(post('email'));
        $pw = (string)($_POST['password'] ?? '');
        if (!$ready) $errors[] = 'Resolva os requisitos destacados antes de continuar.';
        if ($old['name'] === '') $errors[] = 'Informe seu nome.';
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Informe um e-mail válido.';
        if ($p = password_problem($pw)) $errors[] = $p;
        if ($pw !== (string)($_POST['password2'] ?? '')) $errors[] = 'As senhas não conferem.';
        if (!$errors) {
            db();
            db_seed();
            insert('users', ['name' => $old['name'], 'email' => $old['email'], 'password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'created_at' => now()]);
            attempt_login($old['email'], $pw, true);
            flash('ok', 'Plataforma instalada. Comece pela Personalização do site ou cadastre o primeiro projeto.');
            redirect('/admin');
        }
    }
    echo view('admin/install', compact('checks', 'ready', 'errors', 'old'));
}
