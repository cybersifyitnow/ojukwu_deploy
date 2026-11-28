<?php
declare(strict_types=1);
require __DIR__ . '/src/bootstrap.php';
if (!is_file(__DIR__ . '/src/config.php')) { header('Location: install.php'); exit; }
$host = strtolower(explode(':', $_SERVER['HTTP_HOST'] ?? '')[0]);
if (!is_https() && !in_array($host, ['localhost', '127.0.0.1', '::1'], true) && (cfg()['force_https'] ?? true)) { header('Location: https://' . ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301); exit; }
security_headers(true);
header('Referrer-Policy: no-referrer');
require __DIR__ . '/src/views.php';
start_session();
$t = (string)($_GET['t'] ?? ''); if (!preg_match('/^[a-f0-9]{64}$/', $t)) $t = '';
$hh = 'Achara';
try { $c = q('SELECT v FROM ' . tbl('kv') . " WHERE k = 'core'")->fetch(); $c = $c ? (json_decode($c['v'], true) ?: []) : []; $hh = (string)($c['name'] ?? '') ?: 'Achara'; } catch (Throwable $e) {}
reset_page(csrf_token(), $t, $hh);
