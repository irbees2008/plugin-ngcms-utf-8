<?php
if (!defined('NGCMS')) {
    die('HAL');
}
require_once __DIR__ . '/inc/helpers.php';

pluginsLoadConfig();
LoadPluginLang('csmonitor', 'config', '', 'csmt', ':');

$count = csmonitor_count(extra_get_param('csmonitor', 'count'));
$isCommit = ($_REQUEST['action'] ?? '') === 'commit';
$error = '';
if ($isCommit) {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !isset($_POST['token']) || !is_string($_POST['token'])
        || !hash_equals((string)genUToken('admin.extra-config'), $_POST['token'])) {
        http_response_code(403);
        $error = $lang['csmt:invalid_token'];
    } else {
        $newCount = filter_var($_POST['count'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 20]]);
        if ($newCount === false) {
            $error = $lang['csmt:invalid_count'];
        }
        for ($i = 1; $i <= $count && $error === ''; $i++) {
            $server = $_POST['server' . $i] ?? '';
            $port = $_POST['port' . $i] ?? '';
            $ttl = filter_var($_POST['cacheExpire' . $i] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 86400]]);
            $cache = $_POST['cache' . $i] ?? null;
            if (!is_string($server) || !is_string($port) || !is_string($cache) || !in_array($cache, ['0', '1'], true)
                || $ttl === false || (trim($server) !== '' && (!csmonitor_valid_host(trim($server))
                || filter_var($port, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]) === false))
                || (trim($server) === '' && $port !== '' && filter_var($port, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]) === false)) {
                $error = sprintf($lang['csmt:invalid_block'], $i);
            }
        }
    }
}

$cfg = [];
$cfg[] = ['name' => 'count', 'title' => $lang['csmt:count'], 'descr' => $lang['csmt:count_help'], 'type' => 'input',
    'value' => $isCommit && is_scalar($_POST['count'] ?? null) ? (string)$_POST['count'] : $count];
for ($i = 1; $i <= $count; $i++) {
    $current = static function ($key, $default = '') use ($isCommit) {
        $value = $isCommit && isset($_POST[$key]) && is_scalar($_POST[$key]) ? $_POST[$key] : extra_get_param('csmonitor', $key);
        return $value === null || $value === false || $value === '' ? $default : $value;
    };
    $cfg[] = ['mode' => 'group', 'title' => sprintf($lang['csmt:block'], $i), 'entries' => [
        ['name' => 'server' . $i, 'title' => $lang['csmt:ip'] . ' / hostname', 'type' => 'input', 'value' => $current('server' . $i)],
        ['name' => 'port' . $i, 'title' => $lang['csmt:port'], 'type' => 'input', 'value' => $current('port' . $i)],
        ['name' => 'cache' . $i, 'title' => $lang['csmt:cache'], 'type' => 'select', 'values' => ['1' => $lang['csmt:enabled_label'], '0' => $lang['csmt:disabled_label']], 'value' => $current('cache' . $i, '0')],
        ['name' => 'cacheExpire' . $i, 'title' => $lang['csmt:cache_ttl'], 'type' => 'input', 'value' => $current('cacheExpire' . $i, '60')],
    ]];
}
if ($isCommit && $error === '') {
    commit_plugin_config_changes($plugin, $cfg);
    print_commit_complete($plugin);
} else {
    if ($error !== '') {
        msgSticker($error, 'error');
    }
    generate_config_page($plugin, $cfg);
}
