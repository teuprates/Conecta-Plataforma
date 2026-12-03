<?php
declare(strict_types=1);

/* ---------- Saída segura ---------- */

function e($v): string
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Título com pesos contrastantes: trechos entre *asteriscos* ficam em peso leve. */
function rich_headline(?string $s): string
{
    $out = e($s ?? '');
    return preg_replace('/\*(.+?)\*/u', '<span class="lt">$1</span>', $out) ?? $out;
}

function plain_headline(?string $s): string
{
    return trim(str_replace('*', '', (string)$s));
}

/** Parágrafos a partir de texto com linhas em branco. */
function paragraphs(?string $s, string $class = ''): string
{
    $s = trim((string)$s);
    if ($s === '') return '';
    $parts = preg_split('/\R{2,}/u', $s) ?: [];
    $c = $class ? ' class="' . e($class) . '"' : '';
    $html = '';
    foreach ($parts as $p) {
        $html .= '<p' . $c . '>' . nl2br(e(trim($p)), false) . '</p>';
    }
    return $html;
}

function lines(?string $s): array
{
    return array_values(array_filter(array_map('trim', preg_split('/\R/u', (string)$s) ?: []), fn($l) => $l !== ''));
}

/** "Título | texto" por linha → [[título, texto], ...] */
function pairs(?string $s): array
{
    $out = [];
    foreach (lines($s) as $l) {
        $p = array_map('trim', explode('|', $l, 2));
        $out[] = [$p[0], $p[1] ?? ''];
    }
    return $out;
}

function str_limit(?string $s, int $n): string
{
    $s = trim(preg_replace('/\s+/u', ' ', (string)$s) ?? '');
    return mb_strlen($s) > $n ? rtrim(mb_substr($s, 0, $n - 1)) . '…' : $s;
}

function slugify(string $s): string
{
    $map = ['á'=>'a','à'=>'a','â'=>'a','ã'=>'a','ä'=>'a','å'=>'a','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','í'=>'i','ì'=>'i','î'=>'i','ï'=>'i',
        'ó'=>'o','ò'=>'o','ô'=>'o','õ'=>'o','ö'=>'o','ú'=>'u','ù'=>'u','û'=>'u','ü'=>'u','ç'=>'c','ñ'=>'n','ý'=>'y','ÿ'=>'y','œ'=>'oe','æ'=>'ae','ß'=>'ss'];
    $s = mb_strtolower(trim($s));
    $s = strtr($s, $map);
    $s = preg_replace('/[^a-z0-9]+/', '-', $s) ?? '';
    $s = trim($s, '-');
    return $s !== '' ? substr($s, 0, 80) : 'item';
}

function fmt_bytes(int|float|null $b): string
{
    $b = (float)$b;
    $u = ['B', 'KB', 'MB', 'GB', 'TB'];
    $i = 0;
    while ($b >= 1024 && $i < count($u) - 1) { $b /= 1024; $i++; }
    return number_format($b, $i > 1 ? 1 : 0, ',', '.') . ' ' . $u[$i];
}

function fmt_duration(int|float|null $s): string
{
    $s = (int)round((float)$s);
    if ($s <= 0) return '';
    $h = intdiv($s, 3600); $m = intdiv($s % 3600, 60); $sec = $s % 60;
    return $h > 0 ? sprintf('%d:%02d:%02d', $h, $m, $sec) : sprintf('%d:%02d', $m, $sec);
}

function fmt_date(?string $d, bool $time = false): string
{
    if (!$d) return '';
    $ts = strtotime($d);
    if (!$ts) return '';
    return date($time ? 'd/m/Y H:i' : 'd/m/Y', $ts);
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

/* ---------- URLs e requisição ---------- */

function base_path(): string
{
    static $b = null;
    if ($b === null) {
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        $b = rtrim($dir === '.' ? '' : $dir, '/');
    }
    return $b;
}

function url(string $p = ''): string
{
    return base_path() . '/' . ltrim($p, '/');
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'
        || (string)($_SERVER['SERVER_PORT'] ?? '') === '443';
}

function host_url(string $u): string
{
    if (preg_match('#^https?://#i', $u)) return $u;
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $host = preg_replace('/[^a-zA-Z0-9.\-:\[\]]/', '', $host) ?: 'localhost';
    return (is_https() ? 'https' : 'http') . '://' . $host . $u;
}

function abs_url(string $p = ''): string
{
    return host_url(url($p));
}

function asset(string $p): string
{
    $f = ROOT_DIR . '/assets/' . $p;
    // Na Vercel a data dos arquivos não muda a cada publicação; o identificador do deploy renova o cache.
    $deploy = env_value('VERCEL_DEPLOYMENT_ID') ?: env_value('VERCEL_GIT_COMMIT_SHA');
    $v = $deploy !== '' ? substr($deploy, -12) : (is_file($f) ? (string)filemtime($f) : APP_VERSION);
    return url('assets/' . $p) . '?v=' . $v;
}

function request_path(): string
{
    $p = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    $b = base_path();
    if ($b !== '' && str_starts_with($p, $b)) {
        $p = substr($p, strlen($b));
    }
    if ($p === '' || $p === '/index.php') $p = '/';
    if (str_starts_with($p, '/index.php/')) $p = substr($p, 10);
    if ($p !== '/') $p = rtrim($p, '/');
    return $p === '' ? '/' : $p;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function is_api_request(): bool
{
    return str_contains(request_path(), '/api/');
}

function post(string $k, $default = '')
{
    $v = $_POST[$k] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function get(string $k, $default = '')
{
    $v = $_GET[$k] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function redirect(string $to, int $code = 302): void
{
    if (!preg_match('#^https?://#', $to)) $to = url($to);
    header('Location: ' . $to, true, $code);
    exit;
}

function json_out($data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function json_in(): array
{
    $raw = file_get_contents('php://input');
    $d = json_decode($raw ?: '[]', true);
    return is_array($d) ? $d : [];
}

function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function send_security_headers(): void
{
    if (headers_sent()) return;
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Frame-Options: SAMEORIGIN');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}

function abort(int $code = 404): void
{
    http_response_code($code);
    if (function_exists('public_not_found') && $code === 404) {
        public_not_found();
    } else {
        echo $code === 403 ? 'Acesso negado.' : 'Página não encontrada.';
    }
    exit;
}

/* ---------- Templates ---------- */

function view(string $name, array $vars = []): string
{
    extract($vars, EXTR_SKIP);
    ob_start();
    include APP_DIR . '/views/' . $name . '.php';
    return (string)ob_get_clean();
}

/* ---------- Sessão, mensagens e CSRF ---------- */

function session_boot(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $life = 60 * 60 * 24 * 30;
    if (db_is_pg()) {
        // Sem disco permanente: sessões gravadas no banco
        session_set_save_handler(new DbSessionHandler($life), true);
    } else {
        $dir = STORAGE_DIR . '/sessions';
        if (is_dir($dir) && is_writable($dir)) {
            session_save_path($dir);
        }
    }
    ini_set('session.gc_maxlifetime', (string)$life);
    ini_set('session.use_strict_mode', '1');
    session_name('conecta_admin');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => base_path() ?: '/',
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

final class DbSessionHandler implements SessionHandlerInterface
{
    public function __construct(private int $life) {}

    public function open(string $path, string $name): bool { return true; }

    public function close(): bool { return true; }

    public function read(string $id): string|false
    {
        $r = one('SELECT data FROM sessions WHERE id = ? AND at > ?', [$id, time() - $this->life]);
        return $r ? (string)$r['data'] : '';
    }

    public function write(string $id, string $data): bool
    {
        q('INSERT INTO sessions (id, data, at) VALUES (?, ?, ?) ON CONFLICT (id) DO UPDATE SET data = excluded.data, at = excluded.at', [$id, $data, time()]);
        return true;
    }

    public function destroy(string $id): bool
    {
        q('DELETE FROM sessions WHERE id = ?', [$id]);
        return true;
    }

    public function gc(int $max_lifetime): int|false
    {
        return q('DELETE FROM sessions WHERE at < ?', [time() - max($max_lifetime, $this->life)])->rowCount();
    }
}

function flash(string $type, string $msg): void
{
    session_boot();
    $_SESSION['_flash'][] = [$type, $msg];
}

function flashes(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) return [];
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $f;
}

function csrf_token(): string
{
    session_boot();
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        if (is_api_request()) json_out(['error' => 'Sessão expirada. Recarregue a página.'], 419);
        http_response_code(419);
        exit('Sessão expirada. Volte e recarregue a página.');
    }
}

/* ---------- Diversos ---------- */

function whatsapp_digits(?string $n): string
{
    $d = preg_replace('/\D+/', '', (string)$n) ?? '';
    if ($d !== '' && strlen($d) <= 11) $d = '55' . ltrim($d, '0'); // número brasileiro sem DDI
    return $d;
}

function whatsapp_link(?string $number, string $text = ''): string
{
    $d = whatsapp_digits($number);
    $base = $d !== '' ? 'https://wa.me/' . $d : 'https://wa.me/';
    return $base . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}

function format_phone(?string $n): string
{
    $d = preg_replace('/\D+/', '', (string)$n) ?? '';
    if (str_starts_with($d, '55') && strlen($d) >= 12) $d = substr($d, 2);
    if (strlen($d) === 11) return sprintf('(%s) %s-%s', substr($d, 0, 2), substr($d, 2, 5), substr($d, 7));
    if (strlen($d) === 10) return sprintf('(%s) %s-%s', substr($d, 0, 2), substr($d, 2, 4), substr($d, 6));
    return (string)$n;
}

function safe_url(?string $u): string
{
    $u = trim((string)$u);
    if ($u === '') return '';
    if (!preg_match('#^https?://#i', $u)) $u = 'https://' . ltrim($u, '/');
    return filter_var($u, FILTER_VALIDATE_URL) ? $u : '';
}

function ini_bytes(string $v): int
{
    $v = trim($v);
    if ($v === '' || $v === '-1') return PHP_INT_MAX;
    $n = (float)$v;
    switch (strtolower(substr($v, -1))) {
        case 'g': $n *= 1024;
        // no break
        case 'm': $n *= 1024;
        // no break
        case 'k': $n *= 1024;
    }
    return (int)$n;
}

function icon(string $name, int $size = 18): string
{
    static $paths = [
        'grid' => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/>',
        'folder' => '<path d="M3 6.5h6l2 2.5h10v9.5H3z"/>',
        'film' => '<rect x="3" y="4" width="18" height="16"/><path d="M7 4v16M17 4v16M3 9h4M3 15h4M17 9h4M17 15h4"/>',
        'image' => '<rect x="3" y="4" width="18" height="16"/><circle cx="9" cy="10" r="2"/><path d="m21 17-5.5-5.5L5 20"/>',
        'briefcase' => '<rect x="3" y="7" width="18" height="13"/><path d="M8 7V4h8v3M3 12h18"/>',
        'tag' => '<path d="M3 3h8l10 10-8 8L3 11z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
        'layers' => '<path d="m12 3 9 5-9 5-9-5z"/><path d="m3 13 9 5 9-5"/>',
        'link' => '<path d="M10 14a4.5 4.5 0 0 0 6.4 0l3-3a4.5 4.5 0 0 0-6.4-6.4l-1 1"/><path d="M14 10a4.5 4.5 0 0 0-6.4 0l-3 3a4.5 4.5 0 0 0 6.4 6.4l1-1"/>',
        'inbox' => '<path d="M3 13h5l1.5 3h5L16 13h5"/><path d="M5 5h14l2 8v7H3v-7z"/>',
        'brush' => '<path d="M14 4 20 10 11 19H5v-6z"/><path d="m12 6 6 6"/>',
        'gear' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M2 12h3M19 12h3M4.9 19.1 7 17M17 7l2.1-2.1"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'upload' => '<path d="M12 16V4M7 9l5-5 5 5"/><path d="M4 16v4h16v-4"/>',
        'external' => '<path d="M14 4h6v6M20 4l-9 9"/><path d="M18 14v6H4V6h6"/>',
        'trash' => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/>',
        'edit' => '<path d="M4 20h4L20 8l-4-4L4 16z"/>',
        'copy' => '<rect x="8" y="8" width="12" height="12"/><path d="M16 8V4H4v12h4"/>',
        'check' => '<path d="m5 12 5 5 9-10"/>',
        'x' => '<path d="M6 6l12 12M18 6 6 18"/>',
        'menu' => '<path d="M4 8h16M4 16h10"/>',
        'logout' => '<path d="M15 4h5v16h-5"/><path d="M10 8l-4 4 4 4M6 12h10"/>',
        'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'play' => '<path d="M8 5v14l11-7z"/>',
        'whatsapp' => '<path d="M4 20l1.3-3.9A8.5 8.5 0 1 1 8 19z"/><path d="M9 9.5c.3 1.6 1.9 3.9 4.6 4.9l1.2-1.2 2 1-.4 1.6c-3.6.3-8-3.6-8.3-7.4L9.6 7.6l1 2z"/>',
        'drag' => '<path d="M9 6h.01M15 6h.01M9 12h.01M15 12h.01M9 18h.01M15 18h.01"/>',
        'up' => '<path d="m6 15 6-6 6 6"/>',
        'down' => '<path d="m6 9 6 6 6-6"/>',
        'star' => '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>',
        'download' => '<path d="M12 4v12M7 11l5 5 5-5"/><path d="M4 20h16"/>',
        'search' => '<circle cx="11" cy="11" r="6"/><path d="m20 20-4.5-4.5"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14"/><path d="m3 6 9 7 9-7"/>',
        'carousel' => '<rect x="7" y="5" width="10" height="14"/><path d="M3 7v10M21 7v10"/>',
        'lambda' => '<path d="M10 4h4l7 16h-4l-5-11-5 11H3z"/>',
        'megaphone' => '<path d="M3 10v4h3l9 5V5L6 10z"/><path d="M18 9a4 4 0 0 1 0 6"/>',
        'stack' => '<rect x="3" y="3" width="11" height="8"/><rect x="10" y="13" width="11" height="8"/><path d="M17 3h4v7M3 14v7h4"/>',
    ];
    $p = $paths[$name] ?? '';
    return '<svg class="ico" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="square" aria-hidden="true">' . $p . '</svg>';
}

/** Seta proprietária: o Λ da marca girado. */
function arrow(): string
{
    return '<svg class="arw" width="14" height="14" viewBox="0 0 14 14" aria-hidden="true"><path d="M3.2 1.6 10.8 7l-7.6 5.4" fill="none" stroke="currentColor" stroke-width="2"/></svg>';
}

/** Λ preenchido, desenhado a partir da geometria da letra A da logomarca. */
function lambda_svg(string $class = '', string $fill = 'url(#lg)'): string
{
    $id = 'lg' . substr(md5($class . $fill), 0, 6);
    $f = $fill === 'url(#lg)' ? 'url(#' . $id . ')' : $fill;
    return '<svg class="' . e($class) . '" viewBox="0 0 100 78.8" aria-hidden="true" focusable="false"><defs><linearGradient id="' . $id . '" x1="0" y1="1" x2="1" y2="0"><stop offset="0" stop-color="#5404C5"/><stop offset=".75" stop-color="#8A11FF"/></linearGradient></defs><path d="M40.1 0h19.8L100 78.8H80L50 18.9 20 78.8H0z" fill="' . $f . '"/></svg>';
}
