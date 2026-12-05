<?php

define('NGCMS', true);
define('prefix', 'site');
define('uprefix', 'shared');

$project = dirname(__DIR__, 4);
require $project . '/vendor/autoload.php';

class StatsTestDb
{
    public $db;
    public $queries = 0;
    public $onlineQueries = 0;

    public function __construct()
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function record($sql)
    {
        $this->queries++;
        return $this->db->query($sql)->fetch(PDO::FETCH_ASSOC);
    }

    public function select($sql)
    {
        $this->onlineQueries++;
        return [];
    }

    public function query($sql)
    {
        return true;
    }
}

function registerActionHandler($name, $handler) {}
function LoadPluginLang($plugin, $file, $group = '', $prefix = '', $delimiter = ':') {}
function pluginGetVariable($plugin, $key) { return $GLOBALS['settings'][$key] ?? null; }
function getPluginStatusActive($plugin) { return $GLOBALS['commentsActive']; }
function cacheRetrieveFile($name, $expire, $plugin) { return $GLOBALS['cache'][$name] ?? false; }
function cacheStoreFile($name, $data, $plugin) { $GLOBALS['cache'][$name] = $data; }
function locatePluginTemplates($names, $plugin, $source)
{
    $paths = [];
    foreach ($names as $name) {
        $paths[$name] = !$source && is_file($GLOBALS['templateDir'] . $name . '.tpl')
            ? $GLOBALS['templateDir'] : dirname(__DIR__) . '/tpl/';
    }
    return $paths;
}
function db_squote($value) { return "'" . str_replace("'", "''", (string)$value) . "'"; }
function checkLinkAvailable($plugin, $handler) { return false; }
function generateLink($module, $handler, $params, $extra = []) { return '/profile'; }

function assertStats($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

class StatsTestTwig
{
    private $twig;
    public $vars;
    public $varsByTemplate = [];
    public $paths = [];

    public function __construct()
    {
        $this->twig = new Twig\Environment(new Twig\Loader\FilesystemLoader('/'));
    }

    public function loadTemplate($path)
    {
        $this->paths[basename($path)] = $path;
        $source = file_get_contents($path);
        $this->twig->addGlobal('lang', $GLOBALS['lang']);
        return new class($this, $this->twig->createTemplate($source), basename($path)) {
            private $owner;
            private $template;
            private $name;
            public function __construct($owner, $template, $name) { $this->owner = $owner; $this->template = $template; $this->name = $name; }
            public function render($vars) { $this->owner->varsByTemplate[$this->name] = $vars; if ($this->name === 'site_stats.tpl') $this->owner->vars = $vars; return $this->template->render($vars); }
        };
    }
}

$mysql = new StatsTestDb();
$mysql->db->exec('CREATE TABLE site_news (postdate INTEGER, approve INTEGER, mainpage INTEGER)');
$mysql->db->exec('CREATE TABLE site_comments (postdate INTEGER)');
$mysql->db->exec('CREATE TABLE shared_users (reg INTEGER, activation TEXT)');
$now = time();
$insert = $mysql->db->prepare('INSERT INTO site_news VALUES (?, ?, ?)');
foreach ([[$now, 1, 1], [$now - 86400, 1, 0], [$now - 2 * 86400, 0, 1], [$now - 8 * 86400, -1, 0], [$now - 31 * 86400, 1, 1], [$now + 3600, 1, 1]] as $row) {
    $insert->execute($row);
}
$mysql->db->exec('INSERT INTO site_comments VALUES (' . $now . '), (' . ($now - 9 * 86400) . ')');
$mysql->db->exec('INSERT INTO shared_users VALUES (' . $now . ", ''), (" . ($now - 2 * 86400) . ", '')");

$settings = ['news' => 1, 'news_na' => 1, 'comments' => 1, 'users' => 1, 'cache' => 1, 'cacheExpire' => 3600, 'last_time' => 500];
$commentsActive = true;
$cache = [];
$config = ['theme' => 'test', 'default_lang' => 'russian', 'date_adjust' => 0];
$lang = [];
foreach (parse_ini_file(dirname(__DIR__) . '/lang/russian/site.ini') as $key => $value) {
    $lang['site_stats:' . $key] = $value;
}
$userROW = null;
$ip = '127.0.0.1';
$_SERVER['HTTP_USER_AGENT'] = 'test';
$template = [];
$twig = new StatsTestTwig();
require dirname(__DIR__) . '/site_stats.php';

$counts = site_stats_period_counts('site_news', 'postdate', $now);
assertStats((int)$counts['total'] === 6 && (int)$counts['day_count'] === 2 && (int)$counts['week_count'] === 3 && (int)$counts['month_count'] === 4, 'News period boundaries or future exclusion failed');
$mysql->db->exec('CREATE TABLE empty_news (postdate INTEGER)');
$empty = site_stats_period_counts('empty_news', 'postdate', $now);
assertStats((int)$empty['total'] === 0 && (int)$empty['day_count'] === 0 && (int)$empty['week_count'] === 0 && (int)$empty['month_count'] === 0, 'Empty counts failed');
$stats = unserialize(getSiteStats('test'));
assertStats((int)$stats['_details']['news']['published'] === 4 && (int)$stats['_details']['news']['mainpage'] === 3 && (int)$stats['_details']['news']['moderation'] === 1, 'News status counts failed');
assertStats((int)$stats['_details']['comments']['day_count'] === 1 && (int)$stats['_details']['users']['week_count'] === 2, 'Comment or user counts failed');
$queries = $mysql->queries;
getSiteStats('test');
assertStats($mysql->queries === $queries, 'Cached result was not reused');
$commentsActive = false;
$withoutComments = unserialize(getSiteStats('test'));
assertStats(!isset($withoutComments['_details']['comments']) && $mysql->queries > $queries, 'Comments status did not invalidate cache');

$commentsActive = true;
foreach ([
    $project . '/engine/plugins/site_stats/tpl/',
    $project . '/templates/buddy-ngcms/plugins/site_stats/',
    $project . '/templates/ngcmshak/plugins/site_stats/',
    $project . '/templates/300111905/plugins/site_stats/',
] as $templateDir) {
    $onlineQueries = $mysql->onlineQueries;
    site_stats();
    assertStats($mysql->onlineQueries === $onlineQueries + 1, 'Online visitors were queried more than once');
    assertStats($twig->vars['online'] === $twig->varsByTemplate['site_stats_online.tpl']['online'], 'Online data differs between templates');
    assertStats(strpos($template['vars']['site_stats_online'], $lang['site_stats:online_all']) !== false, 'Separate online block did not render');
    $expectedOnlineDir = is_file($templateDir . 'site_stats_online.tpl') ? $templateDir : $project . '/engine/plugins/site_stats/tpl/';
    assertStats(realpath($twig->paths['site_stats_online.tpl']) === realpath($expectedOnlineDir . 'site_stats_online.tpl'), 'Online template fallback or theme override failed');
    if (strpos($templateDir, '/buddy-ngcms/') !== false) {
        assertStats(strpos($template['vars']['site_stats'], $lang['site_stats:online_all']) === false, 'Buddy main block duplicates online statistics');
    } else {
        assertStats(strpos($template['vars']['site_stats'], $lang['site_stats:online_all']) !== false, 'Existing combined block lost online statistics');
    }
    assertStats(count($twig->vars['news_breakdown']) === 4 && count($twig->vars['activity']) === 3, 'Missing output groups: ' . $templateDir);
    assertStats(isset($twig->vars['news_day'], $twig->vars['comm_week'], $twig->vars['user_month']), 'Missing named Twig variables');
    assertStats(strpos($template['vars']['site_stats'], '{news_day}') === false && strpos($template['vars']['site_stats'], $lang['site_stats:period_week']) !== false, 'Template did not render statistics: ' . $templateDir);
}
$settings['localsource'] = 1;
$templateDir = $project . '/templates/buddy-ngcms/plugins/site_stats/';
site_stats();
assertStats(realpath($twig->paths['site_stats_online.tpl']) === realpath($project . '/engine/plugins/site_stats/tpl/site_stats_online.tpl'), 'Plugin template source was not respected');
$settings['localsource'] = 0;
$settings['news_na'] = 0;
$settings['comments'] = 0;
$templateDir = $project . '/engine/plugins/site_stats/tpl/';
site_stats();
assertStats(count($twig->vars['news_breakdown']) === 3 && !isset($twig->vars['news_moder']) && !isset($twig->vars['comm_day']), 'Disabled statistics should not be exposed');
echo "site_stats: OK\n";
