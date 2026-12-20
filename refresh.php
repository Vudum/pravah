<?php
// Called by the dashboard when it opens, when Refresh is clicked, and at the two daily check times.
require __DIR__ . '/lib.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$res = get_news();
$res['now'] = time();
$res['deals'] = md5(json_encode(get_auto()));
$res['next'] = slots(rules(), time())[1];
if (admin_session()) $res['unread'] = count(array_filter(store_read('inbox'), fn($n) => !$n['read']));
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
echo json_encode($res, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
// A backup for the scheduled job: if a check is due, do it after the visitor has their answer.
if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
run_due();
