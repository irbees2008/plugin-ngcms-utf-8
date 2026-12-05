<?php

$base = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'filecleaner-log-test-' . bin2hex(random_bytes(8));
$pluginDir = $base . '/plugin';
$logDir = $base . '/engine/cache/logs';

try {
    if (!mkdir($pluginDir . '/data/site-one', 0755, true) || !mkdir($base . '/engine/cache', 0755, true)) {
        throw new RuntimeException('Unable to create test directories');
    }
    if (!copy(dirname(__DIR__) . '/filecleaner.php', $pluginDir . '/filecleaner.php')) {
        throw new RuntimeException('Unable to copy plugin for test');
    }
    file_put_contents($pluginDir . '/data/operations.log', "old main\n");
    file_put_contents($pluginDir . '/data/site-one/operations.log', "old site\n");

    define('NGCMS', true);
    define('root', $base . '/engine/');
    require $pluginDir . '/filecleaner.php';

    $multiDomainName = 'main';
    $main = filecleaner_log_path('operations.log');
    if ($main !== $logDir . DIRECTORY_SEPARATOR . 'filecleaner_main_operations.log' || file_get_contents($main) !== "old main\n") {
        throw new RuntimeException('Main log migration failed');
    }
    filecleaner_log_operation('scan', 'completed');
    if (strpos(file_get_contents($main), '"action":"scan"') === false) {
        throw new RuntimeException('Operation was not appended');
    }

    $multiDomainName = 'site-one';
    $site = filecleaner_log_path('operations.log');
    if ($site !== $logDir . DIRECTORY_SEPARATOR . 'filecleaner_site-one_operations.log' || file_get_contents($site) !== "old site\n") {
        throw new RuntimeException('Site-specific log migration failed');
    }
    file_put_contents($site, '', LOCK_EX);
    if (file_get_contents(filecleaner_log_path('operations.log')) !== '' || file_get_contents($pluginDir . '/data/site-one/operations.log') !== "old site\n") {
        throw new RuntimeException('Cleared log was restored or legacy log was changed');
    }
    echo "FileCleaner log paths: OK\n";
} finally {
    foreach ([
        $logDir . '/filecleaner_main_operations.log',
        $logDir . '/filecleaner_site-one_operations.log',
        $pluginDir . '/data/operations.log',
        $pluginDir . '/data/site-one/operations.log',
        $pluginDir . '/filecleaner.php',
    ] as $file) {
        if (is_file($file)) unlink($file);
    }
    foreach ([$logDir, $base . '/engine/cache', $base . '/engine', $pluginDir . '/data/site-one', $pluginDir . '/data', $pluginDir, $base] as $dir) {
        if (is_dir($dir)) rmdir($dir);
    }
}
