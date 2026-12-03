<?php
declare(strict_types=1);

class UserError extends RuntimeException {}

const IMAGE_WIDTHS = [480, 960, 1600, 2400];

function upload_types(): array
{
    return [
        'jpg' => ['image', ['image/jpeg']],
        'jpeg' => ['image', ['image/jpeg']],
        'png' => ['image', ['image/png']],
        'webp' => ['image', ['image/webp']],
        'gif' => ['image', ['image/gif']],
        'avif' => ['image', ['image/avif', 'application/octet-stream']],
        'svg' => ['image', ['image/svg+xml', 'text/xml', 'application/xml', 'text/plain', 'text/html']],
        'mp4' => ['video', ['video/mp4', 'application/mp4', 'video/x-m4v', 'video/quicktime']],
        'm4v' => ['video', ['video/mp4', 'video/x-m4v', 'application/mp4']],
        'mov' => ['video', ['video/quicktime', 'video/mp4', 'application/octet-stream']],
        'webm' => ['video', ['video/webm', 'audio/webm']],
        'pdf' => ['file', ['application/pdf']],
    ];
}

function upload_max_chunk(): int
{
    $pm = ini_bytes((string)ini_get('post_max_size'));
    $chunk = min(8 * 1024 * 1024, (int)floor($pm * 0.85));
    return max(256 * 1024, $chunk);
}

function rel_path(string $abs): string
{
    return ltrim(str_replace('\\', '/', substr($abs, strlen(ROOT_DIR))), '/');
}

/* ---------- Leitura ---------- */

function media_get(?int $id): ?array
{
    static $cache = [];
    if (!$id) return null;
    if (!array_key_exists($id, $cache)) {
        $cache[$id] = one('SELECT * FROM media WHERE id = ?', [$id]);
    }
    return $cache[$id];
}

function media_url(?array $m): string
{
    return $m ? storage_url((string)$m['path']) : '';
}

function media_variants(array $m): array
{
    $v = json_decode((string)($m['variants'] ?? ''), true);
    if (!is_array($v)) return [];
    ksort($v, SORT_NUMERIC);
    return $v;
}

/** Melhor arquivo de imagem para a largura pedida. */
function media_src(?array $m, int $w = 1600): string
{
    if (!$m) return '';
    if ($m['kind'] === 'video') {
        return media_src(media_get((int)$m['poster_id']), $w);
    }
    $vars = media_variants($m);
    foreach ($vars as $vw => $p) {
        if ((int)$vw >= $w) return storage_url((string)$p);
    }
    return media_url($m);
}

function media_srcset(?array $m): string
{
    if (!$m) return '';
    if ($m['kind'] === 'video') return media_srcset(media_get((int)$m['poster_id']));
    $out = [];
    foreach (media_variants($m) as $vw => $p) $out[] = storage_url((string)$p) . ' ' . (int)$vw . 'w';
    if ($out && $m['width']) $out[] = media_url($m) . ' ' . (int)$m['width'] . 'w';
    return implode(', ', $out);
}

function media_poster(?array $m): ?array
{
    if (!$m) return null;
    return $m['kind'] === 'video' ? media_get((int)$m['poster_id']) : $m;
}

function media_ratio(?array $m, float $default = 1.7778): float
{
    if (!$m || !$m['width'] || !$m['height']) {
        $p = $m && $m['kind'] === 'video' ? media_get((int)$m['poster_id']) : null;
        if ($p && $p['width'] && $p['height']) return (float)$p['width'] / (float)$p['height'];
        return $default;
    }
    return (float)$m['width'] / (float)$m['height'];
}

function media_is_vertical(?array $m): bool
{
    return media_ratio($m) < 0.9;
}

function media_thumb_url(?array $m): string
{
    if (!$m) return '';
    if ($m['kind'] === 'video') {
        $p = media_get((int)$m['poster_id']);
        return $p ? media_src($p, 480) : '';
    }
    if ($m['kind'] === 'file') return '';
    return media_src($m, 480);
}

function media_json(array $m): array
{
    return [
        'id' => (int)$m['id'],
        'kind' => $m['kind'],
        'role' => $m['role'],
        'name' => (string)$m['original_name'],
        'url' => media_url($m),
        'thumb' => media_thumb_url($m),
        'width' => $m['width'] ? (int)$m['width'] : null,
        'height' => $m['height'] ? (int)$m['height'] : null,
        'duration' => $m['duration'] ? (float)$m['duration'] : null,
        'durationLabel' => fmt_duration($m['duration'] ?? 0),
        'size' => (int)$m['size'],
        'sizeLabel' => fmt_bytes((int)$m['size']),
        'mime' => (string)$m['mime'],
        'alt' => (string)$m['alt'],
        'posterId' => $m['poster_id'] ? (int)$m['poster_id'] : null,
        'created' => fmt_date($m['created_at']),
    ];
}

/** Atributos HTML de <img> responsiva. */
function img_tag(?array $m, string $sizes = '100vw', string $class = '', bool $lazy = true, ?string $alt = null): string
{
    $p = media_poster($m);
    if (!$p) return '';
    $src = media_src($p, 1600);
    $srcset = media_srcset($p);
    $w = (int)($p['width'] ?: 1600);
    $h = (int)($p['height'] ?: 900);
    $alt = $alt ?? (string)($m['alt'] ?? '');
    return '<img src="' . e($src) . '"' . ($srcset ? ' srcset="' . e($srcset) . '" sizes="' . e($sizes) . '"' : '')
        . ' width="' . $w . '" height="' . $h . '" alt="' . e($alt) . '"'
        . ($class ? ' class="' . e($class) . '"' : '') . ($lazy ? ' loading="lazy" decoding="async"' : ' fetchpriority="high"') . '>';
}

/* ---------- Upload em partes (retomável) ---------- */

function chunks_dir(): string
{
    $d = STORAGE_DIR . '/chunks';
    if (!is_dir($d)) @mkdir($d, 0755, true);
    return $d;
}

function upload_cleanup(): void
{
    $limit = time() - 3 * 86400;
    foreach (glob(chunks_dir() . '/*.{part,json}', GLOB_BRACE) ?: [] as $f) {
        if (@filemtime($f) < $limit) @unlink($f);
    }
}

function upload_meta(string $id): array
{
    if (!preg_match('/^[a-f0-9]{40}$/', $id)) throw new UserError('Envio inválido.');
    $f = chunks_dir() . '/' . $id . '.json';
    if (!is_file($f)) throw new UserError('Envio não encontrado. Selecione o arquivo novamente.');
    $m = json_decode((string)file_get_contents($f), true);
    if (!is_array($m)) throw new UserError('Envio corrompido. Selecione o arquivo novamente.');
    return $m;
}

function upload_init(array $in, int $userId): array
{
    $name = trim(basename(str_replace('\\', '/', (string)($in['name'] ?? ''))));
    $size = (int)($in['size'] ?? 0);
    $role = ($in['role'] ?? '') === 'poster' ? 'poster' : 'library';
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    $types = upload_types();
    if (!isset($types[$ext])) {
        throw new UserError('Formato não suportado' . ($ext ? ' (.' . $ext . ')' : '') . '. Use JPG, PNG, WEBP, GIF, SVG, MP4, MOV, WEBM ou PDF.');
    }
    $max = max(1, (int)setting('max_upload_mb')) * 1024 * 1024;
    if ($size <= 0) throw new UserError('Arquivo vazio.');
    if ($size > $max) throw new UserError('O arquivo tem ' . fmt_bytes($size) . '. O limite atual é ' . fmt_bytes($max) . ' (ajuste em Configurações).');
    if (storage_remote()) return upload_init_remote($in, $userId, $name, $size, $ext, $role);
    $free = @disk_free_space(UPLOADS_DIR);
    if ($free !== false && $free < $size * 1.05 + 50 * 1024 * 1024) {
        throw new UserError('Espaço insuficiente no servidor para este arquivo.');
    }
    if (mt_rand(1, 20) === 1) upload_cleanup();

    $id = sha1($userId . '|' . $name . '|' . $size . '|' . (string)($in['lastModified'] ?? '') . '|' . $role);
    $dir = chunks_dir();
    $metaFile = $dir . '/' . $id . '.json';
    $part = $dir . '/' . $id . '.part';
    if (!is_file($metaFile)) {
        file_put_contents($metaFile, json_encode(['name' => $name, 'size' => $size, 'ext' => $ext, 'role' => $role, 'user' => $userId, 'created' => time()]));
    }
    clearstatcache(true, $part);
    $offset = is_file($part) ? (int)filesize($part) : 0;
    if ($offset > $size) { @unlink($part); $offset = 0; }
    return ['uploadId' => $id, 'offset' => $offset, 'chunk' => upload_max_chunk()];
}

function upload_chunk(string $id, int $offset): array
{
    if (storage_remote()) throw new UserError('Recarregue a página para continuar o envio.');
    $meta = upload_meta($id);
    $part = chunks_dir() . '/' . $id . '.part';
    $fh = fopen($part, 'c+b');
    if (!$fh) throw new UserError('Não foi possível gravar no servidor (permissão da pasta storage).');
    flock($fh, LOCK_EX);
    fseek($fh, 0, SEEK_END);
    $cur = (int)ftell($fh);
    if ($offset !== $cur) {
        flock($fh, LOCK_UN);
        fclose($fh);
        return ['offset' => $cur, 'mismatch' => true];
    }
    $max = upload_max_chunk();
    $in = fopen('php://input', 'rb');
    $written = (int)stream_copy_to_stream($in, $fh, $max + 1);
    fclose($in);
    $expected = isset($_SERVER['CONTENT_LENGTH']) ? (int)$_SERVER['CONTENT_LENGTH'] : $written;
    if ($written > $max || $written !== $expected || $cur + $written > (int)$meta['size']) {
        ftruncate($fh, $cur);
        flock($fh, LOCK_UN);
        fclose($fh);
        throw new UserError($written > $max ? 'Parte maior que o permitido pelo servidor.' : 'Parte recebida incompleta. Tentando novamente…');
    }
    fflush($fh);
    flock($fh, LOCK_UN);
    fclose($fh);
    @touch(chunks_dir() . '/' . $id . '.json');
    return ['offset' => $cur + $written];
}

function upload_complete(string $id, array $in, int $userId): array
{
    if (storage_remote()) return upload_complete_remote($id, $in, $userId);
    $meta = upload_meta($id);
    $part = chunks_dir() . '/' . $id . '.part';
    clearstatcache(true, $part);
    if (!is_file($part) || (int)filesize($part) !== (int)$meta['size']) {
        throw new UserError('O envio ainda não terminou.');
    }
    $ext = $meta['ext'];
    [$kind, $mimes] = upload_types()[$ext];
    $mime = 'application/octet-stream';
    if (function_exists('finfo_open')) {
        $fi = finfo_open(FILEINFO_MIME_TYPE);
        $mime = (string)finfo_file($fi, $part);
        finfo_close($fi);
    }
    if (!in_array($mime, $mimes, true)) {
        @unlink($part);
        @unlink(chunks_dir() . '/' . $id . '.json');
        throw new UserError('O conteúdo do arquivo não corresponde à extensão .' . $ext . ' (' . $mime . ').');
    }
    if ($ext === 'svg') {
        if (!svg_sanitize($part)) {
            @unlink($part);
            throw new UserError('SVG inválido.');
        }
        $mime = 'image/svg+xml';
    }
    // .mov com H.264 é lido como MP4 pelos navegadores; salvar como .mp4 melhora a compatibilidade.
    $storeExt = $ext === 'mov' || $ext === 'm4v' ? 'mp4' : ($ext === 'jpeg' ? 'jpg' : $ext);
    if ($kind === 'video' && in_array($mime, ['video/quicktime', 'application/octet-stream', 'video/x-m4v', 'application/mp4'], true)) {
        $mime = 'video/mp4';
    }
    if ($ext === 'avif') $mime = 'image/avif';

    $relDir = 'uploads/' . date('Y') . '/' . date('m');
    $absDir = ROOT_DIR . '/' . $relDir;
    if (!is_dir($absDir) && !@mkdir($absDir, 0755, true)) {
        throw new UserError('Não foi possível criar a pasta de uploads. Verifique as permissões.');
    }
    $fname = bin2hex(random_bytes(8)) . '.' . $storeExt;
    $abs = $absDir . '/' . $fname;
    if (!@rename($part, $abs)) {
        if (!@copy($part, $abs)) throw new UserError('Falha ao salvar o arquivo.');
        @unlink($part);
    }
    @chmod($abs, 0644);
    @unlink(chunks_dir() . '/' . $id . '.json');

    $row = [
        'kind' => $kind,
        'role' => $meta['role'] ?? 'library',
        'path' => $relDir . '/' . $fname,
        'original_name' => mb_substr((string)$meta['name'], 0, 200),
        'mime' => $mime,
        'size' => (int)$meta['size'],
        'width' => null, 'height' => null, 'duration' => null,
        'variants' => null,
        'alt' => mb_substr(trim((string)($in['alt'] ?? '')), 0, 300),
        'created_at' => now(),
    ];
    if ($kind === 'image') {
        if ($ext === 'svg') {
            [$w, $h] = svg_size($abs);
            $row['width'] = $w; $row['height'] = $h;
        } else {
            [$w, $h, $vars] = image_process($abs, $mime);
            $row['width'] = $w; $row['height'] = $h;
            $row['variants'] = $vars ? json_encode($vars) : null;
        }
    } elseif ($kind === 'video') {
        $w = (int)($in['width'] ?? 0); $h = (int)($in['height'] ?? 0); $d = (float)($in['duration'] ?? 0);
        $row['width'] = $w > 0 && $w < 20000 ? $w : null;
        $row['height'] = $h > 0 && $h < 20000 ? $h : null;
        $row['duration'] = $d > 0 && $d < 86400 ? round($d, 2) : null;
    }
    $mid = insert('media', $row);
    $m = one('SELECT * FROM media WHERE id = ?', [$mid]);
    return media_json($m);
}

/* ---------- Envio direto ao Supabase Storage (sem passar pelo servidor) ---------- */

const VARIANT_EXTS = ['webp' => 'image/webp', 'jpg' => 'image/jpeg', 'png' => 'image/png'];

function upload_store_ext(string $ext): string
{
    return $ext === 'mov' || $ext === 'm4v' ? 'mp4' : ($ext === 'jpeg' ? 'jpg' : $ext);
}

function upload_mime_for(string $ext): string
{
    return [
        'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif',
        'avif' => 'image/avif', 'svg' => 'image/svg+xml', 'mp4' => 'video/mp4', 'm4v' => 'video/mp4', 'mov' => 'video/mp4',
        'webm' => 'video/webm', 'pdf' => 'application/pdf',
    ][$ext] ?? 'application/octet-stream';
}

function pending_upload_get(string $id): ?array
{
    if (!preg_match('/^[a-f0-9]{40}$/', $id)) throw new UserError('Envio inválido.');
    $r = one('SELECT meta FROM pending_uploads WHERE id = ?', [$id]);
    $m = $r ? json_decode((string)$r['meta'], true) : null;
    return is_array($m) ? $m : null;
}

function upload_init_remote(array $in, int $userId, string $name, int $size, string $ext, string $role): array
{
    if (mt_rand(1, 20) === 1) q('DELETE FROM pending_uploads WHERE at < ?', [time() - 3 * 86400]);
    $id = sha1($userId . '|' . $name . '|' . $size . '|' . (string)($in['lastModified'] ?? '') . '|' . $role);
    $meta = pending_upload_get($id);
    if (!$meta) {
        $base = 'uploads/' . date('Y') . '/' . date('m') . '/' . bin2hex(random_bytes(8));
        $meta = ['name' => $name, 'size' => $size, 'ext' => $ext, 'role' => $role, 'user' => $userId, 'base' => $base, 'path' => $base . '.' . upload_store_ext($ext)];
        insert('pending_uploads', ['id' => $id, 'meta' => json_encode($meta), 'at' => time()]);
    }
    // Versões reduzidas geradas no navegador (a hospedagem sem GD não as produz)
    $variants = [];
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        foreach ((array)($in['variants'] ?? []) as $v) {
            $w = (int)($v['w'] ?? 0);
            $vx = (string)($v['ext'] ?? '');
            if (!in_array($w, IMAGE_WIDTHS, true) || !isset(VARIANT_EXTS[$vx])) continue;
            $vp = $meta['base'] . '-' . $w . '.' . $vx;
            $variants[] = ['w' => $w, 'path' => $vp, 'type' => VARIANT_EXTS[$vx], 'token' => storage_sign_upload($vp)];
        }
    }
    return [
        'uploadId' => $id,
        'mode' => 'supabase',
        'path' => $meta['path'],
        'type' => upload_mime_for($ext),
        'token' => storage_sign_upload($meta['path']),
        'variants' => $variants,
        'storage' => storage_client_config(),
    ];
}

function upload_complete_remote(string $id, array $in, int $userId): array
{
    $meta = pending_upload_get($id);
    if (!$meta) throw new UserError('Envio não encontrado. Selecione o arquivo novamente.');
    $path = (string)$meta['path'];
    $ext = (string)$meta['ext'];
    [$kind, $mimes] = upload_types()[$ext];
    $probe = storage_probe($path);
    if (!$probe || $probe[0] !== (int)$meta['size']) throw new UserError('O envio ainda não terminou.');
    $mime = 'application/octet-stream';
    if (function_exists('finfo_open')) {
        $fi = finfo_open(FILEINFO_MIME_TYPE);
        $mime = (string)finfo_buffer($fi, $probe[1]);
        finfo_close($fi);
    }
    if (!in_array($mime, $mimes, true)) {
        storage_delete([$path]);
        q('DELETE FROM pending_uploads WHERE id = ?', [$id]);
        throw new UserError('O conteúdo do arquivo não corresponde à extensão .' . $ext . ' (' . $mime . ').');
    }
    if ($kind === 'video' && in_array($mime, ['video/quicktime', 'application/octet-stream', 'video/x-m4v', 'application/mp4'], true)) $mime = 'video/mp4';
    if ($ext === 'avif') $mime = 'image/avif';

    $row = [
        'kind' => $kind,
        'role' => $meta['role'] ?? 'library',
        'path' => $path,
        'original_name' => mb_substr((string)$meta['name'], 0, 200),
        'mime' => $mime,
        'size' => (int)$meta['size'],
        'width' => null, 'height' => null, 'duration' => null,
        'variants' => null,
        'alt' => mb_substr(trim((string)($in['alt'] ?? '')), 0, 300),
        'created_at' => now(),
    ];
    $cw = (int)($in['width'] ?? 0); $ch = (int)($in['height'] ?? 0);
    if ($kind === 'image') {
        $data = (int)$meta['size'] <= 40 * 1024 * 1024 ? storage_get($path) : null;
        if ($ext === 'svg') {
            if ($data === null || stripos($data, '<svg') === false) { storage_delete([$path]); throw new UserError('SVG inválido.'); }
            $clean = svg_sanitize_string($data);
            storage_put($path, $clean, 'image/svg+xml');
            [$row['width'], $row['height']] = svg_size_string($clean);
            $row['size'] = strlen($clean);
            $mime = $row['mime'] = 'image/svg+xml';
        } else {
            $info = $data !== null ? @getimagesizefromstring($data) : false;
            if ($info) {
                [$w, $h] = $info;
                // Fotos com rotação EXIF: o navegador informa a orientação de exibição
                if ($cw === $h && $ch === $w) { $w = $cw; $h = $ch; }
                $row['width'] = $w; $row['height'] = $h;
            } elseif ($cw > 0 && $ch > 0 && $cw < 20000 && $ch < 20000) {
                $row['width'] = $cw; $row['height'] = $ch;
            }
            $vars = [];
            foreach ((array)($in['variants'] ?? []) as $v) {
                $vw = (int)($v['w'] ?? 0);
                $vx = (string)($v['ext'] ?? '');
                if (!in_array($vw, IMAGE_WIDTHS, true) || !isset(VARIANT_EXTS[$vx])) continue;
                $vp = $meta['base'] . '-' . $vw . '.' . $vx;
                $pr = storage_probe($vp, 64);
                if ($pr && $pr[0] > 0) $vars[$vw] = $vp;
            }
            $row['variants'] = $vars ? json_encode($vars) : null;
        }
    } elseif ($kind === 'video') {
        $row['width'] = $cw > 0 && $cw < 20000 ? $cw : null;
        $row['height'] = $ch > 0 && $ch < 20000 ? $ch : null;
        $d = (float)($in['duration'] ?? 0);
        $row['duration'] = $d > 0 && $d < 86400 ? round($d, 2) : null;
    }
    $mid = insert('media', $row);
    q('DELETE FROM pending_uploads WHERE id = ?', [$id]);
    return media_json(one('SELECT * FROM media WHERE id = ?', [$mid]));
}

/* ---------- Processamento de imagem (GD) ---------- */

function image_process(string $abs, string $mime): array
{
    $info = @getimagesize($abs);
    if (!$info) return [null, null, []];
    [$w, $h] = $info;
    if (!function_exists('imagecreatetruecolor') || !in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        return [$w, $h, []];
    }
    $need = $w * $h * 5 + 24 * 1024 * 1024;
    $limit = ini_bytes((string)ini_get('memory_limit'));
    if ($limit !== PHP_INT_MAX && memory_get_usage() + $need > $limit) {
        @ini_set('memory_limit', (string)(int)ceil((memory_get_usage() + $need) / 1048576 + 16) . 'M');
        $limit = ini_bytes((string)ini_get('memory_limit'));
        if ($limit !== PHP_INT_MAX && memory_get_usage() + $need > $limit) return [$w, $h, []];
    }
    $src = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($abs),
        'image/png' => @imagecreatefrompng($abs),
        'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($abs) : false,
        default => false,
    };
    if (!$src) return [$w, $h, []];

    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $exif = @exif_read_data($abs);
        $o = (int)($exif['Orientation'] ?? 1);
        if ($o > 1) {
            if (in_array($o, [3, 4], true)) $src = imagerotate($src, 180, 0);
            if (in_array($o, [5, 6], true)) $src = imagerotate($src, -90, 0);
            if (in_array($o, [7, 8], true)) $src = imagerotate($src, 90, 0);
            if (in_array($o, [2, 4, 5, 7], true)) imageflip($src, IMG_FLIP_HORIZONTAL);
            $w = imagesx($src); $h = imagesy($src);
        }
    }
    $webp = function_exists('imagewebp');
    $alpha = $mime !== 'image/jpeg';
    $base = preg_replace('/\.[a-z0-9]+$/i', '', $abs);
    $vars = [];
    foreach (IMAGE_WIDTHS as $tw) {
        if ($tw >= $w) break;
        $th = max(1, (int)round($h * $tw / $w));
        $dst = imagecreatetruecolor($tw, $th);
        if ($alpha) {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagefilledrectangle($dst, 0, 0, $tw, $th, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        }
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $tw, $th, $w, $h);
        if ($webp) { $out = $base . '-' . $tw . '.webp'; imagewebp($dst, $out, 80); }
        elseif ($alpha) { $out = $base . '-' . $tw . '.png'; imagepng($dst, $out, 7); }
        else { $out = $base . '-' . $tw . '.jpg'; imagejpeg($dst, $out, 84); }
        imagedestroy($dst);
        @chmod($out, 0644);
        $vars[$tw] = rel_path($out);
    }
    imagedestroy($src);
    return [$w, $h, $vars];
}

function svg_sanitize(string $abs): bool
{
    $s = (string)file_get_contents($abs);
    if (stripos($s, '<svg') === false) return false;
    file_put_contents($abs, svg_sanitize_string($s));
    return true;
}

function svg_sanitize_string(string $s): string
{
    $s = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $s) ?? '';
    $s = preg_replace('#<script\b[^>]*/?>#is', '', $s) ?? '';
    $s = preg_replace('#<foreignObject\b[^>]*>.*?</foreignObject>#is', '', $s) ?? '';
    $s = preg_replace('#\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)#i', '', $s) ?? '';
    $s = preg_replace('#(href|xlink:href)\s*=\s*(["\'])\s*javascript:[^"\']*\2#i', '$1="#"', $s) ?? '';
    return preg_replace('#<!ENTITY[^>]*>#i', '', $s) ?? '';
}

function svg_size(string $abs): array
{
    return svg_size_string((string)file_get_contents($abs, false, null, 0, 4096));
}

function svg_size_string(string $s): array
{
    $s = substr($s, 0, 4096);
    if (preg_match('/viewBox\s*=\s*["\']\s*[-\d.]+[\s,]+[-\d.]+[\s,]+([\d.]+)[\s,]+([\d.]+)/i', $s, $m)) {
        return [(int)round((float)$m[1]), (int)round((float)$m[2])];
    }
    $w = preg_match('/\swidth\s*=\s*["\']([\d.]+)/i', $s, $a) ? (int)$a[1] : 300;
    $h = preg_match('/\sheight\s*=\s*["\']([\d.]+)/i', $s, $b) ? (int)$b[1] : 150;
    return [$w, $h];
}

/* ---------- Uso e exclusão ---------- */

function media_usage(int $id): array
{
    $use = [];
    foreach (all('SELECT DISTINCT p.id, p.title FROM projects p LEFT JOIN project_media pm ON pm.project_id = p.id WHERE p.cover_id = ? OR pm.media_id = ?', [$id, $id]) as $p) {
        $use[] = 'Projeto: ' . $p['title'];
    }
    foreach (all('SELECT name FROM clients WHERE logo_id = ?', [$id]) as $c) $use[] = 'Cliente: ' . $c['name'];
    foreach (all('SELECT name FROM categories WHERE cover_id = ?', [$id]) as $c) $use[] = 'Categoria: ' . $c['name'];
    $labels = ['hero_video_id' => 'Vídeo do topo da página inicial', 'showreel_video_id' => 'Showreel', 'showreel_poster_id' => 'Capa do showreel', 'share_image_id' => 'Imagem de compartilhamento'];
    foreach ($labels as $k => $label) {
        if ((int)setting($k) === $id) $use[] = $label;
    }
    foreach (all("SELECT original_name FROM media WHERE poster_id = ?", [$id]) as $v) $use[] = 'Capa do vídeo: ' . $v['original_name'];
    return $use;
}

function media_delete(int $id): void
{
    $m = one('SELECT * FROM media WHERE id = ?', [$id]);
    if (!$m) return;
    storage_delete(array_merge([(string)$m['path']], array_values(media_variants($m))));
    q('UPDATE projects SET cover_id = NULL WHERE cover_id = ?', [$id]);
    q('UPDATE clients SET logo_id = NULL WHERE logo_id = ?', [$id]);
    q('UPDATE categories SET cover_id = NULL WHERE cover_id = ?', [$id]);
    q('UPDATE media SET poster_id = NULL WHERE poster_id = ?', [$id]);
    q('DELETE FROM project_media WHERE media_id = ?', [$id]);
    foreach (['hero_video_id', 'showreel_video_id', 'showreel_poster_id', 'share_image_id'] as $k) {
        if ((int)setting($k) === $id) settings_save([$k => '']);
    }
    q('DELETE FROM media WHERE id = ?', [$id]);
    // capa exclusiva do vídeo vai junto
    if ($m['poster_id']) {
        $p = one("SELECT * FROM media WHERE id = ? AND role = 'poster'", [(int)$m['poster_id']]);
        if ($p && !media_usage((int)$p['id'])) media_delete((int)$p['id']);
    }
}

function storage_used(): int
{
    return (int)val('SELECT COALESCE(SUM(size), 0) FROM media');
}
