<?php
declare(strict_types=1);

/* ---------- Configurações do site ---------- */

function settings_defaults(): array
{
    return [
        'site_name' => 'Conecta — Agência de Marketing',
        'seo_title' => 'Conecta — Agência de Marketing',
        'seo_description' => 'Estratégia, criatividade e performance. Desenvolvemos experiências que fortalecem marcas, conectam pessoas e transformam negócios.',
        'share_image_id' => '',
        'hero_headline' => 'Criando conexões *que vão além do digital.*',
        'hero_text' => 'Estratégia, criatividade e performance. Desenvolvemos experiências que fortalecem marcas, conectam pessoas e transformam negócios.',
        'hero_cta_primary' => 'Explore nosso portfólio',
        'hero_cta_secondary' => 'Vamos criar juntos',
        'hero_video_id' => '',
        'showreel_video_id' => '',
        'showreel_poster_id' => '',
        'showreel_headline' => 'A criatividade *em movimento.*',
        'showreel_text' => 'Estratégia. Criação. Movimento.',
        'projects_headline' => 'Ideias que ganham forma. *Marcas que ganham vida.*',
        'projects_text' => 'Conheça os projetos que traduzem nossa maneira de pensar, criar e conectar.',
        'solutions_headline' => 'Tudo o que sua marca precisa *para ir além.*',
        'solutions_text' => 'Estratégia, criação e performance integradas em uma única agência.',
        'clients_headline' => 'Marcas que *caminham com a gente.*',
        'institutional_headline' => 'Mais do que marketing. *Conexões que geram valor.*',
        'institutional_text' => "Acreditamos que marcas relevantes nascem de conexões bem construídas: entre estratégia e criatividade, entre negócios e pessoas, entre o digital e o mundo real.\n\nPor isso, cada projeto da Conecta começa pelo entendimento e termina em presença: uma marca mais forte, mais clara e mais próxima de quem importa.",
        'pillars' => "Estratégia | Cada projeto começa pelo entendimento do negócio, do público e do objetivo.\nCriatividade | Ideias com propósito, executadas com cuidado em cada detalhe.\nPerformance | Acompanhamento contínuo para transformar presença em resultado.",
        'cta_kicker' => 'Vamos construir essa conexão?',
        'cta_headline' => 'O próximo grande projeto *pode ser o seu.*',
        'cta_text' => 'Vamos transformar o potencial da sua marca em uma presença digital relevante, estratégica e impossível de ignorar.',
        'cta_button' => 'Conecte-se com a gente',
        'about_headline' => 'Mais do que marketing. *Conexões que geram valor.*',
        'about_intro' => 'A Conecta é uma agência de marketing que une estratégia, criatividade e performance para fortalecer marcas, conectar pessoas e transformar negócios.',
        'about_body' => "Trabalhamos de forma integrada: o mesmo time pensa a estratégia, cria a comunicação, produz o conteúdo e acompanha os resultados. Isso dá coerência à marca em todos os pontos de contato — do feed ao vídeo, da identidade visual à campanha.\n\nNosso compromisso é com marcas que querem ir além: presença consistente, comunicação com personalidade e decisões orientadas por dados.",
        'process' => "Entender | Imersão no negócio, no público e nos objetivos da marca.\nPlanejar | Estratégia clara, com prioridades, canais e metas.\nCriar | Conceito, design, conteúdo e produção audiovisual.\nEvoluir | Acompanhamento, análise e ajustes contínuos.",
        'contact_headline' => 'Vamos criar *juntos.*',
        'contact_text' => 'Conte um pouco sobre a sua marca e o seu momento. Respondemos com os próximos passos.',
        'whatsapp' => '',
        'whatsapp_message' => 'Olá! Vim pelo site da Conecta e gostaria de conversar sobre um projeto.',
        'email' => '',
        'instagram' => '',
        'linkedin' => '',
        'behance' => '',
        'youtube' => '',
        'tiktok' => '',
        'city' => '',
        'notify_email' => '',
        'motion_types' => "Comerciais\nCampanhas\nReels\nInstitucionais\nOutros",
        'max_upload_mb' => '2048',
        'footer_text' => 'Criando conexões que vão além do digital.',
        'section_clients' => '1',
        'app_secret' => '',
    ];
}

function settings_all(bool $reload = false): array
{
    static $cache = null;
    if ($cache === null || $reload) {
        $cache = settings_defaults();
        try {
            foreach (all('SELECT k, v FROM settings') as $r) $cache[$r['k']] = (string)$r['v'];
        } catch (Throwable $e) {
            // banco ainda não criado
        }
    }
    return $cache;
}

function setting(string $k): string
{
    return (string)(settings_all()[$k] ?? '');
}

function settings_save(array $data): void
{
    $st = db()->prepare('INSERT INTO settings (k, v) VALUES (?, ?) ON CONFLICT(k) DO UPDATE SET v = excluded.v');
    foreach ($data as $k => $v) $st->execute([$k, (string)$v]);
    settings_all(true);
}

/* ---------- Vocabulário ---------- */

function project_formats(): array
{
    return [
        'video' => ['Vídeo', 'Comercial, Reels, institucional ou campanha em vídeo.'],
        'estatico' => ['Publicação estática', 'Posts e peças únicas para redes sociais.'],
        'carrossel' => ['Carrossel', 'Sequência de lâminas navegável por gestos.'],
        'galeria' => ['Galeria fotográfica', 'Ensaio, fotografia comercial ou produção de estúdio.'],
        'identidade' => ['Identidade visual', 'Logomarca, paleta, aplicações e manual de marca.'],
        'campanha' => ['Campanha', 'Conceito com peças, vídeos e resultados.'],
        'multimidia' => ['Projeto multimídia', 'Combinação livre de vídeos, imagens e textos.'],
    ];
}

function format_label(?string $f): string
{
    return project_formats()[$f ?? ''][0] ?? 'Projeto';
}

/** Categoria sugerida para cada formato ao criar um projeto. */
function format_default_layout(string $f): string
{
    return ['video' => 'motion', 'estatico' => 'social', 'carrossel' => 'social', 'galeria' => 'studio', 'identidade' => 'branding', 'campanha' => 'performance'][$f] ?? '';
}

function category_layouts(): array
{
    return [
        'motion' => 'Audiovisual — galeria de vídeos verticais e horizontais',
        'social' => 'Social — publicações e carrosséis com gestos',
        'studio' => 'Studio — séries fotográficas com ampliação',
        'branding' => 'Branding — apresentação editorial de marcas',
        'performance' => 'Performance — estudos de caso',
        'padrao' => 'Padrão — grade editorial',
    ];
}

function request_statuses(): array
{
    return ['nova' => 'Nova', 'andamento' => 'Em andamento', 'respondida' => 'Respondida', 'arquivada' => 'Arquivada'];
}

function motion_types(): array
{
    return lines(setting('motion_types'));
}

/* ---------- Categorias, serviços, clientes ---------- */

function categories(bool $onlyActive = true): array
{
    static $cache = [];
    $k = $onlyActive ? 1 : 0;
    if (!isset($cache[$k])) {
        $cache[$k] = all('SELECT * FROM categories' . ($onlyActive ? ' WHERE active = 1' : '') . ' ORDER BY sort, id');
    }
    return $cache[$k];
}

function category_by_id(?int $id): ?array
{
    foreach (categories(false) as $c) if ((int)$c['id'] === (int)$id) return $c;
    return null;
}

function category_by_slug(string $slug): ?array
{
    foreach (categories(true) as $c) if ($c['slug'] === $slug) return $c;
    return null;
}

function category_by_layout(string $layout): ?array
{
    foreach (categories(true) as $c) if ($c['layout'] === $layout) return $c;
    return null;
}

function category_url(array $c): string
{
    return url('portfolio/' . $c['slug']);
}

function services_active(): array
{
    return all('SELECT s.*, c.slug AS category_slug, c.name AS category_name FROM services s LEFT JOIN categories c ON c.id = s.category_id AND c.active = 1 WHERE s.active = 1 ORDER BY s.sort, s.id');
}

function clients_public(): array
{
    return all('SELECT * FROM clients WHERE active = 1 AND authorized = 1 AND logo_id IS NOT NULL ORDER BY sort, id');
}

/* ---------- Projetos ---------- */

function projects_query(array $o = []): array
{
    $where = ["p.status = 'published'"];
    $params = [];
    if (!empty($o['category_id'])) { $where[] = 'p.category_id = ?'; $params[] = (int)$o['category_id']; }
    if (!empty($o['featured'])) { $where[] = 'p.featured = 1'; }
    if (!empty($o['formats'])) {
        $where[] = 'p.format IN (' . implode(',', array_fill(0, count($o['formats']), '?')) . ')';
        array_push($params, ...$o['formats']);
    }
    if (!empty($o['exclude'])) { $where[] = 'p.id <> ?'; $params[] = (int)$o['exclude']; }
    $sql = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug, c.layout AS category_layout, cl.name AS client_ref
            FROM projects p
            LEFT JOIN categories c ON c.id = p.category_id
            LEFT JOIN clients cl ON cl.id = p.client_id
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY p.featured DESC, p.sort ASC, COALESCE(p.published_at, p.created_at) DESC, p.id DESC';
    if (!empty($o['limit'])) $sql .= ' LIMIT ' . (int)$o['limit'];
    return all($sql, $params);
}

function project_load(string $slug, bool $allowDraft = false): ?array
{
    $p = one('SELECT p.*, c.name AS category_name, c.slug AS category_slug, c.layout AS category_layout, cl.name AS client_ref
              FROM projects p LEFT JOIN categories c ON c.id = p.category_id LEFT JOIN clients cl ON cl.id = p.client_id
              WHERE p.slug = ?', [$slug]);
    if (!$p) return null;
    if ($p['status'] !== 'published' && !$allowDraft) return null;
    return $p;
}

function project_client(array $p): string
{
    return trim((string)($p['client_ref'] ?: $p['client_name']));
}

function project_url(array $p): string
{
    return url('projeto/' . $p['slug']);
}

/** Itens de mídia do projeto, já com a mídia carregada. */
function project_items(int $projectId): array
{
    $rows = all('SELECT pm.id AS item_id, pm.caption, pm.sort, m.* FROM project_media pm JOIN media m ON m.id = pm.media_id WHERE pm.project_id = ? ORDER BY pm.sort, pm.id', [$projectId]);
    return $rows;
}

/** Mídias de vários projetos de uma vez (evita N consultas nas listagens). */
function project_items_map(array $projects): array
{
    $ids = array_map(fn($p) => (int)$p['id'], $projects);
    if (!$ids) return [];
    $rows = all('SELECT pm.project_id, pm.caption, m.* FROM project_media pm JOIN media m ON m.id = pm.media_id WHERE pm.project_id IN (' . implode(',', $ids) . ') ORDER BY pm.sort, pm.id');
    $map = [];
    foreach ($rows as $r) $map[(int)$r['project_id']][] = $r;
    return $map;
}

function project_cover(array $p, array $items = []): ?array
{
    if ($p['cover_id'] && ($m = media_get((int)$p['cover_id']))) return $m;
    foreach ($items as $it) if ($it['kind'] === 'image') return $it;
    foreach ($items as $it) if ($it['kind'] === 'video' && $it['poster_id']) return media_get((int)$it['poster_id']);
    return null;
}

function project_video(array $items): ?array
{
    foreach ($items as $it) if ($it['kind'] === 'video') return $it;
    return null;
}

function project_json_list(?string $json): array
{
    $d = json_decode((string)$json, true);
    return is_array($d) ? $d : [];
}

function unique_slug(string $table, string $base, int $ignoreId = 0): string
{
    $slug = slugify($base);
    $try = $slug;
    $i = 2;
    while ((int)val("SELECT COUNT(*) FROM $table WHERE slug = ? AND id <> ?", [$try, $ignoreId]) > 0) {
        $try = $slug . '-' . $i++;
    }
    return $try;
}

/* ---------- Contadores para o painel ---------- */

function new_requests_count(): int
{
    return (int)val("SELECT COUNT(*) FROM requests WHERE status = 'nova'");
}
