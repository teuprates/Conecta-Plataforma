<?php
declare(strict_types=1);

/** Campo de mídia reutilizável: enviar do dispositivo, escolher da biblioteca ou remover. */
function media_field(string $name, ?array $m, string $accept = '', string $help = '', string $id = ''): string
{
    $thumb = $m ? media_thumb_url($m) : '';
    $label = $m ? (string)$m['original_name'] : '';
    $meta = '';
    if ($m) {
        $parts = [];
        if ($m['kind'] === 'video') $parts[] = fmt_duration($m['duration'] ?? 0) ?: 'Vídeo';
        if ($m['width'] && $m['height']) $parts[] = $m['width'] . '×' . $m['height'];
        $parts[] = fmt_bytes((int)$m['size']);
        $meta = implode(' · ', array_filter($parts));
    }
    $emptyLabel = $accept === 'video' ? 'Nenhum vídeo selecionado' : ($accept === 'image' ? 'Nenhuma imagem selecionada' : 'Nenhum arquivo selecionado');
    $html = '<div class="mfield' . ($m ? ' has-media' : '') . '" data-media-field data-accept="' . e($accept) . '">';
    $html .= '<input type="hidden" name="' . e($name) . '" value="' . ($m ? (int)$m['id'] : '') . '"' . ($id ? ' id="' . e($id) . '"' : '') . '>';
    $html .= '<div class="mfield__preview">' . ($thumb ? '<img src="' . e($thumb) . '" alt="">' : '<span class="mfield__ph">' . icon($accept === 'video' ? 'film' : 'image', 22) . '</span>') . '</div>';
    $html .= '<div class="mfield__body"><p class="mfield__name">' . ($label !== '' ? e($label) : $emptyLabel) . '</p><p class="mfield__meta">' . e($meta) . '</p>';
    $html .= '<div class="mfield__btns"><button class="btn btn--xs" type="button" data-mf-upload>' . icon('upload', 14) . '<span>Enviar</span></button>'
        . '<button class="btn btn--xs btn--ghost" type="button" data-mf-pick><span>Biblioteca</span></button>'
        . '<button class="lnk lnk--danger" type="button" data-mf-clear' . ($m ? '' : ' hidden') . '>Remover</button></div>';
    $html .= '<div class="mfield__progress" hidden><i></i></div></div></div>';
    if ($help !== '') $html .= '<p class="help">' . e($help) . '</p>';
    return $html;
}

function field_text(string $name, string $label, ?string $value, array $o = []): string
{
    $type = $o['type'] ?? 'text';
    $id = 'f-' . preg_replace('/[^a-z0-9_-]/i', '', $name);
    $attrs = '';
    foreach (['placeholder', 'maxlength', 'list', 'inputmode', 'autocomplete', 'pattern'] as $a) {
        if (isset($o[$a]) && $o[$a] !== '') $attrs .= ' ' . $a . '="' . e($o[$a]) . '"';
    }
    if (!empty($o['required'])) $attrs .= ' required';
    if (!empty($o['data'])) foreach ($o['data'] as $k => $v) $attrs .= ' data-' . $k . '="' . e($v) . '"';
    $html = '<div class="fld"><label for="' . $id . '">' . e($label) . (!empty($o['optional']) ? ' <small>opcional</small>' : '') . '</label>';
    if ($type === 'textarea') {
        $html .= '<textarea id="' . $id . '" name="' . e($name) . '" rows="' . (int)($o['rows'] ?? 4) . '"' . $attrs . '>' . e($value) . '</textarea>';
    } else {
        $html .= '<input id="' . $id . '" type="' . e($type) . '" name="' . e($name) . '" value="' . e($value) . '"' . $attrs . '>';
    }
    if (!empty($o['error'])) $html .= '<p class="err">' . e($o['error']) . '</p>';
    if (!empty($o['help'])) $html .= '<p class="help">' . e($o['help']) . '</p>';
    return $html . '</div>';
}
