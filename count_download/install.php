<?php
if (!defined('NGCMS')) {
    die('HAL');
}

function plugin_count_download_install($action)
{
    $schema = [[
        'table' => 'count_download',
        'action' => 'cmodify',
        'key' => 'primary key (file_id)',
        'fields' => [
            ['action' => 'cmodify', 'name' => 'file_id', 'type' => 'int(11)', 'params' => 'UNSIGNED NOT NULL'],
            ['action' => 'cmodify', 'name' => 'downloads', 'type' => 'int(11)', 'params' => 'UNSIGNED NOT NULL DEFAULT 0'],
        ],
    ]];
    if ($action === 'confirm') {
        generate_install_page('count_download', 'Будет создана таблица счётчиков скачиваний.');
    } elseif ($action === 'apply' || $action === 'autoapply') {
        if (!fixdb_plugin_install('count_download', $schema, 'install', $action === 'autoapply')) {
            return false;
        }
        return (bool)plugin_mark_installed('count_download');
    }
    return true;
}
