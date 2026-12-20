<?php
// Adds the deals read from headlines to the checked ones in data.js. Loaded by the dashboard.
require __DIR__ . '/lib.php';
header('Content-Type: text/javascript; charset=utf-8'); header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff');
$a = get_auto(); $n = store_read('news');
echo 'DEALS.push(...', json_encode($a, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_HEX_TAG), ');const AUTO=', json_encode(['id'=>md5(json_encode($a)), 'checked'=>$n['checked'] ?? 0]), ';';
