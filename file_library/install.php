<?php
if (!defined('NGCMS')) die('HAL');
require_once __DIR__ . '/helpers.php';

function plugin_file_library_install($action)
{
    $schema = [[
        'table' => 'file_library',
        'action' => 'cmodify',
        'key' => 'primary key (file_id)',
        'fields' => [
            ['action' => 'cmodify', 'name' => 'file_id', 'type' => 'int(11)', 'params' => 'UNSIGNED NOT NULL'],
            ['action' => 'cmodify', 'name' => 'downloads', 'type' => 'int(11)', 'params' => 'UNSIGNED NOT NULL DEFAULT 0'],
        ],
    ]];
    if ($action === 'confirm') {
        generate_install_page('file_library', 'Будет создана таблица счётчиков файловой библиотеки.');
    } elseif ($action === 'apply' || $action === 'autoapply') {
        if (!fixdb_plugin_install('file_library', $schema, 'install', $action === 'autoapply')) {
            return false;
        }
        file_library_register_url_command();
        if (!plugin_mark_installed('file_library')) {
            return false;
        }
    }
    return true;
}
