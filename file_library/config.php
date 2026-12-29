<?php
if (!defined('NGCMS')) die('HAL');

require_once __DIR__ . '/helpers.php';
pluginsLoadConfig();

$baseUrl = admin_url . '/admin.php?mod=extra-config&plugin=file_library';
$tab = ($_REQUEST['tab'] ?? '') === 'files' ? 'files' : 'settings';
$isCommit = ($_REQUEST['action'] ?? '') === 'commit';
if ($isCommit && (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
    || !is_string($_POST['token'] ?? null)
    || !hash_equals((string)genUToken('admin.extra-config'), $_POST['token']))) {
    throw new RuntimeException('Invalid file library configuration request.');
}

$cfg = [];
$fileEntries = [];
$pagination = '';
$page = 1;
$pageCount = 1;

$directory = (string)$config['files_dir'];
$items = scandir($directory);
if ($items === false) {
    throw new RuntimeException('Unable to read the file manager directory.');
}
$categories = ['' => 'Без категории'];
foreach ($items as $item) {
    if ($item !== '.' && $item !== '..' && is_dir($directory . DIRECTORY_SEPARATOR . $item)) {
        $categories[$item] = $item;
    }
}
$nameColumn = $mysql->getDbType() === 'sqlite' ? 'name COLLATE BINARY' : 'BINARY name';
$namesSql = 'SELECT DISTINCT ' . $nameColumn . ' AS name FROM ' . prefix . '_files WHERE storage=0 AND linked_ds=0';
$names = method_exists($mysql, 'selectUncached') ? $mysql->selectUncached($namesSql) : $mysql->select($namesSql);
if (!is_array($names)) {
    throw new RuntimeException('Unable to load file types for file library settings.');
}
$extensions = [];
foreach (explode(',', (string)$config['files_ext']) as $extension) {
    $extension = strtolower(trim($extension, " \t\n\r\0\x0B."));
    if (preg_match('/^[a-z0-9]+$/D', $extension)) {
        $extensions[$extension] = $extension;
    }
}
foreach ($names as $file) {
    $extension = file_library_extension($file['name']);
    if (preg_match('/^[a-z0-9]+$/D', $extension)) {
        $extensions[$extension] = $extension;
    }
}

if ($tab === 'files') {
    $perPage = 25;
    $rawPage = $_REQUEST['page'] ?? '1';
    if (!is_scalar($rawPage) || !ctype_digit((string)$rawPage) || (int)$rawPage < 1) {
        throw new RuntimeException('Invalid file library page.');
    }
    $selectedCategories = [];
    foreach ($categories as $categoryName => $label) {
        if (pluginGetVariable('file_library', file_library_setting_key('category', (string)$categoryName))) {
            $selectedCategories[] = db_squote((string)$categoryName);
        }
    }
    $folderColumn = $mysql->getDbType() === 'sqlite' ? 'folder COLLATE BINARY' : 'BINARY folder';
    $where = ' WHERE storage=0 AND linked_ds=0 AND '
        . ($selectedCategories ? $folderColumn . ' IN (' . implode(', ', $selectedCategories) . ')' : '1=0');
    $extensionConditions = [];
    foreach ($extensions as $extension) {
        if (pluginGetVariable('file_library', file_library_setting_key('extension', $extension))) {
            $length = strlen($extension) + 1;
            $suffix = db_squote('.' . $extension);
            $extensionConditions[] = $mysql->getDbType() === 'sqlite'
                ? 'LOWER(SUBSTR(name, -' . $length . ')) COLLATE BINARY = ' . $suffix
                : 'BINARY LOWER(CONVERT(RIGHT(name, ' . $length . ') USING ascii)) = BINARY ' . $suffix;
        }
    }
    $where .= ' AND ' . ($extensionConditions ? '(' . implode(' OR ', $extensionConditions) . ')' : '1=0');
    $countSql = 'SELECT COUNT(*) AS count FROM ' . prefix . '_files' . $where;
    $totals = method_exists($mysql, 'selectUncached') ? $mysql->selectUncached($countSql) : $mysql->select($countSql);
    if (!is_array($totals) || !isset($totals[0]['count'])) {
        throw new RuntimeException('Unable to count file library entries.');
    }
    $pageCount = max(1, (int)ceil((int)$totals[0]['count'] / $perPage));
    $page = min((int)$rawPage, $pageCount);
    if ($isCommit && $page !== (int)$rawPage) {
        throw new RuntimeException('The file list changed. Reload the page before saving.');
    }
    $offset = ($page - 1) * $perPage;
    $filesSql = 'SELECT id, name, orig_name, folder FROM ' . prefix
        . '_files' . $where . ' ORDER BY date DESC, id DESC LIMIT '
        . $perPage . ' OFFSET ' . $offset;
    $files = method_exists($mysql, 'selectUncached') ? $mysql->selectUncached($filesSql) : $mysql->select($filesSql);
    if (!is_array($files)) {
        throw new RuntimeException('Unable to load file library entries.');
    }
    if ($isCommit) {
        $postedIds = $_POST['file_ids'] ?? [];
        $descriptions = $_POST['description'] ?? [];
        $expectedIds = array_map(static function ($file) { return (string)$file['id']; }, $files);
        if (!is_array($postedIds) || array_values($postedIds) !== $expectedIds || !is_array($descriptions)
            || count($descriptions) !== count($expectedIds)) {
            throw new RuntimeException('The file list changed. Reload the page before saving.');
        }
        foreach ($expectedIds as $id) {
            if (!isset($descriptions[$id]) || !is_string($descriptions[$id])) {
                throw new RuntimeException('Invalid file library description.');
            }
        }
        foreach ($expectedIds as $id) {
            pluginSetVariable('file_library', 'description_' . $id, $descriptions[$id]);
        }
        if (!pluginsSaveConfig()) {
            throw new RuntimeException('Unable to save file library descriptions.');
        }
        $_SESSION['file_library_descriptions_saved'] = true;
        header('Location: ' . $baseUrl . '&tab=files&page=' . $page, true, 303);
        return;
    }
    foreach ($files as $file) {
        $id = (int)$file['id'];
        $fileEntries[] = [
            'id' => $id,
            'name' => ($file['folder'] !== '' ? $file['folder'] . '/' : '')
                . ($file['orig_name'] !== '' ? $file['orig_name'] : $file['name']),
            'description' => (string)pluginGetVariable('file_library', 'description_' . $id),
        ];
    }
    $pagination = generateAdminPagelist([
        'current' => $page,
        'count' => $pageCount,
        'url' => $baseUrl . '&tab=files&page=%page%',
    ]);
    if (!empty($_SESSION['file_library_descriptions_saved'])) {
        unset($_SESSION['file_library_descriptions_saved']);
        msgSticker('Описания сохранены.', 'success');
    }
} else {
    ksort($categories);
    ksort($extensions);
    $checkboxes = [];
    foreach (['category' => $categories, 'extension' => $extensions] as $kind => $values) {
        $entries = [];
        foreach ($values as $value => $label) {
            $key = file_library_setting_key($kind, (string)$value);
            $checkboxes[] = $key;
            $entries[] = [
                'name' => $key,
                'title' => htmlspecialchars((string)$label, ENT_QUOTES, 'UTF-8'),
                'descr' => '',
                'type' => 'checkbox',
                'value' => pluginGetVariable('file_library', $key),
            ];
        }
        $cfg[] = ['mode' => 'group', 'title' => $kind === 'category' ? 'Публикуемые категории' : 'Публикуемые расширения', 'entries' => $entries];
    }
    $options = [
        ['name' => 'display_mode', 'title' => 'Размещение каталога', 'descr' => 'Страница каталога доступна в обоих режимах.', 'type' => 'select',
            'values' => ['home' => 'Вместо содержимого главной', 'page' => 'Отдельная страница'], 'value' => pluginGetVariable('file_library', 'display_mode') ?: 'home'],
        ['name' => 'per_page', 'title' => 'Файлов на странице', 'descr' => 'От 1 до 100.', 'type' => 'input',
            'value' => pluginGetVariable('file_library', 'per_page') ?: '20'],
        ['name' => 'widget_count', 'title' => 'Файлов в виджете', 'descr' => 'От 1 до 50.', 'type' => 'input',
            'value' => pluginGetVariable('file_library', 'widget_count') ?: '5'],
        ['name' => 'widget_sort', 'title' => 'Сортировка виджета', 'descr' => '', 'type' => 'select',
            'values' => ['newest' => 'Новые', 'popular' => 'Популярные'], 'value' => pluginGetVariable('file_library', 'widget_sort') ?: 'newest'],
        ['name' => 'cache_seconds', 'title' => 'Кеш SHA-256, секунд', 'descr' => 'От 0 до 86400; 0 отключает кеш. Счётчики и выбор файлов не кешируются.', 'type' => 'input',
            'value' => (string)(pluginGetVariable('file_library', 'cache_seconds') ?? '0')],
    ];
    $cfg[] = ['mode' => 'group', 'title' => 'Каталог, виджет и кеширование', 'entries' => $options];
    $cfg[] = ['mode' => 'group', 'title' => 'ЧПУ', 'entries' => [[
        'name' => 'register_url_command',
        'title' => 'Регистрировать каталог в редакторе ЧПУ',
        'descr' => 'При сохранении регистрирует команду для редактора ссылок. Снятие флажка не удаляет ранее зарегистрированную команду или правила.',
        'type' => 'checkbox',
        'value' => pluginGetVariable('file_library', 'register_url_command'),
    ]]];
    if ($isCommit) {
        foreach (['display_mode' => ['home', 'page'], 'widget_sort' => ['newest', 'popular']] as $key => $allowed) {
            if (!isset($_POST[$key]) || !is_string($_POST[$key]) || !in_array($_POST[$key], $allowed, true)) {
                throw new RuntimeException('Invalid file library option: ' . $key);
            }
        }
        foreach (['per_page' => [1, 100], 'widget_count' => [1, 50], 'cache_seconds' => [0, 86400]] as $key => $range) {
            $value = $_POST[$key] ?? null;
            if (!is_string($value) || !ctype_digit($value)
                || filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $range[0], 'max_range' => $range[1]]]) === false) {
                throw new RuntimeException('Invalid file library option: ' . $key);
            }
        }
        if (isset($_POST['register_url_command'])) {
            if ($_POST['register_url_command'] !== '1') {
                throw new RuntimeException('Invalid file library URL command option.');
            }
            file_library_register_url_command();
        }
        foreach ($checkboxes as $key) {
            pluginSetVariable('file_library', $key, isset($_POST[$key]) && $_POST[$key] === '1' ? '1' : '0');
        }
        pluginSetVariable('file_library', 'register_url_command', isset($_POST['register_url_command']) ? '1' : '0');
        foreach ($options as $option) {
            pluginSetVariable('file_library', $option['name'], $_POST[$option['name']]);
        }
        if (!pluginsSaveConfig()) {
            throw new RuntimeException('Unable to save file library settings.');
        }
        print_commit_complete('file_library');
    }
}

$view = $twig->loadTemplate(__DIR__ . '/tpl/config.tpl');
$tabs = $view->render([
    'tab' => $tab,
    'base_url' => $baseUrl,
    'files' => $fileEntries,
    'page' => $page,
    'page_count' => $pageCount,
    'pagination' => $pagination,
]);
array_unshift($cfg, ['mode' => '', 'type' => 'flat', 'input' => $tabs]);
generate_config_page('file_library', $cfg);
