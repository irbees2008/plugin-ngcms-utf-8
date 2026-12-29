<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
define('NGCMS', true);
$scenario = $argv[1] ?? 'valid';
$settings = [];
$saved = false;
$generated = false;
$messages = [];
function pluginsLoadConfig() {}
function pluginGetVariable($plugin, $key) { return $GLOBALS['settings'][$key] ?? null; }
function pluginSetVariable($plugin, $key, $value) { $GLOBALS['settings'][$key] = $value; }
function pluginsSaveConfig() { $GLOBALS['saved'] = true; return true; }
function print_commit_complete($plugin) { $GLOBALS['complete'] = true; }
function generate_config_page($plugin, $config) { $GLOBALS['generated'] = true; $GLOBALS['generatedConfig'] = $config; }
function msgSticker($message, $type) { $GLOBALS['messages'][] = $message; }
function genUToken($name) { return 'test-token'; }

$_SERVER['REQUEST_METHOD'] = 'POST';
$_REQUEST['action'] = 'commit';
$_POST = [
    'token' => $scenario === 'csrf' ? 'wrong' : 'test-token',
    'source' => 'local',
    'database' => __DIR__ . '/countries.csv',
    'country_mode' => $scenario === 'empty_allow' ? 'allow' : 'block',
    'countries' => $scenario === 'empty_allow' ? [''] : ['', 'US', 'DE'],
    'unknown_block' => $scenario === 'invalid_unknown' ? 'other' : ($scenario === 'hide_unknown' ? '0' : '1'),
    'blocked_ips' => $scenario === 'invalid' ? '192.0.2.0/99' : '192.0.2.0/24',
    'trusted_proxies' => '',
    'enforce' => '1',
];
if (in_array($scenario, ['default', 'empty_source', 'saved_source'], true)) {
    $_REQUEST['action'] = '';
    if ($scenario === 'empty_source') $settings['source'] = '';
    if ($scenario === 'saved_source') $settings['source'] = 'none';
}
try {
    require dirname(__DIR__) . '/config.php';
    if ($scenario === 'csrf') {
        throw new RuntimeException('Invalid token was accepted');
    }
} catch (RuntimeException $exception) {
    if ($scenario !== 'csrf' || $exception->getMessage() !== 'geo_block: invalid configuration request') {
        throw $exception;
    }
}
if ($scenario === 'valid' && (!$saved || empty($complete) || $settings['blocked_ips'] !== '192.0.2.0/24' || $settings['countries'] !== 'US, DE')) {
    throw new RuntimeException('Valid configuration was not saved');
}
if (in_array($scenario, ['invalid', 'empty_allow', 'invalid_unknown'], true) && ($saved || !$generated || !$messages)) {
    throw new RuntimeException('Invalid configuration was not reported and rejected');
}
if ($scenario === 'hide_unknown' && (!$saved || $settings['unknown_block'] !== '0')) {
    throw new RuntimeException('Unknown-country display setting was not saved');
}
if ($scenario === 'csrf' && $saved) {
    throw new RuntimeException('Invalid token saved configuration');
}
if (in_array($scenario, ['default', 'empty_source', 'saved_source'], true)) {
    $entries = array_column($generatedConfig[0]['entries'], null, 'name');
    $expected = $scenario === 'saved_source' ? 'none' : 'local';
    if (($entries['source']['value'] ?? null) !== $expected) {
        throw new RuntimeException('Incorrect default or saved source');
    }
    if (($entries['unknown_block']['value'] ?? null) !== '1') {
        throw new RuntimeException('Unknown-country blocks should be shown by default');
    }
}
echo "geo_block config {$scenario}: OK\n";
