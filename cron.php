<?php
// Scheduled job. Run it every hour: it only acts at the two times set on the admin page.
// cPanel > Cron Jobs:  0 * * * *  php /home/YOUR-ACCOUNT/public_html/india/cron.php
require __DIR__ . '/lib.php';
if (PHP_SAPI !== 'cli' && !empty($_SERVER['REMOTE_ADDR'])) { http_response_code(404); exit; }
echo run_due(), "\n";
