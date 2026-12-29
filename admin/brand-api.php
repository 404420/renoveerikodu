<?php
declare(strict_types=1);
require __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/_brand.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
function rk_brand_response(int $code, array $response): void
{
    http_response_code($code);
    echo rk_brand_encode($response);
    exit;
}
$method = $_SERVER['REQUEST_METHOD'] ?? '';
if (!in_array($method, ['GET','POST'], true)) {
    header('Allow: GET, POST'); rk_brand_response(405, ['error'=>'method_not_allowed']);
}
// Never accept tokens in query strings or use session cookies as API authorization.
$credential = (string)($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
if (!preg_match('/^Bearer rkbcvi_[a-f0-9]{64}$/D', $credential)) {
    rk_brand_response(401, ['error'=>'invalid_credentials']);
}
try {
    $db = admin_db();
    $auth = rk_brand_auth($db, $credential);
    if (!$auth) rk_brand_response(401, ['error'=>'invalid_credentials']);
    $role = $auth['role_key'];
    if ($method === 'GET') {
        $context = rk_brand_context($db, $role);
        $db->prepare('UPDATE rk_brand_agents SET context_at=NOW(),context_revision=? WHERE role_key=? AND token_hash=?')
            ->execute([$context['revision'], $role, $auth['token_hash']]);
        rk_brand_response(200, $context);
    }
    if (!preg_match('/^application\/json(?:\s*;|$)/i', (string)($_SERVER['CONTENT_TYPE'] ?? ''))) {
        rk_brand_response(415, ['error'=>'json_required']);
    }
    $input = file_get_contents('php://input', false, null, 0, 100001);
    if ($input === false || strlen($input) > 100000) rk_brand_response(413, ['error'=>'request_too_large']);
    try {$payload = json_decode($input, true, 512, JSON_THROW_ON_ERROR);}
    catch (JsonException $e) {rk_brand_response(400, ['error'=>'invalid_json']);}
    if (!is_array($payload) || !is_string($payload['content'] ?? null) || !is_int($payload['revision'] ?? null)) {
        rk_brand_response(400, ['error'=>'content_and_revision_required']);
    }
    $context = rk_brand_context($db, $role);
    if ($payload['revision'] !== $context['revision']) {
        rk_brand_response(409, ['error'=>'stale_brand_revision','revision'=>$context['revision']]);
    }
    if ($role === 'quotes' && ($payload['pricing_snapshot'] ?? null) !== $context['pricing']['snapshot']) {
        rk_brand_response(409, ['error'=>'stale_price_snapshot','revision'=>$context['revision']]);
    }
    $check = rk_brand_validate($context['profile'], $payload['content']);
    $db->prepare('UPDATE rk_brand_agents SET check_at=NOW(),check_revision=?,check_status=? WHERE role_key=? AND token_hash=?')
        ->execute([$context['revision'], $check['status'], $role, $auth['token_hash']]);
    rk_brand_response(200, ['tenant'=>'rk-meistrid','role'=>$role,'revision'=>$context['revision']] + $check);
} catch (InvalidArgumentException $e) {
    rk_brand_response(400, ['error'=>'invalid_input']);
} catch (Throwable $e) {
    error_log('RK Brand API: ' . get_class($e));
    rk_brand_response(503, ['error'=>'brand_unavailable']);
}
