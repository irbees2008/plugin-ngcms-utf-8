<?php
if (!defined('NGCMS')) {
    die('HAL');
}
require_once __DIR__ . '/inc/helpers.php';
require_once __DIR__ . '/inc/ServerQueries.php';
require_once __DIR__ . '/inc/SourceServerQueries.php';

LoadPluginLang('csmonitor', 'main', '', 'csmonitor', ':');
add_act('index', 'plugin_csmonitor');
twigRegisterFunction('csmonitor', 'show', 'csmonitor_show');

function csmonitor_render($name, $vars)
{
    global $tpl;
    $paths = locatePluginTemplates([$name], 'csmonitor', 0);
    $tpl->template($name, $paths[$name]);
    $tpl->vars($name, ['vars' => $vars]);
    return $tpl->show($name);
}

function csmonitor_show($params = [])
{
    global $lang, $config;
    $id = is_array($params) ? filter_var($params['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 20]]) : false;
    if ($id === false || $id > csmonitor_count(extra_get_param('csmonitor', 'count'))) {
        error_log('CS monitor: invalid block ID.');
        return '';
    }
    $server = trim((string)extra_get_param('csmonitor', 'server' . $id));
    $portValue = extra_get_param('csmonitor', 'port' . $id);
    $port = filter_var($portValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
    $address = $server === '' ? '' : (filter_var($server, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) ? '[' . $server . ']:' . $portValue : $server . ':' . $portValue);
    $data = ['online' => false, 'status' => $lang['csmonitor:not_configured'], 'players_available' => false,
        'serverName' => '', 'mapName' => '', 'playerNumber' => '', 'maxPlayers' => '', 'players' => []];
    if ($server !== '') {
        if (!csmonitor_valid_host($server) || $port === false) {
            $data['status'] = $lang['csmonitor:invalid_config'];
            error_log('CS monitor: invalid server configuration for block ' . $id . '.');
        } else {
            $cacheEnabled = (bool)extra_get_param('csmonitor', 'cache' . $id);
            $ttl = filter_var(extra_get_param('csmonitor', 'cacheExpire' . $id), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 86400]]);
            if ($ttl === false) {
                if ($cacheEnabled) {
                    error_log('CS monitor: invalid cache lifetime for block ' . $id . '; using 60 seconds.');
                }
                $ttl = 60;
            }
            $cacheKey = 'v2_' . hash('sha256', $server . ':' . $port . ':' . ($config['default_lang'] ?? '')) . '.json';
            $cached = $cacheEnabled ? cacheRetrieveFile($cacheKey, $ttl, 'csmonitor') : false;
            if ($cached !== false) {
                $decoded = json_decode($cached, true);
                if (csmonitor_valid_cache($decoded)) {
                    $data = $decoded;
                } else {
                    error_log('CS monitor: invalid cache entry for block ' . $id . '.');
                    $cached = false;
                }
            }
            if ($cached === false) {
                $query = new SourceServerQueries();
                try {
                    if (!$query->connect($server, $port)) {
                        throw new RuntimeException('Не удалось открыть UDP-сокет.');
                    }
                    $info = $query->getInfo();
                    $data = array_merge($data, $info, ['online' => true, 'status' => '', 'players_available' => false]);
                    try {
                        $data['players'] = $query->getPlayers();
                        $data['players_available'] = true;
                    } catch (RuntimeException $exception) {
                        error_log('CS monitor: player query for block ' . $id . ': ' . $exception->getMessage());
                    }
                } catch (RuntimeException $exception) {
                    $data['status'] = $lang['csmonitor:offline'];
                    error_log('CS monitor: block ' . $id . ': ' . $exception->getMessage());
                } finally {
                    $query->disconnect();
                }
                if ($cacheEnabled) {
                    $json = json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE);
                    if ($json === false || !cacheStoreFile($cacheKey, $json, 'csmonitor')) {
                        error_log('CS monitor: unable to store cache for block ' . $id . '.');
                    }
                }
            }
        }
    }

    $entries = '';
    foreach ($data['players'] as $player) {
        $entries .= csmonitor_render('entries', [
            'nickname' => csmonitor_escape($player['name']), 'kills' => (int)$player['score'],
            'time' => csmonitor_escape($player['time']),
        ]);
    }
    $map = (string)$data['mapName'];
    $image = preg_match('/^[a-z0-9_-]+$/iD', $map) && is_file(__DIR__ . '/map/' . $map . '.jpg') ? $map : 'map_no_image';
    return csmonitor_render('csmonitor', [
        'online' => $data['online'], 'status' => csmonitor_escape($data['status']),
        'players_available' => $data['players_available'], 'players_unavailable' => csmonitor_escape($lang['csmonitor:players_unavailable']),
        'ip' => csmonitor_escape($address), 'serverName' => csmonitor_escape($data['serverName']),
        'mapName' => csmonitor_escape($map), 'playerNumber' => csmonitor_escape($data['playerNumber']),
        'maxPlayers' => csmonitor_escape($data['maxPlayers']), 'ImageMap' => csmonitor_escape($image),
        'admin_url' => csmonitor_escape(admin_url), 'entries' => $entries,
        'labels' => [
            'server' => csmonitor_escape($lang['csmonitor:server']), 'address' => csmonitor_escape($lang['csmonitor:address']),
            'map' => csmonitor_escape($lang['csmonitor:map']), 'players' => csmonitor_escape($lang['csmonitor:players']),
            'nickname' => csmonitor_escape($lang['csmonitor:nickname']), 'score' => csmonitor_escape($lang['csmonitor:score']),
            'time' => csmonitor_escape($lang['csmonitor:time']),
        ],
    ]);
}

function plugin_csmonitor()
{
    global $template;
    for ($i = 1; $i <= csmonitor_count(extra_get_param('csmonitor', 'count')); $i++) {
        $template['vars']['plugin_csmonitor_' . $i] = csmonitor_show(['id' => $i]);
    }
}
