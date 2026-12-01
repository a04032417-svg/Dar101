<?php
// Probe from the host: which public catalogues answer for film search and YouTube search. Prints facts only.
declare(strict_types=1); set_time_limit(120);
$site = getenv('HOME') . '/domains/alpine-magenta-cod-14.hostingersite.com';
define('APP_PUBLIC', "$site/public_html"); define('APP_DATA', "$site/private"); define('APP_ENV', 'prod');
require "$site/app/boot.php";
function g(string $u, array $h = []): array { $c = curl_init($u); curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_FOLLOWLOCATION => true, CURLOPT_HTTPHEADER => $h, CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36']); $b = (string)curl_exec($c); $s = curl_getinfo($c, CURLINFO_HTTP_CODE); curl_close($c); return [$s, $b]; }
$o = ['youtube_key_set' => (bool)vault_get('youtube.key'), 'tenor_key_set' => (bool)vault_get('tenor.key')];
foreach (['sa', 'us'] as $cc) foreach (['inception', 'الرسالة'] as $q) { [$s, $b] = g("https://itunes.apple.com/search?limit=5&country=$cc&media=movie&entity=movie&term=" . rawurlencode($q)); $o["itunes_movie_{$cc}_" . ($q === 'inception' ? 'en' : 'ar')] = [$s, (json_decode($b, true)['resultCount'] ?? 'x')]; }
foreach (['inception', 'breaking bad', 'الرسالة'] as $q) { [$s, $b] = g('https://v3.sg.media-imdb.com/suggestion/x/' . rawurlencode(mb_strtolower($q)) . '.json'); $j = json_decode($b, true); $o['imdb_' . $q] = [$s, count($j['d'] ?? []), $j['d'][0]['l'] ?? null, isset($j['d'][0]['i']['imageUrl'])]; }
[$s, $b] = g('https://www.youtube.com/results?hl=ar&search_query=' . rawurlencode('فيروز'), ['accept-language: ar,en;q=0.8', 'cookie: CONSENT=YES+1']);
$o['yt_results'] = [$s, strlen($b), (bool)preg_match('/var ytInitialData\s*=\s*(\{.+?\});<\/script>/s', $b, $m), isset($m[1]) ? substr_count($m[1], '"videoRenderer"') : 0, str_contains($b, 'consent') ? 'consent-word' : '', str_contains($b, 'not a bot') ? 'BOT-WALL' : ''];
[$s, $b] = http_call('GET', 'https://www.youtube.com/results?hl=ar&search_query=' . rawurlencode('فيروز'), ['accept-language: ar,en;q=0.8', 'cookie: CONSENT=YES+1'], null, 12) + [null, null] ? [http_call('GET', 'https://www.youtube.com/results?hl=ar&search_query=' . rawurlencode('fairuz'), ['accept-language: ar,en;q=0.8', 'cookie: CONSENT=YES+1'], null, 12)['status'], ''] : [0, ''];
$o['yt_results_app_http_call_status'] = $s;
$r = http_call('GET', 'https://www.youtube.com/results?hl=ar&search_query=fairuz', ['accept-language: ar,en;q=0.8', 'cookie: CONSENT=YES+1'], null, 12);
$o['yt_app'] = [$r['status'], strlen((string)$r['body']), (bool)preg_match('/var ytInitialData\s*=\s*(\{.+?\});<\/script>/s', (string)$r['body'], $m2), isset($m2[1]) ? substr_count($m2[1], '"videoRenderer"') : 0];
$o['yt_cache_rows'] = (int)val("SELECT COUNT(*) FROM cache WHERE k LIKE 'yts:%'");
$o['film_cache_rows'] = (int)val("SELECT COUNT(*) FROM cache WHERE k LIKE 'it:film:%'");
$o['film_cache_empty'] = (int)val("SELECT COUNT(*) FROM cache WHERE k LIKE 'it:film:%' AND v LIKE '%\"resultCount\":0%'");
foreach (['https://pipedapi.kavin.rocks/search?q=fairuz&filter=videos', 'https://inv.nadeko.net/api/v1/search?q=fairuz&type=video'] as $u) { [$s, $b] = g($u); $o['alt_' . parse_url($u, PHP_URL_HOST)] = [$s, strlen($b)]; }
$o['oembed'] = g('https://www.youtube.com/oembed?url=https://www.youtube.com/watch?v=jNQXAC9IVRw&format=json')[0];
echo json_encode($o, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), "\n";
@unlink(__FILE__);
