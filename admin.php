<?php
require __DIR__ . '/lib.php';
if (!is_file(__DIR__ . '/config.php')) { http_response_code(404); exit('Not found'); } // admin is off until config.php exists
require __DIR__ . '/config.php';
header("Content-Security-Policy: default-src 'none'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; script-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: no-referrer'); header('Cache-Control: no-store');
$in = admin_session(true);
$_SESSION['csrf'] ??= bin2hex(random_bytes(16));
$e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$post = fn($k) => is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
$admin = store_read('admin'); $err = '';
$go = function (string $msg, string $tab = '') { $_SESSION['msg'] = $msg; header('Location: admin.php' . $tab, true, 303); exit; };

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $do = $post('do');
  if (!hash_equals($_SESSION['csrf'], $post('csrf'))) $err = 'This page was open too long. Please try again.';
  elseif ($do === 'setup' || $do === 'login') {
    // Ten wrong tries from one address lock it for 15 minutes.
    $ip = md5($_SERVER['REMOTE_ADDR'] ?? '');
    $ok = locked('tries', function () use ($ip, $do, $post, &$admin, &$err) {
      $t = array_filter(store_read('tries'), fn($x) => $x[1] > time() - 900);
      if (($t[$ip][0] ?? 0) >= 10) { $err = 'Too many tries. Wait 15 minutes.'; return false; }
      if ($do === 'setup') {
        if ($admin = store_read('admin')) { $err = 'The admin password is already set.'; return false; }
        $good = hash_equals(SETUP_CODE, strtolower($post('code')));
        if ($good && strlen($_POST['password'] ?? '') < 10) { $err = 'Use a password of at least 10 characters.'; return false; }
        if ($good && !filter_var($post('email'), FILTER_VALIDATE_EMAIL)) { $err = 'Enter a valid email address.'; return false; }
        if ($good) {
          $admin = ['hash'=>password_hash($_POST['password'], PASSWORD_DEFAULT)];
          $host = preg_replace('~^www\.|:\d+$~', '', strtolower($_SERVER['HTTP_HOST'] ?? ''));
          $from = filter_var("alerts@$host", FILTER_VALIDATE_EMAIL) ?: $post('email');
          $tz = in_array($post('tz'), DateTimeZone::listIdentifiers(), true) ? $post('tz') : RULES['tz'];
          if (!store_write('rules', array_merge(RULES, ['email'=>$post('email'), 'from'=>$from, 'tz'=>$tz])) || !store_write('admin', $admin)) { $err = 'Could not save. Make the dashboard folder writable, then try again.'; return false; }
        } else $err = 'That setup code is not right.';
      } else { $good = $admin && password_verify($_POST['password'] ?? '', $admin['hash']); if (!$good) $err = 'That password is not right.'; }
      if ($good) unset($t[$ip]); else $t[$ip] = [($t[$ip][0] ?? 0) + 1, time()];
      store_write('tries', $t); return $good;
    });
    if ($ok) {
      session_regenerate_id(true); $_SESSION['admin'] = $admin['hash'];
      $m = $do === 'setup' ? run_due() : '';
      $go($do === 'setup' ? "You are set up. $m Choose what you want to hear about below." : '', $do === 'setup' ? '?tab=rules' : '');
    }
  } elseif (!$in) $err = 'Please sign in.';
  elseif ($do === 'logout') { $_SESSION = []; session_destroy(); header('Location: admin.php', true, 303); exit; }
  elseif ($do === 'read') { locked('inbox', fn() => store_write('inbox', array_map(fn($n) => ['read'=>true] + $n, store_read('inbox')))); $go('All marked as read.'); }
  elseif ($do === 'test') {
    $ok = send_mail(rules(), 'Test alert from Pravah', "Email alerts are working.\n");
    $go($ok ? 'Test email handed to the mail server for ' . rules()['email'] . '. Check your inbox and spam folder.' : 'This server could not send the email. Check both addresses. Email usually works only on the web hosting, not on your own computer.', '?tab=rules');
  } elseif ($do === 'testmid') {
    $to = addresses(rules()['mid_to']);
    $ok = $to && send_mail(rules(), 'Test from Pravah: deals of $50M to $300M', "Email alerts for India deals of US\$50 million to \$300 million are working.\nYou will get at most two a day, and only when new deals come in.\n", $to);
    $go($ok ? 'Test email handed to the mail server for ' . implode(', ', $to) . '.' : 'Could not send. Save a valid address for the $50M to $300M list first. Email usually works only on the web hosting.', '?tab=rules');
  } elseif ($do === 'rules') {
    $times = array_map($post, ['t1', 't2']); sort($times);
    $c = array_values(array_filter((array) ($_POST['countries'] ?? []), fn($x) => is_string($x) && strlen($x) < 60));
    $n = ['news'=>isset($_POST['news']), 'deals'=>isset($_POST['deals']), 'home'=>isset($_POST['home']), 'mail'=>isset($_POST['mail']), 'email'=>$post('email'), 'from'=>$post('from'), 'countries'=>$c,
      'min'=>max(0, (int) $post('min')), 'noamount'=>isset($_POST['noamount']), 'include'=>mb_substr($post('include'), 0, 300), 'exclude'=>mb_substr($post('exclude'), 0, 300), 'times'=>$times, 'tz'=>$post('tz'), 'mid'=>isset($_POST['mid']), 'mid_to'=>mb_substr($post('mid_to'), 0, 500)];
    $bad = array_filter(array_map('trim', explode(',', $n['mid_to'])), fn($a) => $a !== '' && !filter_var($a, FILTER_VALIDATE_EMAIL));
    if (array_filter($times, fn($t) => !preg_match('~^([01]\d|2[0-3]):[0-5]\d$~', $t)) || $times[0] === $times[1]) $err = 'Choose two different check times.';
    elseif (!in_array($n['tz'], DateTimeZone::listIdentifiers(), true)) $err = 'Choose a time zone from the list.';
    elseif ($n['mail'] && (!filter_var($n['email'], FILTER_VALIDATE_EMAIL) || !filter_var($n['from'], FILTER_VALIDATE_EMAIL))) $err = 'Enter valid email addresses, or turn email off.';
    elseif ($bad) $err = 'Check these addresses for the $50M to $300M list: ' . implode(', ', $bad);
    elseif ($n['mid'] && (!addresses($n['mid_to']) || !filter_var($n['from'], FILTER_VALIDATE_EMAIL))) $err = 'The $50M to $300M list needs at least one address to send to, and a valid Send from address.';
    elseif (!store_write('rules', $n)) $err = 'Could not save. Check that the private folder is writable.';
    else $go('Your rules are saved.', '?tab=rules');
  }
}
$msg = $_SESSION['msg'] ?? ''; unset($_SESSION['msg']);
$r = ($err && $in && isset($n)) ? array_merge(rules(), $n) : rules();
$inbox = store_read('inbox'); $unread = count(array_filter($inbox, fn($x) => !$x['read'])); $st = store_read('state');
$tab = ($_GET['tab'] ?? '') === 'rules' || ($err && $post('do') === 'rules') ? 'rules' : 'home';
$when = fn($t) => (new DateTimeImmutable("@$t"))->setTimezone(new DateTimeZone($r['tz']))->format('D j M, g:i a');
$csrf = '<input type="hidden" name="csrf" value="' . $e($_SESSION['csrf']) . '">';
$ck = fn($k, $t) => '<label class="ck"><input type="checkbox" name="' . $k . '"' . ($r[$k] ? ' checked' : '') . '> ' . $t . '</label>';
$countries = array_unique(array_merge(array_keys(COUNTRIES), array_column(get_deals(), 'country'))); sort($countries);
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title><?= $unread && $in ? "($unread) " : '' ?>Admin | Pravah</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap"><link rel="stylesheet" href="admin.css"><script src="admin.js" defer></script></head><body>
<header><b>Admin</b><a href="index.html">Open the dashboard</a><?php if ($in): ?><form method="post"><?= $csrf ?><button name="do" value="logout">Sign out</button></form><?php endif ?></header>
<main>
<?php if ($err): ?><p class="msg bad" role="alert"><?= $e($err) ?></p><?php elseif ($msg): ?><p class="msg" role="status"><?= $e($msg) ?></p><?php endif ?>
<?php if (!$admin): ?>
<h1>Set up your admin page</h1><p class="m">The setup code is inside the file config.php, next to this page.</p>
<form method="post" class="narrow"><?= $csrf ?><input type="hidden" name="tz" data-tz>
<label>Setup code<input name="code" required autocomplete="off" value="<?= $e($post('code')) ?>"></label>
<label>Email for alerts<input type="email" name="email" required value="<?= $e($post('email')) ?>"></label>
<label>New password, at least 10 characters<input type="password" name="password" required minlength="10" autocomplete="new-password"></label>
<button class="key" name="do" value="setup">Create admin page</button></form>
<?php elseif (!$in): ?>
<h1>Sign in</h1><form method="post" class="narrow"><?= $csrf ?><label>Password<input type="password" name="password" required autofocus autocomplete="current-password"></label><button class="key" name="do" value="login">Sign in</button></form>
<?php else: ?>
<nav><a href="admin.php"<?= $tab === 'home' ? ' aria-current="page"' : '' ?>>Notifications<?= $unread ? " <span>$unread new</span>" : '' ?></a><a href="admin.php?tab=rules"<?= $tab === 'rules' ? ' aria-current="page"' : '' ?>>What to send me</a></nav>
<?php if ($tab === 'home'): ?>
<div class="top"><h1>Notifications</h1><?php if ($unread): ?><form method="post"><?= $csrf ?><button name="do" value="read">Mark all as read</button></form><?php endif ?></div>
<p class="m"><?= isset($st['last']) ? 'Last check: ' . $e($when($st['last'])) . '. ' : 'No check has run yet. ' ?>Next check: <?= $e($when(slots($r, time())[1])) ?>. You get one notification per check, and only when something new matches your rules.</p>
<?php if (!$inbox): ?><p class="empty">Nothing yet. New deals and headlines that match your rules will appear here.</p><?php endif ?>
<?php foreach ($inbox as $x): ?><article<?= $x['read'] ? '' : ' class="new"' ?>><h2><?= count($x['items']) ?> new <?= count($x['items']) === 1 ? 'item' : 'items' ?> <small><?= $e($when($x['time'])) ?><?= $x['mail'] === 'sent' ? ', also emailed' : ($x['mail'] === 'failed' ? ', email could not be sent' : '') ?></small></h2><ul>
<?php foreach ($x['items'] as $i): ?><li><?php if (preg_match('~^https?://~i', $i['url'])): ?><a href="<?= $e($i['url']) ?>" target="_blank" rel="noopener noreferrer"><?= $e($i['title']) ?></a><?php else: ?><?= $e($i['title']) ?><?php endif ?><small><?= $e(implode(' · ', array_filter([$i['kind'] === 'deal' ? 'Checked deal' : 'Headline, not checked', $i['country'] === 'Foreign' ? '' : $i['country'], $i['place'] ?? '', usd_text($i['usd']), $i['source']]))) ?></small></li><?php endforeach ?></ul></article><?php endforeach ?>
<?php else: ?>
<h1>What to send me</h1><p class="m">An item must match everything you set here. At most two notifications a day.</p>
<form method="post" class="rules"><?= $csrf ?>
<fieldset><legend>Tell me about</legend><?= $ck('deals', 'Deals added to the checked list') ?><?= $ck('news', 'New headlines, not yet checked') ?></fieldset>
<fieldset><legend>Send it to</legend><?= $ck('home', 'This admin page') ?><?= $ck('mail', 'Email') ?><label>Send to<input type="email" name="email" value="<?= $e($r['email']) ?>"></label><label>Send from<input type="email" name="from" value="<?= $e($r['from']) ?>"><small>Use an address on your own website's domain, or mail may land in spam.</small></label></fieldset>
<fieldset><legend>Size</legend><label>Smallest deal, US$ millions<input type="number" name="min" min="0" max="1000000" value="<?= $e($r['min']) ?>"></label><?= $ck('noamount', 'Include items that give no amount') ?></fieldset>
<fieldset><legend>Words</legend><label>Must contain one of these<input name="include" value="<?= $e($r['include']) ?>" placeholder="data centre, Hyderabad"><small>Separate with commas. Leave empty for everything.</small></label><label>Never send if it contains<input name="exclude" value="<?= $e($r['exclude']) ?>" placeholder="airline, hotel"></label></fieldset>
<fieldset class="wide"><legend>Countries</legend><p class="m">Choose none to hear about every country. If you choose some, headlines that name no country are left out.</p><div class="cs"><?php foreach ($countries as $c): ?><label class="ck"><input type="checkbox" name="countries[]" value="<?= $e($c) ?>"<?= in_array($c, $r['countries'], true) ? ' checked' : '' ?>> <?= $e($c) ?></label><?php endforeach ?></div></fieldset>
<fieldset class="wide"><legend>Deals of $50M to $300M, a separate email</legend><p class="m">Sent at the same two check times, only when a new deal or headline worth US$50 million to $300 million has come in. The rules above do not apply to it.<?= !empty($st['mid_last']) ? ' Last sent ' . $e($when($st['mid_last']['time'])) . ': ' . (int) $st['mid_last']['count'] . ' new, email ' . $e($st['mid_last']['mail']) . '.' : '' ?></p><?= $ck('mid', 'Send this email') ?><label>Send to<input name="mid_to" value="<?= $e($r['mid_to']) ?>" placeholder="name@example.com, another@example.com"><small>Separate several addresses with commas.</small></label></fieldset>
<fieldset class="wide"><legend>When to check</legend><div class="three"><label>First check<input type="time" name="t1" required value="<?= $e($r['times'][0]) ?>"></label><label>Second check<input type="time" name="t2" required value="<?= $e($r['times'][1]) ?>"></label><label>Time zone<select name="tz"><?php foreach (DateTimeZone::listIdentifiers() as $z): ?><option<?= $z === $r['tz'] ? ' selected' : '' ?>><?= $e($z) ?></option><?php endforeach ?></select></label></div></fieldset>
<div class="wide"><button class="key" name="do" value="rules">Save rules</button></div></form>
<form method="post" class="test"><?= $csrf ?><button name="do" value="test">Send a test email</button> <button name="do" value="testmid">Send a test to the $50M to $300M list</button> <span class="m">Save your rules first.</span></form>
<?php endif; endif ?>
</main></body></html>
