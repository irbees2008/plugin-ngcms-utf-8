<?php

define('NGCMS', true);
define('prefix', 'test');
define('extras_dir', dirname(__DIR__, 2));
define('admin_url', '/engine');

$_REQUEST = ['action' => 'weights'];
$settings = ['organization' => serialize([['name' => 'WBC', 'db_name' => 'wbc']]), 'history.migrated' => 1];
$notifications = [];
$saveSucceeds = true;
$lang = [
    'boxers:button_list.weights' => 'Weights',
    'boxers:button_list.organization' => 'Organizations',
    'boxers:button_list.ratings' => 'Ratings',
    'boxers:rating.boxers.count' => 'Boxers',
    'boxers:rating_incomplete' => 'Complete this block',
    'boxers:var' => 'Variable: ',
    'boxers:invalid_ratings_count' => 'Invalid count',
    'boxers:ratings_save_failed' => 'Save failed',
    'boxers:history_migration_required' => 'Migrate history',
    'boxers:history_save_failed' => 'History save failed',
    'boxers:history_delete_failed' => 'History delete failed',
    'boxers:history_migration_failed' => 'History migration failed',
    'boxers:history_rollback_failed' => 'History rollback failed',
    'boxers:fight_rollback_failed' => 'Fight rollback failed',
    'boxers:history_migration_help' => 'Migrate archive',
    'boxers:history_migrate' => 'Migrate',
];

function pluginsLoadConfig() {}
function LoadPluginLang() {}
function genUToken($scope) { return 'boxers-test-token'; }
function locatePluginTemplates($names, $plugin, $admin) { return array_fill_keys($names, dirname(__DIR__).'/tpl'); }
function pluginGetVariable($plugin, $name) { return $GLOBALS['settings'][$name] ?? null; }
function pluginSetVariable($plugin, $name, $value) { $GLOBALS['settings'][$name] = $value; }
function pluginsSaveConfig() { return $GLOBALS['saveSucceeds']; }
function msgSticker($message, $type) { $GLOBALS['notifications'][] = [$message, $type]; }
function MakeDropDown($options, $name) { return '<select name="'.$name.'"></select>'; }

class RatingsDatabase
{
    public function select($sql, $mode = 1) { return strpos($sql, 'boxers_ratings_dates') !== false ? [] : [['id' => 1, 'name' => 'Heavyweight']]; }
}

class RatingsTemplates
{
    public $variables = [];
    private $legacy;

    public function __construct() { $this->legacy = new tpl(); }
    public function template($name, $path) { if ($name === 'conf.ratings') $this->legacy->template($name, $path); }
    public function vars($name, $values)
    {
        $this->variables[$name] = $values;
        if ($name === 'conf.ratings') $this->legacy->vars($name, $values);
    }
    public function show($name)
    {
        return $name === 'conf.ratings' ? $this->legacy->show($name) : ($this->variables[$name]['vars']['entries'] ?? '');
    }
}

function verifyAdminRatings($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

require dirname(__DIR__, 3).'/includes/classes/templates.class.php';
require __DIR__.'/twig-bootstrap.php';
$mysql = new RatingsDatabase();
$tpl = new RatingsTemplates();
ob_start();
require dirname(__DIR__).'/config.php';
ob_end_clean();

$_REQUEST['action'] = 'ratings';
ob_start(); showRatings(); $html = ob_get_clean();
verifyAdminRatings(strpos($html, '{ratings}') === false, 'Empty rating settings contain a placeholder');
$doc = new DOMDocument();
@$doc->loadHTML('<?xml encoding="UTF-8">'.$html);
$xpath = new DOMXPath($doc);
verifyAdminRatings($xpath->query('//form')->length === 3, 'Rating and archive forms must be separate');
verifyAdminRatings($xpath->query('//form[contains(@action,"action=ratings-save")]//input[@name="ratings_count" and @value="0"]')->length === 1, 'Empty count must display zero');
verifyAdminRatings($xpath->query('//form[contains(@action,"action=history-ratings-save")]//input[@type="submit"]')->length === 1, 'Archive save button is in the wrong form');
verifyAdminRatings($xpath->query('//form[contains(@action,"action=history-ratings-delete")]//select[@name="history"]')->length === 1, 'Archive selector is in the wrong form');

$settings['ratings.count'] = 1;
$settings['orgs_1'] = 'wbc';
$settings['weight_1'] = 1;
$settings['rating.count_1'] = 10;
$_POST = ['ratings_count' => '2', 'orgs_1' => 'wbc', 'weight_1' => '1', 'rating_count_1' => '10'];
ob_start(); saveRatings(); ob_end_clean();
verifyAdminRatings($settings['ratings.count'] === 2 && !array_key_exists('orgs_2', $settings), 'New blocks must not save missing fields as null');
ob_start(); showRatings(); $html = ob_get_clean();
verifyAdminRatings(strpos($html, '{ratings}') === false && strpos($html, 'name="orgs_2"') !== false && strpos($html, '{{ boxer_rating_2|raw }}') !== false, 'Configured rating blocks are missing');
verifyAdminRatings(substr_count($html, 'Complete this block') === 1, 'Only the incomplete block should require configuration');

$_POST = ['ratings_count' => '0'];
ob_start(); saveRatings(); ob_end_clean();
verifyAdminRatings($settings['ratings.count'] === 0, 'Zero must disable rating blocks');
$_POST['ratings_count'] = '-1';
ob_start(); saveRatings(); ob_end_clean();
verifyAdminRatings($settings['ratings.count'] === 0 && end($notifications) === ['Invalid count', 'error'], 'Negative counts must be rejected');
$saveSucceeds = false;
$_POST['ratings_count'] = '0';
ob_start(); saveRatings(); $output = ob_get_clean();
verifyAdminRatings(end($notifications) === ['Save failed', 'error'] && $output === '', 'Save errors must not redirect as success');

echo "Boxers admin ratings tests passed\n";
