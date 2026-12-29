<?php
if (!defined('NGCMS')) {
    die('HAL');
}

register_plugin_page('count_download', 'download', 'count_download_download', 0);
twigRegisterFunction('count_download', 'show', 'count_download_show');
register_filter('news', 'count_download', new CountDownloadNewsFilter());

function count_download_escape($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function count_download_id($value)
{
    if (!is_int($value) && !is_string($value)) {
        return false;
    }
    return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
}

function count_download_file($params)
{
    global $mysql;

    if (!is_array($params)) {
        return null;
    }
    if (isset($params['id'])) {
        $id = count_download_id($params['id']);
        if ($id === false) {
            return null;
        }
        $where = 'f.id=' . $id;
    } elseif (isset($params['url']) && is_string($params['url'])) {
        $path = $params['url'];
        if ($path === '' || strpbrk($path, "\\?#\0") !== false || $path[0] === '/') {
            return null;
        }
        $parts = explode('/', rawurldecode($path));
        if (count($parts) > 2 || in_array('', $parts, true)
            || in_array('.', $parts, true) || in_array('..', $parts, true)) {
            return null;
        }
        $name = array_pop($parts);
        $folder = $parts ? $parts[0] : '';
        $where = 'f.folder=' . db_squote($folder) . ' AND f.name=' . db_squote($name);
    } else {
        return null;
    }

    $sql = 'SELECT f.id, f.name, f.folder, f.orig_name, COALESCE(c.downloads, 0) AS downloads FROM '
        . prefix . '_files f LEFT JOIN ' . prefix . '_count_download c ON c.file_id=f.id'
        . ' WHERE f.storage=0 AND f.linked_ds=0 AND ' . $where . ' LIMIT 2';
    $rows = method_exists($mysql, 'selectUncached') ? $mysql->selectUncached($sql) : $mysql->select($sql);
    if (!is_array($rows)) {
        throw new RuntimeException('Unable to load download counter file.');
    }
    return count($rows) === 1 && count_download_path($rows[0]) !== false ? $rows[0] : null;
}

function count_download_path($file)
{
    global $config;
    $name = (string)$file['name'];
    $folder = (string)$file['folder'];
    foreach ([$name, $folder] as $part) {
        if ($part === '.' || $part === '..' || strpbrk($part, "/\\\0") !== false) {
            return false;
        }
    }
    if ($name === '' || empty($config['files_dir'])) {
        return false;
    }
    $root = realpath($config['files_dir']);
    $path = $root === false ? false : realpath($root . DIRECTORY_SEPARATOR
        . ($folder !== '' ? $folder . DIRECTORY_SEPARATOR : '') . $name);
    if ($root === false || $path === false) {
        return false;
    }
    $prefix = rtrim($root, '/\\') . DIRECTORY_SEPARATOR;
    if (DIRECTORY_SEPARATOR === '\\') {
        $prefix = strtolower($prefix);
        $pathToCheck = strtolower($path);
    } else {
        $pathToCheck = $path;
    }
    return strncmp($pathToCheck, $prefix, strlen($prefix)) === 0 && is_file($path) && is_readable($path)
        ? $path : false;
}

function count_download_show($params = [])
{
    $file = count_download_file($params);
    if ($file === null) {
        return '<span class="count-download-error">Файл недоступен</span>';
    }
    $label = isset($params['label']) && is_scalar($params['label'])
        ? (string)$params['label'] : ((string)$file['orig_name'] !== '' ? $file['orig_name'] : $file['name']);
    $title = isset($params['title']) && is_scalar($params['title']) ? (string)$params['title'] : $label;
    $url = generatePluginLink('count_download', 'download', [], ['id' => (int)$file['id']]);
    return '<span class="count-download"><a href="' . count_download_escape($url) . '" title="'
        . count_download_escape($title) . '">' . count_download_escape($label) . '</a> '
        . '<span class="count-download-count">(Скачали: ' . (int)$file['downloads'] . ')</span></span>';
}

class CountDownloadNewsFilter extends NewsFilter
{
    public function showNews($newsID, $SQLnews, &$tvars, $mode = [])
    {
        foreach (['short' => 'short-story', 'full' => 'full-story'] as $key => $legacyKey) {
            if (isset($tvars['vars']['news'][$key]) && is_string($tvars['vars']['news'][$key])) {
                $tvars['vars']['news'][$key] = count_download_render_shortcodes($tvars['vars']['news'][$key]);
            }
            if (isset($tvars['vars'][$legacyKey]) && is_string($tvars['vars'][$legacyKey])) {
                $tvars['vars'][$legacyKey] = count_download_render_shortcodes($tvars['vars'][$legacyKey]);
            }
        }
    }
}

function count_download_render_shortcodes($content)
{
    return preg_replace_callback(
        '~\[download_file\b([^\]]*)\](.*?)\[/download_file\]~is',
        static function ($match) {
            $attributes = html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            preg_match_all('~\b(id|url|title)\s*=\s*(["\'])(.*?)\2~is', $attributes, $matches, PREG_SET_ORDER);
            $params = [];
            foreach ($matches as $attribute) {
                $params[strtolower($attribute[1])] = $attribute[3];
            }
            $params['label'] = html_entity_decode(strip_tags($match[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            return count_download_show($params);
        },
        $content
    );
}

function count_download_download($params = [])
{
    global $mysql, $config;
    $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    $id = $params['id'] ?? ($_GET['id'] ?? null);
    if (!in_array($method, ['GET', 'HEAD'], true) || count_download_id($id) === false) {
        http_response_code(400);
        exit;
    }
    $file = count_download_file(['id' => $id]);
    if ($file === null) {
        http_response_code(404);
        exit;
    }
    if ($method === 'GET') {
        $id = (int)$file['id'];
        $table = prefix . '_count_download';
        $sql = $mysql->getDbType() === 'sqlite'
            ? 'INSERT INTO ' . $table . ' (file_id, downloads) VALUES (' . $id . ', 1) ON CONFLICT(file_id) DO UPDATE SET downloads=downloads+1'
            : 'INSERT INTO ' . $table . ' (file_id, downloads) VALUES (' . $id . ', 1) ON DUPLICATE KEY UPDATE downloads=downloads+1';
        if (!$mysql->query($sql)) {
            throw new RuntimeException('Unable to update download counter.');
        }
    }
    $folder = (string)$file['folder'];
    $url = rtrim($config['files_url'], '/') . '/' . ($folder !== '' ? rawurlencode($folder) . '/' : '') . rawurlencode($file['name']);
    header('Cache-Control: no-store');
    header('Location: ' . $url, true, 302);
    exit;
}
