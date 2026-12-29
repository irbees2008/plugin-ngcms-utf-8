<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
define('NGCMS', true);
require_once dirname(__DIR__) . '/helpers.php';

function check($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$networks = [
    ['192.0.2.10', '192.0.2.0/24', true],
    ['192.0.3.10', '192.0.2.0/24', false],
    ['192.0.2.10', '192.0.2.10', true],
    ['2001:db8::abcd', '2001:db8::/32', true],
    ['2001:db9::1', '2001:db8::/32', false],
    ['2001:db8::1', '0.0.0.0/0', false],
    ['192.0.2.1', '0.0.0.0/0', true],
    ['192.0.2.1', '192.0.2.0/33', false],
];
foreach ($networks as [$ip, $network, $expected]) {
    check(geo_block_matches($ip, $network) === $expected, 'Network match: ' . $ip . ' / ' . $network);
}
check(geo_block_local_country('192.0.2.5', __DIR__ . '/countries.csv') === 'US', 'IPv4 country');
check(geo_block_local_country('2001:db8::1', __DIR__ . '/countries.csv') === 'DE', 'IPv6 country');
check(geo_block_local_country('198.51.100.1', __DIR__ . '/countries.csv') === '', 'Unknown country');
check(geo_block_local_country('8.8.8.8', '') === 'US', 'Bundled IPv4 country');
check(geo_block_local_country('2001:4860:4860::8888', '') === 'US', 'Bundled IPv6 country');
check(geo_block_local_country('127.0.0.1', '') === '', 'Bundled unknown country');
$codes = geo_block_country_codes();
check(count($codes) >= 249 && in_array('RU', $codes, true) && in_array('US', $codes, true)
    && in_array('AP', $codes, true) && in_array('EU', $codes, true), 'Country list coverage');

$server = ['REMOTE_ADDR' => '203.0.113.1', 'HTTP_CF_CONNECTING_IP' => '192.0.2.5', 'HTTP_CF_IPCOUNTRY' => 'US'];
check(geo_block_client($server, 'cloudflare', '203.0.113.0/24') === ['192.0.2.5', true], 'Trusted Cloudflare');
check(geo_block_client($server, 'cloudflare', '198.51.100.0/24') === ['203.0.113.1', false], 'Untrusted Cloudflare');
check(geo_block_client($server, 'local', '203.0.113.0/24') === ['203.0.113.1', false], 'Forwarded header ignored');
$server['HTTP_CF_CONNECTING_IP'] = 'bad';
check(geo_block_client($server, 'cloudflare', '203.0.113.0/24') === ['203.0.113.1', false], 'Invalid forwarded address');

$valid = ['source' => 'local', 'enforce' => '1', 'database' => __DIR__ . '/countries.csv', 'countries' => 'US, DE', 'blocked_ips' => "192.0.2.1\n2001:db8::/32", 'trusted_proxies' => ''];
check(geo_block_validate_settings($valid) === '', 'Valid settings');
$invalid = $valid;
$invalid['blocked_ips'] = '192.0.2.0/33';
check(geo_block_validate_settings($invalid) !== '', 'Reject invalid network');
$invalid = $valid;
$invalid['countries'] = 'USA';
check(geo_block_validate_settings($invalid) !== '', 'Reject invalid country');
$invalid = $valid;
$invalid['source'] = 'cloudflare';
check(geo_block_validate_settings($invalid) !== '', 'Require trusted proxies');
$invalid = $valid;
$invalid['database'] = __DIR__ . '/missing.csv';
check(geo_block_validate_settings($invalid) !== '', 'Require local database');
$invalid = $valid;
$invalid['country_mode'] = 'allow';
$invalid['countries'] = '';
check(geo_block_validate_settings($invalid) !== '', 'Reject empty allowed list');
$valid['database'] = '';
check(geo_block_validate_settings($valid) === '', 'Bundled database is default');

$scenario = $argv[1] ?? 'local';
$settings = ['source' => $scenario, 'database' => __DIR__ . '/countries.csv', 'countries' => 'US', 'blocked_ips' => '192.0.2.5', 'trusted_proxies' => '203.0.113.0/24'];
$_SERVER = ['REMOTE_ADDR' => '192.0.2.5'];
if ($scenario === 'default') unset($settings['source']);
if ($scenario === 'empty_source') $settings['source'] = '';
if (in_array($scenario, ['unknown_default', 'unknown_show', 'unknown_hide', 'unknown_blocked_ip', 'known_show'], true)) {
    $settings['source'] = 'local';
    $settings['blocked_ips'] = '';
    $settings['countries'] = 'DE';
    if ($scenario !== 'known_show') $_SERVER['REMOTE_ADDR'] = '198.51.100.1';
    if ($scenario !== 'unknown_default') $settings['unknown_block'] = $scenario === 'unknown_show' || $scenario === 'unknown_blocked_ip' ? '1' : '0';
    if ($scenario === 'unknown_blocked_ip') $settings['blocked_ips'] = '198.51.100.1';
}
if (in_array($scenario, ['allow', 'allow_other', 'allow_unknown', 'allow_unknown_code'], true)) {
    $settings['source'] = 'local';
    $settings['country_mode'] = 'allow';
    $settings['blocked_ips'] = '';
    if ($scenario === 'allow_other') $settings['countries'] = 'DE';
    if ($scenario === 'allow_unknown') $_SERVER['REMOTE_ADDR'] = '198.51.100.1';
    if ($scenario === 'allow_unknown_code') {
        $settings['source'] = 'api';
        $_SESSION['geo_block_country'] = ['ip' => '192.0.2.5', 'country' => 'ZZ', 'expires' => time() + 60];
    }
}
if ($scenario === 'cloudflare' || $scenario === 'untrusted') {
    $_SERVER = ['REMOTE_ADDR' => '203.0.113.1', 'HTTP_CF_CONNECTING_IP' => '192.0.2.5', 'HTTP_CF_IPCOUNTRY' => 'US'];
    if ($scenario === 'untrusted') {
        $settings['source'] = 'cloudflare';
        $settings['trusted_proxies'] = '198.51.100.0/24';
    }
}
if ($scenario === 'api') {
    $_SESSION['geo_block_country'] = ['ip' => '192.0.2.5', 'country' => 'US', 'expires' => time() + 60];
}
function pluginGetVariable($plugin, $key) { return $GLOBALS['settings'][$key] ?? null; }
function registerActionHandler($name, $handler, $priority = 5) { $GLOBALS['handlers'][$name] = $handler; }
function twigRegisterFunction($plugin, $name, $handler) { $GLOBALS['TWIGFUNC'][$plugin . '.' . $name] = $handler; }
require_once dirname(__DIR__) . '/geo_block.php';
$context = geo_block_context();
if (in_array($scenario, ['unknown_default', 'unknown_show', 'unknown_hide', 'unknown_blocked_ip'], true)) {
    check($context['country'] === '', 'Country must be unknown');
    check($context['show_block'] === in_array($scenario, ['unknown_default', 'unknown_show'], true), 'Unknown-country block visibility');
    check($context['blocked'] === ($scenario === 'unknown_blocked_ip'), 'Site blocking remains independent');
} elseif ($scenario === 'known_show') {
    check($context['country'] === 'US' && !$context['blocked'] && $context['show_block'], 'Known country ignores unknown setting');
} elseif ($scenario === 'allow') {
    check($context['country'] === 'US' && !$context['blocked_country'] && !$context['blocked'], 'Selected country allowed');
} elseif ($scenario === 'allow_other') {
    check($context['country'] === 'US' && $context['blocked_country'] && $context['blocked'], 'Unselected country blocked');
} elseif ($scenario === 'allow_unknown' || $scenario === 'allow_unknown_code') {
    check($context['country'] === '' && !$context['blocked'], 'Unknown country allowed in allow mode');
} elseif ($scenario === 'untrusted') {
    check($context['ip'] === '203.0.113.1' && $context['country'] === '' && !$context['blocked'], 'Untrusted headers do not block');
} elseif ($scenario === 'none') {
    check($context['country'] === '' && $context['blocked_ip'] && !$context['blocked_country'], 'IP block without geolocation');
} else {
    check($context['ip'] === '192.0.2.5' && $context['country'] === 'US' && $context['blocked_ip'] && $context['blocked_country'] && $context['blocked'], 'Full context for ' . $scenario);
}
check(($GLOBALS['handlers']['core'] ?? '') === 'geo_block_enforce', 'Core hook registered');

require_once dirname(__DIR__, 4) . '/vendor/autoload.php';
require_once dirname(__DIR__, 3) . '/includes/inc/functions.inc.php';
$twig = new Twig\Environment(new Twig\Loader\ArrayLoader([
    'test' => "{% set visitor = callPlugin('geo_block.context', {}) %}{{ visitor.ip }}|{{ visitor.country }}|{{ visitor.blocked ? 'yes' : 'no' }}|{% if visitor.show_block %}shown{% else %}hidden{% endif %}",
]));
$twig->addFunction(new Twig\TwigFunction('callPlugin', 'twigCallPlugin'));
$expected = $context['ip'] . '|' . $context['country'] . '|' . ($context['blocked'] ? 'yes' : 'no') . '|' . ($context['show_block'] ? 'shown' : 'hidden');
check($twig->render('test') === $expected, 'Twig context and callPlugin integration');
echo "geo_block {$scenario}: OK\n";
