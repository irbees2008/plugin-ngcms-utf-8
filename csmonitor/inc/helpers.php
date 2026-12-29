<?php
if (!defined('NGCMS')) {
    die('HAL');
}

function csmonitor_valid_host($host)
{
    if (!is_string($host) || $host === '' || strlen($host) > 253) {
        return false;
    }
    if (filter_var($host, FILTER_VALIDATE_IP)) {
        return true;
    }
    $host = rtrim($host, '.');
    foreach (explode('.', $host) as $label) {
        if ($label === '' || strlen($label) > 63 || !preg_match('/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/iD', $label)) {
            return false;
        }
    }
    return true;
}

function csmonitor_count($value)
{
    $count = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 20]]);
    return $count === false ? 3 : $count;
}

function csmonitor_escape($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csmonitor_valid_cache($data)
{
    if (!is_array($data) || !isset($data['online'], $data['status'], $data['players_available'], $data['players'],
        $data['serverName'], $data['mapName'], $data['playerNumber'], $data['maxPlayers'])
        || !is_bool($data['online']) || !is_bool($data['players_available']) || !is_array($data['players'])
        || !is_string($data['status']) || !is_string($data['serverName']) || !is_string($data['mapName'])
        || (!is_int($data['playerNumber']) && $data['playerNumber'] !== '')
        || (!is_int($data['maxPlayers']) && $data['maxPlayers'] !== '')) {
        return false;
    }
    foreach ($data['players'] as $player) {
        if (!is_array($player) || !isset($player['name'], $player['score'], $player['time'])
            || !is_string($player['name']) || !is_int($player['score']) || !is_string($player['time'])) {
            return false;
        }
    }
    return true;
}
