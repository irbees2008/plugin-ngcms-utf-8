<?php
define('NGCMS', true);
define('root', dirname(__DIR__, 3) . DIRECTORY_SEPARATOR);
$directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'library-urls-' . bin2hex(random_bytes(6));
mkdir($directory);
define('confroot', $directory . DIRECTORY_SEPARATOR);
function getIsSet(&$value) { return isset($value) ? $value : null; }
require root . 'includes/classes/uhandler.class.php';
require root . 'includes/inc/extras.inc.php';
require dirname(__DIR__) . '/file_library.php';
try {
    file_library_register_url_command();
    $library = new urlLibrary();
    if (!$library->loadConfig() || !$library->fetchCommand('file_library', '')) {
        throw new RuntimeException('URL command missing');
    }
    $library->CMD['file_library']['']['descr']['russian'] = 'Custom';
    if (!$library->saveConfig()) throw new RuntimeException('Unable to write test URL command');
    file_library_register_url_command();
    $library = new urlLibrary();
    $library->loadConfig();
    if ($library->fetchCommand('file_library', '')['descr']['russian'] !== 'Custom') {
        throw new RuntimeException('Existing URL command overwritten');
    }
    $handler = new urlHandler();
    [$status, $route] = $handler->populateHandler($library, [
        'pluginName' => 'file_library', 'handlerName' => '', 'regex' => '/plugins/file_library/',
        'flagPrimary' => true, 'flagFailContinue' => false, 'flagDisabled' => false,
    ]);
    if ($status[0] !== 0 || !preg_match($route['rstyle']['regex'], '/plugins/file_library/')) {
        throw new RuntimeException('Custom route could not be built');
    }
    $handler->hList = [$route];
    $handler->hPrimary = ['file_library' => ['' => [0, true]]];
    $url = $handler->generateLink('file_library', '', [], ['fl_type' => 'zip', 'flpage' => 2]);
    if ($url !== '/plugins/file_library/?fl_type=zip&flpage=2') {
        throw new RuntimeException('Custom route lost filters or pagination');
    }
    $library->CMD['core']['plugin'] = ['vars' => [
        'plugin' => ['matchRegex' => '.+?'],
        'handler' => ['matchRegex' => '.+?'],
    ]];
    [$status, $coreRoute] = $handler->populateHandler($library, [
        'pluginName' => 'core', 'handlerName' => 'plugin', 'regex' => '/plugin/{plugin}/[{handler}/]',
        'flagPrimary' => true, 'flagFailContinue' => false, 'flagDisabled' => false,
    ]);
    if ($status[0] !== 0) throw new RuntimeException('Core route could not be built');
    $UHANDLER = $handler;
    $UHANDLER->hList = [$coreRoute, $route];
    $UHANDLER->hPrimary = ['core' => ['plugin' => [0, true]]];
    $params = file_library_catalog_route(false) + [
        'xparams' => ['fl_type' => 'zip', 'fl_sort' => 'popular'], 'paginator' => ['flpage', 1, false],
    ];
    $url = generatePageLink($params, 2);
    if ($url !== '/plugin/file_library/?fl_type=zip&fl_sort=popular&flpage=2'
        || !preg_match($coreRoute['rstyle']['regex'], parse_url($url, PHP_URL_PATH))
        || generatePageLink($params, 1) !== '/plugin/file_library/?fl_type=zip&fl_sort=popular'
        || generatePluginLink($params['pluginName'], $params['pluginHandler'], $params['params']) !== '/plugin/file_library/') {
        throw new RuntimeException('Default catalog route lost pagination, filters, or route compatibility');
    }
    $UHANDLER->hPrimary['file_library'][''] = [1, true];
    $params = file_library_catalog_route(false) + [
        'xparams' => ['fl_type' => 'zip'], 'paginator' => ['flpage', 1, false],
    ];
    if (generatePageLink($params, 2) !== '/plugins/file_library/?fl_type=zip&flpage=2') {
        throw new RuntimeException('Custom catalog pagination route failed');
    }
    echo "file_library URL command tests passed\n";
} finally {
    $file = $directory . DIRECTORY_SEPARATOR . 'urlconf.php';
    if (is_file($file)) unlink($file);
    rmdir($directory);
}
