<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
if (function_exists('curl_init')) {
    fwrite(STDERR, "Run with PHP -n (without cURL).\n");
    exit(1);
}
define('NGCMS', true);
foreach (['CURLOPT_RETURNTRANSFER', 'CURLOPT_CONNECTTIMEOUT', 'CURLOPT_TIMEOUT', 'CURLOPT_FOLLOWLOCATION', 'CURLOPT_PROTOCOLS', 'CURLPROTO_HTTPS', 'CURLINFO_HTTP_CODE'] as $index => $constant) {
    define($constant, $index + 1);
}
$scenario = $argv[1] ?? 'success';
if (!function_exists('curl_init')) {
    function curl_init($url) { $GLOBALS['url'] = $url; return 'handle'; }
    function curl_setopt_array($curl, $options) { $GLOBALS['options'] = $options; return true; }
    function curl_exec($curl) {
        if ($GLOBALS['scenario'] === 'failure') return false;
        if ($GLOBALS['scenario'] === 'invalid') return '{"success":true,"country_code":"USA"}';
        return '{"success":true,"country_code":"US"}';
    }
    function curl_getinfo($curl, $option) { return $GLOBALS['scenario'] === 'http' ? 429 : 200; }
    function curl_close($curl) {}
}
require dirname(__DIR__) . '/helpers.php';
$result = geo_block_api_country('192.0.2.1');
if ($result !== ($scenario === 'success' ? 'US' : '')
    || $url !== 'https://ipwho.is/192.0.2.1?fields=success,country_code'
    || $options[CURLOPT_FOLLOWLOCATION] !== false
    || $options[CURLOPT_TIMEOUT] !== 4) {
    throw new RuntimeException('Unexpected API behavior: ' . $scenario);
}
echo "geo_block api {$scenario}: OK\n";
