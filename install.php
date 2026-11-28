<?php
declare(strict_types=1);
/* One-time installer. Locks itself after use and tries to delete itself. */
require __DIR__ . '/src/bootstrap.php';
require __DIR__ . '/src/schema.php';
header('X-Robots-Tag: noindex');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; script-src 'none'; form-action 'self'; frame-ancestors 'none'");
$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
if (is_file(__DIR__ . '/src/config.php') || is_file(__DIR__ . '/install.lock')) {
    http_response_code(403); echo 'Achara is already installed. Delete install.php from the server.'; exit;
}
session_name('ACHINST'); session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict', 'secure' => is_https()]); session_start();
if (empty($_SESSION['t'])) $_SESSION['t'] = bin2hex(random_bytes(24));
$codeFile = __DIR__ . '/setup-code.txt';
$err = ''; $done = false;
$v = ['driver' => 'mysql', 'host' => 'localhost', 'name' => '', 'user' => '', 'prefix' => 'ach_', 'hh' => 'Our household', 'fam' => '', 'aname' => '', 'aemail' => ''];
if (!is_file($codeFile)) $err = 'First create a file named setup-code.txt in the same folder as install.php (use cPanel File Manager). Put any secret phrase in it, then reload this page. This proves you control the hosting account.';
elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) if (isset($_POST[$k])) $v[$k] = trim((string)$_POST[$k]);
    try {
        if (!hash_equals($_SESSION['t'], (string)($_POST['t'] ?? ''))) throw new RuntimeException('Form expired. Reload and try again.');
        $code = trim((string)file_get_contents($codeFile));
        if ($code === '' || !hash_equals($code, trim((string)($_POST['code'] ?? '')))) throw new RuntimeException('The setup code does not match the contents of setup-code.txt.');
        if (!preg_match('/^[A-Za-z0-9_]{1,20}$/', $v['prefix'])) throw new RuntimeException('Table prefix may only use letters, numbers and underscore.');
        if (!filter_var($v['aemail'], FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Enter a valid email for the first administrator.');
        if ($v['aname'] === '') throw new RuntimeException('Enter the administrator name.');
        $pw = (string)($_POST['apw'] ?? '');
        if ($pw !== (string)($_POST['apw2'] ?? '')) throw new RuntimeException('The two passwords do not match.');
        if ($m = valid_password($pw, $v['aemail'])) throw new RuntimeException($m);
        $cfg = ['driver' => $v['driver'] === 'sqlite' ? 'sqlite' : 'mysql', 'prefix' => $v['prefix'], 'force_https' => true];
        if ($cfg['driver'] === 'sqlite') {
            $dir = __DIR__ . '/src/data'; if (!is_dir($dir) && !@mkdir($dir, 0700, true)) throw new RuntimeException('Cannot create src/data.');
            $cfg['sqlite'] = $dir . '/achara-' . bin2hex(random_bytes(6)) . '.sqlite';
        } else {
            $cfg += ['host' => $v['host'], 'name' => $v['name'], 'user' => $v['user'], 'pass' => (string)($_POST['dbpass'] ?? '')];
        }
        $pdo = $cfg['driver'] === 'sqlite'
            ? new PDO('sqlite:' . $cfg['sqlite'], null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION])
            : new PDO('mysql:host=' . $cfg['host'] . ';dbname=' . $cfg['name'] . ';charset=utf8mb4', $cfg['user'], $cfg['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        foreach (schema_sql($cfg['driver'], $cfg['prefix']) as $sql) $pdo->exec($sql);
        $p = $cfg['prefix'];
        if ((int)$pdo->query("SELECT COUNT(*) FROM {$p}users")->fetchColumn() > 0) throw new RuntimeException('That database already has Achara users. Use a different prefix or empty database.');
        $now = gmdate('Y-m-d H:i:s');
        $pdo->prepare("INSERT INTO {$p}users (email,name,pass_hash,role,perms,prefs,active,must_change,sv,created_at) VALUES (?,?,?,?,?,?,1,0,1,?)")
            ->execute([strtolower($v['aemail']), $v['aname'], password_hash($pw, PASSWORD_DEFAULT), 'admin', '{}', '{}', $now]);
        $fam = trim(preg_replace('/\s+family$/i', '', trim($v['fam']))); $fam = mb_substr($fam !== '' ? $fam : 'Family', 0, 60);
        $core = json_encode(['name' => $v['hh'] ?: 'Our household', 'currency' => 'NGN', 'weekStart' => 1, 'house' => [], 'site' => ['family' => $fam]], JSON_UNESCAPED_UNICODE);
        $pdo->prepare("INSERT INTO {$p}kv (k,v,ver,updated_at,updated_by) VALUES ('core',?,1,?,1)")->execute([$core, $now]);
        $pdo->prepare("INSERT INTO {$p}audit (at,user_id,ip,event,detail) VALUES (?,?,?,?,?)")->execute([$now, 1, client_ip(), 'install', 'Installed']);
        $php = "<?php\nreturn " . var_export($cfg, true) . ";\n";
        if (file_put_contents(__DIR__ . '/src/config.php', $php, LOCK_EX) === false) throw new RuntimeException('Could not write src/config.php. Check folder permissions.');
        @chmod(__DIR__ . '/src/config.php', 0600);
        @file_put_contents(__DIR__ . '/install.lock', $now);
        @unlink($codeFile); @unlink(__FILE__);
        $done = true;
    } catch (Throwable $e) { $err = $e instanceof PDOException ? 'Database error: ' . $e->getMessage() : $e->getMessage(); }
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Install Achara</title>
<style>:root{color-scheme:dark}*{box-sizing:border-box}body{margin:0;background:#060A13;color:#ECEFF5;font:15px/1.5 system-ui,sans-serif;display:grid;place-items:start center;padding:28px}
.b{width:min(560px,100%)}h1{font-weight:600;letter-spacing:.25em;color:#E6D3A8;margin:0 0 4px}p{color:#8691A6}form{background:#0E1628;border:1px solid #ffffff14;border-radius:16px;padding:22px;display:grid;gap:12px}
label{font-size:12px;color:#8691A6;display:block;margin-bottom:4px}input,select{width:100%;background:#0A1120;border:1px solid #ffffff18;border-radius:9px;color:#ECEFF5;padding:11px;font:inherit}
button{height:46px;border:0;border-radius:10px;background:linear-gradient(135deg,#E0C691,#B6955A);font:600 15px system-ui;cursor:pointer}.e{background:#3a1a16;border:1px solid #7a3328;color:#ffb4a6;padding:10px 12px;border-radius:9px}
.ok{background:#12301f;border:1px solid #2c6b45;color:#a8f0c4;padding:14px;border-radius:10px}h3{margin:10px 0 0;font-size:13px;color:#C9A96E;letter-spacing:.1em;text-transform:uppercase}.r{display:grid;grid-template-columns:1fr 1fr;gap:10px}</style></head><body><div class="b">
<h1>ACHARA</h1><p>One-time setup. Takes about a minute.</p>
<?php if ($done): ?><div class="ok"><b>Installed.</b> Your administrator account is ready. install.php has been removed (if it still shows in File Manager, delete it). <a style="color:#E6D3A8" href="portal.php">Go to sign in</a> or <a style="color:#E6D3A8" href="./">view the family website</a>.</div>
<?php else: ?>
<?php if ($err): ?><div class="e"><?= $h($err) ?></div><?php endif; ?>
<?php if (is_file($codeFile)): ?>
<form method="post" autocomplete="off"><input type="hidden" name="t" value="<?= $h($_SESSION['t']) ?>">
<h3>1. Proof</h3><div><label>Setup code (the text you put in setup-code.txt)</label><input name="code" required></div>
<h3>2. Database</h3>
<div><label>Type</label><select name="driver"><option value="mysql" <?= $v['driver']==='mysql'?'selected':'' ?>>MySQL / MariaDB (cPanel default)</option><option value="sqlite" <?= $v['driver']==='sqlite'?'selected':'' ?>>SQLite file (no MySQL available)</option></select></div>
<div class="r"><div><label>MySQL host</label><input name="host" value="<?= $h($v['host']) ?>"></div><div><label>Database name</label><input name="name" value="<?= $h($v['name']) ?>" placeholder="cpuser_achara"></div></div>
<div class="r"><div><label>Database user</label><input name="user" value="<?= $h($v['user']) ?>" placeholder="cpuser_achara"></div><div><label>Database password</label><input name="dbpass" type="password"></div></div>
<div><label>Table prefix</label><input name="prefix" value="<?= $h($v['prefix']) ?>"></div>
<h3>3. Household and first administrator</h3>
<div class="r"><div><label>Household name (private app)</label><input name="hh" value="<?= $h($v['hh']) ?>"></div><div><label>Family name (public website)</label><input name="fam" value="<?= $h($v['fam']) ?>" placeholder="e.g. Ojukwu" required></div></div>
<div class="r"><div><label>Your name</label><input name="aname" value="<?= $h($v['aname']) ?>" required></div><div><label>Your email (used to sign in)</label><input name="aemail" type="email" value="<?= $h($v['aemail']) ?>" required></div></div>
<div class="r"><div><label>Password (10+ characters)</label><input name="apw" type="password" required></div><div><label>Repeat password</label><input name="apw2" type="password" required></div></div>
<button>Install Achara</button></form><?php endif; ?>
<?php endif; ?></div></body></html>
