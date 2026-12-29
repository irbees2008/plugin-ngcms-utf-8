<?php
if (!defined('NGCMS')) die('HAL');

require_once __DIR__ . '/helpers.php';
add_act('index', 'file_library_home');
register_plugin_page('file_library', '', 'file_library_page', 0);
register_plugin_page('file_library', 'download', 'file_library_download', 0);
twigRegisterFunction('file_library', 'widget', 'file_library_widget');

function file_library_allowed($row)
{
    $folder = (string)($row['folder'] ?? '');
    $extension = file_library_extension((string)($row['name'] ?? ''));
    return (int)($row['storage'] ?? -1) === 0
        && (int)($row['linked_ds'] ?? -1) === 0
        && $extension !== ''
        && (bool)pluginGetVariable('file_library', file_library_setting_key('category', $folder))
        && (bool)pluginGetVariable('file_library', file_library_setting_key('extension', $extension));
}

function file_library_path($row)
{
    global $config;
    $folder = (string)$row['folder'];
    $name = (string)$row['name'];
    if ($name === '' || $name === '.' || $name === '..' || strpbrk($name, "/\\") !== false
        || ($folder !== '' && ($folder === '.' || $folder === '..' || strpbrk($folder, "/\\") !== false))) {
        return false;
    }
    $root = realpath($config['files_dir']);
    $path = $root === false ? false : realpath($root . DIRECTORY_SEPARATOR . ($folder !== '' ? $folder . DIRECTORY_SEPARATOR : '') . $name);
    if ($root === false || $path === false) {
        return false;
    }
    $rootPrefix = rtrim($root, '/\\') . DIRECTORY_SEPARATOR;
    if (DIRECTORY_SEPARATOR === '\\') {
        $rootPrefix = strtolower($rootPrefix);
        $checkPath = strtolower($path);
    } else {
        $checkPath = $path;
    }
    return strncmp($checkPath, $rootPrefix, strlen($rootPrefix)) === 0 && is_file($path) && is_readable($path) ? $path : false;
}

function file_library_rows()
{
    global $mysql;
    $sql = 'SELECT f.*, COALESCE(c.downloads, 0) AS downloads FROM ' . prefix . '_files f LEFT JOIN '
        . prefix . '_file_library c ON c.file_id=f.id WHERE f.storage=0 AND f.linked_ds=0 ORDER BY f.date DESC, f.id DESC';
    $rows = method_exists($mysql, 'selectUncached') ? $mysql->selectUncached($sql) : $mysql->select($sql);
    if (!is_array($rows)) {
        throw new RuntimeException('Unable to load file library entries.');
    }
    return $rows;
}

function file_library_filters($input)
{
    $filters = ['fl_q' => '', 'fl_type' => '', 'fl_min_size' => '', 'fl_max_size' => '',
        'fl_from' => '', 'fl_to' => '', 'fl_min_downloads' => '', 'fl_sort' => 'newest'];
    $errors = [];
    foreach ($filters as $key => $default) {
        if (!isset($input[$key])) {
            continue;
        }
        if (!is_string($input[$key]) || mb_strlen($input[$key], 'UTF-8') > 200) {
            $errors[] = 'Некорректное значение фильтра.';
            continue;
        }
        $filters[$key] = trim($input[$key]);
    }
    $filters['fl_type'] = strtolower($filters['fl_type']);
    if ($filters['fl_type'] !== '' && !preg_match('/^[a-z0-9]+$/D', $filters['fl_type'])) {
        $errors[] = 'Укажите корректное расширение файла.';
    }
    foreach (['fl_min_size', 'fl_max_size', 'fl_min_downloads'] as $key) {
        if ($filters[$key] !== '' && (!ctype_digit($filters[$key])
            || filter_var($filters[$key], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) === false)) {
            $errors[] = 'Размер и число скачиваний должны быть неотрицательными целыми числами.';
            break;
        }
    }
    foreach (['fl_from', 'fl_to'] as $key) {
        if ($filters[$key] !== '') {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $filters[$key]);
            if (!$date || $date->format('Y-m-d') !== $filters[$key]) {
                $errors[] = 'Укажите корректную дату.';
            }
        }
    }
    if (!in_array($filters['fl_sort'], ['newest', 'oldest', 'name', 'size_asc', 'size_desc', 'popular'], true)) {
        $errors[] = 'Неизвестный порядок сортировки.';
    }
    if ($filters['fl_min_size'] !== '' && $filters['fl_max_size'] !== ''
        && (int)$filters['fl_min_size'] > (int)$filters['fl_max_size']) {
        $errors[] = 'Минимальный размер больше максимального.';
    }
    if ($filters['fl_from'] !== '' && $filters['fl_to'] !== '' && $filters['fl_from'] > $filters['fl_to']) {
        $errors[] = 'Начальная дата позже конечной.';
    }
    return [$filters, array_unique($errors)];
}

function file_library_matching($filters, &$types = null)
{
    $files = [];
    $from = $filters['fl_from'] !== '' ? (new DateTimeImmutable($filters['fl_from']))->setTime(0, 0)->getTimestamp() : null;
    $to = $filters['fl_to'] !== '' ? (new DateTimeImmutable($filters['fl_to']))->modify('+1 day')->setTime(0, 0)->getTimestamp() : null;
    foreach (file_library_rows() as $row) {
        if (!file_library_allowed($row) || ($path = file_library_path($row)) === false) {
            continue;
        }
        clearstatcache(true, $path);
        $stat = stat($path);
        if ($stat === false) {
            error_log('file_library: unable to stat file #' . (int)$row['id']);
            continue;
        }
        $name = $row['orig_name'] !== '' ? $row['orig_name'] : $row['name'];
        $extension = file_library_extension($row['name']);
        if (is_array($types)) {
            $types[$extension] = $extension;
        }
        if (($filters['fl_q'] !== '' && mb_stripos($name, $filters['fl_q'], 0, 'UTF-8') === false)
            || ($filters['fl_type'] !== '' && $extension !== $filters['fl_type'])
            || ($filters['fl_min_size'] !== '' && $stat['size'] < (int)$filters['fl_min_size'])
            || ($filters['fl_max_size'] !== '' && $stat['size'] > (int)$filters['fl_max_size'])
            || ($filters['fl_min_downloads'] !== '' && (int)$row['downloads'] < (int)$filters['fl_min_downloads'])
            || ($from !== null && (int)$row['date'] < $from)
            || ($to !== null && (int)$row['date'] >= $to)) {
            continue;
        }
        $row['_path'] = $path;
        $row['_stat'] = $stat;
        $row['_display_name'] = $name;
        $files[] = $row;
    }
    $sort = $filters['fl_sort'];
    usort($files, static function ($a, $b) use ($sort) {
        switch ($sort) {
            case 'oldest': $result = (int)$a['date'] <=> (int)$b['date']; break;
            case 'name': $result = strnatcmp(mb_strtolower($a['_display_name'], 'UTF-8'), mb_strtolower($b['_display_name'], 'UTF-8')); break;
            case 'size_asc': $result = $a['_stat']['size'] <=> $b['_stat']['size']; break;
            case 'size_desc': $result = $b['_stat']['size'] <=> $a['_stat']['size']; break;
            case 'popular': $result = (int)$b['downloads'] <=> (int)$a['downloads']; break;
            default: $result = (int)$b['date'] <=> (int)$a['date'];
        }
        return $result ?: ((int)$b['id'] <=> (int)$a['id']);
    });
    return $files;
}

function file_library_hash($row)
{
    $ttl = max(0, min(86400, (int)pluginGetVariable('file_library', 'cache_seconds')));
    $stat = $row['_stat'];
    $key = 'sha256_' . hash('sha256', $row['_path']) . '.txt';
    $signature = hash('sha256', $row['_path'] . "\0" . $stat['size'] . "\0" . $stat['mtime'] . "\0" . $stat['ctime']);
    if ($ttl > 0) {
        $cached = cacheRetrieveFile($key, $ttl, 'file_library');
        $cached = is_string($cached) ? json_decode($cached, true) : null;
        if (is_array($cached) && ($cached['signature'] ?? '') === $signature
            && is_string($cached['hash'] ?? null) && preg_match('/^[a-f0-9]{64}$/D', $cached['hash'])) {
            return $cached['hash'];
        }
    }
    $hash = hash_file('sha256', $row['_path']);
    if ($hash === false) {
        error_log('file_library: unable to hash file #' . (int)$row['id']);
        return false;
    }
    clearstatcache(true, $row['_path']);
    $after = stat($row['_path']);
    if ($after === false || $after['size'] !== $stat['size'] || $after['mtime'] !== $stat['mtime'] || $after['ctime'] !== $stat['ctime']) {
        error_log('file_library: file changed while hashing #' . (int)$row['id']);
        return false;
    }
    if ($ttl > 0 && !cacheStoreFile($key, json_encode(['signature' => $signature, 'hash' => $hash]), 'file_library')) {
        error_log('file_library: unable to write hash cache.');
    }
    return $hash;
}

function file_library_entry($row, $withHash = true)
{
    $hash = $withHash ? file_library_hash($row) : '';
    if ($hash === false) {
        return false;
    }
    return [
        'name' => $row['_display_name'],
        'extension' => file_library_extension($row['name']),
        'size' => $row['_stat']['size'],
        'hash' => $hash,
        'date' => (int)$row['date'],
        'downloads' => (int)$row['downloads'],
        'description' => (string)pluginGetVariable('file_library', 'description_' . (int)$row['id']),
        'url' => generatePluginLink('file_library', 'download', [], ['id' => (int)$row['id']]),
    ];
}

function file_library_catalog_route($home)
{
    if ($home) {
        return ['pluginName' => 'news', 'pluginHandler' => 'main', 'params' => []];
    }
    if (checkLinkAvailable('file_library', '')) {
        return ['pluginName' => 'file_library', 'pluginHandler' => '', 'params' => []];
    }
    return ['pluginName' => 'core', 'pluginHandler' => 'plugin', 'params' => ['plugin' => 'file_library']];
}

function file_library_catalog($home)
{
    global $twig, $SYSTEM_FLAGS;
    [$filters, $errors] = file_library_filters($_GET);
    $types = [];
    $files = $errors ? [] : file_library_matching($filters, $types);
    ksort($types);
    $perPage = (int)pluginGetVariable('file_library', 'per_page');
    $perPage = $perPage >= 1 && $perPage <= 100 ? $perPage : 20;
    $pages = max(1, (int)ceil(count($files) / $perPage));
    $pageValue = $_GET['flpage'] ?? '1';
    $page = is_scalar($pageValue) && ctype_digit((string)$pageValue) ? (int)$pageValue : 1;
    $page = max(1, min($pages, $page));
    $entries = [];
    foreach (array_slice($files, ($page - 1) * $perPage, $perPage) as $row) {
        $entry = file_library_entry($row);
        if ($entry !== false) {
            $entries[] = $entry;
        }
    }
    $route = file_library_catalog_route($home);
    $query = array_filter($filters, static function ($value, $key) {
        return $value !== '' && !($key === 'fl_sort' && $value === 'newest');
    }, ARRAY_FILTER_USE_BOTH);
    $paginationParams = $route + ['xparams' => $query, 'paginator' => ['flpage', 1, false]];
    unset($SYSTEM_FLAGS['pagination']);
    $pagination = ngSitePagination($page, $pages, $paginationParams);
    $resetUrl = generatePluginLink($route['pluginName'], $route['pluginHandler'], $route['params']);
    $formUrl = $resetUrl;
    $parts = parse_url($formUrl);
    $formQuery = [];
    if (!empty($parts['query'])) {
        parse_str($parts['query'], $formQuery);
        $formUrl = substr($formUrl, 0, strpos($formUrl, '?'));
    }
    $paths = locatePluginTemplates(['library'], 'file_library', 0);
    $view = $twig->loadTemplate($paths['library'] . 'library.tpl');
    return $view->render([
        'entries' => $entries, 'page' => $page, 'pages' => $pages, 'pagination' => $pagination,
        'filters' => $filters, 'errors' => $errors, 'types' => $types, 'form_url' => $formUrl,
        'reset_url' => $resetUrl, 'form_query' => $formQuery,
    ]);
}

function file_library_home()
{
    global $CurrentHandler, $template;
    if (($CurrentHandler['pluginName'] ?? '') === 'news' && ($CurrentHandler['handlerName'] ?? '') === 'main'
        && pluginGetVariable('file_library', 'display_mode') !== 'page') {
        $template['vars']['mainblock'] = file_library_catalog(true);
    }
}

function file_library_page($params = [])
{
    global $template;
    $template['vars']['mainblock'] = file_library_catalog(false);
}

function file_library_widget($params = [])
{
    global $twig;
    if (!is_array($params)) {
        $params = [];
    }
    $count = (int)($params['count'] ?? pluginGetVariable('file_library', 'widget_count'));
    $count = $count >= 1 && $count <= 50 ? $count : 5;
    $sort = (string)($params['sort'] ?? pluginGetVariable('file_library', 'widget_sort'));
    if (!in_array($sort, ['newest', 'popular'], true)) {
        $sort = 'newest';
    }
    [$filters] = file_library_filters(['fl_sort' => $sort]);
    $entries = [];
    foreach (array_slice(file_library_matching($filters), 0, $count) as $row) {
        $entries[] = file_library_entry($row, false);
    }
    $paths = locatePluginTemplates(['widget'], 'file_library', 0);
    $route = file_library_catalog_route(false);
    return $twig->loadTemplate($paths['widget'] . 'widget.tpl')->render([
        'entries' => $entries, 'catalog_url' => generatePluginLink($route['pluginName'], $route['pluginHandler'], $route['params']),
    ]);
}

function file_library_count_download($id)
{
    global $mysql;
    $table = prefix . '_file_library';
    $sql = $mysql->getDbType() === 'sqlite'
        ? 'INSERT INTO ' . $table . ' (file_id, downloads) VALUES (' . $id . ', 1) ON CONFLICT(file_id) DO UPDATE SET downloads=downloads+1'
        : 'INSERT INTO ' . $table . ' (file_id, downloads) VALUES (' . $id . ', 1) ON DUPLICATE KEY UPDATE downloads=downloads+1';
    if (!$mysql->query($sql)) {
        throw new RuntimeException('Unable to update file library download counter.');
    }
}

function file_library_download($params = [])
{
    global $mysql, $config;
    $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    $id = $params['id'] ?? ($_GET['id'] ?? '');
    if (!in_array($method, ['GET', 'HEAD'], true) || !is_scalar($id) || !ctype_digit((string)$id) || (int)$id < 1) {
        http_response_code(400);
        exit;
    }
    $id = (int)$id;
    $sql = 'SELECT * FROM ' . prefix . '_files WHERE id=' . $id . ' LIMIT 1';
    if (method_exists($mysql, 'selectUncached')) {
        $rows = $mysql->selectUncached($sql);
        if (!is_array($rows)) {
            throw new RuntimeException('Unable to load file library entry.');
        }
        $row = $rows[0] ?? null;
    } else {
        $row = $mysql->record($sql);
    }
    if (!is_array($row) || !file_library_allowed($row) || file_library_path($row) === false) {
        http_response_code(404);
        exit;
    }
    if ($method === 'GET') {
        file_library_count_download($id);
    }
    $folder = (string)$row['folder'];
    $url = rtrim($config['files_url'], '/') . '/' . ($folder !== '' ? rawurlencode($folder) . '/' : '') . rawurlencode($row['name']);
    header('Cache-Control: no-store');
    header('Location: ' . $url, true, 302);
    exit;
}
