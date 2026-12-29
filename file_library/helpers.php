<?php
if (!defined('NGCMS')) die('HAL');

function file_library_setting_key($kind, $value)
{
    return $kind . '_' . hash('sha256', $value);
}

function file_library_extension($name)
{
    return strtolower(pathinfo($name, PATHINFO_EXTENSION));
}

function file_library_register_url_command()
{
    if (!class_exists('urlLibrary')) {
        require_once root . 'includes/classes/uhandler.class.php';
    }
    $library = new urlLibrary();
    if (!$library->loadConfig()) {
        throw new RuntimeException('Unable to load URL commands.');
    }
    if ($library->fetchCommand('file_library', '') !== false) {
        return;
    }
    if (!$library->registerCommand('file_library', '', [
        'vars' => [],
        'descr' => ['russian' => 'Каталог файлов', 'english' => 'File catalog'],
    ]) || !$library->saveConfig()) {
        throw new RuntimeException('Unable to register file library URL command.');
    }
}
