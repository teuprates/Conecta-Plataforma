<?php
declare(strict_types=1);

require_once APP_DIR . '/lib/admin_ui.php';

function admin_dispatch(string $path, string $method): void
{
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    if ($path === '/admin/entrar') { admin_login($method); return; }
    if ($path === '/admin/sair') {
        if ($method === 'POST') { csrf_check(); logout(); }
        redirect('/admin/entrar');
    }
    $user = require_admin();
    if (str_starts_with($path, '/admin/api/')) { api_dispatch(substr($path, 6), $method, $user); return; }
    if ($method === 'POST') csrf_check();

    $routes = [
        ['#^/admin$#', 'admin_dashboard'],
        ['#^/admin/projetos$#', 'admin_projects'],
        ['#^/admin/projetos/novo$#', 'admin_project_edit'],
        ['#^/admin/projetos/(\d+)$#', 'admin_project_edit'],
        ['#^/admin/projetos/(\d+)/excluir$#', 'admin_project_delete'],
        ['#^/admin/projetos/(\d+)/duplicar$#', 'admin_project_duplicate'],
        ['#^/admin/audiovisual$#', 'admin_audiovisual'],
        ['#^/admin/midias$#', 'admin_media'],
        ['#^/admin/(clientes|categorias|servicos)$#', 'admin_crud_list'],
        ['#^/admin/(clientes|categorias|servicos)/(novo|\d+)$#', 'admin_crud_edit'],
        ['#^/admin/(clientes|categorias|servicos)/(\d+)/excluir$#', 'admin_crud_delete'],
        ['#^/admin/portfolios$#', 'admin_portfolios'],
        ['#^/admin/portfolios/novo$#', 'admin_portfolio_edit'],
        ['#^/admin/portfolios/(\d+)$#', 'admin_portfolio_edit'],
        ['#^/admin/portfolios/(\d+)/excluir$#', 'admin_portfolio_delete'],
        ['#^/admin/solicitacoes$#', 'admin_requests'],
        ['#^/admin/solicitacoes/exportar$#', 'admin_requests_export'],
        ['#^/admin/solicitacoes/(\d+)$#', 'admin_request_view'],
        ['#^/admin/solicitacoes/(\d+)/excluir$#', 'admin_request_delete'],
        ['#^/admin/personalizacao$#', 'admin_customize'],
        ['#^/admin/configuracoes$#', 'admin_settings'],
        ['#^/admin/configuracoes/backup$#', 'admin_backup'],
    ];
    foreach ($routes as [$re, $fn]) {
        if (preg_match($re, $path, $m)) {
            array_shift($m);
            $fn(...$m);
            return;
        }
    }
    http_response_code(404);
    admin_render('notfound', [], 'Página não encontrada');
}

function admin_render(string $view, array $vars, string $title, string $active = '', string $actions = ''): void
{
    header('Content-Type: text/html; charset=utf-8');
    $content = view('admin/' . $view, $vars);
    echo view('admin/layout', compact('content', 'title', 'active', 'actions'));
}

function admin_login(string $method): void
{
    session_boot();
    if (current_user()) redirect('/admin');
    $error = '';
    $email = '';
    if ($method === 'POST') {
        csrf_check();
        $email = mb_strtolower(post('email'));
        if (login_blocked()) {
            $error = 'Muitas tentativas. Aguarde 15 minutos e tente novamente.';
        } elseif (attempt_login($email, (string)($_POST['password'] ?? ''), post('remember') === '1')) {
            $to = $_SESSION['_after_login'] ?? '';
            unset($_SESSION['_after_login']);
            redirect(is_string($to) && str_starts_with($to, base_path() . '/admin') ? host_url($to) : '/admin');
        } else {
            $error = 'E-mail ou senha incorretos.';
        }
    }
    echo view('admin/login', compact('error', 'email'));
}

/* ---------- Visão geral ---------- */

function admin_dashboard(): void
{
    $s = settings_all();
    $stats = [
        'published' => (int)val("SELECT COUNT(*) FROM projects WHERE status = 'published'"),
        'drafts' => (int)val("SELECT COUNT(*) FROM projects WHERE status <> 'published'"),
        'videos' => (int)val("SELECT COUNT(*) FROM media WHERE kind = 'video'"),
        'media' => (int)val("SELECT COUNT(*) FROM media WHERE role = 'library'"),
        'storage' => storage_used(),
        'new_requests' => new_requests_count(),
        'portfolios' => (int)val('SELECT COUNT(*) FROM portfolios WHERE active = 1'),
        'portfolio_views' => (int)val('SELECT COALESCE(SUM(views), 0) FROM portfolios'),
    ];
    $checklist = [
        ['Cadastrar o WhatsApp e o e-mail de contato', $s['whatsapp'] !== '' && $s['email'] !== '', url('admin/personalizacao#contato')],
        ['Enviar o showreel da agência', $s['showreel_video_id'] !== '', url('admin/personalizacao#showreel')],
        ['Publicar o primeiro projeto', $stats['published'] > 0, url('admin/projetos/novo')],
        ['Cadastrar clientes com exibição autorizada', (int)val('SELECT COUNT(*) FROM clients WHERE authorized = 1') > 0, url('admin/clientes/novo')],
        ['Criar um portfólio personalizado para enviar por WhatsApp', $stats['portfolios'] > 0, url('admin/portfolios/novo')],
    ];
    $requests = all('SELECT * FROM requests ORDER BY created_at DESC LIMIT 5');
    $recent = all('SELECT p.*, c.name AS category_name FROM projects p LEFT JOIN categories c ON c.id = p.category_id ORDER BY p.updated_at DESC LIMIT 6');
    $top = all('SELECT * FROM portfolios WHERE views > 0 ORDER BY last_viewed_at DESC LIMIT 4');
    $user = current_user();
    $actions = '<a class="btn btn--sm" href="' . e(url('admin/projetos/novo')) . '" data-new-project>' . icon('plus', 16) . '<span>Novo projeto</span></a>';
    admin_render('dashboard', compact('stats', 'checklist', 'requests', 'recent', 'top', 'user'), 'Visão geral', 'dashboard', $actions);
}

/* ---------- Projetos ---------- */

function admin_projects(): void
{
    $f = ['status' => get('status'), 'categoria' => (int)get('categoria'), 'formato' => get('formato'), 'q' => get('q')];
    $where = ['1 = 1'];
    $params = [];
    if ($f['status'] === 'publicado') $where[] = "p.status = 'published'";
    if ($f['status'] === 'rascunho') $where[] = "p.status <> 'published'";
    if ($f['categoria']) { $where[] = 'p.category_id = ?'; $params[] = $f['categoria']; }
    if ($f['formato'] && isset(project_formats()[$f['formato']])) { $where[] = 'p.format = ?'; $params[] = $f['formato']; }
    if ($f['q'] !== '') { $where[] = '(p.title ' . like_op() . ' ? OR p.client_name ' . like_op() . ' ? OR cl.name ' . like_op() . ' ?)'; array_push($params, "%{$f['q']}%", "%{$f['q']}%", "%{$f['q']}%"); }
    $projects = all('SELECT p.*, c.name AS category_name, cl.name AS client_ref,
                       (SELECT COUNT(*) FROM project_media pm WHERE pm.project_id = p.id) AS media_count
                     FROM projects p LEFT JOIN categories c ON c.id = p.category_id LEFT JOIN clients cl ON cl.id = p.client_id
                     WHERE ' . implode(' AND ', $where) . '
                     ORDER BY p.featured DESC, p.sort ASC, COALESCE(p.published_at, p.created_at) DESC, p.id DESC', $params);
    $items = project_items_map($projects);
    $sortable = !$f['status'] && !$f['categoria'] && !$f['formato'] && $f['q'] === '';
    $actions = '<a class="btn btn--sm" href="' . e(url('admin/projetos/novo')) . '" data-new-project>' . icon('plus', 16) . '<span>Novo projeto</span></a>';
    admin_render('projects', compact('projects', 'items', 'f', 'sortable'), 'Projetos', 'projetos', $actions);
}

function admin_project_edit(?string $id = null): void
{
    $p = null;
    if ($id !== null) {
        $p = one('SELECT * FROM projects WHERE id = ?', [(int)$id]);
        if (!$p) { flash('err', 'Projeto não encontrado.'); redirect('/admin/projetos'); }
    }
    if (is_post()) {
        $saved = project_save($p);
        flash('ok', $saved['status'] === 'published' ? 'Projeto salvo e publicado.' : 'Rascunho salvo.');
        redirect(post('after') === 'list' ? '/admin/projetos' : '/admin/projetos/' . $saved['id']);
    }
    if (!$p) {
        $fmt = get('formato');
        if (!isset(project_formats()[$fmt])) $fmt = 'multimidia';
        $cat = category_by_layout(format_default_layout($fmt));
        $p = ['id' => 0, 'title' => '', 'slug' => '', 'format' => $fmt, 'category_id' => $cat['id'] ?? null, 'client_id' => null, 'client_name' => '',
            'year' => date('Y'), 'production_type' => '', 'summary' => '', 'body' => '', 'challenge' => '', 'solution' => '', 'results' => '', 'metrics' => '[]',
            'palette' => '[]', 'typography' => '', 'services' => '', 'credits' => '', 'cover_id' => null, 'status' => 'draft', 'featured' => 0];
        $items = [];
    } else {
        $items = project_items((int)$p['id']);
    }
    $mediaItems = array_map(fn($it) => media_json($it) + ['caption' => (string)$it['caption'], 'poster' => $it['poster_id'] ? media_thumb_url(media_get((int)$it['poster_id'])) : ''], $items);
    $title = $p['id'] ? 'Editar projeto' : 'Novo projeto · ' . format_label($p['format']);
    $actions = $p['id'] ? '<a class="btn btn--sm btn--ghost" href="' . e(url('projeto/' . $p['slug'])) . '" target="_blank" rel="noopener">' . icon('eye', 16) . '<span>' . ($p['status'] === 'published' ? 'Ver no site' : 'Pré-visualizar') . '</span></a>' : '';
    admin_render('project_edit', [
        'p' => $p,
        'mediaItems' => $mediaItems,
        'clients' => all('SELECT id, name FROM clients ORDER BY name'),
        'cats' => categories(false),
        'cover' => media_get((int)$p['cover_id']),
    ], $title, 'projetos', $actions);
}

function project_save(?array $p): array
{
    $formats = project_formats();
    $title = mb_substr(post('title'), 0, 200) ?: 'Projeto sem título';
    $id = $p ? (int)$p['id'] : 0;
    $metrics = [];
    $labels = (array)($_POST['metric_label'] ?? []);
    $values = (array)($_POST['metric_value'] ?? []);
    foreach ($values as $i => $v) {
        $v = trim((string)$v);
        $l = trim((string)($labels[$i] ?? ''));
        if ($v !== '' || $l !== '') $metrics[] = ['label' => mb_substr($l, 0, 80), 'value' => mb_substr($v, 0, 40)];
    }
    $palette = [];
    foreach ((array)($_POST['palette'] ?? []) as $c) {
        $c = strtoupper(trim((string)$c));
        if (preg_match('/^#?[0-9A-F]{3}([0-9A-F]{3})?$/', $c)) $palette[] = '#' . ltrim($c, '#');
    }
    $clientId = (int)post('client_id');
    $status = post('status') === 'published' ? 'published' : 'draft';
    $data = [
        'title' => $title,
        'format' => isset($formats[post('format')]) ? post('format') : 'multimidia',
        'category_id' => (int)post('category_id') ?: null,
        'client_id' => $clientId && val('SELECT id FROM clients WHERE id = ?', [$clientId]) ? $clientId : null,
        'client_name' => mb_substr(post('client_name'), 0, 120),
        'year' => mb_substr(post('year'), 0, 20),
        'production_type' => mb_substr(post('production_type'), 0, 60),
        'summary' => mb_substr(post('summary'), 0, 400),
        'body' => mb_substr(post('body'), 0, 20000),
        'challenge' => mb_substr(post('challenge'), 0, 20000),
        'solution' => mb_substr(post('solution'), 0, 20000),
        'results' => mb_substr(post('results'), 0, 20000),
        'metrics' => json_encode($metrics, JSON_UNESCAPED_UNICODE),
        'palette' => json_encode($palette),
        'typography' => mb_substr(post('typography'), 0, 200),
        'services' => mb_substr(post('services'), 0, 400),
        'credits' => mb_substr(post('credits'), 0, 4000),
        'cover_id' => (int)post('cover_id') ?: null,
        'status' => $status,
        'featured' => post('featured') === '1' ? 1 : 0,
        'slug' => unique_slug('projects', post('slug') ?: $title, $id),
        'updated_at' => now(),
    ];
    if ($data['cover_id'] && !media_get((int)$data['cover_id'])) $data['cover_id'] = null;
    if ($status === 'published' && (!$p || !$p['published_at'])) $data['published_at'] = now();
    db()->beginTransaction();
    if ($p) {
        update('projects', $data, $id);
    } else {
        $data['created_at'] = now();
        $data['sort'] = (int)val('SELECT COALESCE(MIN(sort), 0) - 1 FROM projects');
        $id = insert('projects', $data);
    }
    $list = json_decode((string)($_POST['media_items'] ?? '[]'), true);
    if (is_array($list)) {
        q('DELETE FROM project_media WHERE project_id = ?', [$id]);
        $sort = 0;
        foreach ($list as $it) {
            $mid = (int)($it['id'] ?? 0);
            if (!$mid || !val('SELECT id FROM media WHERE id = ?', [$mid])) continue;
            insert('project_media', ['project_id' => $id, 'media_id' => $mid, 'caption' => mb_substr(trim((string)($it['caption'] ?? '')), 0, 300), 'sort' => $sort++]);
        }
    }
    db()->commit();
    return ['id' => $id, 'status' => $status];
}

function admin_project_delete(string $id): void
{
    if (!is_post()) redirect('/admin/projetos');
    $p = one('SELECT * FROM projects WHERE id = ?', [(int)$id]);
    if ($p) {
        q('DELETE FROM projects WHERE id = ?', [(int)$id]);
        flash('ok', 'Projeto “' . $p['title'] . '” excluído. As mídias continuam na biblioteca.');
    }
    redirect('/admin/projetos');
}

function admin_project_duplicate(string $id): void
{
    if (!is_post()) redirect('/admin/projetos');
    $p = one('SELECT * FROM projects WHERE id = ?', [(int)$id]);
    if (!$p) redirect('/admin/projetos');
    $copy = $p;
    unset($copy['id']);
    $copy['title'] = $p['title'] . ' (cópia)';
    $copy['slug'] = unique_slug('projects', $copy['title']);
    $copy['status'] = 'draft';
    $copy['featured'] = 0;
    $copy['published_at'] = null;
    $copy['created_at'] = $copy['updated_at'] = now();
    $nid = insert('projects', $copy);
    q('INSERT INTO project_media (project_id, media_id, caption, sort) SELECT ?, media_id, caption, sort FROM project_media WHERE project_id = ?', [$nid, (int)$id]);
    flash('ok', 'Cópia criada como rascunho.');
    redirect('/admin/projetos/' . $nid);
}

/* ---------- Produções audiovisuais ---------- */

function admin_audiovisual(): void
{
    $motion = category_by_layout('motion');
    $projects = all("SELECT p.*, c.name AS category_name, cl.name AS client_ref FROM projects p
                     LEFT JOIN categories c ON c.id = p.category_id LEFT JOIN clients cl ON cl.id = p.client_id
                     WHERE p.format = 'video' OR p.category_id = ? OR EXISTS (SELECT 1 FROM project_media pm JOIN media m ON m.id = pm.media_id WHERE pm.project_id = p.id AND m.kind = 'video')
                     ORDER BY p.updated_at DESC", [(int)($motion['id'] ?? 0)]);
    $items = project_items_map($projects);
    $loose = all("SELECT * FROM media m WHERE kind = 'video' AND id <> ? AND NOT EXISTS (SELECT 1 FROM project_media pm WHERE pm.media_id = m.id) ORDER BY created_at DESC LIMIT 24", [(int)setting('showreel_video_id')]);
    $showreel = media_get((int)setting('showreel_video_id'));
    $actions = '<a class="btn btn--sm" href="' . e(url('admin/projetos/novo?formato=video')) . '">' . icon('plus', 16) . '<span>Nova produção</span></a>';
    admin_render('audiovisual', compact('projects', 'items', 'loose', 'showreel'), 'Produções audiovisuais', 'audiovisual', $actions);
}

/* ---------- Biblioteca de mídias ---------- */

function admin_media(): void
{
    $actions = '<button class="btn btn--sm" type="button" data-upload-trigger>' . icon('upload', 16) . '<span>Enviar arquivos</span></button>';
    admin_render('media', ['used' => storage_used(), 'free' => storage_remote() ? false : @disk_free_space(UPLOADS_DIR)], 'Biblioteca de mídias', 'midias', $actions);
}

/* ---------- Cadastros simples (clientes, categorias, serviços) ---------- */

function crud_config(string $key): array
{
    $catOptions = ['' => 'Nenhuma'];
    foreach (categories(false) as $c) $catOptions[$c['id']] = $c['name'];
    $cfg = [
        'clientes' => [
            'table' => 'clients', 'title' => 'Clientes', 'singular' => 'cliente', 'new' => 'Novo cliente', 'active' => 'clientes',
            'intro' => 'Logomarcas exibidas na seção Clientes da página inicial. Só aparecem as marcas com exibição autorizada e logomarca enviada.',
            'fields' => [
                ['name', 'Nome do cliente', 'text', ['required' => true]],
                ['logo_id', 'Logomarca', 'media', ['accept' => 'image', 'help' => 'Prefira PNG ou SVG com fundo transparente.']],
                ['website', 'Site', 'url', ['help' => 'Opcional. A logomarca vira um link para o site do cliente.']],
                ['authorized', 'Exibição autorizada pelo cliente', 'checkbox', ['help' => 'Marque somente quando houver autorização para exibir a marca publicamente.']],
                ['active', 'Ativo', 'checkbox', ['default' => 1]],
            ],
            'columns' => ['logo_id' => 'Logomarca', 'name' => 'Nome', 'authorized' => 'Exibição autorizada', 'active' => 'Ativo'],
        ],
        'categorias' => [
            'table' => 'categories', 'title' => 'Categorias', 'singular' => 'categoria', 'new' => 'Nova categoria', 'active' => 'categorias',
            'intro' => 'Categorias internas do portfólio. A experiência define como cada página apresenta os trabalhos.',
            'fields' => [
                ['name', 'Nome', 'text', ['required' => true, 'placeholder' => 'Ex.: Conecta Motion']],
                ['subtitle', 'Subtítulo', 'text', ['placeholder' => 'Ex.: Produção Audiovisual']],
                ['slug', 'Endereço', 'slug', ['from' => 'name', 'prefix' => '/portfolio/']],
                ['description', 'Descrição', 'textarea', ['rows' => 3]],
                ['layout', 'Experiência da página', 'select', ['options' => category_layouts()]],
                ['cover_id', 'Imagem para compartilhamento', 'media', ['accept' => 'image', 'help' => 'Usada quando o link da categoria é enviado por WhatsApp.']],
                ['active', 'Ativa', 'checkbox', ['default' => 1]],
            ],
            'columns' => ['name' => 'Nome', 'subtitle' => 'Subtítulo', 'layout' => 'Experiência', 'count' => 'Projetos', 'active' => 'Ativa'],
        ],
        'servicos' => [
            'table' => 'services', 'title' => 'Serviços', 'singular' => 'serviço', 'new' => 'Novo serviço', 'active' => 'servicos',
            'intro' => 'Áreas de atuação exibidas na seção Soluções da página inicial e na página Serviços.',
            'fields' => [
                ['title', 'Título', 'text', ['required' => true]],
                ['summary', 'Resumo', 'textarea', ['rows' => 2]],
                ['details', 'Entregas', 'textarea', ['rows' => 5, 'help' => 'Uma entrega por linha.']],
                ['category_id', 'Categoria do portfólio relacionada', 'select', ['options' => $catOptions]],
                ['active', 'Ativo', 'checkbox', ['default' => 1]],
            ],
            'columns' => ['title' => 'Título', 'category_id' => 'Categoria', 'active' => 'Ativo'],
        ],
    ];
    return $cfg[$key];
}

function admin_crud_list(string $key): void
{
    $c = crud_config($key);
    $rows = all('SELECT * FROM ' . $c['table'] . ' ORDER BY sort, id');
    if ($key === 'categorias') {
        $counts = [];
        foreach (all('SELECT category_id, COUNT(*) n FROM projects GROUP BY category_id') as $r) $counts[(int)$r['category_id']] = (int)$r['n'];
        foreach ($rows as &$r) $r['count'] = $counts[(int)$r['id']] ?? 0;
        unset($r);
    }
    $actions = '<a class="btn btn--sm" href="' . e(url('admin/' . $key . '/novo')) . '">' . icon('plus', 16) . '<span>' . e($c['new']) . '</span></a>';
    admin_render('crud_list', ['c' => $c, 'key' => $key, 'rows' => $rows], $c['title'], $c['active'], $actions);
}

function admin_crud_edit(string $key, string $id): void
{
    $c = crud_config($key);
    $row = null;
    if ($id !== 'novo') {
        $row = one('SELECT * FROM ' . $c['table'] . ' WHERE id = ?', [(int)$id]);
        if (!$row) redirect('/admin/' . $key);
    }
    $errors = [];
    if (is_post()) {
        $data = [];
        foreach ($c['fields'] as [$name, $label, $type, $o]) {
            $v = post($name);
            switch ($type) {
                case 'checkbox': $v = $v === '1' ? 1 : 0; break;
                case 'media': $v = (int)$v && media_get((int)$v) ? (int)$v : null; break;
                case 'url': $v = $v === '' ? '' : safe_url($v); break;
                case 'select':
                    if (!array_key_exists($v, $o['options'])) $v = array_key_first($o['options']);
                    if ($name === 'category_id') $v = (int)$v ?: null;
                    break;
                case 'slug': break;
                default: $v = mb_substr((string)$v, 0, $type === 'textarea' ? 5000 : 200);
            }
            if (!empty($o['required']) && ($v === '' || $v === null)) $errors[$name] = 'Campo obrigatório.';
            $data[$name] = $v;
        }
        if (isset($data['slug'])) {
            $data['slug'] = unique_slug($c['table'], $data['slug'] ?: ($data['name'] ?? 'item'), $row ? (int)$row['id'] : 0);
        }
        if (!$errors) {
            if ($row) {
                update($c['table'], $data, (int)$row['id']);
            } else {
                $data['sort'] = (int)val('SELECT COALESCE(MAX(sort), 0) + 1 FROM ' . $c['table']);
                if ($c['table'] === 'clients') $data['created_at'] = now();
                insert($c['table'], $data);
            }
            flash('ok', ucfirst($c['singular']) . ' salvo.');
            redirect('/admin/' . $key);
        }
        $row = array_merge($row ?? [], $data);
    }
    $title = ($id === 'novo' ? $c['new'] : 'Editar ' . $c['singular']);
    admin_render('crud_form', ['c' => $c, 'key' => $key, 'row' => $row, 'errors' => $errors, 'isNew' => $id === 'novo'], $title, $c['active']);
}

function admin_crud_delete(string $key, string $id): void
{
    if (!is_post()) redirect('/admin/' . $key);
    $c = crud_config($key);
    if ($c['table'] === 'categories') q('UPDATE projects SET category_id = NULL WHERE category_id = ?', [(int)$id]);
    if ($c['table'] === 'clients') q('UPDATE projects SET client_name = COALESCE(NULLIF(client_name, \'\'), (SELECT name FROM clients WHERE id = ?)), client_id = NULL WHERE client_id = ?', [(int)$id, (int)$id]);
    q('DELETE FROM ' . $c['table'] . ' WHERE id = ?', [(int)$id]);
    flash('ok', ucfirst($c['singular']) . ' excluído.');
    redirect('/admin/' . $key);
}

/* ---------- Portfólios personalizados ---------- */

function admin_portfolios(): void
{
    $rows = all('SELECT pf.*, (SELECT COUNT(*) FROM portfolio_projects pp WHERE pp.portfolio_id = pf.id) AS n FROM portfolios pf ORDER BY pf.created_at DESC');
    $actions = '<a class="btn btn--sm" href="' . e(url('admin/portfolios/novo')) . '">' . icon('plus', 16) . '<span>Novo portfólio</span></a>';
    admin_render('portfolios', compact('rows'), 'Portfólios personalizados', 'portfolios', $actions);
}

function admin_portfolio_edit(?string $id = null): void
{
    $pf = $id ? one('SELECT * FROM portfolios WHERE id = ?', [(int)$id]) : null;
    if ($id && !$pf) redirect('/admin/portfolios');
    if (is_post()) {
        $data = [
            'title' => mb_substr(post('title'), 0, 160) ?: 'Seleção de projetos',
            'recipient' => mb_substr(post('recipient'), 0, 120),
            'message' => mb_substr(post('message'), 0, 3000),
            'expires_at' => preg_match('/^\d{4}-\d{2}-\d{2}$/', post('expires_at')) ? post('expires_at') : null,
            'active' => post('active') === '1' ? 1 : 0,
            'updated_at' => now(),
        ];
        db()->beginTransaction();
        if ($pf) {
            update('portfolios', $data, (int)$pf['id']);
            $pid = (int)$pf['id'];
        } else {
            $data['token'] = portfolio_token();
            $data['created_at'] = now();
            $pid = insert('portfolios', $data);
        }
        q('DELETE FROM portfolio_projects WHERE portfolio_id = ?', [$pid]);
        $ids = json_decode((string)($_POST['projects'] ?? '[]'), true);
        foreach ((is_array($ids) ? $ids : []) as $i => $prj) {
            if (val('SELECT id FROM projects WHERE id = ?', [(int)$prj])) {
                insert('portfolio_projects', ['portfolio_id' => $pid, 'project_id' => (int)$prj, 'sort' => $i]);
            }
        }
        db()->commit();
        flash('ok', 'Portfólio salvo. O link já pode ser enviado.');
        redirect('/admin/portfolios/' . $pid);
    }
    $selected = $pf ? array_map('intval', array_column(all('SELECT project_id FROM portfolio_projects WHERE portfolio_id = ? ORDER BY sort', [(int)$pf['id']]), 'project_id')) : [];
    $projects = all('SELECT p.id, p.title, p.status, p.format, p.cover_id, p.client_name, cl.name AS client_ref, c.name AS category_name FROM projects p
                     LEFT JOIN categories c ON c.id = p.category_id LEFT JOIN clients cl ON cl.id = p.client_id ORDER BY p.status DESC, p.updated_at DESC');
    $itemsMap = project_items_map($projects);
    $plist = [];
    foreach ($projects as $p) {
        $cv = project_cover($p, $itemsMap[(int)$p['id']] ?? []);
        $plist[] = ['id' => (int)$p['id'], 'title' => $p['title'], 'client' => project_client($p), 'category' => (string)$p['category_name'],
            'published' => $p['status'] === 'published', 'thumb' => media_thumb_url($cv)];
    }
    admin_render('portfolio_edit', compact('pf', 'selected', 'plist'), $pf ? 'Editar portfólio personalizado' : 'Novo portfólio personalizado', 'portfolios');
}

function portfolio_token(): string
{
    $chars = 'abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    do {
        $t = '';
        for ($i = 0; $i < 10; $i++) $t .= $chars[random_int(0, strlen($chars) - 1)];
    } while (val('SELECT id FROM portfolios WHERE token = ?', [$t]));
    return $t;
}

function admin_portfolio_delete(string $id): void
{
    if (is_post()) {
        q('DELETE FROM portfolios WHERE id = ?', [(int)$id]);
        flash('ok', 'Portfólio personalizado excluído. O link deixou de funcionar.');
    }
    redirect('/admin/portfolios');
}

/* ---------- Solicitações comerciais ---------- */

function admin_requests(): void
{
    $status = get('status');
    $q = get('q');
    $where = ['1 = 1'];
    $params = [];
    if ($status && isset(request_statuses()[$status])) { $where[] = 'status = ?'; $params[] = $status; }
    elseif (!$status) { $where[] = "status <> 'arquivada'"; }
    if ($q !== '') { $where[] = '(name ' . like_op() . ' ? OR company ' . like_op() . ' ? OR email ' . like_op() . ' ? OR message ' . like_op() . ' ?)'; array_push($params, "%$q%", "%$q%", "%$q%", "%$q%"); }
    $rows = all('SELECT * FROM requests WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC LIMIT 500', $params);
    $counts = [];
    foreach (all('SELECT status, COUNT(*) n FROM requests GROUP BY status') as $r) $counts[$r['status']] = (int)$r['n'];
    $actions = '<a class="btn btn--sm btn--ghost" href="' . e(url('admin/solicitacoes/exportar')) . '">' . icon('download', 16) . '<span>Exportar CSV</span></a>';
    admin_render('requests', compact('rows', 'counts', 'status', 'q'), 'Solicitações comerciais', 'solicitacoes', $actions);
}

function admin_request_view(string $id): void
{
    $r = one('SELECT * FROM requests WHERE id = ?', [(int)$id]);
    if (!$r) redirect('/admin/solicitacoes');
    if (is_post()) {
        $st = post('status');
        update('requests', [
            'status' => isset(request_statuses()[$st]) ? $st : $r['status'],
            'notes' => mb_substr(post('notes'), 0, 5000),
            'updated_at' => now(),
        ], (int)$r['id']);
        flash('ok', 'Solicitação atualizada.');
        redirect('/admin/solicitacoes/' . (int)$r['id']);
    }
    admin_render('request_view', compact('r'), 'Solicitação de ' . ($r['name'] ?: 'contato'), 'solicitacoes');
}

function admin_request_delete(string $id): void
{
    if (is_post()) {
        q('DELETE FROM requests WHERE id = ?', [(int)$id]);
        flash('ok', 'Solicitação excluída.');
    }
    redirect('/admin/solicitacoes');
}

function admin_requests_export(): void
{
    $rows = all('SELECT * FROM requests ORDER BY created_at DESC');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="solicitacoes-conecta-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Data', 'Nome', 'Empresa', 'E-mail', 'WhatsApp', 'Interesse', 'Mensagem', 'Origem', 'Status', 'Anotações'], ';');
    $st = request_statuses();
    foreach ($rows as $r) {
        fputcsv($out, [fmt_date($r['created_at'], true), $r['name'], $r['company'], $r['email'], $r['phone'], $r['service'], $r['message'], $r['origin'], $st[$r['status']] ?? $r['status'], $r['notes']], ';');
    }
    fclose($out);
    exit;
}

/* ---------- Personalização do site ---------- */

function customize_fields(): array
{
    return [
        'inicio' => ['Página inicial', [
            ['hero_headline', 'Título principal', 'text', 'Use *asteriscos* para o trecho em peso leve.'],
            ['hero_text', 'Texto complementar', 'textarea', ''],
            ['hero_cta_primary', 'Botão principal', 'text', 'Leva ao portfólio.'],
            ['hero_cta_secondary', 'Botão secundário', 'text', 'Leva ao contato.'],
            ['projects_headline', 'Projetos selecionados — título', 'text', ''],
            ['projects_text', 'Projetos selecionados — texto', 'textarea', ''],
            ['solutions_headline', 'Soluções — título', 'text', ''],
            ['solutions_text', 'Soluções — texto', 'textarea', ''],
            ['clients_headline', 'Clientes — título', 'text', ''],
            ['section_clients', 'Exibir a seção Clientes', 'checkbox', 'Aparece apenas quando houver clientes autorizados.'],
            ['institutional_headline', 'Institucional — título', 'text', ''],
            ['institutional_text', 'Institucional — texto', 'textarea', 'Separe parágrafos com uma linha em branco.'],
            ['pillars', 'Pilares', 'textarea', 'Um por linha, no formato: Título | descrição'],
            ['cta_kicker', 'Conversão — chamada curta', 'text', ''],
            ['cta_headline', 'Conversão — título', 'text', ''],
            ['cta_text', 'Conversão — texto', 'textarea', ''],
            ['cta_button', 'Conversão — botão', 'text', ''],
        ]],
        'showreel' => ['Showreel', [
            ['showreel_video_id', 'Showreel completo', 'media:video', 'Vídeo principal da agência, reproduzido com som na seção Showreel.'],
            ['showreel_poster_id', 'Capa do showreel', 'media:image', 'Imagem exibida antes do play. Se vazio, usa a capa gerada no envio.'],
            ['hero_video_id', 'Loop do topo (opcional)', 'media:video', 'Trecho curto e leve (até 15 s, sem som) para a moldura do topo. Sem ele, o topo mostra a capa do showreel.'],
            ['showreel_headline', 'Título da seção', 'text', ''],
            ['showreel_text', 'Frase de apoio', 'text', ''],
            ['motion_types', 'Tipos de produção audiovisual', 'textarea', 'Um por linha. Viram filtros na página Conecta Motion.'],
        ]],
        'sobre' => ['Sobre a Conecta', [
            ['about_headline', 'Título', 'text', ''],
            ['about_intro', 'Introdução', 'textarea', ''],
            ['about_body', 'Texto', 'textarea', 'Separe parágrafos com uma linha em branco.'],
            ['process', 'Como trabalhamos', 'textarea', 'Um passo por linha, no formato: Título | descrição. Deixe vazio para ocultar.'],
        ]],
        'contato' => ['Contato e redes', [
            ['whatsapp', 'WhatsApp', 'text', 'Com DDD. Ex.: (11) 99999-9999'],
            ['whatsapp_message', 'Mensagem inicial do WhatsApp', 'text', ''],
            ['email', 'E-mail comercial', 'email', ''],
            ['city', 'Cidade / região', 'text', 'Opcional.'],
            ['contact_headline', 'Título da página de contato', 'text', ''],
            ['contact_text', 'Texto da página de contato', 'textarea', ''],
            ['instagram', 'Instagram (link)', 'url', ''],
            ['linkedin', 'LinkedIn (link)', 'url', ''],
            ['behance', 'Behance (link)', 'url', ''],
            ['youtube', 'YouTube (link)', 'url', ''],
            ['tiktok', 'TikTok (link)', 'url', ''],
            ['footer_text', 'Frase do rodapé', 'text', ''],
        ]],
        'seo' => ['SEO e compartilhamento', [
            ['seo_title', 'Título do site', 'text', 'Aparece na aba do navegador e no Google.'],
            ['seo_description', 'Descrição', 'textarea', 'Aparece no Google e na prévia do link no WhatsApp.'],
            ['share_image_id', 'Imagem de compartilhamento', 'media:image', 'Prévia do link no WhatsApp e redes. Ideal: 1200 × 630 px.'],
        ]],
    ];
}

function admin_customize(): void
{
    $groups = customize_fields();
    if (is_post()) {
        $save = [];
        foreach ($groups as [$g, $fields]) {
            foreach ($fields as [$k, $label, $type]) {
                $v = post($k);
                if ($type === 'checkbox') $v = $v === '1' ? '1' : '0';
                elseif (str_starts_with($type, 'media')) {
                    $m = media_get((int)$v);
                    $want = substr($type, 6);
                    $v = $m && (!$want || $m['kind'] === $want) ? (string)$m['id'] : '';
                } elseif ($type === 'url') $v = $v === '' ? '' : safe_url($v);
                elseif ($type === 'email') $v = filter_var($v, FILTER_VALIDATE_EMAIL) ? mb_strtolower($v) : '';
                else $v = mb_substr((string)$v, 0, $type === 'textarea' ? 6000 : 300);
                $save[$k] = $v;
            }
        }
        settings_save($save);
        flash('ok', 'Personalização salva. As alterações já estão no site.');
        redirect('/admin/personalizacao' . (post('tab') ? '#' . preg_replace('/[^a-z]/', '', post('tab')) : ''));
    }
    $actions = '<a class="btn btn--sm btn--ghost" href="' . e(url('')) . '" target="_blank" rel="noopener">' . icon('eye', 16) . '<span>Ver site</span></a>';
    admin_render('customize', ['groups' => $groups, 's' => settings_all()], 'Personalização do site', 'personalizacao', $actions);
}

/* ---------- Configurações ---------- */

function admin_settings(): void
{
    $me = current_user();
    if (is_post()) {
        $action = post('action');
        if ($action === 'profile') {
            $name = mb_substr(post('name'), 0, 120);
            $email = mb_strtolower(post('email'));
            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                flash('err', 'Informe nome e e-mail válidos.');
            } elseif (val('SELECT id FROM users WHERE email = ? AND id <> ?', [$email, (int)$me['id']])) {
                flash('err', 'Este e-mail já pertence a outro acesso.');
            } else {
                update('users', ['name' => $name, 'email' => $email], (int)$me['id']);
                flash('ok', 'Dados atualizados.');
            }
        } elseif ($action === 'password') {
            $row = one('SELECT * FROM users WHERE id = ?', [(int)$me['id']]);
            $new = (string)($_POST['new_password'] ?? '');
            if (!password_verify((string)($_POST['current_password'] ?? ''), $row['password_hash'])) flash('err', 'Senha atual incorreta.');
            elseif ($p = password_problem($new)) flash('err', $p);
            elseif ($new !== (string)($_POST['new_password2'] ?? '')) flash('err', 'As senhas novas não conferem.');
            else { update('users', ['password_hash' => password_hash($new, PASSWORD_DEFAULT)], (int)$me['id']); flash('ok', 'Senha alterada.'); }
        } elseif ($action === 'user_add') {
            $name = mb_substr(post('name'), 0, 120);
            $email = mb_strtolower(post('email'));
            $pw = (string)($_POST['password'] ?? '');
            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) flash('err', 'Informe nome e e-mail válidos.');
            elseif (val('SELECT id FROM users WHERE email = ?', [$email])) flash('err', 'Já existe um acesso com este e-mail.');
            elseif ($p = password_problem($pw)) flash('err', $p);
            else { insert('users', ['name' => $name, 'email' => $email, 'password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'created_at' => now()]); flash('ok', 'Novo acesso criado.'); }
        } elseif ($action === 'user_delete') {
            $uid = (int)post('user_id');
            if ($uid === (int)$me['id']) flash('err', 'Você não pode remover o próprio acesso.');
            elseif ((int)val('SELECT COUNT(*) FROM users') <= 1) flash('err', 'É preciso manter pelo menos um acesso.');
            else { q('DELETE FROM users WHERE id = ?', [$uid]); flash('ok', 'Acesso removido.'); }
        } elseif ($action === 'system') {
            $mb = max(10, min(20480, (int)post('max_upload_mb')));
            $mail = post('notify_email');
            settings_save(['max_upload_mb' => (string)$mb, 'notify_email' => filter_var($mail, FILTER_VALIDATE_EMAIL) ? mb_strtolower($mail) : '']);
            flash('ok', 'Configurações salvas.');
        }
        redirect('/admin/configuracoes');
    }
    $users = all('SELECT id, name, email, created_at, last_login_at FROM users ORDER BY id');
    $sys = [
        'Versão da plataforma' => APP_VERSION,
        'PHP' => PHP_VERSION,
        'Arquivos de mídia' => fmt_bytes(storage_used()),
    ];
    if (storage_remote()) {
        $sys += [
            'Armazenamento' => 'Supabase Storage (bucket "' . SUPABASE_BUCKET . '"), envio direto e retomável',
            'Versões reduzidas das imagens' => 'Geradas no navegador durante o envio',
            'Banco de dados' => db_is_pg() ? 'Postgres (Supabase)' : (is_file(DB_FILE) ? fmt_bytes((int)filesize(DB_FILE)) : '—'),
        ];
    } else {
        $sys += [
            'Tamanho de cada parte do envio' => fmt_bytes(upload_max_chunk()),
            'Limite de envio do PHP (post_max_size)' => (string)ini_get('post_max_size'),
            'Processamento de imagens (GD)' => extension_loaded('gd') ? (function_exists('imagewebp') ? 'Ativo, com WebP' : 'Ativo') : 'Indisponível — imagens serão usadas no tamanho original',
            'Banco de dados' => db_is_pg() ? 'Postgres' : (is_file(DB_FILE) ? fmt_bytes((int)filesize(DB_FILE)) : '—'),
            'Espaço livre no servidor' => ($f = @disk_free_space(UPLOADS_DIR)) ? fmt_bytes($f) : 'Não informado',
        ];
    }
    admin_render('settings', ['me' => $me, 'users' => $users, 'sys' => $sys, 's' => settings_all()], 'Configurações', 'configuracoes');
}

function admin_backup(): void
{
    if (!is_post()) redirect('/admin/configuracoes');
    if (db_is_pg()) {
        // Cópia completa em JSON (no Postgres não existe um arquivo único de banco)
        $tables = ['settings', 'users', 'categories', 'clients', 'services', 'media', 'projects', 'project_media', 'portfolios', 'portfolio_projects', 'requests'];
        $dump = ['app' => 'conecta', 'version' => APP_VERSION, 'exported_at' => now(), 'tables' => []];
        foreach ($tables as $t) $dump['tables'][$t] = all('SELECT * FROM ' . $t . ($t === 'settings' ? ' ORDER BY k' : ($t === 'portfolio_projects' ? ' ORDER BY portfolio_id, project_id' : ' ORDER BY id')));
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="conecta-banco-' . date('Y-m-d-His') . '.json"');
        header('Cache-Control: no-store');
        echo json_encode($dump, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        exit;
    }
    $tmp = STORAGE_DIR . '/backup-' . bin2hex(random_bytes(4)) . '.sqlite';
    try {
        db()->exec('VACUUM INTO ' . db()->quote($tmp));
    } catch (Throwable $e) {
        copy(DB_FILE, $tmp);
    }
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="conecta-banco-' . date('Y-m-d-His') . '.sqlite"');
    header('Content-Length: ' . filesize($tmp));
    readfile($tmp);
    @unlink($tmp);
    exit;
}
