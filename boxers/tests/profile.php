<?php

define('NGCMS', true);
define('prefix', 'test');
define('extras_dir', dirname(__DIR__, 2));

function register_plugin_page() {}
function add_act() {}
function LoadPluginLang() {}
function locatePluginTemplates($names, $plugin, $local) { return array_fill_keys($names, dirname(__DIR__).'/tpl'); }
function pluginGetVariable($plugin, $name) { return $name === 'organization' ? serialize([]) : ''; }
function db_squote($value) { return "'".str_replace("'", "''", $value)."'"; }

class BoxerProfileDatabase
{
    public $queries = [];
    public $boxer;

    public function record($sql, $mode)
    {
        $this->queries[] = $sql;
        return strpos($sql, "'test-boxer'") !== false ? $this->boxer : false;
    }

    public function select($sql, $mode) { return []; }
}

function verifyBoxerProfile($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

require dirname(__DIR__, 3).'/includes/classes/templates.class.php';
require __DIR__.'/twig-bootstrap.php';
require dirname(__DIR__).'/boxers.php';

$mysql = new BoxerProfileDatabase();
$flags = parse_ini_file(extras_dir.'/boxers/flags.ini');
$mysql->boxer = array_fill_keys([
    'full_name', 'biography', 'birthday', 'weight', 'country', 'photo', 'translit_name',
    'wins', 'defeats', 'draws', 'debut', 'height', 'reach', 'stance', 'boxrecid',
    'www', 'nickname', 'hometown', 'knockouts', 'weight_class', 'id',
], '');
$mysql->boxer['id'] = 1;
$mysql->boxer['full_name'] = 'Test Boxer';
$mysql->boxer['country'] = array_key_first($flags);
$mysql->boxer['wins'] = 2;
$mysql->boxer['defeats'] = 1;
$mysql->boxer['draws'] = 0;
$tpl = new tpl();
$config = ['home_url' => 'https://example.test', 'images_url' => 'https://example.test/images'];
$template = ['vars' => []];
$SYSTEM_FLAGS = [];
$lang = [];

$_GET = ['name' => 'test-boxer'];
showBoxerProfile(['plugin' => 'boxers', 'handler' => 'profile']);
verifyBoxerProfile(strpos($template['vars']['mainblock'], 'Test Boxer') !== false, 'Query-string profile was not rendered');

$_GET['name'] = 'wrong-boxer';
$template['vars']['mainblock'] = '';
showBoxerProfile(['name' => 'test-boxer']);
verifyBoxerProfile(strpos($template['vars']['mainblock'], 'Test Boxer') !== false, 'Route parameter must take precedence over query string');

$count = count($mysql->queries);
$_GET['name'] = ['test-boxer'];
showBoxerProfile([]);
verifyBoxerProfile(count($mysql->queries) === $count, 'Invalid profile name must not reach the database');

echo "Boxers profile tests passed\n";
