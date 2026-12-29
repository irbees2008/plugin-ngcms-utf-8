<?php
if (!defined('NGCMS')) {
    die('HAL');
}
require_once __DIR__ . '/storage.php';

function plugin_cs_emulation_install($action)
{
    if ($action === 'confirm') {
        $token = htmlspecialchars((string)genUToken('admin.extra-config'), ENT_QUOTES, 'UTF-8');
        generate_install_page('cs_emulation', '<input type="hidden" name="token" value="' . $token
            . '">Будут созданы таблицы соревнований и турнирных сеток.');
    } elseif ($action === 'apply' || $action === 'autoapply') {
        if ($action === 'apply' && (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
            || !isset($_POST['token']) || !is_string($_POST['token'])
            || !hash_equals((string)genUToken('admin.extra-config'), $_POST['token']))) {
            throw new RuntimeException('Недействительный токен установки плагина.');
        }
        $missing = array_values(array_filter(cs_schema(), static function ($table) {
            return !cs_table_exists($table['table']);
        }));
        if ($missing && !fixdb_plugin_install('cs_emulation', $missing, 'install', $action === 'autoapply')) {
            return false;
        }
        return (bool)plugin_mark_installed('cs_emulation');
    }
    return true;
}
