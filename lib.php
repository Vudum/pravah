<?php
// Shared code: reads the news feeds, stores settings, and sends the admin's notifications.
// Feeds are fetched at most once every CACHE_MIN minutes, however often people click.
const CACHE_MIN = 2;
const KEEP_DAYS = 14;
const FEEDS = [
 ['Business Standard','https://www.business-standard.com/rss/companies-101.rss'],
 ['Business Standard','https://www.business-standard.com/rss/economy-102.rss'],
 ['Business Standard','https://www.business-standard.com/rss/industry-217.rss'],
 ['Business Standard','https://www.business-standard.com/rss/companies/news-10101.rss'],
 ['Business Standard','https://www.business-standard.com/rss/latest.rss'],
 ['The Economic Times','https://economictimes.indiatimes.com/industry/rssfeeds/13352306.cms'],
 ['The Economic Times','https://economictimes.indiatimes.com/news/economy/rssfeeds/1373380680.cms'],
 ['The Economic Times','https://economictimes.indiatimes.com/news/company/rssfeeds/2143429.cms'],
 ['Mint','https://www.livemint.com/rss/companies'],
 ['Mint','https://www.livemint.com/rss/industry'],
 ['BusinessLine','https://www.thehindubusinessline.com/companies/feeder/default.rss'],
 ['BusinessLine','https://www.thehindubusinessline.com/economy/feeder/default.rss'],
 ['BusinessLine','https://www.thehindubusinessline.com/info-tech/feeder/default.rss'],
 ['The Hindu','https://www.thehindu.com/business/feeder/default.rss'],
 ['The Hindu','https://www.thehindu.com/business/Industry/feeder/default.rss'],
 ['The Hindu','https://www.thehindu.com/news/national/telangana/feeder/default.rss'],
 ['The Hindu','https://www.thehindu.com/news/national/tamil-nadu/feeder/default.rss'],
 ['The Hindu','https://www.thehindu.com/news/national/andhra-pradesh/feeder/default.rss'],
 ['The Hindu','https://www.thehindu.com/news/national/karnataka/feeder/default.rss'],
 ['The Indian Express','https://indianexpress.com/section/business/feed/'],
 ['CNBC-TV18','https://www.cnbctv18.com/commonfeeds/v1/cne/rss/business.xml'],
 ['Telangana Today','https://telanganatoday.com/feed'],
 ['The Hans India','https://www.thehansindia.com/feeds.xml'],
 ['DatacenterDynamics','https://www.datacenterdynamics.com/en/rss/'],
];
// Words that point to a source country. Company names help when the headline names no country.
const COUNTRIES = [
 'United States'=>'US-based|US firm|US company|US giant|U\.S\.|American|Amazon|AWS|Microsoft|Google|Alphabet|Apple|Meta|Micron|Intel|Nvidia|AMD|Qualcomm|IBM|Cisco|Oracle|Ford|General Motors|Tesla|Boeing|GE Aerospace|GE Vernova|Honeywell|Eli Lilly|Pfizer|Amgen|Merck|Abbott|Medtronic|PepsiCo|Coca-Cola|Mondelez|Procter|P&G|Walmart|Citi|Citigroup|JPMorgan|Goldman|Morgan Stanley|Blackstone|KKR|Carlyle|Bain Capital|Warburg|TPG|General Atlantic|Advent|Lam Research|Applied Materials|OpenAI|Anthropic|Cummins|Caterpillar|Corning|Cargill|CloudHQ|Vantage',
 'Japan'=>'Japan|Japanese|Suzuki|Toyota|Honda|Nissan|Mitsubishi|MUFG|Mizuho|SMBC|Sumitomo|Hitachi|Toshiba|Panasonic|Sony|Daikin|SoftBank|Nippon|NTT|TDK|Murata|Fujifilm|Nidec|Denso|Yamaha|Marubeni|Mitsui|Orix',
 'South Korea'=>'South Korea|Korean|Hyundai|Kia|Samsung|LG Electronics|LG Energy|POSCO|SK Hynix|Hwaseung|Lotte|Hyosung|Krafton',
 'Taiwan'=>'Taiwan|Taiwanese|Foxconn|Hon Hai|Pegatron|Wistron|TSMC|Pou Chen',
 'Singapore'=>'Singapore|Temasek|GIC|CapitaLand|Sembcorp|Keppel|Ascendas|Mapletree',
 'UAE'=>'UAE|Abu Dhabi|Dubai|Emirates NBD|DP World|ADIA|Mubadala|ADNOC|Masdar|Lulu|IHC|Emaar',
 'Saudi Arabia'=>'Saudi|Aramco','Qatar'=>'Qatar|QIA',
 'United Kingdom'=>'UK-based|UK firm|British|Britain|HSBC|AstraZeneca|GSK|Haleon|Unilever|Rolls-Royce|Vodafone|Diageo|Standard Chartered|Rio Tinto|Barclays|BII|Revolut',
 'Germany'=>'German|Germany|DHL|Porsche|Audi|Siemens|Bosch|Mercedes|BMW|Volkswagen|Skoda|Daimler|BASF|Bayer|SAP|Allianz|Infineon|ThyssenKrupp|Knauf|Schaeffler',
 'France'=>'French|France|Airbus|Safran|Schneider|Saint-Gobain|Renault|TotalEnergies|L.Or[eé]al|Sanofi|Dassault|Thales|Alstom|Michelin|Danone|Valeo',
 'Netherlands'=>'Dutch|Netherlands|ASML|Philips|Heineken|Prosus|IKEA|Ingka|Stellantis',
 'Switzerland'=>'Swiss|Switzerland|Nestl[eé]|Novartis|Roche|ABB|Holcim|Zurich Insurance',
 'Canada'=>'Canada|Canadian|Brookfield|Fairfax|CPP Investments|CPPIB|CDPQ|OTPP|Ontario Teachers',
 'Australia'=>'Australia|Australian|AirTrunk|Macquarie|AustralianSuper',
 'Sweden'=>'Sweden|Swedish|Ericsson|Volvo','Denmark'=>'Danish|Denmark|Maersk|Vestas|Novo Nordisk|Carlsberg','Finland'=>'Finnish|Finland|Nokia',
 'Vietnam'=>'Vietnam|VinFast','China'=>'Chinese|China-based|BYD|Haier','Spain'=>'Spanish|Spain-based|Gestamp','Italy'=>'Italian|Italy-based','Brazil'=>'Brazilian|Brazil-based','Russia'=>'Russian|Russia-based','Malaysia'=>'Malaysia|Petronas|Gentari','Israel'=>'Israeli|Israel-based','Norway'=>'Norwegian|Norway','Hong Kong'=>'Hong Kong',
];
const PLACES = ['Mumbai','Navi Mumbai','Pune','Nagpur','Hyderabad','Bengaluru','Bangalore','Chennai','Hosur','Coimbatore','Visakhapatnam','Vizag','Sri City','Anantapur','Noida','Greater Noida','Gurugram','Gurgaon','Jewar','Delhi','Ahmedabad','Sanand','Dholera','Vadodara','GIFT City','Kolkata','Jaipur','Indore','Lucknow','Kochi','Bhubaneswar','Maharashtra','Gujarat','Tamil Nadu','Karnataka','Telangana','Andhra Pradesh','Uttar Pradesh','Haryana','Rajasthan','Madhya Pradesh','Odisha','Kerala','Punjab','Assam','Bihar','West Bengal'];

function hit(string $re, string $s, string $flags = 'iu'): bool { return preg_match('~(?<!\w)(?:'.$re.')(?!\w)~'.$flags, $s) === 1; }

function usd_millions(string $s): ?int {
  $n = '(?:[\d,.]+\s*(?:-|–|to)\s*)?([\d,]+(?:\.\d+)?)\s*-?\s*'; // a range such as 700-800 uses its upper end
  if (preg_match('~(?:US)?\$\s*'.$n.'(trillion|tn|billion|bn|b|million|mn|mln|m)\b~iu', $s, $m) || preg_match('~'.$n.'(billion|bn|million|mn)\s*(?:US )?(?:dollars?|USD)~iu', $s, $m)) $rate = 1;
  elseif (preg_match('~(?:₹|Rs\.?|INR)\s*'.$n.'(lakh crore|lakh cr|trillion|crore|cr)\b~iu', $s, $m)) $rate = 0;
  elseif (preg_match('~(€|£)\s*'.$n.'(billion|bn|million|mn|m)\b~iu', $s, $m)) { $rate = $m[1] === '€' ? 1.07 : 1.28; $m = [$m[0], $m[2], $m[3]]; }
  else return null;
  $v = (float) str_replace(',', '', $m[1]); $u = strtolower($m[2]);
  if ($rate === 0) { $crore = strpos($u, 'lakh') === 0 || $u === 'trillion' ? $v * 100000 : $v; return (int) round($crore * 10 / 92); } // about Rs 92 to the dollar
  $k = $u[0] === 't' ? 1e6 : ($u[0] === 'b' ? 1000 : 1);
  return (int) round($v * $k * $rate);
}

function match_item(string $t): ?array {
  $money = usd_millions($t);
  // 1. It must describe an investment, a purchase or a new site.
  if (!hit('invest(?:s|ed|ing|ment|ments)?|infus(?:e|es|ion)|inject(?:s|ed)?|acquir(?:e|es|ed|ing)|acquisition|buys?|stake|takeover|bid|joint venture|JV|set(?:s|ting)? up|plants?|factory|factories|campus|greenfield|GCCs?|capability cent(?:re|er)s?|data cent(?:re|er)s?|break(?:s|ing)? ground|foundation stone|expands?|expansion|inaugurat(?:e|es|ed)|MoUs?|FDI', $t)) return null;
  if (!$money && !hit('to invest|invests|set(?:s|ting)? up|acquir(?:e|es|ed)|buys?|opens|inaugurat(?:e|es|ed)|break(?:s|ing)? ground|foundation stone|new (?:plant|factory|facility|campus|GCC)|joint venture|JV|MoUs?', $t)) return null;
  // 2. Leave out markets, results, courts, politics, orders and loans.
  if (hit('shares? (?:rise|fall|jump|slip|rally|drop|price|rises|falls)|stocks?|Sensex|Nifty|IPO|Q[1-4]|quarterly|revenues?|profit|brokerage|target price|dividends?|bonds?|tariffs?|H-1B|lawsuit|courts?|tribunal|probe|penalty|fined?|fraud|tax|layoffs?|mutual funds?|FPIs?|FIIs?|forex|oil prices?|crude|box office|orders?|contract|loans?|debt|opposition|question|questions|seeks|unions?|oppose|opposes|exports?|arms|jets?|explained|limit|cap|ceiling', $t)) return null;
  // 3. Leave out money leaving India or going elsewhere.
  if (hit('(?:in|into) (?:the )?(?:US|U\.S\.|UK|USA|America|Africa|Europe|Vietnam|China|Japan|Texas|Ohio|Arizona|Indiana|Brazil|Indonesia|Germany|Saudi Arabia|Dubai|Singapore)|overseas (?:arm|acquisition|expansion)|US arm|US secures', $t, 'u')) return null;
  if (hit('(?:acquires?|acquired|buys?|bought|acquisition of|(?:stake|\d+%) in)\b.*\b(?:US|U\.S\.|UK|German|Germany|French|France|Dutch|Netherlands|Swiss|Japanese|Japan|Italian|Spanish|Singapore|Australian|Canadian|American|British)(?:-based| firm| company| supplements)?', $t, 'u')) return null;
  $c = null; $at = PHP_INT_MAX; // the country mentioned first is usually the investor's
  foreach (COUNTRIES as $name => $re) if (preg_match('~(?<!\w)(?:'.$re.')(?!\w)~u', $t, $m, PREG_OFFSET_CAPTURE) && $m[0][1] < $at) { $c = $name; $at = $m[0][1]; }
  if (!$c && hit('foreign (?:direct )?invest\w*|foreign (?:firms?|companies)|FDI|multinationals?|MNCs?|global (?:firms?|company|companies|investors?)', $t)) $c = 'Foreign';
  if (!$c) return null;
  $place = null;
  foreach (PLACES as $p) if (hit(preg_quote($p, '~'), $t, 'u')) { $place = $p; break; }
  // 4. The headline itself must tie the story to India.
  if (!$place && !hit('India|Indian|crore|cr|lakh', $t)) return null;
  return ['country'=>$c, 'place'=>$place, 'usd'=>$money];
}

function clean(string $s): string {
  $s = preg_replace('~^<!\[CDATA\[(.*)\]\]>$~su', '$1', trim($s));
  return trim(preg_replace('~\s+~u', ' ', strip_tags(html_entity_decode(html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES | ENT_HTML5, 'UTF-8'))));
}

function parse_feed(string $xml, string $src): array {
  $out = [];
  preg_match_all('~<item\b.*?</item>~su', $xml, $items);
  foreach ($items[0] as $it) {
    $g = function ($tag) use ($it) { return preg_match("~<$tag\\b[^>]*>(.*?)</$tag>~su", $it, $m) ? clean($m[1]) : ''; };
    $t = $g('title'); $u = $g('link'); $d = strtotime($g('pubDate'));
    if ($t === '' || !$d || !preg_match('~^https?://~i', $u)) continue;
    if ($d < time() - KEEP_DAYS * 86400 || $d > time() + 86400) continue;
    $m = match_item($t);
    if ($m) $out[] = ['title'=>$t, 'url'=>$u, 'source'=>$src, 'time'=>min($d, time()), 'found'=>time()] + $m;
  }
  return $out;
}

function fetch_all(): array {
  $mh = curl_multi_init(); $hs = [];
  foreach (FEEDS as $i => [$src, $url]) {
    $h = curl_init($url);
    curl_setopt_array($h, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_FOLLOWLOCATION=>true, CURLOPT_MAXREDIRS=>3, CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS, CURLOPT_REDIR_PROTOCOLS=>CURLPROTO_HTTPS, CURLOPT_TIMEOUT=>12, CURLOPT_CONNECTTIMEOUT=>6, CURLOPT_ENCODING=>'', CURLOPT_USERAGENT=>'Mozilla/5.0 (compatible; FeedReader/1.0)']);
    curl_multi_add_handle($mh, $h); $hs[$i] = $h;
  }
  do { $s = curl_multi_exec($mh, $run); if ($run) curl_multi_select($mh, 1); } while ($run && $s === CURLM_OK);
  $items = []; $ok = 0;
  foreach ($hs as $i => $h) {
    $b = (string) curl_multi_getcontent($h);
    if (curl_getinfo($h, CURLINFO_RESPONSE_CODE) === 200 && stripos($b, '<item') !== false) { $ok++; $items = array_merge($items, parse_feed($b, FEEDS[$i][0])); }
    curl_multi_remove_handle($mh, $h);
  }
  return [$items, $ok];
}

function merge(array $old, array $new): array {
  $seen = []; $out = [];
  $all = array_merge($old, $new);
  usort($all, fn($a, $b) => $b['time'] <=> $a['time']);
  foreach ($all as $x) {
    $k = substr(preg_replace('~[^a-z0-9]~', '', strtolower($x['title'])), 0, 60);
    if (isset($seen[$k]) || isset($seen[$x['url']]) || $x['time'] < time() - KEEP_DAYS * 86400) continue;
    // The same country and amount is the same story told by several papers: keep the newest.
    $story = $x['usd'] ? $x['country'].'|'.$x['usd'] : null;
    if ($story && isset($seen[$story])) continue;
    $seen[$k] = $seen[$x['url']] = 1; if ($story) $seen[$story] = 1;
    $out[] = $x;
  }
  return array_slice($out, 0, 60);
}


// ---------- Storage. Each file starts with a line that stops a browser from reading it. ----------
const DATA = __DIR__ . '/private';
const GUARD = "<?php http_response_code(404); exit; ?>\n";
function store_read(string $name): array {
  $s = @file_get_contents(DATA . "/$name.php");
  return $s === false ? [] : (json_decode(substr($s, strlen(GUARD)), true) ?: []);
}
function store_write(string $name, array $v): bool {
  if (!is_dir(DATA)) @mkdir(DATA, 0700, true);
  if (!is_file(DATA . '/.htaccess')) @file_put_contents(DATA . '/.htaccess', "Require all denied\n");
  $tmp = DATA . "/$name." . bin2hex(random_bytes(4)) . '.tmp.php';
  $j = json_encode($v, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
  return $j !== false && @file_put_contents($tmp, GUARD . $j) !== false && @chmod($tmp, 0600) && @rename($tmp, DATA . "/$name.php");
}
function locked(string $name, callable $f) {
  if (!is_dir(DATA)) @mkdir(DATA, 0700, true);
  $l = @fopen(DATA . "/$name.lock.php", 'c');
  if ($l) flock($l, LOCK_EX);
  try { return $f(); } finally { if ($l) { flock($l, LOCK_UN); fclose($l); } }
}

function get_news(): array {
  return locked('news', function () { // a second click waits, then reads the first click's result
    $old = store_read('news');
    if ($old && ($old['tried'] ?? 0) >= time() - CACHE_MIN * 60) return $old;
    [$new, $ok] = fetch_all();
    $res = ['checked'=>$ok ? time() : ($old['checked'] ?? 0), 'tried'=>time(), 'ok'=>$ok, 'feeds'=>count(FEEDS), 'items'=>merge($old['items'] ?? [], $new)];
    if ($ok) { store_write('news', $res); save_auto($res['items']); }
    return $res;
  });
}

// The checked deals in data.js, read line by line.
function get_deals(): array {
  $out = [];
  foreach (@file(__DIR__ . '/data.js') ?: [] as $line) {
    if (strpos(ltrim($line), '{co:') !== 0) continue;
    $g = fn($k) => preg_match('~[{,]' . $k . ':"((?:[^"\\\\]|\\\\.)*)"~u', $line, $m) ? (string) json_decode('"' . $m[1] . '"') : '';
    $out[] = ['title'=>$g('co') . ': ' . $g('what'), 'co'=>$g('co'), 'country'=>$g('country'), 'place'=>$g('place'), 'ind'=>$g('ind'), 'date'=>$g('date'), 'source'=>$g('pub'), 'url'=>$g('url'),
      'usd'=>preg_match('~,usd:([\d.]+)~', $line, $m) ? (int) round((float) $m[1]) : null];
  }
  return $out;
}

// ---------- Deals read from headlines ----------
// Only clear cases count: a named foreign company, a firm plan and an amount. Vaguer ones stay on the News page.
// Above $50 billion is more than any single company plan so far, so it is treated as a misread or a government pledge.
const AUTO_MAX = 50000;
const CITY = ['Mumbai'=>'Mumbai','Navi Mumbai'=>'Mumbai','Hyderabad'=>'Hyderabad','Bengaluru'=>'Bengaluru','Bangalore'=>'Bengaluru','Chennai'=>'Chennai','Visakhapatnam'=>'Visakhapatnam','Vizag'=>'Visakhapatnam','Sri City'=>'Sri City','Anantapur'=>'Anantapur','Noida'=>'Delhi NCR','Greater Noida'=>'Delhi NCR','Gurugram'=>'Delhi NCR','Gurgaon'=>'Delhi NCR','Delhi'=>'Delhi NCR','Sanand'=>'Sanand','Pune'=>'Pune'];
const INDUSTRY = ['Data centres & cloud'=>'data cent(?:re|er)s?|cloud','Semiconductors'=>'semiconductors?|chips?','Automotive'=>'cars?|auto|automotive|vehicles?|EVs?|tyres?','Pharma & healthcare'=>'pharma\w*|drugs?|hospitals?|health\w*|medical','Energy'=>'solar|wind|power|energy|renewables?|hydrogen|battery|batteries','Logistics & infrastructure'=>'warehous\w*|logistics|ports?|airports?|supply chain','Financial services'=>'banks?|insurance|insurer|lender|NBFC|financ\w*','Technology services'=>'GCCs?|capability cent(?:re|er)s?|software|AI|tech','Food & beverage'=>'food|beverages?|dairy|snacks?','Electronics & appliances'=>'electronics|smartphones?|appliances?|iPhones?|displays?','Retail & e-commerce'=>'retail|stores?|e-commerce','Textiles & footwear'=>'textiles?|footwear|garments?','Aerospace'=>'aerospace|aircraft|engines?'];
function auto_deal(array $x): ?array {
  $t = $x['title'];
  if (!$x['usd'] || $x['usd'] > AUTO_MAX || !isset(COUNTRIES[$x['country']])) return null;
  if (hit('reaffirms?|reiterates?|FDI|commitment from|trade|CEPA|govt|government|minister|bids?|may|might|could|likely|mulls?|eyes?|eyeing|talks|considers?|considering|weighs?|explores?|seeks?|seeking|proposes?|so far|till date|total|since|reportedly|rumou?rs?|sources|denies|delays?|delayed|cancels?|cancelled|scraps?|shelves?|exits?|sells?|selling|divests?|pulls out|halts?|MoUs?', $t)) return null;
  if (!preg_match('~^(.{2,70}?),?\s+(?:to|will|plans?|invests?|invested|acquires?|acquired|buys?|picks?|sets?|commits?|opens?|announces?|launches|infuses?|injects?|pumps?|expands?|breaks?|inaugurates?)\s~u', $t, $m)) return null;
  if ($x['usd'] > 5000 && preg_match('~,|&|\band\b~u', $m[1])) return null; // a very large joint figure cannot be credited to one company
  // The investor named before the verb must be the foreign one.
  if (!preg_match('~(?<!\w)(?:' . COUNTRIES[$x['country']] . ')(?!\w)~u', $m[1])) return null;
  $co = trim(preg_replace('~^(?:' . implode('|', ['Japan', 'Japanese', 'Korean', 'South Korean', 'American', 'German', 'French', 'British', 'Swiss', 'Dutch', 'Canadian', 'Australian', 'Taiwanese', 'Swedish', 'Danish', 'Singapore', 'Italian', 'Spanish', 'US-based', 'UK-based']) . ')(?:\'s|-based)?\s+(?:(?:firm|company|giant|major|automaker|carmaker)\s+)?(?=[A-Z])~u', '', $m[1])) ?: $m[1];
  $ind = 'Not classified'; foreach (INDUSTRY as $k => $re) if (hit($re, $t)) { $ind = $k; break; }
  $city = CITY[$x['place'] ?? ''] ?? null;
  return ['co'=>$co, 'country'=>$x['country'], 'cities'=>$city ? [$city] : [], 'place'=>$x['place'] ?: 'India, place not named', 'ind'=>$ind,
    'type'=>hit('acquir\w+|buys?|stake', $t) ? 'Acquisition or stake' : 'New build or expansion', 'stage'=>'Announced', 'usd'=>$x['usd'],
    'date'=>(new DateTimeImmutable('@' . $x['time']))->setTimezone(new DateTimeZone('Asia/Kolkata'))->format('Y-m-d'), 'what'=>rtrim($t, '.'), 'src'=>'Headline', 'pub'=>$x['source'], 'url'=>$x['url']];
}
function company_key(string $co): string { return preg_match('~[a-z0-9&]{2,}~', preg_replace('~^the\s+~', '', strtolower($co)), $m) ? $m[0] : strtolower($co); }
// Kept for 90 days, because the news list itself only goes back 14.
function save_auto(array $items): void {
  $all = []; $cut = date('Y-m-d', time() - 92 * 86400);
  foreach (array_merge(array_filter(array_map('auto_deal', $items)), store_read('auto')) as $d) {
    $k = company_key($d['co']);
    if ($d['date'] >= $cut && !isset($all[$k])) $all[$k] = $d; // one per company, the newest, so a repeated story never counts twice
  }
  if (array_values($all) !== store_read('auto')) store_write('auto', array_values($all));
}
// Leaves out anything the checked list already covers.
function get_auto(): array {
  $known = [];
  foreach (get_deals() as $d) $known[company_key($d['co'])][] = $d;
  $cut = date('Y-m', time() - 120 * 86400);
  return array_values(array_filter(store_read('auto'), function ($a) use ($known, $cut) {
    foreach ($known[company_key($a['co'])] ?? [] as $d) if ($d['date'] >= $cut || abs($d['usd'] - $a['usd']) <= $a['usd'] * .25) return false;
    return true;
  }));
}

// ---------- Notifications ----------
// The $50M to $300M list: its own recipients, the same two check times. MID matches the range in index.html.
const MID = [50, 300]; // US$ millions, both ends included
function in_mid(array $x): bool { return $x['usd'] && $x['usd'] >= MID[0] && $x['usd'] <= MID[1]; }
// Comma-separated addresses, the valid ones only.
function addresses(string $s): array { return array_values(array_unique(array_filter(array_map('trim', explode(',', $s)), fn($a) => filter_var($a, FILTER_VALIDATE_EMAIL)))); }
const RULES = ['mid'=>false, 'mid_to'=>'', 'news'=>true, 'deals'=>true, 'home'=>true, 'mail'=>true, 'email'=>'', 'from'=>'', 'countries'=>[], 'min'=>0, 'noamount'=>true, 'include'=>'', 'exclude'=>'', 'times'=>['09:00', '18:00'], 'tz'=>'America/Chicago'];
function rules(): array { return array_merge(RULES, store_read('rules')); }

function wanted(array $x, array $r): bool {
  if (!$r[$x['kind'] === 'deal' ? 'deals' : 'news']) return false;
  if ($r['countries'] && !in_array($x['country'], $r['countries'], true)) return false;
  if (!$x['usd'] ? !$r['noamount'] : $x['usd'] < $r['min']) return false;
  $text = mb_strtolower($x['title'] . ' ' . ($x['place'] ?? '') . ' ' . ($x['ind'] ?? ''));
  $has = function ($list) use ($text) { foreach (array_filter(array_map('trim', explode(',', mb_strtolower($list)))) as $w) if (mb_strpos($text, $w) !== false) return true; return false; };
  return (trim($r['include'], ' ,') === '' || $has($r['include'])) && !$has($r['exclude']);
}

// Ways to recognise the same story again, even when another paper reports it.
function keys_of(array $x): array {
  if ($x['kind'] === 'deal') return ['d:' . md5($x['co'] . '|' . $x['url'])];
  $k = ['t:' . substr(preg_replace('~[^a-z0-9]~', '', strtolower($x['title'])), 0, 60), 'u:' . md5($x['url'])];
  if ($x['usd']) $k[] = 's:' . $x['country'] . '|' . $x['usd'];
  return $k;
}

// Most recent scheduled time that has passed, and the next one to come.
function slots(array $r, int $now): array {
  $tz = new DateTimeZone($r['tz']); $all = [];
  foreach ([-1, 0, 1] as $d) foreach ($r['times'] as $t) $all[] = (new DateTimeImmutable("@$now"))->setTimezone($tz)->modify("$d day")->modify($t)->getTimestamp();
  sort($all);
  return [max(array_filter($all, fn($t) => $t <= $now)), min(array_filter($all, fn($t) => $t > $now))];
}

function usd_text(?int $m): string { return !$m ? '' : ($m >= 1000 ? '$' . rtrim(rtrim(number_format($m / 1000, 1, '.', ''), '0'), '.') . 'B' : '$' . $m . 'M'); }

// $to: a list of addresses; the admin's own address when left out.
function send_mail(array $r, string $subject, string $body, ?array $to = null): bool {
  $to ??= filter_var($r['email'], FILTER_VALIDATE_EMAIL) ? [$r['email']] : [];
  if (!$to || !filter_var($r['from'], FILTER_VALIDATE_EMAIL)) return false;
  $h = ['From'=>'Pravah alerts <' . $r['from'] . '>', 'MIME-Version'=>'1.0', 'Content-Type'=>'text/plain; charset=UTF-8', 'Content-Transfer-Encoding'=>'base64'];
  return @mail(implode(', ', $to), '=?UTF-8?B?' . base64_encode($subject) . '?=', chunk_split(base64_encode($body)), $h);
}

function mail_body(array $items, string $foot): string {
  $b = '';
  foreach ($items as $x) $b .= ($x['kind'] === 'deal' ? '[Checked deal] ' : '[Headline, not checked] ') . $x['title'] . "\n" . implode(', ', array_filter([$x['country'] === 'Foreign' ? '' : $x['country'], $x['place'] ?? '', usd_text($x['usd'])])) . "\nSource: {$x['source']}\n{$x['url']}\n\n";
  return $b . $foot;
}

// Runs at each scheduled time. For the admin, and separately for the $50M to $300M list:
// one notification with everything new, or nothing at all. Never more than two a day each.
function run_due(?int $now = null, ?callable $news = null): string {
  $now ??= time();
  if (!store_read('admin')) return 'The admin page has not been set up yet.';
  return locked('run', function () use ($now, $news) {
    $r = rules(); $st = store_read('state'); [$slot] = slots($r, $now);
    if (($st['slot'] ?? 0) >= $slot) return 'Not due yet.';
    $n = $news ? $news() : get_news();
    if (!$n['ok']) return 'The news feeds could not be reached. It will try again.';
    $items = array_merge(array_map(fn($x) => $x + ['kind'=>'deal'], get_deals()), array_map(fn($x) => $x + ['kind'=>'news'], $n['items']));
    $seen = $st['seen'] ?? []; $first = !isset($st['seen']); $unseen = []; $fresh = [];
    foreach ($items as $x) {
      $known = false;
      foreach (keys_of($x) as $k) { if (isset($seen[$k]) || isset($fresh[$k])) $known = true; $fresh[$k] = $now; }
      if (!$known && !$first) $unseen[] = $x;
    }
    $new = array_values(array_filter($unseen, fn($x) => wanted($x, $r)));
    $to = $r['mid'] ? addresses($r['mid_to']) : [];
    $mid = $to ? array_values(array_filter($unseen, 'in_mid')) : [];
    $day = (new DateTimeImmutable("@$now"))->setTimezone(new DateTimeZone($r['tz']))->format('Y-m-d');
    $today = ($st['day'] ?? '') === $day;
    $sent = $today ? $st['sent'] : 0; $msent = $today ? ($st['mid_sent'] ?? 0) : 0;
    if (($new && $sent >= 2) || ($mid && $msent >= 2)) return 'Two notifications were already sent today. New items wait until tomorrow.';
    $seen = array_filter($fresh + $seen, fn($t) => $t > $now - 60 * 86400);
    $st = ['slot'=>$slot, 'seen'=>$seen, 'day'=>$day, 'sent'=>$sent + ($new && ($r['home'] || $r['mail']) ? 1 : 0), 'mid_sent'=>$msent + ($mid ? 1 : 0), 'last'=>$now, 'mid_last'=>$st['mid_last'] ?? null];
    // Saved before sending, so a crash can never cause the same alert twice.
    if (!store_write('state', $st)) return 'Could not save to the private folder. Check that it is writable.';
    if ($first) return 'First check done. You will hear about anything new from now on.';
    $out = [];
    if ($mid) {
      $c = count($mid);
      $ok = send_mail($r, $c === 1 ? 'New India deal, $50M to $300M: ' . mb_strimwidth($mid[0]['title'], 0, 80, '…') : "$c new India deals, \$50M to \$300M",
        mail_body($mid, "Foreign investments into India worth US\$50 million to \$300 million, new since the last email.\nYou get at most two of these a day, and none when nothing new has come in.\n"), $to);
      $st['mid_last'] = ['time'=>$now, 'count'=>$c, 'mail'=>$ok ? 'sent' : 'failed']; store_write('state', $st);
      $out[] = "\$50M to \$300M list: $c new, email " . ($ok ? 'sent' : 'failed') . '.';
    }
    if (!$new || (!$r['home'] && !$r['mail'])) return implode(' ', $out ?: ['Checked. Nothing new that matches your rules.']);
    $c = count($new); $mail = '';
    if ($r['mail']) {
      $subject = $c === 1 ? 'New India investment: ' . mb_strimwidth($new[0]['title'], 0, 90, '…') : "$c new India investment updates";
      $mail = send_mail($r, $subject, mail_body($new, "You get at most two of these a day. Change what is sent on your admin page.\n")) ? 'sent' : 'failed';
    }
    if ($r['home'] || $mail === 'failed') locked('inbox', function () use ($now, $new, $mail) {
      $in = store_read('inbox');
      array_unshift($in, ['id'=>bin2hex(random_bytes(6)), 'time'=>$now, 'read'=>false, 'mail'=>$mail, 'items'=>array_map(fn($x) => array_intersect_key($x, array_flip(['kind','title','country','place','usd','source','url'])), $new)]);
      store_write('inbox', array_slice($in, 0, 100));
    });
    return trim("Notification made with $c new " . ($c === 1 ? 'item' : 'items') . ($mail ? ", email $mail." : '.') . ' ' . implode(' ', $out));
  });
}

// ---------- Admin sign-in ----------
function admin_session(bool $start = false): bool {
  if (!$start && empty($_COOKIE['india_admin'])) return false;
  if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('india_admin');
    @mkdir(DATA . '/sessions', 0700, true); // stay signed in for 14 days
    if (is_writable(DATA . '/sessions')) session_save_path(DATA . '/sessions');
    session_start(['cookie_lifetime'=>14 * 86400, 'gc_maxlifetime'=>14 * 86400, 'cookie_httponly'=>true, 'cookie_samesite'=>'Strict', 'cookie_secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'use_strict_mode'=>true]);
  }
  $a = store_read('admin');
  return $a && hash_equals($a['hash'], $_SESSION['admin'] ?? '');
}
