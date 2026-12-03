<?php
declare(strict_types=1);

/** API JSON do painel. Todas as rotas exigem sessão e token CSRF no cabeçalho X-CSRF-Token. */
function api_dispatch(string $path, string $method, array $user): void
{
    if ($method !== 'GET') csrf_check();
    try {
        // envio em partes
        if ($path === '/api/upload/init' && $method === 'POST') json_out(upload_init(json_in(), (int)$user['id']));
        if ($path === '/api/upload/chunk' && $method === 'POST') {
            $r = upload_chunk((string)get('id'), (int)get('offset'));
            json_out($r, !empty($r['mismatch']) ? 409 : 200);
        }
        if ($path === '/api/upload/complete' && $method === 'POST') {
            $in = json_in();
            json_out(['media' => upload_complete((string)($in['uploadId'] ?? ''), $in, (int)$user['id'])]);
        }

        // biblioteca
        if ($path === '/api/media' && $method === 'GET') api_media_list();
        if (preg_match('#^/api/media/(\d+)$#', $path, $m) && $method === 'GET') {
            $row = media_get((int)$m[1]);
            if (!$row) json_out(['error' => 'Mídia não encontrada.'], 404);
            $poster = media_get((int)$row['poster_id']);
            json_out(['media' => media_json($row) + ['posterThumb' => media_thumb_url($poster), 'usage' => media_usage((int)$row['id'])]]);
        }
        if (preg_match('#^/api/media/(\d+)$#', $path, $m) && $method === 'POST') {
            $in = json_in();
            $row = media_get((int)$m[1]);
            if (!$row) json_out(['error' => 'Mídia não encontrada.'], 404);
            $upd = [];
            if (array_key_exists('alt', $in)) $upd['alt'] = mb_substr(trim((string)$in['alt']), 0, 300);
            if (array_key_exists('name', $in) && trim((string)$in['name']) !== '') $upd['original_name'] = mb_substr(trim((string)$in['name']), 0, 200);
            update('media', $upd, (int)$row['id']);
            json_out(['media' => media_json(one('SELECT * FROM media WHERE id = ?', [(int)$row['id']]))]);
        }
        if (preg_match('#^/api/media/(\d+)/delete$#', $path, $m) && $method === 'POST') {
            $in = json_in();
            $use = media_usage((int)$m[1]);
            if ($use && empty($in['force'])) json_out(['error' => 'Esta mídia está em uso.', 'usage' => $use], 409);
            media_delete((int)$m[1]);
            json_out(['ok' => true]);
        }
        if (preg_match('#^/api/media/(\d+)/poster$#', $path, $m) && $method === 'POST') {
            $in = json_in();
            $video = media_get((int)$m[1]);
            $poster = media_get((int)($in['posterId'] ?? 0));
            if (!$video || $video['kind'] !== 'video') json_out(['error' => 'Vídeo não encontrado.'], 404);
            if ($poster && $poster['kind'] !== 'image') json_out(['error' => 'A capa precisa ser uma imagem.'], 422);
            $old = $video['poster_id'] ? one("SELECT * FROM media WHERE id = ? AND role = 'poster'", [(int)$video['poster_id']]) : null;
            update('media', ['poster_id' => $poster ? (int)$poster['id'] : null], (int)$video['id']);
            if ($old && (int)$old['id'] !== (int)($poster['id'] ?? 0) && !media_usage((int)$old['id'])) media_delete((int)$old['id']);
            json_out(['media' => media_json(one('SELECT * FROM media WHERE id = ?', [(int)$video['id']])), 'posterThumb' => media_thumb_url($poster)]);
        }

        // ordenação por arrastar
        if (preg_match('#^/api/sort/(projects|categories|services|clients)$#', $path, $m) && $method === 'POST') {
            $ids = json_in()['ids'] ?? [];
            db()->beginTransaction();
            foreach (array_values((array)$ids) as $i => $id) q('UPDATE ' . $m[1] . ' SET sort = ? WHERE id = ?', [$i, (int)$id]);
            db()->commit();
            json_out(['ok' => true]);
        }

        // ações rápidas
        if (preg_match('#^/api/projects/(\d+)/toggle$#', $path, $m) && $method === 'POST') {
            $p = one('SELECT * FROM projects WHERE id = ?', [(int)$m[1]]);
            if (!$p) json_out(['error' => 'Projeto não encontrado.'], 404);
            $field = (json_in()['field'] ?? '') === 'featured' ? 'featured' : 'status';
            if ($field === 'featured') {
                update('projects', ['featured' => $p['featured'] ? 0 : 1, 'updated_at' => now()], (int)$p['id']);
            } else {
                $pub = $p['status'] !== 'published';
                update('projects', ['status' => $pub ? 'published' : 'draft', 'published_at' => $p['published_at'] ?: ($pub ? now() : null), 'updated_at' => now()], (int)$p['id']);
            }
            $p = one('SELECT * FROM projects WHERE id = ?', [(int)$m[1]]);
            json_out(['status' => $p['status'], 'featured' => (int)$p['featured']]);
        }
        if ($path === '/api/showreel' && $method === 'POST') {
            $in = json_in();
            $v = media_get((int)($in['mediaId'] ?? 0));
            if (!$v || $v['kind'] !== 'video') json_out(['error' => 'Escolha um vídeo.'], 422);
            settings_save(['showreel_video_id' => (string)$v['id']]);
            json_out(['ok' => true]);
        }
        if (preg_match('#^/api/requests/(\d+)/status$#', $path, $m) && $method === 'POST') {
            $st = (string)(json_in()['status'] ?? '');
            if (!isset(request_statuses()[$st])) json_out(['error' => 'Status inválido.'], 422);
            update('requests', ['status' => $st, 'updated_at' => now()], (int)$m[1]);
            json_out(['ok' => true, 'newCount' => new_requests_count()]);
        }
    } catch (UserError $e) {
        json_out(['error' => $e->getMessage()], 422);
    }
    json_out(['error' => 'Rota não encontrada.'], 404);
}

function api_media_list(): void
{
    $kind = get('kind');
    $q = get('q');
    $page = max(1, (int)get('page', '1'));
    $per = 48;
    $where = ["role = 'library'"];
    $params = [];
    if (in_array($kind, ['image', 'video', 'file'], true)) { $where[] = 'kind = ?'; $params[] = $kind; }
    if ($q !== '') { $where[] = '(original_name ' . like_op() . ' ? OR alt ' . like_op() . ' ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }
    $sqlWhere = implode(' AND ', $where);
    $total = (int)val('SELECT COUNT(*) FROM media WHERE ' . $sqlWhere, $params);
    $rows = all('SELECT * FROM media WHERE ' . $sqlWhere . ' ORDER BY created_at DESC, id DESC LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per), $params);
    json_out([
        'items' => array_map('media_json', $rows),
        'total' => $total,
        'page' => $page,
        'more' => $page * $per < $total,
    ]);
}
