<?php
if (!defined('NGCMS')) {
    die('HAL');
}
require_once __DIR__ . '/storage.php';

register_filter('news', 'cs_emulation', new CSEmulationNewsFilter());
register_filter('static', 'cs_emulation', new CSEmulationStaticFilter());
twigRegisterFunction('cs_emulation', 'show', 'cs_emulation_show');
add_act('index', 'cs_emulation_index');

function cs_emulation_index()
{
    global $lang;
    foreach (cs_select('SELECT id FROM ' . prefix . '_cs_tournament') as $row) {
        $lang['cs_' . (int)$row['id']] = cs_emulation_show(['id' => (int)$row['id']]);
    }
}

function cs_emulation_show($params = [])
{
    global $twig;
    $id = is_array($params) && isset($params['id']) ? filter_var($params['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
    if ($id === false) {
        return '';
    }
    $tournament = cs_find_tournament($id);
    if (!$tournament) {
        return '';
    }
    if ((int)$tournament['type'] !== 0) {
        return cs_get_bracket($tournament);
    }

    $groups = [];
    foreach (cs_select('SELECT id, name, `group`, flag FROM ' . prefix . '_cs_team WHERE tid=' . $id . ' ORDER BY id') as $team) {
        $group = (string)$team['group'];
        $team['wins'] = $team['losses'] = $team['draws'] = $team['difference'] = $team['points'] = 0;
        $groups[$group]['teams'][(int)$team['id']] = $team;
        $groups[$group]['games'] = [];
    }
    $sql = 'SELECT g.*, t1.`group` AS team_group FROM ' . prefix . '_cs_game g'
        . ' INNER JOIN ' . prefix . '_cs_team t1 ON t1.id=g.team1_id AND t1.tid=g.tid'
        . ' INNER JOIN ' . prefix . '_cs_team t2 ON t2.id=g.team2_id AND t2.tid=g.tid'
        . ' WHERE g.tid=' . $id . ' AND t1.`group`=t2.`group` ORDER BY g.id';
    foreach (cs_select($sql) as $game) {
        $group = (string)$game['team_group'];
        $id1 = (int)$game['team1_id'];
        $id2 = (int)$game['team2_id'];
        if ($id1 === $id2 || !isset($groups[$group]['teams'][$id1], $groups[$group]['teams'][$id2])) {
            continue;
        }
        $score1 = (int)$game['team1_score'];
        $score2 = (int)$game['team2_score'];
        $one = &$groups[$group]['teams'][$id1];
        $two = &$groups[$group]['teams'][$id2];
        $one['difference'] += $score1 - $score2;
        $two['difference'] += $score2 - $score1;
        if ($score1 > $score2) {
            $one['wins']++; $two['losses']++; $one['points'] += 3;
        } elseif ($score1 < $score2) {
            $two['wins']++; $one['losses']++; $two['points'] += 3;
        } elseif ($score1 !== 0) {
            $one['draws']++; $two['draws']++; $one['points']++; $two['points']++;
        }
        $groups[$group]['games'][] = [
            'name1' => $one['name'], 'name2' => $two['name'],
            'score1' => $score1, 'score2' => $score2, 'map' => $game['map'],
        ];
        unset($one, $two);
    }
    ksort($groups);
    foreach ($groups as &$group) {
        $group['teams'] = array_values($group['teams']);
        usort($group['teams'], static function ($a, $b) {
            return ($b['points'] <=> $a['points']) ?: (($b['difference'] <=> $a['difference']) ?: strcmp($a['name'], $b['name']));
        });
    }
    unset($group);
    return $twig->loadTemplate(__DIR__ . '/tpl/site/results.tpl')->render([
        'groups' => $groups, 'flags_url' => admin_url . '/plugins/cs_emulation/flag',
    ]);
}

function cs_emulation_replace($content)
{
    return preg_replace_callback('/\{l_cs_(\d+)\}/', static function ($matches) {
        return cs_emulation_show(['id' => $matches[1]]);
    }, $content);
}

class CSEmulationNewsFilter extends NewsFilter
{
    public function showNews($newsID, $SQLnews, &$tvars, $mode = [])
    {
        foreach (['short' => 'short-story', 'full' => 'full-story'] as $name => $legacy) {
            if (isset($tvars['vars']['news'][$name])) {
                $tvars['vars']['news'][$name] = cs_emulation_replace($tvars['vars']['news'][$name]);
            }
            if (isset($tvars['vars'][$legacy])) {
                $tvars['vars'][$legacy] = cs_emulation_replace($tvars['vars'][$legacy]);
            }
        }
    }
}

class CSEmulationStaticFilter extends StaticFilter
{
    public function showStatic($staticID, $SQLstatic, &$tvars, $mode)
    {
        if (isset($tvars['content'])) {
            $tvars['content'] = cs_emulation_replace($tvars['content']);
        }
    }
}
