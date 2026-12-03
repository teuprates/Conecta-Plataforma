<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('sqlite:' . DB_FILE, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA busy_timeout = 8000');
        db_migrate($pdo);
    }
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function one(string $sql, array $params = []): ?array
{
    $r = q($sql, $params)->fetch();
    return $r === false ? null : $r;
}

function all(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function val(string $sql, array $params = [])
{
    $r = q($sql, $params)->fetchColumn();
    return $r === false ? null : $r;
}

function insert(string $table, array $data): int
{
    $cols = array_keys($data);
    $sql = 'INSERT INTO ' . $table . ' (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')';
    q($sql, array_values($data));
    return (int)db()->lastInsertId();
}

function update(string $table, array $data, int $id): void
{
    if (!$data) return;
    $set = implode(',', array_map(fn($c) => $c . ' = ?', array_keys($data)));
    $params = array_values($data);
    $params[] = $id;
    q('UPDATE ' . $table . ' SET ' . $set . ' WHERE id = ?', $params);
}

function app_installed(): bool
{
    static $ok = null;
    if ($ok !== null) return $ok;
    if (!is_file(DB_FILE)) return $ok = false;
    try {
        $ok = (int)val('SELECT COUNT(*) FROM users') > 0;
    } catch (Throwable $e) {
        $ok = false;
    }
    return $ok;
}

function db_migrate(PDO $pdo): void
{
    $v = (int)$pdo->query('PRAGMA user_version')->fetchColumn();
    if ($v >= 1) return;

    $pdo->exec(<<<SQL
CREATE TABLE IF NOT EXISTS settings (k TEXT PRIMARY KEY, v TEXT);
CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  email TEXT NOT NULL UNIQUE COLLATE NOCASE,
  password_hash TEXT NOT NULL,
  created_at TEXT NOT NULL,
  last_login_at TEXT
);
CREATE TABLE IF NOT EXISTS login_attempts (id INTEGER PRIMARY KEY AUTOINCREMENT, ip TEXT, at INTEGER);
CREATE TABLE IF NOT EXISTS media (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  kind TEXT NOT NULL,
  role TEXT NOT NULL DEFAULT 'library',
  path TEXT NOT NULL,
  original_name TEXT,
  mime TEXT,
  size INTEGER DEFAULT 0,
  width INTEGER,
  height INTEGER,
  duration REAL,
  poster_id INTEGER,
  variants TEXT,
  alt TEXT,
  created_at TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS media_kind ON media(kind, role);
CREATE TABLE IF NOT EXISTS categories (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  subtitle TEXT,
  slug TEXT NOT NULL UNIQUE,
  description TEXT,
  layout TEXT NOT NULL DEFAULT 'padrao',
  cover_id INTEGER,
  sort INTEGER DEFAULT 0,
  active INTEGER DEFAULT 1
);
CREATE TABLE IF NOT EXISTS clients (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  logo_id INTEGER,
  website TEXT,
  authorized INTEGER DEFAULT 0,
  active INTEGER DEFAULT 1,
  sort INTEGER DEFAULT 0,
  created_at TEXT
);
CREATE TABLE IF NOT EXISTS services (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  title TEXT NOT NULL,
  summary TEXT,
  details TEXT,
  category_id INTEGER,
  sort INTEGER DEFAULT 0,
  active INTEGER DEFAULT 1
);
CREATE TABLE IF NOT EXISTS projects (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  title TEXT NOT NULL,
  slug TEXT NOT NULL UNIQUE,
  format TEXT NOT NULL DEFAULT 'multimidia',
  category_id INTEGER,
  client_id INTEGER,
  client_name TEXT,
  year TEXT,
  production_type TEXT,
  summary TEXT,
  body TEXT,
  challenge TEXT,
  solution TEXT,
  results TEXT,
  metrics TEXT,
  palette TEXT,
  typography TEXT,
  services TEXT,
  credits TEXT,
  cover_id INTEGER,
  status TEXT NOT NULL DEFAULT 'draft',
  featured INTEGER DEFAULT 0,
  sort INTEGER DEFAULT 0,
  published_at TEXT,
  created_at TEXT NOT NULL,
  updated_at TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS projects_pub ON projects(status, category_id);
CREATE TABLE IF NOT EXISTS project_media (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  project_id INTEGER NOT NULL REFERENCES projects(id) ON DELETE CASCADE,
  media_id INTEGER NOT NULL REFERENCES media(id) ON DELETE CASCADE,
  caption TEXT,
  sort INTEGER DEFAULT 0
);
CREATE INDEX IF NOT EXISTS pm_project ON project_media(project_id, sort);
CREATE TABLE IF NOT EXISTS portfolios (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  title TEXT NOT NULL,
  recipient TEXT,
  message TEXT,
  token TEXT NOT NULL UNIQUE,
  expires_at TEXT,
  active INTEGER DEFAULT 1,
  views INTEGER DEFAULT 0,
  last_viewed_at TEXT,
  created_at TEXT NOT NULL,
  updated_at TEXT
);
CREATE TABLE IF NOT EXISTS portfolio_projects (
  portfolio_id INTEGER NOT NULL REFERENCES portfolios(id) ON DELETE CASCADE,
  project_id INTEGER NOT NULL REFERENCES projects(id) ON DELETE CASCADE,
  sort INTEGER DEFAULT 0,
  PRIMARY KEY (portfolio_id, project_id)
);
CREATE TABLE IF NOT EXISTS requests (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT,
  company TEXT,
  email TEXT,
  phone TEXT,
  service TEXT,
  message TEXT,
  origin TEXT,
  status TEXT NOT NULL DEFAULT 'nova',
  notes TEXT,
  ip TEXT,
  user_agent TEXT,
  created_at TEXT NOT NULL,
  updated_at TEXT
);
CREATE INDEX IF NOT EXISTS requests_status ON requests(status, created_at);
PRAGMA user_version = 1;
SQL);
}

/** Conteúdo inicial: categorias, serviços e textos da direção criativa oficial. */
function db_seed(): void
{
    if ((int)val('SELECT COUNT(*) FROM categories') === 0) {
        $cats = [
            ['Conecta Motion', 'Produção Audiovisual', 'motion', 'Vídeos comerciais, campanhas, Reels, produções institucionais e outros trabalhos audiovisuais.', 'motion'],
            ['Conecta Social', 'Social Media', 'social', 'Estratégias, campanhas, publicações estáticas e carrosséis.', 'social'],
            ['Conecta Studio', 'Fotografia e Direção de Arte', 'studio', 'Fotografia comercial, produção criativa e direção de arte.', 'studio'],
            ['Conecta Branding', 'Identidade Visual', 'branding', 'Identidade visual, redesign, logomarcas, vetorização e manuais de marca.', 'branding'],
            ['Conecta Performance', 'Marketing e Performance', 'performance', 'Estratégias de marketing, tráfego pago, campanhas e estudos de caso.', 'performance'],
        ];
        foreach ($cats as $i => [$name, $sub, $slug, $desc, $layout]) {
            insert('categories', ['name' => $name, 'subtitle' => $sub, 'slug' => $slug, 'description' => $desc, 'layout' => $layout, 'sort' => $i, 'active' => 1]);
        }
    }
    if ((int)val('SELECT COUNT(*) FROM services') === 0) {
        $byLayout = [];
        foreach (all('SELECT id, layout FROM categories') as $c) $byLayout[$c['layout']] = (int)$c['id'];
        $svc = [
            ['Produção audiovisual', 'Vídeos comerciais, campanhas, Reels e produções institucionais, do roteiro à finalização.', "Vídeos comerciais\nCampanhas\nReels e conteúdo vertical\nProduções institucionais", 'motion'],
            ['Social media', 'Estratégia e criação de conteúdo para marcas que querem presença relevante nas redes.', "Estratégia de conteúdo\nCampanhas\nPublicações estáticas\nCarrosséis", 'social'],
            ['Fotografia e direção de arte', 'Fotografia comercial e produção criativa com direção de arte em cada detalhe.', "Fotografia comercial\nProdução criativa\nDireção de arte", 'studio'],
            ['Branding e identidade visual', 'Marcas construídas com estratégia: da logomarca ao manual completo.', "Identidade visual\nRedesign\nLogomarcas e vetorização\nManuais de marca", 'branding'],
            ['Performance e tráfego pago', 'Estratégias de marketing e campanhas de mídia paga orientadas por dados.', "Estratégia de marketing\nTráfego pago\nCampanhas\nEstudos de caso", 'performance'],
        ];
        foreach ($svc as $i => [$t, $s, $d, $layout]) {
            insert('services', ['title' => $t, 'summary' => $s, 'details' => $d, 'category_id' => $byLayout[$layout] ?? null, 'sort' => $i, 'active' => 1]);
        }
    }
    if (setting('app_secret') === '') {
        settings_save(['app_secret' => bin2hex(random_bytes(32))]);
    }
}
