<?php
declare(strict_types=1);
require __DIR__ . '/src/bootstrap.php';
if (!is_file(__DIR__ . '/src/config.php')) { header('Location: install.php'); exit; }
$host = strtolower(explode(':', $_SERVER['HTTP_HOST'] ?? '')[0]);
if (!is_https() && !in_array($host, ['localhost', '127.0.0.1', '::1'], true) && (cfg()['force_https'] ?? true)) {
    header('Location: https://' . ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301); exit;
}
security_headers(true);
require __DIR__ . '/src/views.php';
start_session();
try {
    $core = q('SELECT v FROM ' . tbl('kv') . " WHERE k = 'core'")->fetch();
    $core = $core ? (json_decode($core['v'], true) ?: []) : [];
    $household = (string)($core['name'] ?? '') ?: 'Achara';
    $u = me();
    if (!$u) { auth_page('login', csrf_token(), '', $household); exit; }
    if ((int)$u['must_change']) { auth_page('change', csrf_token(), $u['name'], $household); exit; }
    touch_session();
    $kv = [];
    foreach (q('SELECT k, v, ver FROM ' . tbl('kv'))->fetchAll() as $r) if (can_read($u, $r['k'])) $kv[$r['k']] = ['ver' => (int)$r['ver'], 'v' => $r['v']];
    $prefs = json_decode((string)$u['prefs'], true) ?: [];
    $boot = ['user' => ['id' => (int)$u['id'], 'name' => $u['name'], 'email' => $u['email'], 'role' => $u['role'], 'perms' => perms_of($u), 'totp' => (int)$u['totp_on'] === 1],
             'csrf' => csrf_token(), 'prefs' => ['hidden' => array_values($prefs['hidden'] ?? [])], 'kv' => $kv];
} catch (Throwable $e) {
    error_log('Achara boot error: ' . $e->getMessage());
    http_response_code(500); echo 'Achara could not start. Check the database settings in src/config.php.'; exit;
}
$html = file_get_contents(__DIR__ . '/src/app.html');
$json = json_encode($boot, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
header('Content-Type: text/html; charset=utf-8');
echo str_replace('/*__BOOT__*/', 'window.__BOOT__=' . $json . ';', $html);
