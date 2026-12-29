<?php
if (!defined('NGCMS')) {
    die('HAL');
}

if (($_REQUEST['action'] ?? '') === 'commit') {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
        || !isset($_POST['token']) || !is_string($_POST['token'])
        || !hash_equals((string)genUToken('admin.extra-config'), $_POST['token'])) {
        throw new RuntimeException('Invalid count_download uninstall request token.');
    }
    if (!plugin_mark_deinstalled('count_download')) {
        throw new RuntimeException('Unable to mark count_download as deinstalled.');
    }
    header('Location: ' . admin_url . '/admin.php?mod=extras');
    exit;
}

$token = htmlspecialchars((string)genUToken('admin.extra-config'), ENT_QUOTES, 'UTF-8');
$confirmation = '<input type="hidden" name="token" value="' . $token . '">'
    . 'Плагин будет удалён из списка установленных. Таблица счётчиков сохранится.';
generate_install_page('count_download', $confirmation, 'deinstall');
