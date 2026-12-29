<?php
/*
 * Plugin "downloadcounter" for NextGeneration CMS (http://ngcms.ru/)
 * Copyright (C) 2010 Alexey N. Zhukov (http://digitalplace.ru)
 * http://digitalplace.ru
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or (at
 * your option) any later version.
 *
 * This program is distributed in the hope that it will be useful, but
 * WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the GNU
 * General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 59 Temple Place - Suite 330, Boston, MA  02111-1307, USA.
 */
if (!defined('NGCMS')) {
    die('Galaxy in danger');
}

register_plugin_page('downloadcounter', '', 'downloadcounter', 0);
register_filter('news', 'downloadcounter', new DownloadCounterNewsFilter());
twigRegisterFunction('downloadcounter', 'show', 'downloadcounter_show');

function downloadcounter_escape($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function downloadcounter_parts($folder, $name)
{
    if (!is_string($folder) || !is_string($name) || $name === '') {
        return false;
    }
    $parts = $folder === '' ? [] : explode('/', $folder);
    $parts[] = $name;
    foreach ($parts as $part) {
        if ($part === '' || $part === '.' || $part === '..' || strpbrk($part, "/\\\0\r\n") !== false) {
            return false;
        }
    }
    return $parts;
}

function downloadcounter_file($params)
{
    global $mysql;
    if (!is_array($params)) {
        return null;
    }
    if (array_key_exists('id', $params)) {
        $id = (is_string($params['id']) || is_int($params['id']))
            ? filter_var($params['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
        if ($id === false) {
            return null;
        }
        $where = 'id=' . $id;
    } else {
        $folder = $params['folder'] ?? null;
        $name = $params['name'] ?? null;
        if (downloadcounter_parts($folder, $name) === false) {
            return null;
        }
        $where = 'folder=' . db_squote($folder) . ' AND name=' . db_squote($name);
        if (isset($params['storage'])) {
            if ($params['storage'] !== 0 && $params['storage'] !== 1) {
                return null;
            }
            $where .= ' AND storage=' . $params['storage'];
        }
    }
    $sql = 'SELECT id, name, folder, orig_name, storage, linked_ds, downloadcounter FROM '
        . prefix . '_files WHERE (storage=1 OR (storage=0 AND linked_ds=0)) AND ' . $where . ' LIMIT 2';
    $rows = method_exists($mysql, 'selectUncached') ? $mysql->selectUncached($sql) : $mysql->select($sql);
    if (!is_array($rows)) {
        throw new RuntimeException('Downloadcounter: unable to read file records.');
    }
    if (count($rows) !== 1 || downloadcounter_path($rows[0]) === false) {
        return null;
    }
    return $rows[0];
}

function downloadcounter_path($file)
{
    global $config;
    $parts = downloadcounter_parts((string)$file['folder'], (string)$file['name']);
    $storage = (int)$file['storage'];
    if ($parts === false || !in_array($storage, [0, 1], true)
        || ($storage === 0 && (int)$file['linked_ds'] !== 0)) {
        return false;
    }
    $rootValue = $config[$storage === 1 ? 'attach_dir' : 'files_dir'] ?? '';
    $root = is_string($rootValue) && $rootValue !== '' ? realpath($rootValue) : false;
    $path = $root === false ? false : realpath($root . DIRECTORY_SEPARATOR . implode(DIRECTORY_SEPARATOR, $parts));
    if ($path === false) {
        return false;
    }
    $rootPrefix = rtrim($root, '/\\') . DIRECTORY_SEPARATOR;
    $pathToCheck = $path;
    if (DIRECTORY_SEPARATOR === '\\') {
        $rootPrefix = strtolower($rootPrefix);
        $pathToCheck = strtolower($pathToCheck);
    }
    return strncmp($pathToCheck, $rootPrefix, strlen($rootPrefix)) === 0 && is_file($path) && is_readable($path)
        ? $path : false;
}

function downloadcounter_public_url($file)
{
    global $config;
    $parts = downloadcounter_parts((string)$file['folder'], (string)$file['name']);
    $base = $config[(int)$file['storage'] === 1 ? 'attach_url' : 'files_url'] ?? '';
    if ($parts === false || !is_string($base) || $base === '' || preg_match('/[\x00-\x20\x7f]/', $base)) {
        throw new RuntimeException('Downloadcounter: invalid public file URL configuration.');
    }
    return rtrim($base, '/') . '/' . implode('/', array_map('rawurlencode', $parts));
}

function downloadcounter_url_params($url, $storage)
{
    global $config;
    if (!is_string($url) || preg_match('/[\x00-\x20\x7f]/', $url) || preg_match('/%(?:2f|5c|00)/i', $url)) {
        return null;
    }
    $base = $config[$storage === 1 ? 'attach_url' : 'files_url'] ?? '';
    $home = parse_url((string)($config['home_url'] ?? ''));
    $target = parse_url($url);
    $source = is_string($base) ? parse_url($base) : false;
    if (!is_array($source) || !is_array($target) || isset($target['user']) || isset($target['pass'])
        || isset($target['query']) || isset($target['fragment']) || empty($source['path']) || empty($target['path'])) {
        return null;
    }
    if (isset($target['host'])) {
        $expectedHost = $source['host'] ?? ($home['host'] ?? '');
        $expectedScheme = $source['scheme'] ?? ($home['scheme'] ?? '');
        $expectedPort = $source['port'] ?? ($home['port'] ?? null);
        if (strcasecmp($target['host'], $expectedHost) !== 0
            || strcasecmp($target['scheme'] ?? '', $expectedScheme) !== 0
            || ($target['port'] ?? null) !== $expectedPort) {
            return null;
        }
    } elseif (isset($target['scheme']) || substr($url, 0, 2) === '//') {
        return null;
    }
    $basePath = rtrim(rawurldecode($source['path']), '/') . '/';
    $path = rawurldecode($target['path']);
    if (strncmp($path, $basePath, strlen($basePath)) !== 0) {
        return null;
    }
    $parts = explode('/', substr($path, strlen($basePath)));
    $name = array_pop($parts);
    $folder = implode('/', $parts);
    return downloadcounter_parts($folder, $name) === false ? null : ['folder' => $folder, 'name' => $name, 'storage' => $storage];
}

function downloadcounter_count_html($file)
{
    global $twig;
    $paths = locatePluginTemplates(['downloadcounter'], 'downloadcounter', (int)pluginGetVariable('downloadcounter', 'localsource'));
    if (empty($paths['downloadcounter'])) {
        throw new RuntimeException('Downloadcounter: count template not found.');
    }
    return $twig->loadTemplate($paths['downloadcounter'] . 'downloadcounter.tpl')
        ->render(['count' => (int)$file['downloadcounter']]);
}

function downloadcounter_link($file, $label, $attributes = [])
{
    $url = generatePluginLink('downloadcounter', null, [], ['id' => (int)$file['id']]);
    $html = '<a href="' . downloadcounter_escape($url) . '"';
    foreach (['class', 'title'] as $name) {
        if (isset($attributes[$name]) && is_string($attributes[$name])) {
            $html .= ' ' . $name . '="' . downloadcounter_escape($attributes[$name]) . '"';
        }
    }
    if (isset($attributes['target']) && in_array($attributes['target'], ['_blank', '_self', '_parent', '_top'], true)) {
        $html .= ' target="' . $attributes['target'] . '"';
        if ($attributes['target'] === '_blank') {
            $html .= ' rel="noopener noreferrer"';
        }
    }
    return $html . '>' . downloadcounter_escape($label) . '</a>' . downloadcounter_count_html($file);
}

function downloadcounter_show($params = [])
{
    $file = downloadcounter_file($params);
    if ($file === null) {
        return '<span class="downloadcounter-error">Файл недоступен</span>';
    }
    $label = isset($params['label']) && is_scalar($params['label']) ? (string)$params['label']
        : ((string)$file['orig_name'] !== '' ? $file['orig_name'] : $file['name']);
    return downloadcounter_link($file, $label);
}

function downloadcounter_render($content)
{
    global $parse;
    $content = preg_replace_callback(
        '~<(script|style|pre|code|textarea)\b[^>]*>.*?</\1\s*>(*SKIP)(*F)|<a\b[^>]*>.*?</a\s*>~is',
        static function ($match) {
            if (!preg_match('~\s+href\s*=\s*(["\'])(.*?)\1~is', $match[0], $href)) {
                return $match[0];
            }
            $url = html_entity_decode($href[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $params = downloadcounter_url_params($url, 1);
            $file = $params === null ? null : downloadcounter_file($params);
            if ($file === null) {
                return $match[0];
            }
            $newUrl = downloadcounter_escape(generatePluginLink('downloadcounter', null, [], ['id' => (int)$file['id']]));
            $anchor = preg_replace_callback('~(\s+href\s*=\s*)(["\'])(.*?)\2~is',
                static function ($attribute) use ($newUrl) { return $attribute[1] . '"' . $newUrl . '"'; }, $match[0], 1);
            return $anchor . downloadcounter_count_html($file);
        },
        $content
    );
    return preg_replace_callback('~\[counter(?:\s*=\s*([^\]]*)|\s+([^\]]*))?\](.*?)\[/counter\]~is',
        static function ($match) use ($parse) {
            $label = html_entity_decode(strip_tags($match[3]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $parameter = html_entity_decode(trim($match[1] !== '' ? $match[1] : ($match[2] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if ($match[1] !== '' || $parameter !== '') {
                $parameter = ($match[1] !== '' ? 'href=' : '') . $parameter;
                $parameter = preg_replace_callback('~(^|\s)(href\s*=\s*)(/[^\s]+)~i',
                    static function ($value) { return $value[1] . $value[2] . '"' . $value[3] . '"'; }, $parameter);
                $attributes = $parse->parseBBCodeParams($parameter);
            } else {
                $attributes = ['href' => $label];
            }
            if (!is_array($attributes) || !isset($attributes['href']) || !is_string($attributes['href'])) {
                error_log('Downloadcounter: invalid COUNTER tag.');
                return downloadcounter_escape($label);
            }
            $url = trim($attributes['href']);
            foreach ([0, 1] as $storage) {
                $params = downloadcounter_url_params($url, $storage);
                if ($params !== null) {
                    $file = downloadcounter_file($params);
                    return $file === null ? '<span class="downloadcounter-error">Файл недоступен</span>'
                        : downloadcounter_link($file, $label, $attributes);
                }
            }
            if (preg_match('~^(?:https?|ftp)://[^\s<>"\']+$~iD', $url) || preg_match('~^/(?!/)[^\s<>"\']*$~D', $url)) {
                return '<a href="' . downloadcounter_escape($url) . '">' . downloadcounter_escape($label) . '</a>';
            }
            error_log('Downloadcounter: invalid COUNTER URL.');
            return downloadcounter_escape($label);
        },
        $content
    );
}

class DownloadCounterNewsFilter extends NewsFilter
{
    public function showNews($newsID, $SQLnews, &$tvars, $mode = [])
    {
        foreach (['short' => 'short-story', 'full' => 'full-story'] as $key => $legacy) {
            foreach (['news', 'legacy'] as $kind) {
                if ($kind === 'news' && isset($tvars['vars']['news'][$key]) && is_string($tvars['vars']['news'][$key])) {
                    $tvars['vars']['news'][$key] = downloadcounter_render($tvars['vars']['news'][$key]);
                } elseif ($kind === 'legacy' && isset($tvars['vars'][$legacy]) && is_string($tvars['vars'][$legacy])) {
                    $tvars['vars'][$legacy] = downloadcounter_render($tvars['vars'][$legacy]);
                }
            }
        }
    }
}

function downloadcounter()
{
    global $mysql;
    $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if (!in_array($method, ['GET', 'HEAD'], true)) {
        http_response_code(405);
        header('Allow: GET, HEAD');
        exit;
    }
    $params = array_key_exists('id', $_GET) ? ['id' => $_GET['id']]
        : ['folder' => $_GET['folder'] ?? null, 'name' => $_GET['name'] ?? null];
    $file = downloadcounter_file($params);
    if ($file === null) {
        http_response_code(404);
        exit;
    }
    if ($method === 'GET') {
        $result = $mysql->query('UPDATE ' . prefix . '_files SET downloadcounter=COALESCE(downloadcounter,0)+1 WHERE id=' . (int)$file['id']);
        if ($result === false || $result === null) {
            throw new RuntimeException('Downloadcounter: unable to update download count.');
        }
    }
    header('Cache-Control: no-store');
    header('Location: ' . downloadcounter_public_url($file), true, 302);
    exit;
}
