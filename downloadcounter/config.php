<?php
if (!defined('NGCMS')) {
    die('Galaxy in danger');
}
pluginsLoadConfig();
LoadPluginLang('downloadcounter', 'config', '', 'downloadcounter', ':');

$cfg = [[
    'name' => 'localsource',
    'title' => $lang['downloadcounter:template_source'],
    'descr' => $lang['downloadcounter:template_help'],
    'type' => 'select',
    'values' => ['0' => $lang['downloadcounter:site_template'], '1' => $lang['downloadcounter:plugin_template']],
    'value' => (int)pluginGetVariable($plugin, 'localsource'),
]];

if (($_REQUEST['action'] ?? '') === 'commit') {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !isset($_POST['token']) || !is_string($_POST['token'])
        || !hash_equals((string)genUToken('admin.extra-config'), $_POST['token'])) {
        http_response_code(403);
        msgSticker($lang['downloadcounter:invalid_request'], 'error');
    } elseif (!isset($_POST['localsource']) || !is_string($_POST['localsource']) || !in_array($_POST['localsource'], ['0', '1'], true)) {
        msgSticker($lang['downloadcounter:invalid_source'], 'error');
    } else {
        commit_plugin_config_changes($plugin, $cfg);
        print_commit_complete($plugin);
        return;
    }
}
generate_config_page($plugin, $cfg);
