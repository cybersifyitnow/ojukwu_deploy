<?php
declare(strict_types=1);
require __DIR__ . '/src/bootstrap.php';
require __DIR__ . '/src/legacy.php';
if (!is_file(__DIR__ . '/src/config.php')) { header('Location: install.php'); exit; }
$host = strtolower(explode(':', $_SERVER['HTTP_HOST'] ?? '')[0]);
if (!is_https() && !in_array($host, ['localhost', '127.0.0.1', '::1'], true) && (cfg()['force_https'] ?? true)) { header('Location: https://' . ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301); exit; }
security_headers(false);
header('Cache-Control: no-cache');
start_session();
try { $pub = legacy_public(); } catch (Throwable $e) { error_log($e->getMessage()); $pub = ['stories'=>[],'achieve'=>[],'events'=>[],'museum'=>[],'branches'=>[],'origins'=>[]]; }
$csrf = csrf_token();
try { $SITE = site_cfg(); } catch (Throwable $e) { $SITE = site_defaults(); }
$FAM = $SITE['family'];
ob_start(function ($out) use ($SITE) {
  $hs = fn($x) => htmlspecialchars($x, ENT_QUOTES, 'UTF-8');
  $intro = str_replace('{family}', $SITE['family'], $SITE['intro']);
  $hl = $hs($SITE['headline']);
  return str_replace(['{{HEADLINE}}', '{{INTRO}}', '{{FAMU}}', '{{FAMl}}', '{{FAM}}', '{{MOTTO}}', '{{SITECSS}}', '{{CONTACT}}', '{{CLOSING}}'], [$hl, $hs($intro), $hs(mb_strtoupper($SITE['family'])), $hs(strtolower($SITE['family'])), $hs($SITE['family']), $hs($SITE['motto']), site_css($SITE['colors']), $SITE['email'] ? '<a href="mailto:' . $hs($SITE['email']) . '">' . $hs($SITE['email']) . '</a>' : '', $hs($SITE['closing'])], $out);
});
$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
$P = (string)($_GET['p'] ?? 'home');
$PAGES = ['home'=>'Home','story'=>'Our Story','tree'=>'Family Tree','origins'=>'Our Origins','branches'=>'Family Branches','museum'=>'Heritage Museum','achievements'=>'Achievements','events'=>'Events','diaspora'=>'Global Diaspora','join'=>'Join the Family Portal','privacy'=>'Privacy','governance'=>'Governance','contact'=>'Contact'];
if (!isset($PAGES[$P])) { http_response_code(404); $P = 'home'; }
$NAV = ['story'=>'Our Story','tree'=>'Family Tree','origins'=>'Origins','branches'=>'Branches','museum'=>'Museum','achievements'=>'Achievements','events'=>'Events','diaspora'=>'Diaspora'];
$u = fn($p) => 'index.php?p=' . $p;
$LEVELS = [['Verified','Supported by documents or by independent testimony that agrees.','v'],['Oral account','Handed down by an elder and recorded, with the teller named.','o'],['Reported','Told to us by a member and not yet checked.','r'],['Disputed','Accounts disagree. Both are kept, side by side.','d'],['Unknown','We do not know yet, and we say so.','u']];
function chip(string $e): string { $m = ['verified'=>'Verified','oral'=>'Oral account','reported'=>'Reported','disputed'=>'Disputed','unknown'=>'Unknown']; $k = strtolower($e); return isset($m[$k]) ? '<span class="chip c-' . $k . '">' . $m[$k] . '</span>' : ''; }
function empty_state(string $t, string $cta, string $href): string { return '<div class="empty"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M12 3v18M3 12h18"/><circle cx="12" cy="12" r="9"/></svg><p>' . $t . '</p><a class="btn ghost" href="' . $href . '">' . $cta . '</a></div>'; }
$title = ($P === 'home' ? '{{FAM}} Family Legacy' : $PAGES[$P] . ' · {{FAM}} Family Legacy');
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $h($title) ?></title>
<meta name="description" content="{{FAM}} Family Legacy: a shared digital home for preserving our family history, celebrating our people and connecting generations.">
<meta name="theme-color" content="#090909">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,500;9..144,600&family=Public+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{--forest:#173E32;--forest2:#0F2D24;--gold:#A7833D;--goldl:#D8BC82;--ivory:#F7F3E9;--ivory2:#EFE8D6;--bronze:#76552E;--char:#252A27;--muted:#5E655F;--line:rgba(37,42,39,.14);--r:14px;--ease:cubic-bezier(.2,.7,.2,1)}
*{box-sizing:border-box}html{scroll-behavior:smooth}body{margin:0;background:var(--ivory);color:var(--char);font:17px/1.65 'Public Sans',system-ui,sans-serif;-webkit-font-smoothing:antialiased}
h1,h2,h3{font-family:'Fraunces',Georgia,serif;font-weight:500;line-height:1.08;letter-spacing:-.01em;margin:0}
a{color:inherit}img,svg{max-width:100%}.wrap{width:min(1180px,100% - 40px);margin-inline:auto}
.skip{position:absolute;left:-999px;top:8px;background:var(--ivory);color:var(--char);padding:10px 14px;border-radius:8px;z-index:100}.skip:focus{left:12px}
:focus-visible{outline:3px solid var(--gold);outline-offset:3px;border-radius:6px}
header.top{position:sticky;top:0;z-index:50;background:rgba(247,243,233,.9);backdrop-filter:blur(12px);border-bottom:1px solid var(--line)}
.bar{display:flex;align-items:center;gap:20px;min-height:72px}.brand{display:flex;align-items:center;gap:12px;text-decoration:none}
.brand b{font-family:'Fraunces',serif;font-weight:600;letter-spacing:.14em;font-size:15px;display:block;line-height:1.1}.brand small{display:block;font-size:10.5px;letter-spacing:.2em;color:var(--bronze);text-transform:uppercase}
nav.main{margin-left:auto;display:flex;gap:4px;align-items:center}nav.main a{padding:10px 12px;border-radius:9px;text-decoration:none;font-size:14.5px;color:var(--char);min-height:44px;display:inline-flex;align-items:center}
nav.main a:hover{background:var(--ivory2)}nav.main a[aria-current=page]{color:var(--forest);font-weight:600;box-shadow:inset 0 -2px 0 var(--gold);border-radius:0}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:48px;padding:0 24px;border-radius:999px;border:0;background:var(--forest);color:var(--ivory);font:600 15px 'Public Sans',sans-serif;text-decoration:none;cursor:pointer;transition:transform .25s var(--ease),background .25s,box-shadow .25s}
.btn:hover{background:var(--forest2);transform:translateY(-2px);box-shadow:0 10px 24px rgba(23,62,50,.25)}.btn:active{transform:none}
.btn.gold{background:var(--goldl);color:#1b1608}.btn.gold:hover{background:#e6cf9c}.btn.ghost{background:transparent;color:var(--forest);box-shadow:inset 0 0 0 1.5px var(--forest)}.btn.ghost:hover{background:var(--forest);color:var(--ivory)}
.btn.ghostl{background:transparent;color:var(--ivory);box-shadow:inset 0 0 0 1.5px rgba(247,243,233,.6)}.btn.ghostl:hover{background:rgba(247,243,233,.12)}
.menu{display:none;margin-left:auto;min-width:48px;min-height:48px;border:1.5px solid var(--line);background:transparent;border-radius:12px;cursor:pointer}
.hero{position:relative;background:var(--forest);color:var(--ivory);overflow:hidden;isolation:isolate}
.hero:before{content:"";position:absolute;inset:0;z-index:-1;opacity:.5;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='56' height='56' viewBox='0 0 56 56' fill='none' stroke='%23A7833D' stroke-opacity='.35'%3E%3Cpath d='M28 4l24 24-24 24L4 28z'/%3E%3Cpath d='M28 16l12 12-12 12-12-12z'/%3E%3C/svg%3E");mask-image:linear-gradient(110deg,transparent 30%,#000 100%);-webkit-mask-image:linear-gradient(110deg,transparent 30%,#000 100%)}
.hero .g{display:grid;grid-template-columns:1.15fr .85fr;gap:56px;align-items:center;padding:clamp(56px,9vw,120px) 0}
.eyebrow{font-size:12.5px;letter-spacing:.22em;text-transform:uppercase;color:var(--goldl);font-weight:600;display:flex;align-items:center;gap:12px}.eyebrow:before{content:"";width:34px;height:1px;background:currentColor}
.hero h1{font-size:clamp(46px,7.4vw,98px);margin:18px 0 22px;letter-spacing:-.025em}.hero h1 em{font-style:italic;color:var(--goldl);font-weight:400}
.hero p.lead{font-size:clamp(18px,2vw,21px);max-width:34em;color:rgba(247,243,233,.86);margin:0 0 30px}.cta{display:flex;gap:12px;flex-wrap:wrap}
.motto{margin-top:34px;font-family:'Fraunces',serif;font-style:italic;color:var(--goldl);font-size:18px}
.ladder{background:rgba(247,243,233,.06);border:1px solid rgba(216,188,130,.35);border-radius:22px;padding:26px;backdrop-filter:blur(6px)}
.ladder h2{font-size:22px;color:var(--ivory);margin-bottom:6px}.ladder p.s{margin:0 0 16px;color:rgba(247,243,233,.75);font-size:14.5px}
.lv{display:grid;grid-template-columns:auto 1fr;gap:14px;padding:12px 0;border-top:1px solid rgba(216,188,130,.22);align-items:start}.lv p{margin:0;font-size:14.5px;color:rgba(247,243,233,.82);line-height:1.5}
.chip{display:inline-flex;align-items:center;gap:6px;font-size:12.5px;font-weight:600;padding:4px 11px;border-radius:999px;white-space:nowrap}.chip:before{content:"";width:8px;height:8px;border-radius:50%;background:currentColor}
.c-verified{background:#DCEBDD;color:#1d5a34}.c-oral{background:#F1E3C4;color:#7a5410}.c-reported{background:#E3E7EE;color:#3b4a66}.c-disputed{background:#F2D9D3;color:#8a2c1c}.c-unknown{background:#E8E4DA;color:#5a5648}
.sec{padding:clamp(64px,9vw,120px) 0}.sec.alt{background:var(--ivory2)}.sec.dark{background:var(--forest);color:var(--ivory)}
.sh{display:grid;grid-template-columns:.4fr 1fr;gap:40px;align-items:end;margin-bottom:48px}.sh .num{font-family:'Fraunces',serif;font-size:14px;letter-spacing:.2em;color:var(--bronze);text-transform:uppercase}.dark .sh .num{color:var(--goldl)}
.sh h2{font-size:clamp(34px,4.6vw,60px)}.sh p{margin:14px 0 0;color:var(--muted);max-width:40em}.dark .sh p{color:rgba(247,243,233,.78)}
.split{display:grid;grid-template-columns:1fr 1fr;gap:clamp(32px,6vw,88px);align-items:start}.prose p{margin:0 0 1em;max-width:36em}
.rel{display:grid;gap:0;border-top:1px solid var(--line)}.rel div{display:grid;grid-template-columns:200px 1fr;gap:20px;padding:18px 0;border-bottom:1px solid var(--line)}.rel b{font-family:'Fraunces',serif;font-weight:500;font-size:19px}.rel span{color:var(--muted)}
.rail{display:grid;gap:0;counter-reset:i}.rail li{list-style:none;display:grid;grid-template-columns:64px 1fr;gap:18px;padding:22px 0;border-top:1px solid var(--line)}.rail li:before{counter-increment:i;content:counter(i,decimal-leading-zero);font-family:'Fraunces',serif;font-size:30px;color:var(--gold)}
.dark .rail li:before{color:var(--goldl)}.rail h3{font-size:22px;margin-bottom:4px}.rail p{margin:0;color:var(--muted)}.rail{padding:0;margin:0}
.cols{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:22px}
.item{background:#fff;border:1px solid var(--line);border-radius:var(--r);padding:26px;transition:transform .3s var(--ease),box-shadow .3s}.item:hover{transform:translateY(-4px);box-shadow:0 16px 36px rgba(37,42,39,.1)}
.item h3{font-size:22px;margin:10px 0 8px}.item p{margin:0 0 8px;color:var(--muted);font-size:15.5px}.item .meta{font-size:13px;color:var(--bronze);letter-spacing:.04em}
.empty{border:1.5px dashed rgba(118,85,46,.4);border-radius:var(--r);padding:34px;text-align:center;color:var(--bronze);display:grid;justify-items:center;gap:12px;background:rgba(255,255,255,.4)}.empty p{margin:0;max-width:34em;color:var(--char)}
.dark .empty{background:rgba(255,255,255,.04);border-color:rgba(216,188,130,.4);color:var(--goldl)}.dark .empty p{color:var(--ivory)}.dark .btn.ghost{color:var(--ivory);box-shadow:inset 0 0 0 1.5px rgba(247,243,233,.6)}.dark .btn.ghost:hover{background:rgba(247,243,233,.14);color:var(--ivory)}
.regions{display:flex;flex-wrap:wrap;gap:10px 14px;margin:0;padding:0;list-style:none}.regions li{font-family:'Fraunces',serif;font-size:clamp(24px,3.4vw,40px);color:var(--ivory);padding:4px 0}.regions li+li:before{content:"·";color:var(--goldl);margin-right:14px}
.tree{display:grid;gap:14px}.node{display:flex;align-items:center;gap:12px}.node i{display:block;height:2px;background:var(--gold);flex:1;opacity:.6}.node span{padding:10px 16px;border-radius:12px;background:var(--forest);color:var(--ivory);font-size:14px;white-space:nowrap}.node span.o{background:transparent;color:var(--char);box-shadow:inset 0 0 0 1.5px var(--bronze)}
form.join{display:grid;gap:16px;background:#fff;border:1px solid var(--line);border-radius:20px;padding:clamp(22px,4vw,40px);box-shadow:0 20px 50px rgba(37,42,39,.08)}
.fgrid{display:grid;grid-template-columns:1fr 1fr;gap:16px}.full{grid-column:1/-1}label{display:block;font-size:14px;font-weight:600;margin-bottom:6px}label small{font-weight:400;color:var(--muted)}
input,select,textarea{width:100%;font:inherit;padding:13px 14px;border:1.5px solid rgba(37,42,39,.25);border-radius:11px;background:var(--ivory);color:var(--char);min-height:48px}textarea{min-height:110px;resize:vertical}
input:focus,select:focus,textarea:focus{outline:none;border-color:var(--forest);box-shadow:0 0 0 4px rgba(167,131,61,.25)}
.chk{display:flex;gap:12px;align-items:flex-start;font-weight:400}.chk input{width:22px;min-height:22px;height:22px;margin-top:3px;accent-color:var(--forest)}.hp{position:absolute;left:-9999px}
.msg{padding:14px 16px;border-radius:11px;font-size:15px;display:none}.msg.err{display:block;background:#F7DDD7;color:#7a2416}.msg.ok{display:block;background:#DCEBDD;color:#1d5a34}
.pagehead{background:var(--forest);color:var(--ivory);padding:clamp(48px,7vw,90px) 0}.pagehead h1{font-size:clamp(40px,6vw,76px);margin-top:12px}.pagehead p{max-width:40em;color:rgba(247,243,233,.82);margin:16px 0 0}
.crumb{font-size:14px;color:var(--goldl);text-decoration:none}.crumb:hover{text-decoration:underline}
footer{background:var(--forest2);color:rgba(247,243,233,.8);padding:64px 0 28px}footer .fg{display:grid;grid-template-columns:1.3fr repeat(3,1fr);gap:36px}footer h4{font:600 12px 'Public Sans';letter-spacing:.2em;text-transform:uppercase;color:var(--goldl);margin:0 0 14px}
footer a{display:block;text-decoration:none;padding:6px 0;font-size:15px}footer a:hover{color:var(--goldl)}footer .legal{margin-top:44px;padding-top:20px;border-top:1px solid rgba(216,188,130,.2);display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;font-size:13.5px}
.rv{opacity:0;transform:translateY(22px);transition:opacity .8s var(--ease),transform .8s var(--ease)}.rv.in{opacity:1;transform:none}
.note{font-size:14px;color:var(--muted);border-left:3px solid var(--gold);padding:4px 0 4px 14px;max-width:44em}
@media(max-width:900px){.hero .g,.split,.sh{grid-template-columns:1fr}.sh{gap:12px}footer .fg{grid-template-columns:1fr 1fr}.rel div{grid-template-columns:1fr;gap:4px}nav.main{display:none}.menu{display:inline-grid;place-items:center}
nav.main.open{display:flex;position:absolute;left:0;right:0;top:72px;flex-direction:column;align-items:stretch;background:var(--ivory);padding:12px 20px 20px;border-bottom:1px solid var(--line);gap:0}nav.main.open a{padding:14px 8px}}
@media(max-width:560px){.fgrid{grid-template-columns:1fr}footer .fg{grid-template-columns:1fr}.node span{white-space:normal}}
@media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}.rv{opacity:1;transform:none;transition:none}.btn,.item{transition:none}}
</style><link rel="stylesheet" href="assets/lux.css"><style>{{SITECSS}}</style><script>document.documentElement.className+=' js'</script></head><body>
<div id="ld" aria-hidden="true"><svg viewBox="0 0 100 100" fill="none" stroke="var(--gold)" stroke-width="1.6" stroke-linecap="round"><circle cx="50" cy="50" r="44"/><circle cx="50" cy="50" r="38" opacity=".5"/><path d="M50 30v40M50 42c-9 0-14-6-14-12m14 12c9 0 14-6 14-12M50 54c-7 0-10-5-10-10m10 10c7 0 10-5 10-10M50 70c-4 3-7 6-9 10M50 70c4 3 7 6 9 10"/></svg></div>
<a class="skip" href="#main">Skip to content</a>
<header class="top"><div class="wrap bar">
<a class="brand" href="<?= $u('home') ?>" aria-label="{{FAM}} Family Legacy, home"><svg width="40" height="40" viewBox="0 0 48 48" fill="none" aria-hidden="true"><rect x="1" y="1" width="46" height="46" rx="12" fill="#173E32"/><path d="M24 10v28M24 18c-6 0-9 4-9 8m9-8c6 0 9 4 9 8M24 26c-4 0-6 3-6 6m6-6c4 0 6 3 6 6" stroke="#D8BC82" stroke-width="1.8" stroke-linecap="round"/></svg><span><b>{{FAMU}}</b><small>Family Legacy</small></span></a>
<button class="menu" id="mn" aria-expanded="false" aria-controls="nv" aria-label="Menu"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
<nav class="main" id="nv" aria-label="Main"><?php foreach ($NAV as $k => $l): ?><a href="<?= $u($k) ?>" <?= $P === $k ? 'aria-current="page"' : '' ?>><?= $h($l) ?></a><?php endforeach; ?><a class="btn" style="margin-left:8px;min-height:44px;padding:0 20px;color:var(--ivory)" href="portal.php">Family Portal</a></nav>
</div></header>
<main id="main">
<?php
function section_head(string $n, string $t, string $p = ''): void { echo '<div class="sh rv"><div class="num">' . $n . '</div><div><h2>' . $t . '</h2>' . ($p ? '<p>' . $p . '</p>' : '') . '</div></div>'; }
function cards(array $rows, callable $fn): void { echo '<div class="cols">'; foreach ($rows as $r) echo '<article class="item rv">' . $fn($r) . '</article>'; echo '</div>'; }
global $pub, $h, $u, $LEVELS, $SITE;
$fullp = $P !== 'home';
function s_story($full) { global $pub, $h, $u;
  echo '<section class="sec" id="story"><div class="wrap">'; section_head('01 · Our Story', 'A family remembered, not invented.', 'Origins, traditions, milestones and the voices of our elders. Nothing appears here until it has been reviewed by someone other than the person who wrote it.');
  if ($pub['stories']) cards($full ? $pub['stories'] : array_slice($pub['stories'], 0, 3), fn($s) => chip($s['evidence']) . '<h3>' . $h($s['title']) . '</h3><p>' . nl2br($h($full ? $s['body'] : mb_substr($s['body'], 0, 220) . (mb_strlen($s['body']) > 220 ? '…' : ''))) . '</p><div class="meta">' . $h(ucfirst($s['kind'])) . ($s['when'] ? ' · ' . $h($s['when']) : '') . '</div>');
  else echo empty_state('The first chapters are being gathered from our elders and our documents. When they are reviewed and approved, they will appear here.', 'Contribute a memory', $u('join'));
  echo '</div></section>'; }
function s_roots($full) { global $pub, $h, $u;
  echo '<section class="sec alt" id="origins"><div class="wrap"><div class="split"><div class="rv"><div class="sh" style="display:block;margin:0 0 24px"><div class="num">02 · Discover Our Roots</div><h2 style="margin-top:12px">Where we come from, kept apart from where we live.</h2></div><div class="prose"><p>Paternal and maternal origins are recorded as villages, towns, local government areas, states and countries, each with its own level of evidence. Ancestral places are never mixed with anyone\'s present address.</p><p>An interactive ancestral map follows once the first places have been verified by the family.</p></div></div><div class="rv">';
  if ($pub['origins']) { echo '<div class="rel">'; foreach ($pub['origins'] as $o) echo '<div><b>' . $h($o['name']) . '</b><span>' . $h(ucfirst($o['side'])) . ' · ' . $h($o['kind']) . ($o['area'] ? ' · ' . $h($o['area']) : '') . ' ' . chip($o['evidence']) . '</span></div>'; echo '</div>'; }
  else echo empty_state('No ancestral place has been approved for publication yet. We will not guess.', 'Share what you know', $u('join'));
  echo '</div></div></div></section>'; }
function s_tree($full) { global $h, $u;
  echo '<section class="sec" id="tree"><div class="wrap">'; section_head('03 · The Family Tree', 'Every link carries its evidence.', 'The tree is for signed-in members, because it names living people. Behind the sign-in it holds far more than father and mother.');
  echo '<div class="split"><div class="rel rv">';
  foreach ([['Biological parentage','Both lines, paternal and maternal.'],['Adoption and guardianship','Recorded as what they are, never hidden.'],['Step and half relations','Shown with the parent they share.'],['Marriages','Several marriages per person, each with dates.'],['Relationship finder','Pick two people and see the documented path between them. If the record is incomplete, it says so.']] as $r) echo '<div><b>' . $h($r[0]) . '</b><span>' . $h($r[1]) . '</span></div>';
  echo '</div><div class="rv"><div class="tree" aria-hidden="true"><div class="node"><span>Parent</span><i></i><span>Parent</span></div><div class="node"><span class="o">Adopted</span><i></i><span>Child</span><i></i><span class="o">Half-sibling</span></div><div class="node"><span>Spouse</span><i></i><span>Member</span><i></i><span class="o">Step-relation</span></div></div><p class="note" style="margin-top:22px">A relationship is never inferred where evidence is missing. If two members have no documented connection, the finder reports exactly that.</p><p style="margin-top:22px"><a class="btn" href="portal.php">Sign in to the family tree</a></p></div></div></div></section>'; }
function s_branches($full) { global $pub, $h, $u;
  echo '<section class="sec alt" id="branches"><div class="wrap">'; section_head('04 · Our Family Branches', 'Each branch tends its own records.', 'A branch administrator manages only their own branch: its members, announcements, photographs and gatherings.');
  if ($pub['branches']) cards($pub['branches'], fn($b) => chip($b['evidence']) . '<h3>' . $h($b['name']) . '</h3><p>' . nl2br($h($b['description'])) . '</p>');
  else echo empty_state('Branches appear here once the Family Council has approved them.', 'Tell us your branch', $u('join'));
  echo '</div></section>'; }
function s_museum($full) { global $pub, $h, $u;
  echo '<section class="sec dark" id="museum"><div class="wrap">'; section_head('05 · Heritage Museum', 'Photographs, letters, voices.', 'Every item keeps its provenance: who gave it, when, and what is known about it. Originals are preserved untouched.');
  echo '<ul class="rail rv">'; foreach ([['Photographs and portraits','Family ceremonies, buildings and places.'],['Documents and letters','Scanned with their history attached.'],['Oral histories','Recorded in the teller\'s own voice, with transcript.'],['Cultural objects and memorials','Described, located and credited.']] as $m) echo '<li><div><h3>' . $m[0] . '</h3><p style="color:rgba(247,243,233,.75)">' . $m[1] . '</p></div></li>'; echo '</ul>';
  if ($pub['museum']) { echo '<div style="margin-top:40px"></div>'; cards($pub['museum'], fn($m) => '<div class="meta">' . $h(ucfirst($m['kind'])) . ($m['date'] ? ' · ' . $h($m['date']) : '') . '</div><h3 style="color:var(--char)">' . $h($m['title']) . '</h3><p>' . nl2br($h($m['description'])) . '</p><div class="meta">Provenance: ' . $h($m['provenance'] ?: 'to be recorded') . ($m['contributor'] ? ' · Given by ' . $h($m['contributor']) : '') . '</div>'); }
  else echo '<div style="margin-top:36px">' . empty_state('The museum opens with its first approved items.', 'Offer an item', $u('join')) . '</div>';
  echo '</div></section>'; }
function s_ach($full) { global $pub, $h, $u;
  echo '<section class="sec" id="achievements"><div class="wrap">'; section_head('06 · Family Achievements', 'Celebrated, once confirmed.', 'Education, business, leadership, public service, the arts, sport, community and humanitarian work. Each entry is reviewed, and the person named has agreed to it.');
  if ($pub['achieve']) cards($pub['achieve'], fn($a) => '<div class="meta">' . $h($a['field']) . ($a['year'] ? ' · ' . $h($a['year']) : '') . '</div><h3>' . $h($a['title']) . '</h3><p><b>' . $h($a['who']) . '</b></p><p>' . nl2br($h($a['summary'])) . '</p>');
  else echo empty_state('Achievements appear after review and with the consent of the person named.', 'Submit an achievement', $u('join'));
  echo '</div></section>'; }
function s_events($full) { global $pub, $h, $u;
  echo '<section class="sec alt" id="events"><div class="wrap">'; section_head('07 · Events and Gatherings', 'Reunions, ceremonies, meetings.', 'Public gatherings are listed here. Private family events, RSVPs and galleries are inside the portal.');
  if ($pub['events']) { echo '<div class="rel rv">'; foreach ($pub['events'] as $e) echo '<div><b>' . $h($e['date']) . '</b><span><strong style="color:var(--char)">' . $h($e['title']) . '</strong> · ' . $h(ucfirst($e['kind'])) . ($e['place'] ? ' · ' . $h($e['place']) : '') . ($e['summary'] ? '<br>' . $h($e['summary']) : '') . '</span></div>'; echo '</div>'; }
  else echo empty_state('No public event is scheduled. Members can see family events in the portal.', 'Open the portal', 'portal.php');
  echo '</div></section>'; }
function s_dia($full) { global $u;
  echo '<section class="sec dark" id="diaspora"><div class="wrap">'; section_head('08 · Our Global Diaspora', 'One family, many time zones.', 'Opt-in regional directories and local representatives. Nobody\'s home address is ever shown.');
  echo '<ul class="regions rv"><li>Nigeria</li><li>Africa</li><li>Europe</li><li>Asia</li><li>North America</li><li>South America</li><li>Australia</li><li>Elsewhere</li></ul><p style="margin-top:30px"><a class="btn gold" href="' . $u('join') . '">Make yourself known</a></p></div></section>'; }
function s_future($full) { global $u;
  echo '<section class="sec" id="future"><div class="wrap"><div class="split"><div class="rv"><div class="sh" style="display:block;margin:0 0 24px"><div class="num">09 · Preserving Our Future</div><h2 style="margin-top:12px">Handing it on.</h2></div><div class="prose"><p>Mentorship, scholarships and internships for younger family members, with guardian consent and restricted access for children. Welfare support, family projects and a transparent ledger with independent approvals.</p><p class="note">These parts of the platform are being built and stay switched off until their safeguards and rules have been agreed by the Family Council.</p></div></div><div class="rel rv">';
  foreach ([['Mentorship','Matching elders and professionals with younger members.'],['Scholarships','Opportunities and tracked applications.'],['Welfare','Funeral, medical and hardship assistance with independent approval.'],['Property registry','Family land and buildings. A record here is never proof of legal title.']] as $r) echo '<div><b>' . $r[0] . '</b><span>' . $r[1] . '</span></div>'; echo '</div></div></div></section>'; }
function s_join($full) { global $csrf, $h;
  echo '<section class="sec alt" id="join"><div class="wrap"><div class="split"><div class="rv"><div class="sh" style="display:block;margin:0 0 24px"><div class="num">10 · Join the Family Portal</div><h2 style="margin-top:12px">Ask to be counted.</h2></div><div class="prose"><p>Tell us how you are connected. A family administrator will check your request, which can take time, and you will hear from them by email. Until then your request stays pending and nothing about you is shown to anyone.</p><p class="note">Members of the {{FAM}} family only. We only keep what you type here to decide on your request.</p></div></div>
<form class="join rv" id="jf" novalidate><input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
<div class="fgrid"><div><label for="j_name">Full name</label><input id="j_name" autocomplete="name" required maxlength="120"></div><div><label for="j_pref">Preferred name <small>(optional)</small></label><input id="j_pref" maxlength="80"></div>
<div><label for="j_trad">Traditional name <small>(if you have one)</small></label><input id="j_trad" maxlength="80"></div><div><label for="j_email">Email</label><input id="j_email" type="email" autocomplete="email" required maxlength="190"></div>
<div><label for="j_phone">Phone <small>(optional)</small></label><input id="j_phone" type="tel" autocomplete="tel" maxlength="40"></div><div><label for="j_branch">Branch <small>(if known)</small></label><input id="j_branch" maxlength="120"></div>
<div class="full"><label for="j_rel">How are you connected to the {{FAM}} family?</label><input id="j_rel" required maxlength="400" placeholder="Name of a parent or grandparent"></div>
<div class="full"><label for="j_info">Anything that helps us verify you <small>(optional)</small></label><textarea id="j_info" maxlength="3000"></textarea></div>
<label class="chk full" for="j_ok"><input id="j_ok" type="checkbox" required><span>I understand that my request will be reviewed and that my details will only be used to decide on it. I have read the <a href="index.php?p=privacy">privacy notice</a>.</span></label></div>
<div class="msg" id="jm" role="alert"></div><button class="btn" id="jb" type="submit">Send my request</button></form></div></div></section>'; ?>
<script>window.__LT=<?= json_encode($csrf) ?>;</script><?php }
function s_timeline() { global $pub, $h, $u;
  $t = pub_timeline($pub);
  echo '<section class="sec obs" id="timeline"><div class="wrap">'; section_head('Ancestral Timeline', 'Generation by generation.', 'Built only from approved entries that carry a date. Undated memories stay in the stories until someone can place them.');
  if ($t) { echo '<ol class="tl2">'; foreach ($t as $x) echo '<li class="rv"><div class="yr">' . $h((string)$x['y']) . '</div><div><div class="k">' . $h($x['k']) . ($x['e'] ? ' · ' . $h(ucfirst($x['e'])) : '') . '</div><h3>' . $h($x['t']) . '</h3>' . ($x['d'] ? '<p>' . $h($x['d']) . '</p>' : '') . '</div></li>'; echo '</ol>'; }
  else echo empty_state('The timeline fills as dated, approved entries are published: events, achievements, stories and museum items.', 'Contribute a dated memory', $u('join'));
  echo '</div></section>'; }
function s_culture() { global $SITE, $h, $u;
  $p = site_proverbs($SITE['proverbs']);
  echo '<section class="sec dark" id="culture"><div class="wrap">'; section_head('Cultural Heritage', 'What we carry with us.', 'Language, titles, ceremonies and the sayings of our elders, recorded as the family keeps them.');
  echo '<div class="pillars rv"><div><b>Language</b><span>Names and words as our elders say them.</span></div><div><b>Titles</b><span>Traditional titles and who holds them.</span></div><div><b>Ceremonies</b><span>Naming, marriage, burial and remembrance.</span></div><div><b>Values</b><span>The principles we raise each generation on.</span></div></div>';
  if ($p) { echo '<ul class="prov">'; foreach ($p as $x) echo '<li class="rv"><q>' . $h($x[0]) . '</q><span>' . $h($x[1]) . '</span></li>'; echo '</ul>'; }
  else echo empty_state('Proverbs and sayings appear here once the family has chosen them.', 'Share a saying', $u('join'));
  echo '</div></section>'; }
function s_gov() { global $u, $h;
  echo '<section class="sec" id="governance"><div class="wrap">'; section_head('Governance and Legacy', 'An institution, not an individual.', 'No single person holds unlimited power over the family record, its welfare or its property.');
  echo '<div class="gov rv"><div><b>Family Council</b><span>Decides what is published and who is admitted.</span></div><div><b>Succession</b><span>Roles are held for terms and handed on openly.</span></div><div><b>Constitution</b><span>Written rules, kept where every member can read them.</span></div><div><b>Announcements</b><span>Official notices come only from the Council.</span></div></div><p style="margin-top:30px"><a class="btn" href="' . $u('governance') . '">Read how we govern</a></p></div></section>'; }
function s_closing() { echo '<section class="closing" aria-label="Closing statement"><div class="wrap rv"><svg class="ch" viewBox="0 0 100 100" fill="none" stroke="var(--gold)" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><circle cx="50" cy="50" r="44"/><path d="M50 30v40M50 42c-9 0-14-6-14-12m14 12c9 0 14-6 14-12M50 54c-7 0-10-5-10-10m10 10c7 0 10-5 10-10M50 70c-4 3-7 6-9 10M50 70c4 3 7 6 9 10"/></svg><p>{{CLOSING}}</p></div></section>'; }
function pagehead(string $t, string $p) { global $u; echo '<section class="pagehead"><div class="wrap"><a class="crumb" href="' . $u('home') . '">← {{FAM}} Family Legacy</a><h1>' . $t . '</h1><p>' . $p . '</p></div></section>'; }
if ($P === 'home') {
?>
<section class="hero" id="top"><div class="wrap g"><div class="copy"><div class="eyebrow">Family Legacy</div><h1 class="fam">{{FAMU}}</h1><h2 class="sub">{{HEADLINE}}</h2>
<p class="motto">{{MOTTO}}</p>
<div class="cta"><a class="btn gold" href="#story">Explore our heritage</a><a class="btn ghostl" href="portal.php">Enter the family archive</a></div></div>
<div class="stage" id="stage" aria-hidden="true"><svg viewBox="0 0 200 200" fill="none" stroke="var(--gold)" stroke-linecap="round"><circle cx="100" cy="100" r="92" stroke-width="2.4"/><circle cx="100" cy="100" r="78" stroke-width="1" opacity=".6"/><circle cx="100" cy="100" r="70" stroke-width=".8" opacity=".4"/><g stroke-width="2.6"><path d="M100 148V90M100 100C80 100 68 88 66 72M100 100c20 0 32-12 34-28M100 118c-14 0-22-8-24-18M100 118c14 0 22-8 24-18M100 90V56"/><path d="M100 148c-8 6-14 12-18 20M100 148c8 6 14 12 18 20M100 148c-3 8-4 14-4 22M100 148c3 8 4 14 4 22" stroke-width="1.6" opacity=".8"/></g><g fill="var(--goldl)" stroke="none"><circle cx="66" cy="72" r="3.2"/><circle cx="134" cy="72" r="3.2"/><circle cx="76" cy="100" r="3"/><circle cx="124" cy="100" r="3"/><circle cx="100" cy="56" r="3.4"/></g></svg><canvas id="crest"></canvas></div></div>
<a class="scroll" href="#story"><span>Scroll</span><i></i></a></section>
<section class="sec obs" id="honest"><div class="wrap"><div class="honest"><div class="rv"><div class="sh" style="display:block;margin:0"><div class="num">Our standard</div><h2 style="margin-top:12px">Documented history, kept apart from oral tradition.</h2></div><p style="margin:18px 0 0;color:rgba(245,240,230,.78);max-width:30em">{{INTRO}}</p></div>
<div class="rv"><?php foreach ($LEVELS as $l): ?><div class="lv"><?= chip($l[0] === 'Oral account' ? 'oral' : strtolower($l[0])) ?><p><?= $h($l[1]) ?></p></div><?php endforeach; ?></div></div></div></section>
<?php s_story(false); s_timeline(); s_roots(false); s_culture(); s_tree(false); s_branches(false); s_museum(false); s_ach(false); s_events(false); s_gov(); s_dia(false); s_future(false); s_join(false);
} else {
  $heads = ['story'=>'The history of our family, reviewed before it is published.','tree'=>'A genealogy that shows its evidence.','origins'=>'Villages, towns, states and countries, and how we know.','branches'=>'The branches of the family.','museum'=>'Our digital museum.','achievements'=>'Our people\'s accomplishments.','events'=>'Gatherings, near and far.','diaspora'=>'Family across the world.','join'=>'Request access to the family portal.','privacy'=>'How we treat information about family members.','governance'=>'Who decides what, and how.','contact'=>'Reaching the family administrators.'];
  pagehead($h($PAGES[$P]), $h($heads[$P] ?? ''));
  switch ($P) {
    case 'story': s_story(true); break; case 'tree': s_tree(true); break; case 'origins': s_roots(true); break; case 'branches': s_branches(true); break;
    case 'museum': s_museum(true); break; case 'achievements': s_ach(true); break; case 'events': s_events(true); break; case 'diaspora': s_dia(true); break; case 'join': s_join(true); break;
    case 'contact': echo '<section class="sec"><div class="wrap"><div class="prose" style="max-width:40em"><p>Family administrators are reached through the portal once you are signed in. Until a public contact address has been published by the Family Council, the quickest way to reach us is to send a request through the <a href="' . $u('join') . '">join form</a> and say what you need in the notes.</p><p class="note">{{CONTACT}}</p></div></div></section>'; break;
    case 'privacy': echo '<section class="sec"><div class="wrap"><div class="split"><div class="prose"><p>Information is sorted into four kinds, and each is protected differently.</p></div><div class="rel">'; foreach ([['Public','Approved family history and published heritage material, reviewed and consented.'],['Member only','The member directory, private profiles and branch communications.'],['Restricted','Welfare, financial, property and sensitive genealogical records.'],['Private','Credentials, private contact details, identity documents and consent records.']] as $r) echo '<div><b>' . $r[0] . '</b><span>' . $r[1] . '</span></div>'; echo '</div></div><div class="prose" style="margin-top:40px;max-width:44em"><p>Details of living people, and their photographs or recordings, are published only with their consent. Information about children is restricted. Members may ask for a correction, a copy of their information, or deletion by contacting a family administrator. Sign-ins and sensitive administrative actions are recorded in an audit log.</p></div></div></section>'; break;
    case 'governance': echo '<section class="sec"><div class="wrap"><div class="prose" style="max-width:44em"><p>The platform separates technical administration from family authority. No single person has unlimited power over genealogy, finance, welfare or property.</p></div><div class="rel" style="margin-top:30px">'; foreach ([['Family Council','Sets policy and the thresholds for financial approvals.'],['Genealogy administrators','Verify relationships and corrections.'],['Branch administrators','Manage their own branch only.'],['Heritage archivists','Review stories, documents and recordings before they are public.'],['Treasurer and reviewers','A request is never approved by the person who made it.'],['Property custodians','Keep property records, which are never legal proof of ownership.']] as $r) echo '<div><b>' . $r[0] . '</b><span>' . $r[1] . '</span></div>'; echo '</div></div></section>'; break;
  }
}
?>
<?php if ($P === 'home') s_closing(); ?>
</main>
<footer><div class="wrap"><div class="fg"><div><div class="brand" style="margin-bottom:14px"><span><b style="color:var(--ivory)">{{FAMU}}</b><small style="color:var(--goldl)">Family Legacy</small></span></div><p style="margin:0;max-width:22em;font-family:'Fraunces',serif;font-style:italic;color:var(--goldl)">{{MOTTO}}</p></div>
<div><h4>Explore</h4><?php foreach (['story','tree','origins','branches'] as $k): ?><a href="<?= $u($k) ?>"><?= $h($PAGES[$k]) ?></a><?php endforeach; ?></div>
<div><h4>Community</h4><?php foreach (['museum','achievements','events','diaspora'] as $k): ?><a href="<?= $u($k) ?>"><?= $h($PAGES[$k]) ?></a><?php endforeach; ?></div>
<div><h4>The family</h4><a href="<?= $u('join') ?>">Join the portal</a><a href="portal.php">Member sign-in</a><a href="<?= $u('privacy') ?>">Privacy</a><a href="<?= $u('governance') ?>">Governance</a><a href="<?= $u('contact') ?>">Contact</a></div></div>
<div class="legal"><span>© <?= date('Y') ?> {{FAM}} Family Legacy</span><span>Records here are family accounts, not legal proof of ownership or descent.</span></div></div></footer>
<script>window.__THREE_SRC='assets/three.min.js';</script><script src="assets/lux.js" defer></script>
<script>
(function(){
var mn=document.getElementById('mn'),nv=document.getElementById('nv');mn.addEventListener('click',function(){var o=nv.classList.toggle('open');mn.setAttribute('aria-expanded',o)});
if('IntersectionObserver' in window){var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){e.target.classList.add('in');io.unobserve(e.target)}})},{threshold:.12});document.querySelectorAll('.rv').forEach(function(x){io.observe(x)})}else document.querySelectorAll('.rv').forEach(function(x){x.classList.add('in')});
var f=document.getElementById('jf');if(!f)return;var m=document.getElementById('jm'),b=document.getElementById('jb');
f.addEventListener('submit',function(ev){ev.preventDefault();m.className='msg';m.textContent='';
 var v=function(i){return document.getElementById(i).value.trim()};
 if(!v('j_name')||!v('j_email')||!v('j_rel')){m.className='msg err';m.textContent='Please fill in your name, email and how you are connected to the family.';return}
 if(!/^\S+@\S+\.\S+$/.test(v('j_email'))){m.className='msg err';m.textContent='That email address does not look right.';return}
 if(!document.getElementById('j_ok').checked){m.className='msg err';m.textContent='Please tick the privacy acknowledgement.';return}
 b.disabled=true;b.textContent='Sending…';
 fetch('api/index.php?r=legacy/join',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','X-CSRF-Token':window.__LT},body:JSON.stringify({name:v('j_name'),preferred:v('j_pref'),trad:v('j_trad'),email:v('j_email'),phone:v('j_phone'),branch:v('j_branch'),relation:v('j_rel'),info:v('j_info'),consent:true,website:f.website.value})})
 .then(function(r){return r.json().then(function(j){return{s:r.status,j:j}})})
 .then(function(x){if(x.j.ok){f.reset();m.className='msg ok';m.textContent='Thank you. Your request is pending. A family administrator will review it and contact you by email.'}else{m.className='msg err';m.textContent=x.j.error||'Something went wrong. Please try again.'}b.disabled=false;b.textContent='Send my request'})
 .catch(function(){m.className='msg err';m.textContent='Could not reach the server. Please try again.';b.disabled=false;b.textContent='Send my request'});
});
})();
</script></body></html>
