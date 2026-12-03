<?php
declare(strict_types=1);

/* Componentes de interface do site público. */

/** "Conecta Motion" → "Conecta" em peso leve + "Motion" em destaque. */
function brand_name(?string $name): string
{
    $n = e($name ?? '');
    return preg_replace('/^Conecta\s+/u', '<span class="lt">Conecta</span> ', $n) ?? $n;
}

function section_label(string $n, string $text): string
{
    $num = ($n === '' || $n === '—') ? '' : '<span class="label__n">' . e($n) . '</span>';
    return '<p class="label">' . $num . e($text) . '</p>';
}

function btn(string $href, string $label, string $variant = '', array $attrs = []): string
{
    $a = '';
    foreach ($attrs as $k => $v) $a .= ' ' . $k . '="' . e($v) . '"';
    $ext = preg_match('#^https?://#', $href) ? ' target="_blank" rel="noopener"' : '';
    return '<a class="btn' . ($variant ? ' btn--' . e($variant) : '') . '" href="' . e($href) . '"' . $ext . $a . '><span>' . e($label) . '</span>' . arrow() . '</a>';
}

function play_glyph(): string
{
    return '<svg class="playg" viewBox="0 0 78.8 100" aria-hidden="true"><path d="M78.8 40.1v19.8L0 100V80l59.9-30L0 20V0z" fill="currentColor"/></svg>';
}

/** Atributos do visualizador (lightbox / feed vertical) para uma mídia. */
function viewer_attrs(array $m, string $group, string $caption = '', array $extra = []): string
{
    $isVideo = $m['kind'] === 'video';
    $poster = media_poster($m);
    $data = [
        'data-type' => $isVideo ? 'video' : 'image',
        'data-src' => $isVideo ? media_url($m) : media_src($m, 2400),
        'data-w' => (string)(int)($m['width'] ?: ($poster['width'] ?? 1600)),
        'data-h' => (string)(int)($m['height'] ?: ($poster['height'] ?? 900)),
        'data-caption' => $caption,
    ];
    if ($isVideo && $poster) $data['data-poster'] = media_src($poster, 1600);
    $useFeed = $isVideo && media_is_vertical($m);
    $data[$useFeed ? 'data-feed' : 'data-lb'] = $group;
    $data = array_merge($data, $extra);
    $out = '';
    foreach ($data as $k => $v) $out .= ' ' . $k . '="' . e($v) . '"';
    return $out;
}

function format_badge(array $p, array $items): string
{
    $video = project_video($items);
    $imgs = count(array_filter($items, fn($i) => $i['kind'] === 'image'));
    if ($video) {
        $d = fmt_duration($video['duration'] ?? 0);
        return '<span class="badge">' . play_glyph() . e($d ?: 'Vídeo') . '</span>';
    }
    if ($p['format'] === 'carrossel' && $imgs > 1) return '<span class="badge">1/' . $imgs . '</span>';
    if ($p['format'] === 'galeria' && $imgs > 1) return '<span class="badge">' . $imgs . ' fotos</span>';
    return '';
}

/** Card de projeto para grades editoriais. */
function project_card(array $p, array $items, string $sizes = '(max-width: 760px) 100vw, 50vw', bool $eager = false, ?float $ratio = null, ?int $order = null): string
{
    $cover = project_cover($p, $items);
    $video = project_video($items);
    $r = $ratio ?? max(0.75, min(1.78, media_ratio($cover, 1.333)));
    $client = project_client($p);
    $html = '<a class="card" href="' . e(project_url($p)) . '"' . ($order !== null ? ' style="--o:' . $order . '"' : '') . ' data-reveal>';
    $html .= '<div class="card__media wipe" style="--r:' . number_format($r, 4, '.', '') . '">';
    if ($cover) {
        $html .= img_tag($cover, $sizes, 'card__img', !$eager, $p['title']);
    } else {
        $html .= '<div class="card__empty">' . lambda_svg('card__lambda') . '</div>';
    }
    if ($video) {
        $html .= '<video class="card__vid" muted loop playsinline preload="none" data-preview="' . e(media_url($video)) . '" aria-hidden="true" tabindex="-1"></video>';
    }
    $html .= format_badge($p, $items) . '</div>';
    $html .= '<div class="card__meta"><p class="card__kicker">' . e($p['category_name'] ?: format_label($p['format']))
        . ($client ? '<span aria-hidden="true">/</span>' . e($client) : '') . '</p>';
    $html .= '<h3 class="card__title">' . e($p['title']) . '</h3></div></a>';
    return $html;
}

/** Grade editorial assimétrica em duas colunas. */
function editorial_grid(array $projects, array $itemsMap, int $eagerCount = 0): string
{
    if (!$projects) return '';
    $cols = [[], []];
    $ratios = [1.25, 0.8, 1.0, 1.5, 0.8, 1.25];
    foreach ($projects as $i => $p) {
        $items = $itemsMap[(int)$p['id']] ?? [];
        $cols[$i % 2][] = project_card($p, $items, '(max-width: 760px) 100vw, 56vw', $i < $eagerCount, $ratios[$i % count($ratios)], $i);
    }
    return '<div class="ed-grid"><div class="ed-col">' . implode('', $cols[0]) . '</div><div class="ed-col">' . implode('', $cols[1]) . '</div></div>';
}

/** Player inline com capa personalizada. */
function video_player(array $video, ?array $poster = null, string $class = '', string $label = 'Reproduzir vídeo'): string
{
    $poster = $poster ?: media_poster($video);
    $r = media_ratio($video);
    $vertical = $r < 0.9;
    $html = '<div class="player' . ($vertical ? ' player--v' : '') . ($class ? ' ' . e($class) : '') . '" style="--r:' . number_format($r, 4, '.', '') . '" data-player>';
    $html .= '<video playsinline preload="none" data-src="' . e(media_url($video)) . '"' . ($poster ? ' poster="' . e(media_src($poster, 1920)) . '"' : '') . '></video>';
    $html .= '<button class="player__play" type="button" aria-label="' . e($label) . '"><span class="player__btn">' . play_glyph() . '</span>';
    $d = fmt_duration($video['duration'] ?? 0);
    $html .= '<span class="player__txt">' . e($label) . ($d ? ' <b>' . e($d) . '</b>' : '') . '</span></button></div>';
    return $html;
}

/** Composição animada da marca usada enquanto não há showreel cadastrado. */
function reel_fallback(): string
{
    $rows = '';
    for ($i = 0; $i < 7; $i++) {
        $rows .= '<path d="M40.1 ' . ($i * 34) . 'h19.8L100 ' . (78.8 + $i * 34) . 'H80L50 ' . (18.9 + $i * 34) . ' 20 ' . (78.8 + $i * 34) . 'H0z" />';
    }
    return '<div class="reel-fallback" aria-hidden="true"><svg class="reel-fallback__rise" viewBox="0 -40 100 280" preserveAspectRatio="xMidYMid slice"><g fill="none" stroke="currentColor" stroke-width=".35">' . $rows . '</g></svg>'
        . lambda_svg('reel-fallback__a') . '</div>';
}

/** Blocos de mídia do projeto de acordo com o formato. */
function project_media_blocks(array $p, array $items, bool $skipFirstVideo = false): string
{
    $group = 'pj' . (int)$p['id'];
    $images = array_values(array_filter($items, fn($i) => $i['kind'] === 'image'));
    $videos = array_values(array_filter($items, fn($i) => $i['kind'] === 'video'));
    $files = array_values(array_filter($items, fn($i) => $i['kind'] === 'file'));
    if ($skipFirstVideo) array_shift($videos);
    $html = '';

    if ($videos) {
        $html .= '<div class="pj-videos">';
        foreach ($videos as $v) {
            $html .= '<figure class="pj-video">' . video_player($v, null, '', 'Assistir') . ($v['caption'] ? '<figcaption>' . e($v['caption']) . '</figcaption>' : '') . '</figure>';
        }
        $html .= '</div>';
    }

    if ($images) {
        switch ($p['format']) {
            case 'carrossel':
                $html .= carousel($images, $group, true);
                break;
            case 'estatico':
                $html .= '<div class="posts">';
                foreach ($images as $im) {
                    $html .= '<a class="posts__item" href="' . e(media_url($im)) . '"' . viewer_attrs($im, $group, (string)$im['caption']) . ' style="--r:' . number_format(media_ratio($im), 4, '.', '') . '">' . img_tag($im, '(max-width: 760px) 50vw, 33vw') . '</a>';
                }
                $html .= '</div>';
                break;
            case 'galeria':
                $html .= '<div class="masonry">';
                foreach ($images as $im) {
                    $html .= '<a class="masonry__item" href="' . e(media_url($im)) . '"' . viewer_attrs($im, $group, (string)$im['caption']) . '>' . img_tag($im, '(max-width: 760px) 100vw, 40vw') . '</a>';
                }
                $html .= '</div>';
                break;
            default:
                // Sequência editorial: alterna imagem inteira e pares.
                $html .= '<div class="seq">';
                $i = 0;
                $n = count($images);
                while ($i < $n) {
                    $pairable = $i + 1 < $n && media_ratio($images[$i]) < 1.2 && media_ratio($images[$i + 1]) < 1.2;
                    if ($pairable) {
                        $html .= '<div class="seq__pair">';
                        foreach ([$images[$i], $images[$i + 1]] as $im) $html .= seq_figure($im, $group, '(max-width: 760px) 100vw, 50vw');
                        $html .= '</div>';
                        $i += 2;
                    } else {
                        $html .= seq_figure($images[$i], $group, '100vw');
                        $i++;
                    }
                }
                $html .= '</div>';
        }
    }

    if ($files) {
        $html .= '<ul class="pj-files">';
        foreach ($files as $f) {
            $html .= '<li><a href="' . e(media_url($f)) . '" target="_blank" rel="noopener">' . icon('download') . '<span>' . e($f['caption'] ?: $f['original_name']) . '</span><small>' . e(strtoupper(pathinfo($f['path'], PATHINFO_EXTENSION))) . ' · ' . e(fmt_bytes((int)$f['size'])) . '</small></a></li>';
        }
        $html .= '</ul>';
    }
    return $html;
}

function seq_figure(array $im, string $group, string $sizes): string
{
    return '<figure class="seq__fig wipe"><a href="' . e(media_url($im)) . '"' . viewer_attrs($im, $group, (string)$im['caption']) . '>' . img_tag($im, $sizes) . '</a>'
        . ($im['caption'] ? '<figcaption>' . e($im['caption']) . '</figcaption>' : '') . '</figure>';
}

/** Carrossel com rolagem nativa por gestos, setas e indicadores. */
function carousel(array $images, string $group, bool $large = false): string
{
    if (!$images) return '';
    $r = media_ratio($images[0]);
    $html = '<div class="car' . ($large ? ' car--lg' : '') . '" data-carousel style="--r:' . number_format($r, 4, '.', '') . '">';
    $html .= '<div class="car__track" tabindex="0" aria-label="Carrossel de imagens">';
    foreach ($images as $i => $im) {
        $html .= '<a class="car__slide" href="' . e(media_url($im)) . '"' . viewer_attrs($im, $group, (string)$im['caption']) . ' aria-label="Lâmina ' . ($i + 1) . ' de ' . count($images) . '">' . img_tag($im, $large ? '(max-width: 760px) 100vw, 60vw' : '(max-width: 760px) 90vw, 30vw', '', $i > 0 || !$large) . '</a>';
    }
    $html .= '</div>';
    if (count($images) > 1) {
        $html .= '<div class="car__ui"><button class="car__btn" type="button" data-dir="-1" aria-label="Anterior">' . arrow() . '</button><span class="car__count"><b>1</b> / ' . count($images) . '</span><button class="car__btn" type="button" data-dir="1" aria-label="Próxima">' . arrow() . '</button><span class="car__dots">' . str_repeat('<i></i>', count($images)) . '</span></div>';
    }
    return $html . '</div>';
}

function social_links(): array
{
    $out = [];
    foreach (['instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'behance' => 'Behance', 'youtube' => 'YouTube', 'tiktok' => 'TikTok'] as $k => $label) {
        $u = safe_url(setting($k));
        if ($u) $out[] = [$label, $u];
    }
    return $out;
}
