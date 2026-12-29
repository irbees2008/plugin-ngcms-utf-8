<?php

define('NGCMS', true);
define('prefix', 'test');
define('extras_dir', dirname(__DIR__, 2));
require __DIR__.'/twig-bootstrap.php';
require dirname(__DIR__, 3).'/includes/classes/templates.class.php';

function register_plugin_page() {}
function add_act() {}
function LoadPluginLang() {}
function pluginGetVariable($plugin, $name) { return $GLOBALS['settings'][$name] ?? null; }
function generatePluginLink($plugin, $action, $params, $query, $a, $b) { return '/boxer/'.$params['name']; }
function locatePluginTemplates($names, $plugin, $local, $skin = '', $block = '')
{
    return array_fill_keys($names, dirname(__DIR__).'/tpl/'.$block);
}

class RatingBlockDatabase
{
    public $boxer;
    public function select($sql, $mode) { return [$this->boxer]; }
}

require dirname(__DIR__).'/boxers.php';
$flags = parse_ini_file(extras_dir.'/boxers/flags.ini');
$mysql = new RatingBlockDatabase();
$mysql->boxer = array_fill_keys([
    'full_name', 'biography', 'birthday', 'weight', 'country', 'photo', 'translit_name',
    'wins', 'defeats', 'draws', 'debut', 'height', 'reach', 'stance', 'boxrecid', 'www', 'nickname',
], '');
$mysql->boxer['full_name'] = 'Test Boxer';
$mysql->boxer['translit_name'] = 'test-boxer';
$mysql->boxer['country'] = array_key_first($flags);
$mysql->boxer['rating_wbc'] = -6;
$settings = ['ratings.count' => 2, 'orgs_1' => 'wbc', 'weight_1' => 1, 'rating.count_1' => 10];
$config = ['images_url' => 'https://example.test/images'];
$template = ['vars' => []];
$lang = [];
$tpl = new tpl();

showRatings();
$block = $template['vars']['boxer_rating_1'];
if (strpos($block, 'Test Boxer') === false || strpos($block, '/boxer/test-boxer') === false || strpos($block, '{{') !== false) {
    throw new RuntimeException('Configured rating block did not render');
}
if ($template['vars']['boxer_random'] !== $block || $template['vars']['boxer_rating_2'] !== '') {
    throw new RuntimeException('Random or incomplete rating block is incorrect');
}
$site = new Twig\Environment(new Twig\Loader\ArrayLoader(), ['autoescape' => false]);
$html = $site->createTemplate('{{ boxer_rating_1|raw }}')->render($template['vars']);
if ($html !== $block) {
    throw new RuntimeException('Main Twig template did not render the rating HTML');
}
echo "Boxers rating block tests passed\n";
