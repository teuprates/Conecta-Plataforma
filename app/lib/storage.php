<?php
declare(strict_types=1);

/*
 * Armazenamento dos arquivos de mídia.
 * - Supabase Storage, quando SUPABASE_URL e a chave de serviço estão definidas (Vercel e outras hospedagens sem disco permanente);
 * - pasta uploads/ do próprio servidor, nos demais casos (hospedagem PHP tradicional).
 * Os caminhos gravados no banco são os mesmos nos dois modos: "uploads/AAAA/MM/arquivo.ext".
 */

function storage_remote(): bool
{
    return SUPABASE_URL !== '' && SUPABASE_SERVICE_KEY !== '';
}

/** Chave pública (anon/publishable) usada pelo navegador apenas junto de um token de envio assinado. */
function storage_public_key(): string
{
    return env_value('SUPABASE_ANON_KEY') ?: env_value('SUPABASE_PUBLISHABLE_KEY');
}

function storage_object_path(string $path): string
{
    return implode('/', array_map('rawurlencode', explode('/', ltrim($path, '/'))));
}

/** Endereço público de um arquivo. */
function storage_url(string $path): string
{
    if ($path === '') return '';
    if (!storage_remote()) return url($path);
    return SUPABASE_URL . '/storage/v1/object/public/' . rawurlencode(SUPABASE_BUCKET) . '/' . storage_object_path($path);
}

/**
 * Requisição à API do Supabase Storage com a chave de serviço (somente no servidor).
 * @return array{0:int,1:array<string,string>,2:string} status, cabeçalhos (minúsculos) e corpo
 */
function sb_http(string $method, string $endpoint, ?string $body = null, array $headers = [], int $timeout = 30): array
{
    $ch = curl_init(SUPABASE_URL . '/storage/v1/' . ltrim($endpoint, '/'));
    $resHeaders = [];
    $h = array_merge([
        'Authorization: Bearer ' . SUPABASE_SERVICE_KEY,
        'apikey: ' . SUPABASE_SERVICE_KEY,
    ], $headers);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $h,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_NOBODY => $method === 'HEAD',
        CURLOPT_HEADERFUNCTION => function ($c, $line) use (&$resHeaders) {
            $p = explode(':', $line, 2);
            if (count($p) === 2) $resHeaders[strtolower(trim($p[0]))] = trim($p[1]);
            return strlen($line);
        },
    ]);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    $out = curl_exec($ch);
    if ($out === false) {
        $err = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException('Falha ao acessar o Supabase Storage: ' . $err);
    }
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    return [$status, $resHeaders, (string)$out];
}

function storage_bucket_path(string $path): string
{
    return rawurlencode(SUPABASE_BUCKET) . '/' . storage_object_path($path);
}

/** Token que permite ao navegador enviar UM arquivo para o caminho indicado (válido por 2 horas). */
function storage_sign_upload(string $path): string
{
    [$st, , $body] = sb_http('POST', 'object/upload/sign/' . storage_bucket_path($path), '{}', ['Content-Type: application/json', 'x-upsert: true']);
    $d = json_decode($body, true);
    $url = is_array($d) ? (string)($d['url'] ?? '') : '';
    parse_str((string)parse_url($url, PHP_URL_QUERY), $qs);
    $token = (string)($qs['token'] ?? ($d['token'] ?? ''));
    if ($st >= 300 || $token === '') {
        error_log('[conecta] assinatura de envio falhou (' . $st . '): ' . substr($body, 0, 300));
        throw new UserError('Não foi possível autorizar o envio no armazenamento. Verifique a configuração do Supabase.');
    }
    return $token;
}

/**
 * Tamanho total e primeiros bytes de um arquivo já enviado (para validar o tipo real do conteúdo).
 * @return array{0:int,1:string}|null
 */
function storage_probe(string $path, int $bytes = 8192): ?array
{
    [$st, $h, $body] = sb_http('GET', 'object/authenticated/' . storage_bucket_path($path), null, ['Range: bytes=0-' . ($bytes - 1)]);
    if ($st === 206 && preg_match('#/(\d+)\s*$#', $h['content-range'] ?? '', $m)) return [(int)$m[1], $body];
    if ($st === 200) return [strlen($body), substr($body, 0, $bytes)];
    return null;
}

function storage_get(string $path): ?string
{
    [$st, , $body] = sb_http('GET', 'object/authenticated/' . storage_bucket_path($path), null, [], 120);
    return $st === 200 ? $body : null;
}

function storage_put(string $path, string $bytes, string $mime): void
{
    [$st, , $body] = sb_http('POST', 'object/' . storage_bucket_path($path), $bytes, [
        'Content-Type: ' . $mime, 'x-upsert: true', 'Cache-Control: max-age=31536000',
    ], 120);
    if ($st >= 300) {
        error_log('[conecta] gravação no Storage falhou (' . $st . '): ' . substr($body, 0, 300));
        throw new UserError('Falha ao salvar o arquivo no armazenamento.');
    }
}

/** @param string[] $paths */
function storage_delete(array $paths): void
{
    $paths = array_values(array_filter($paths));
    if (!$paths) return;
    if (!storage_remote()) {
        foreach ($paths as $p) {
            $f = ROOT_DIR . '/' . $p;
            if (is_file($f) && str_starts_with(realpath($f) ?: '', realpath(UPLOADS_DIR) ?: '/nao-existe')) @unlink($f);
        }
        return;
    }
    try {
        sb_http('DELETE', 'object/' . rawurlencode(SUPABASE_BUCKET), json_encode(['prefixes' => $paths]), ['Content-Type: application/json']);
    } catch (Throwable $e) {
        error_log('[conecta] exclusão no Storage falhou: ' . $e->getMessage());
    }
}

/** Confere se o bucket existe; usado no instalador e em Configurações. */
function storage_bucket_ok(): bool
{
    if (!storage_remote()) return false;
    try {
        [$st] = sb_http('GET', 'bucket/' . rawurlencode(SUPABASE_BUCKET), null, [], 10);
        return $st === 200;
    } catch (Throwable $e) {
        return false;
    }
}

/** Configuração de envio direto (TUS) entregue ao navegador junto de cada token. */
function storage_client_config(): array
{
    return [
        'endpoint' => SUPABASE_URL . '/storage/v1/upload/resumable/sign',
        'apikey' => storage_public_key(),
        'bucket' => SUPABASE_BUCKET,
    ];
}
