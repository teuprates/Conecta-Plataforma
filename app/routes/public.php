<?php
declare(strict_types=1);

require_once APP_DIR . '/lib/render.php';

function public_dispatch(string $path, string $method): void
{
    $m = $method === 'HEAD' ? 'GET' : $method;
    $routes = [
        ['GET', '#^/$#', 'page_home'],
        ['GET', '#^/portfolio$#', 'page_portfolio'],
        ['GET', '#^/portfolio/([a-z0-9-]+)$#', 'page_category'],
        ['GET', '#^/motion$#', 'page_motion_alias'],
        ['GET', '#^/projeto/([a-z0-9-]+)$#', 'page_project'],
        ['GET', '#^/servicos$#', 'page_services'],
        ['GET', '#^/sobre$#', 'page_about'],
        ['GET|POST', '#^/contato$#', 'page_contact'],
        ['GET', '#^/p/([A-Za-z0-9]{6,40})$#', 'page_personal'],
        ['GET', '#^/sitemap\.xml$#', 'page_sitemap'],
        ['GET', '#^/robots\.txt$#', 'page_robots'],
    ];
    foreach ($routes as [$verbs, $re, $fn]) {
        if (preg_match($re, $path, $mm) && in_array($m, explode('|', $verbs), true)) {
            array_shift($mm);
            $fn(...$mm);
            return;
        }
    }
    public_not_found();
}

function admin_viewing(): bool
{
    return isset($_COOKIE['conecta_admin']) && current_user() !== null;
}

function public_render(string $view, array $vars = [], array $meta = []): void
{
    header('Content-Type: text/html; charset=utf-8');
    $content = view($view, $vars);
    echo view('layout', ['content' => $content, 'meta' => $meta]);
}

function public_not_found(): void
{
    http_response_code(404);
    public_render('404', [], ['title' => 'Página não encontrada — Conecta', 'page' => '404', 'noindex' => true]);
    exit;
}

/* ---------- Páginas ---------- */

function page_home(): void
{
    $projects = projects_query(['limit' => 6]);
    $items = project_items_map($projects);
    $showreel = media_get((int)setting('showreel_video_id'));
    if ($showreel && $showreel['kind'] !== 'video') $showreel = null;
    $poster = media_get((int)setting('showreel_poster_id')) ?: media_poster($showreel);
    $heroVideo = media_get((int)setting('hero_video_id'));
    if ($heroVideo && $heroVideo['kind'] !== 'video') $heroVideo = null;
    public_render('home', [
        'projects' => $projects,
        'items' => $items,
        'services' => services_active(),
        'clients' => setting('section_clients') === '1' ? clients_public() : [],
        'showreel' => $showreel,
        'poster' => $poster,
        'heroVideo' => $heroVideo,
        'cats' => categories(),
    ], ['page' => 'home', 'title' => setting('seo_title')]);
}

function page_portfolio(): void
{
    $projects = projects_query();
    $items = project_items_map($projects);
    $counts = [];
    foreach ($projects as $p) $counts[(int)$p['category_id']] = ($counts[(int)$p['category_id']] ?? 0) + 1;
    $motion = category_by_layout('motion');
    $videos = [];
    foreach ($projects as $p) {
        $v = project_video($items[(int)$p['id']] ?? []);
        if ($v && ($p['format'] === 'video' || ($motion && (int)$p['category_id'] === (int)$motion['id']))) $videos[] = [$p, $v];
        if (count($videos) >= 8) break;
    }
    public_render('portfolio', compact('projects', 'items', 'counts', 'motion', 'videos'), [
        'page' => 'portfolio',
        'title' => 'Portfólio — Conecta',
        'description' => setting('projects_text'),
    ]);
}

function page_motion_alias(): void
{
    $c = category_by_layout('motion');
    $c ? redirect('/portfolio/' . $c['slug'], 301) : redirect('/portfolio');
}

function page_category(string $slug): void
{
    $cat = category_by_slug($slug);
    if (!$cat) public_not_found();
    $projects = projects_query(['category_id' => (int)$cat['id']]);
    $items = project_items_map($projects);
    $layout = array_key_exists($cat['layout'], category_layouts()) ? $cat['layout'] : 'padrao';
    $cover = media_get((int)$cat['cover_id']);
    public_render('category', compact('cat', 'projects', 'items', 'layout', 'cover'), [
        'page' => 'portfolio',
        'theme' => $layout === 'motion' ? 'dark' : 'light',
        'title' => $cat['name'] . ($cat['subtitle'] ? ' — ' . $cat['subtitle'] : '') . ' | Conecta',
        'description' => (string)$cat['description'],
        'image' => $cover ? host_url(media_src($cover, 1600)) : '',
    ]);
}

function page_project(string $slug): void
{
    $p = project_load($slug, admin_viewing());
    if (!$p) public_not_found();
    $items = project_items((int)$p['id']);
    $cover = project_cover($p, $items);
    $next = null;
    $list = projects_query(['category_id' => (int)$p['category_id']]);
    if (count($list) < 2) $list = projects_query();
    foreach ($list as $i => $row) {
        if ((int)$row['id'] === (int)$p['id']) {
            $next = $list[$i + 1] ?? ($list[0]['id'] != $p['id'] ? $list[0] : null);
            break;
        }
    }
    if (!$next && $list && (int)$list[0]['id'] !== (int)$p['id']) $next = $list[0];
    $nextItems = $next ? project_items((int)$next['id']) : [];
    $client = project_client($p);
    public_render('project', compact('p', 'items', 'cover', 'next', 'nextItems', 'client'), [
        'page' => 'portfolio',
        'theme' => ($p['category_layout'] === 'motion' || $p['format'] === 'video') ? 'dark' : 'light',
        'title' => $p['title'] . ($client ? ' — ' . $client : '') . ' | Conecta',
        'description' => $p['summary'] ?: str_limit($p['body'], 160),
        'image' => $cover ? host_url(media_src($cover, 1600)) : '',
        'noindex' => $p['status'] !== 'published',
    ]);
}

function page_services(): void
{
    public_render('services', ['services' => services_active()], [
        'page' => 'servicos',
        'title' => 'Serviços — Conecta',
        'description' => plain_headline(setting('solutions_headline')) . ' ' . setting('solutions_text'),
    ]);
}

function page_about(): void
{
    public_render('about', ['cats' => categories()], [
        'page' => 'sobre',
        'title' => 'Sobre a Conecta',
        'description' => setting('about_intro'),
    ]);
}

function contact_token(): string
{
    $ts = time();
    return $ts . '.' . substr(hash_hmac('sha256', (string)$ts, setting('app_secret') ?: 'conecta'), 0, 20);
}

function contact_token_ok(string $t): bool
{
    [$ts, $sig] = array_pad(explode('.', $t, 2), 2, '');
    if (!ctype_digit($ts)) return false;
    $age = time() - (int)$ts;
    if ($age < 3 || $age > 86400) return false;
    return hash_equals(substr(hash_hmac('sha256', $ts, setting('app_secret') ?: 'conecta'), 0, 20), $sig);
}

function page_contact(): void
{
    $errors = [];
    $old = ['name' => '', 'company' => '', 'email' => '', 'phone' => '', 'service' => get('servico'), 'message' => '', 'origin' => get('origem')];
    if (is_post()) {
        foreach (array_keys($old) as $k) $old[$k] = mb_substr(post($k), 0, $k === 'message' ? 5000 : 200);
        $spam = post('website') !== '' || !contact_token_ok(post('t'));
        $recent = (int)val('SELECT COUNT(*) FROM requests WHERE ip = ? AND created_at > ?', [client_ip(), date('Y-m-d H:i:s', time() - 3600)]);
        if ($old['name'] === '') $errors['name'] = 'Informe seu nome.';
        if ($old['email'] === '' && $old['phone'] === '') $errors['email'] = 'Informe um e-mail ou WhatsApp para retorno.';
        if ($old['email'] !== '' && !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Confira o e-mail informado.';
        if ($old['message'] === '') $errors['message'] = 'Conte um pouco sobre o projeto.';
        if (post('consent') !== '1') $errors['consent'] = 'Autorize o contato para enviarmos a resposta.';
        if ($recent >= 6) $errors['form'] = 'Recebemos várias mensagens deste endereço. Tente novamente mais tarde ou fale pelo WhatsApp.';
        if (!$errors) {
            if (!$spam) {
                $id = insert('requests', $old + [
                    'status' => 'nova',
                    'ip' => client_ip(),
                    'user_agent' => mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250),
                    'created_at' => now(),
                ]);
                contact_notify($id, $old);
            }
            redirect('/contato?enviado=1');
        }
    }
    public_render('contact', [
        'errors' => $errors,
        'old' => $old,
        'sent' => get('enviado') === '1',
        'services' => services_active(),
        'token' => contact_token(),
    ], ['page' => 'contato', 'title' => 'Contato — Conecta', 'description' => setting('contact_text')]);
}

function contact_notify(int $id, array $d): void
{
    $to = setting('notify_email') ?: setting('email');
    if (!$to || !filter_var($to, FILTER_VALIDATE_EMAIL) || !function_exists('mail')) return;
    $host = preg_replace('/^www\./', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
    $host = preg_replace('/:\d+$/', '', $host);
    $subject = '=?UTF-8?B?' . base64_encode('Nova solicitação comercial — ' . $d['name']) . '?=';
    $body = "Nova solicitação recebida pelo site.\n\n"
        . 'Nome: ' . $d['name'] . "\nEmpresa: " . $d['company'] . "\nE-mail: " . $d['email'] . "\nWhatsApp: " . $d['phone']
        . "\nInteresse: " . $d['service'] . "\n\nMensagem:\n" . $d['message'] . "\n\nVer no painel: " . abs_url('admin/solicitacoes/' . $id) . "\n";
    $headers = "From: Conecta <nao-responda@{$host}>\r\nContent-Type: text/plain; charset=UTF-8\r\n";
    if ($d['email'] && filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $headers .= 'Reply-To: ' . $d['email'] . "\r\n";
    @mail($to, $subject, $body, $headers);
}

function page_personal(string $token): void
{
    $pf = one('SELECT * FROM portfolios WHERE token = ?', [$token]);
    $valid = $pf && (int)$pf['active'] === 1 && (!$pf['expires_at'] || $pf['expires_at'] >= date('Y-m-d'));
    $projects = [];
    if ($valid) {
        $projects = all("SELECT p.*, c.name AS category_name, c.slug AS category_slug, c.layout AS category_layout, cl.name AS client_ref
                         FROM portfolio_projects pp JOIN projects p ON p.id = pp.project_id
                         LEFT JOIN categories c ON c.id = p.category_id LEFT JOIN clients cl ON cl.id = p.client_id
                         WHERE pp.portfolio_id = ? AND p.status = 'published' ORDER BY pp.sort, p.id", [(int)$pf['id']]);
        if (!admin_viewing()) {
            q('UPDATE portfolios SET views = views + 1, last_viewed_at = ? WHERE id = ?', [now(), (int)$pf['id']]);
        }
    }
    $items = project_items_map($projects);
    public_render('personal', compact('pf', 'valid', 'projects', 'items'), [
        'page' => 'personal',
        'title' => $valid ? ('Seleção de projetos' . ($pf['recipient'] ? ' para ' . $pf['recipient'] : '') . ' — Conecta') : 'Seleção indisponível — Conecta',
        'description' => $valid ? str_limit((string)$pf['message'], 160) : '',
        'noindex' => true,
    ]);
}

function page_sitemap(): void
{
    header('Content-Type: application/xml; charset=utf-8');
    $urls = ['', 'portfolio', 'servicos', 'sobre', 'contato'];
    foreach (categories() as $c) $urls[] = 'portfolio/' . $c['slug'];
    foreach (projects_query() as $p) $urls[] = 'projeto/' . $p['slug'];
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach ($urls as $u) echo '<url><loc>' . e(abs_url($u)) . '</loc></url>';
    echo '</urlset>';
}

function page_robots(): void
{
    header('Content-Type: text/plain; charset=utf-8');
    echo "User-agent: *\nDisallow: /admin\nDisallow: /p/\nSitemap: " . abs_url('sitemap.xml') . "\n";
}
