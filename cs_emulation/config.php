<?php
if (!defined('NGCMS')) {
    die('HAL');
}
require_once __DIR__ . '/storage.php';

function cs_admin_number($value, $min = 1, $max = 2147483647)
{
    $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
    if ($number === false) {
        throw new RuntimeException('Указано недопустимое число.');
    }
    return $number;
}

function cs_admin_text($value, $max)
{
    if (!is_string($value) || trim($value) === '' || mb_strlen(trim($value), 'UTF-8') > $max) {
        throw new RuntimeException('Заполните текстовое поле; его длина не должна превышать ' . $max . ' символов.');
    }
    return trim($value);
}

function cs_admin_transaction($callback)
{
    cs_query('BEGIN');
    try {
        $callback();
        cs_query('COMMIT');
    } catch (Throwable $e) {
        global $mysql;
        if (!$mysql->query('ROLLBACK')) {
            error_log('CS Emulation: rollback failed.');
        }
        throw $e;
    }
}

function cs_admin_tournament($id)
{
    $row = cs_find_tournament($id);
    if (!$row) {
        throw new RuntimeException('Соревнование не найдено.');
    }
    return $row;
}

function cs_admin_group_tournament($id)
{
    $tournament = cs_admin_tournament($id);
    if ((int)$tournament['type'] !== 0) {
        throw new RuntimeException('Команды и матчи доступны только для группового этапа.');
    }
    return $tournament;
}

function cs_admin_team($tid, $id)
{
    $rows = cs_select('SELECT * FROM ' . prefix . '_cs_team WHERE tid=' . $tid . ' AND id=' . $id . ' LIMIT 1');
    if (!$rows) {
        throw new RuntimeException('Команда не найдена в этом соревновании.');
    }
    return $rows[0];
}

function cs_admin_game($tid, $id)
{
    $rows = cs_select('SELECT * FROM ' . prefix . '_cs_game WHERE tid=' . $tid . ' AND id=' . $id . ' LIMIT 1');
    if (!$rows) {
        throw new RuntimeException('Матч не найден в этом соревновании.');
    }
    return $rows[0];
}

function cs_admin_post($data)
{
    $action = $data['operation'] ?? '';
    $id = isset($data['id']) && $data['id'] !== '' ? cs_admin_number($data['id']) : 0;
    $tid = isset($data['tid']) && $data['tid'] !== '' ? cs_admin_number($data['tid']) : 0;
    $base = '?mod=extra-config&plugin=cs_emulation';
    if ($action === 'upgrade') {
        $schema = cs_schema();
        if (!cs_bracket_table_exists() && !fixdb_plugin_install('cs_emulation', [end($schema)], 'install', true)) {
            throw new RuntimeException('Не удалось создать таблицу сеток.');
        }
        $missing = [];
        foreach (cs_select('SELECT id FROM ' . prefix . '_cs_tournament WHERE type IN (1, 2)') as $row) {
            $existing = cs_select('SELECT tid FROM ' . prefix . '_cs_bracket WHERE tid=' . (int)$row['id']);
            if ($existing) {
                continue;
            }
            $html = cs_legacy_bracket($row['id']);
            if ($html === null) {
                $missing[] = (int)$row['id'];
            } else {
                cs_save_bracket($row['id'], $html, true);
            }
        }
        $_SESSION['cs_emulation_notice'] = $missing
            ? 'Таблица обновлена. Кеш сеток не найден для ID: ' . implode(', ', $missing) . '. Восстановите их из резервной копии.'
            : 'Обновление таблицы и перенос найденных сеток завершены.';
        return $base;
    }
    if ($action === 'tournament_save') {
        $name = cs_admin_text($data['name'] ?? null, 255);
        $quoted = db_squote($name);
        $duplicates = cs_select('SELECT id FROM ' . prefix . '_cs_tournament WHERE name=' . $quoted . ' AND id<>' . $id);
        if ($duplicates) {
            throw new RuntimeException('Соревнование с таким названием уже существует.');
        }
        if ($id) {
            cs_admin_tournament($id);
            cs_query('UPDATE ' . prefix . '_cs_tournament SET name=' . $quoted . ', `timestamp`=' . time() . ' WHERE id=' . $id);
        } else {
            $type = cs_admin_number($data['type'] ?? null, 0, 2);
            $count = $type === 0 ? 0 : cs_admin_number($data['team_count'] ?? null, 1, 4);
            if ($type !== 0 && !cs_bracket_table_exists()) {
                throw new RuntimeException('Перед созданием плей-офф выполните обновление плагина.');
            }
            $initial = $type === 0 ? null : cs_default_bracket(['type' => $type, 'team_count' => $count]);
            cs_admin_transaction(static function () use ($quoted, $type, $count, $initial) {
                global $mysql;
                cs_query('INSERT INTO ' . prefix . '_cs_tournament (name, type, team_count, `timestamp`) VALUES ('
                    . $quoted . ', ' . $type . ', ' . $count . ', ' . time() . ')');
                if ($initial !== null) {
                    $newId = (int)$mysql->lastid();
                    if ($newId < 1) {
                        throw new RuntimeException('Не удалось получить ID нового соревнования.');
                    }
                    cs_save_bracket($newId, $initial);
                }
            });
        }
        return $base;
    }
    if ($action === 'tournament_delete') {
        cs_admin_tournament($id);
        cs_admin_transaction(static function () use ($id) {
            cs_query('DELETE FROM ' . prefix . '_cs_game WHERE tid=' . $id);
            cs_query('DELETE FROM ' . prefix . '_cs_team WHERE tid=' . $id);
            if (cs_bracket_table_exists()) {
                cs_query('DELETE FROM ' . prefix . '_cs_bracket WHERE tid=' . $id);
            }
            cs_query('DELETE FROM ' . prefix . '_cs_tournament WHERE id=' . $id);
        });
        return $base;
    }
    $tournament = cs_admin_tournament($tid);
    $target = $base . '&view=tournament&tid=' . $tid;
    if ($action === 'bracket_save') {
        if ((int)$tournament['type'] === 0 || !cs_bracket_table_exists()) {
            throw new RuntimeException('Сначала выполните обновление плагина для сохранения сеток.');
        }
        $html = $data['html'] ?? null;
        if (!is_string($html) || strlen($html) > 60000) {
            throw new RuntimeException('Сетка должна быть строкой не более 60000 байт.');
        }
        cs_save_bracket($tid, $html);
        return $target;
    }
    cs_admin_group_tournament($tid);
    if ($action === 'team_save') {
        $name = cs_admin_text($data['name'] ?? null, 255);
        $group = $data['group'] ?? '';
        $flag = $data['flag'] ?? '';
        if (!is_string($group) || !preg_match('/^[A-Z]$/D', $group)
            || !is_string($flag) || !preg_match('/^[a-z]{2}$/D', $flag) || !is_file(__DIR__ . '/flag/' . $flag . '.gif')) {
            throw new RuntimeException('Выберите допустимые группу и флаг.');
        }
        $quoted = db_squote($name);
        if (cs_select('SELECT id FROM ' . prefix . '_cs_team WHERE tid=' . $tid . ' AND name=' . $quoted . ' AND id<>' . $id)) {
            throw new RuntimeException('Команда с таким названием уже существует.');
        }
        $values = 'name=' . $quoted . ', `group`=' . db_squote($group) . ', flag=' . db_squote($flag) . ', `timestamp`=' . time();
        if ($id) {
            $team = cs_admin_team($tid, $id);
            if ($team['group'] !== $group && cs_select('SELECT id FROM ' . prefix . '_cs_game WHERE tid=' . $tid . ' AND (team1_id=' . $id . ' OR team2_id=' . $id . ')')) {
                throw new RuntimeException('Нельзя изменить группу команды с матчами. Сначала удалите её матчи.');
            }
            cs_query('UPDATE ' . prefix . '_cs_team SET ' . $values . ' WHERE tid=' . $tid . ' AND id=' . $id);
        } else {
            cs_query('INSERT INTO ' . prefix . '_cs_team (tid, name, `group`, flag, `timestamp`) VALUES ('
                . $tid . ', ' . $quoted . ', ' . db_squote($group) . ', ' . db_squote($flag) . ', ' . time() . ')');
        }
    } elseif ($action === 'team_delete') {
        cs_admin_team($tid, $id);
        cs_admin_transaction(static function () use ($tid, $id) {
            cs_query('DELETE FROM ' . prefix . '_cs_game WHERE tid=' . $tid . ' AND (team1_id=' . $id . ' OR team2_id=' . $id . ')');
            cs_query('DELETE FROM ' . prefix . '_cs_team WHERE tid=' . $tid . ' AND id=' . $id);
        });
    } elseif ($action === 'game_save') {
        $name = cs_admin_text($data['map'] ?? null, 255);
        $team1 = cs_admin_number($data['team1'] ?? null);
        $team2 = cs_admin_number($data['team2'] ?? null);
        $score1 = cs_admin_number($data['score1'] ?? null, 0);
        $score2 = cs_admin_number($data['score2'] ?? null, 0);
        if ($team1 === $team2 || cs_admin_team($tid, $team1)['group'] !== cs_admin_team($tid, $team2)['group']) {
            throw new RuntimeException('Выберите разные команды одной группы.');
        }
        $values = 'map=' . db_squote($name) . ', team1_id=' . $team1 . ', team2_id=' . $team2
            . ', team1_score=' . $score1 . ', team2_score=' . $score2;
        if ($id) {
            cs_admin_game($tid, $id);
            cs_query('UPDATE ' . prefix . '_cs_game SET ' . $values . ' WHERE tid=' . $tid . ' AND id=' . $id);
        } else {
            cs_query('INSERT INTO ' . prefix . '_cs_game (tid, map, team1_id, team2_id, team1_score, team2_score) VALUES ('
                . $tid . ', ' . db_squote($name) . ', ' . $team1 . ', ' . $team2 . ', ' . $score1 . ', ' . $score2 . ')');
        }
    } elseif ($action === 'game_delete') {
        cs_admin_game($tid, $id);
        cs_query('DELETE FROM ' . prefix . '_cs_game WHERE tid=' . $tid . ' AND id=' . $id);
    } else {
        throw new RuntimeException('Неизвестное действие.');
    }
    return $target;
}

$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    try {
        if (!isset($_POST['token']) || !is_string($_POST['token'])
            || !hash_equals((string)genUToken('admin.extra-config'), $_POST['token'])) {
            throw new RuntimeException('Недействительный токен запроса. Обновите страницу.');
        }
        $target = cs_admin_post($_POST);
        header('Location: ' . $target);
        exit;
    } catch (RuntimeException $exception) {
        http_response_code(400);
        $error = $exception->getMessage();
    }
}

$view = is_string($_GET['view'] ?? null) ? $_GET['view'] : 'list';
$tid = filter_var($_GET['tid'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$data = [
    'view' => $view, 'error' => $error, 'token' => genUToken('admin.extra-config'),
    'notice' => $_SESSION['cs_emulation_notice'] ?? '', 'base' => '?mod=extra-config&plugin=cs_emulation',
    'has_bracket_table' => cs_bracket_table_exists(), 'tid' => $tid, 'id' => $id,
];
unset($_SESSION['cs_emulation_notice']);
try {
    if ($view === 'list') {
        $data['tournaments'] = cs_select('SELECT * FROM ' . prefix . '_cs_tournament ORDER BY `timestamp` DESC, id DESC');
    } elseif ($view === 'tournament_form') {
        $data['item'] = $id ? cs_admin_tournament($id) : null;
    } elseif (in_array($view, ['tournament', 'team_form', 'game_form'], true)) {
        $data['tournament'] = cs_admin_tournament($tid);
        if ((int)$data['tournament']['type'] === 0) {
            $data['teams'] = cs_select('SELECT * FROM ' . prefix . '_cs_team WHERE tid=' . $tid . ' ORDER BY `group`, name');
            $data['games'] = cs_select('SELECT g.*, t1.name AS name1, t2.name AS name2 FROM ' . prefix . '_cs_game g'
                . ' INNER JOIN ' . prefix . '_cs_team t1 ON t1.id=g.team1_id AND t1.tid=g.tid'
                . ' INNER JOIN ' . prefix . '_cs_team t2 ON t2.id=g.team2_id AND t2.tid=g.tid'
                . ' WHERE g.tid=' . $tid . ' ORDER BY g.id');
            if ($view === 'team_form') {
                $data['item'] = $id ? cs_admin_team($tid, $id) : null;
                $flags = glob(__DIR__ . '/flag/[a-z][a-z].gif');
                if ($flags === false) {
                    throw new RuntimeException('Не удалось прочитать список флагов.');
                }
                $data['flags'] = array_map(static function ($file) { return basename($file, '.gif'); }, $flags);
            } elseif ($view === 'game_form') {
                $data['item'] = $id ? cs_admin_game($tid, $id) : null;
            }
        } elseif ($view === 'tournament') {
            $data['bracket'] = cs_get_bracket($data['tournament']);
        } else {
            throw new RuntimeException('Этот раздел доступен только для группового этапа.');
        }
    } else {
        throw new RuntimeException('Неизвестный раздел.');
    }
} catch (RuntimeException $exception) {
    http_response_code(400);
    $data['error'] = $exception->getMessage();
    $data['view'] = 'error';
}
echo $twig->loadTemplate(__DIR__ . '/tpl/admin/main.tpl')->render($data);
