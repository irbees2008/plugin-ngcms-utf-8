<?php
if (!defined('NGCMS')) {
    die('HAL');
}

function cs_schema()
{
    $schema = [
        ['table' => 'cs_tournament', 'action' => 'cmodify',
            'key' => 'PRIMARY KEY (id), UNIQUE KEY name (name)',
            'fields' => [
                ['action' => 'cmodify', 'name' => 'id', 'type' => 'int(11)', 'params' => 'NOT NULL AUTO_INCREMENT'],
                ['action' => 'cmodify', 'name' => 'name', 'type' => 'varchar(255)', 'params' => 'NOT NULL'],
                ['action' => 'cmodify', 'name' => 'type', 'type' => 'tinyint(1)', 'params' => 'NOT NULL'],
                ['action' => 'cmodify', 'name' => 'team_count', 'type' => 'tinyint(1)', 'params' => 'NOT NULL'],
                ['action' => 'cmodify', 'name' => 'timestamp', 'type' => 'int(11)', 'params' => 'NOT NULL'],
            ]],
        ['table' => 'cs_team', 'action' => 'cmodify', 'key' => 'PRIMARY KEY (id)',
            'fields' => [
                ['action' => 'cmodify', 'name' => 'id', 'type' => 'int(11)', 'params' => 'NOT NULL AUTO_INCREMENT'],
                ['action' => 'cmodify', 'name' => 'tid', 'type' => 'int(11)', 'params' => 'NOT NULL'],
                ['action' => 'cmodify', 'name' => 'name', 'type' => 'varchar(255)', 'params' => 'NOT NULL'],
                ['action' => 'cmodify', 'name' => '`group`', 'type' => 'varchar(1)', 'params' => 'NOT NULL'],
                ['action' => 'cmodify', 'name' => 'timestamp', 'type' => 'int(11)', 'params' => 'NOT NULL'],
                ['action' => 'cmodify', 'name' => 'flag', 'type' => 'varchar(2)', 'params' => 'NOT NULL'],
            ]],
        ['table' => 'cs_game', 'action' => 'cmodify', 'key' => 'PRIMARY KEY (id)',
            'fields' => [
                ['action' => 'cmodify', 'name' => 'id', 'type' => 'int(11)', 'params' => 'NOT NULL AUTO_INCREMENT'],
                ['action' => 'cmodify', 'name' => 'tid', 'type' => 'int(11)', 'params' => 'NOT NULL'],
                ['action' => 'cmodify', 'name' => 'map', 'type' => 'varchar(255)', 'params' => 'NOT NULL'],
                ['action' => 'cmodify', 'name' => 'team1_id', 'type' => 'int(11)', 'params' => 'NOT NULL'],
                ['action' => 'cmodify', 'name' => 'team2_id', 'type' => 'int(11)', 'params' => 'NOT NULL'],
                ['action' => 'cmodify', 'name' => 'team1_score', 'type' => 'int(11)', 'params' => 'NOT NULL'],
                ['action' => 'cmodify', 'name' => 'team2_score', 'type' => 'int(11)', 'params' => 'NOT NULL'],
            ]],
        ['table' => 'cs_bracket', 'action' => 'cmodify', 'key' => 'PRIMARY KEY (tid)',
            'fields' => [
                ['action' => 'cmodify', 'name' => 'tid', 'type' => 'int(11)', 'params' => 'NOT NULL'],
                ['action' => 'cmodify', 'name' => 'html', 'type' => 'text', 'params' => 'NOT NULL'],
            ]],
    ];
    foreach ($schema as &$table) {
        $table['charset'] = 'utf8mb4';
        $table['engine'] = 'InnoDB';
    }
    return $schema;
}

function cs_select($sql)
{
    global $mysql;
    $rows = method_exists($mysql, 'selectUncached') ? $mysql->selectUncached($sql) : $mysql->select($sql);
    if (!is_array($rows)) {
        throw new RuntimeException('Не удалось прочитать данные соревнований из базы.');
    }
    return $rows;
}

function cs_query($sql)
{
    global $mysql;
    if (!$mysql->query($sql)) {
        throw new RuntimeException('Не удалось сохранить данные соревнований. Проверьте журнал базы данных.');
    }
}

function cs_find_tournament($id)
{
    $rows = cs_select('SELECT * FROM ' . prefix . '_cs_tournament WHERE id=' . (int)$id . ' LIMIT 1');
    return $rows[0] ?? null;
}

function cs_table_exists($name)
{
    global $mysql;
    $name = prefix . '_' . $name;
    if ($mysql->getDbType() === 'sqlite') {
        $rows = cs_select("SELECT name FROM sqlite_master WHERE type='table' AND name=" . db_squote($name));
    } else {
        $rows = cs_select('SHOW TABLES LIKE ' . db_squote(str_replace(['\\', '_', '%'], ['\\\\', '\\_', '\\%'], $name)));
    }
    return count($rows) > 0;
}

function cs_bracket_table_exists()
{
    return cs_table_exists('cs_bracket');
}

function cs_legacy_bracket($id)
{
    $value = cacheRetrieveFile('tournament_' . (int)$id . '.txt', time(), 'cs_emulation');
    return $value === false ? null : $value;
}

function cs_get_bracket($tournament)
{
    $id = (int)$tournament['id'];
    if (cs_bracket_table_exists()) {
        $rows = cs_select('SELECT html FROM ' . prefix . '_cs_bracket WHERE tid=' . $id . ' LIMIT 1');
        if ($rows) {
            return (string)$rows[0]['html'];
        }
    }
    $legacy = cs_legacy_bracket($id);
    if ($legacy !== null) {
        return $legacy;
    }
    return cs_default_bracket($tournament);
}

function cs_default_bracket($tournament)
{
    $types = [1 => 'single', 2 => 'double'];
    $sizes = [1 => 4, 2 => 8, 3 => 16, 4 => 32];
    $type = $types[(int)$tournament['type']] ?? null;
    $size = $sizes[(int)$tournament['team_count']] ?? null;
    if ($type === null || $size === null) {
        throw new RuntimeException('Неизвестный тип турнирной сетки.');
    }
    $path = __DIR__ . '/tpl/admin/game/' . $type . '_' . $size . '.html';
    $html = file_get_contents($path);
    if ($html === false) {
        throw new RuntimeException('Не удалось прочитать шаблон турнирной сетки.');
    }
    return $html;
}

function cs_save_bracket($id, $html, $onlyMissing = false)
{
    global $mysql;
    $table = prefix . '_cs_bracket';
    $values = (int)$id . ', ' . db_squote($html);
    if ($mysql->getDbType() === 'sqlite') {
        $suffix = $onlyMissing ? ' ON CONFLICT(tid) DO NOTHING' : ' ON CONFLICT(tid) DO UPDATE SET html=excluded.html';
    } else {
        $suffix = $onlyMissing ? ' ON DUPLICATE KEY UPDATE tid=tid' : ' ON DUPLICATE KEY UPDATE html=VALUES(html)';
    }
    cs_query('INSERT INTO ' . $table . ' (tid, html) VALUES (' . $values . ')' . $suffix);
}
