<?php
if (!defined('NGCMS')) die('HAL');

require_once __DIR__ . '/helpers.php';

registerActionHandler('core', 'geo_block_enforce', 0);
twigRegisterFunction('geo_block', 'context', 'geo_block_twig_context');

function geo_block_enforce()
{
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_FILENAME'] ?? ''));
    if (PHP_SAPI === 'cli' || basename($script) === 'admin.php') {
        return;
    }

    header('Cache-Control: private, no-store, max-age=0');
    $context = geo_block_context();
    if ((string)pluginGetVariable('geo_block', 'enforce') === '1' && $context['blocked']) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Доступ запрещён.';
        exit;
    }
}

function geo_block_twig_context($params = [])
{
    return geo_block_context();
}
