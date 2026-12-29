<?php

// Protect against hack attempts
if (!defined('NGCMS')) die ('HAL');
require_once __DIR__ . '/storage.php';

pluginsLoadConfig();

$db_update = array(
    array(
        'table'  => 'cs_tournament',
        'action' => 'drop',
    ),
    array(
        'table'  => 'cs_team',
        'action' => 'drop',
    ),
    array(
        'table'  => 'cs_game',
        'action' => 'drop',
    )
);

if (($_REQUEST['action'] ?? '') == 'commit')
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
        || !isset($_POST['token']) || !is_string($_POST['token'])
        || !hash_equals((string)genUToken('admin.extra-config'), $_POST['token'])) {
        throw new RuntimeException('Недействительный токен удаления плагина.');
    }
    $db_update[] = array('table' => 'cs_bracket', 'action' => 'drop');
    $db_update = array_values(array_filter($db_update, static function ($table) {
        return cs_table_exists($table['table']);
    }));
    if (!$db_update || fixdb_plugin_install($plugin, $db_update, 'deinstall'))
    {
        if (!plugin_mark_deinstalled($plugin)) {
            throw new RuntimeException('Не удалось завершить удаление плагина.');
        }
    } else {
        throw new RuntimeException('Не удалось удалить таблицы соревнований.');
    }
}
else
{
    $token = htmlspecialchars((string)genUToken('admin.extra-config'), ENT_QUOTES, 'UTF-8');
    generate_install_page($plugin, '<input type="hidden" name="token" value="' . $token . '">Удаление плагина и всех соревнований необратимо.', 'deinstall');
}
