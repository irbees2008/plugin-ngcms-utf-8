<?php
error_reporting(E_ALL);
set_error_handler(function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});
define('NGCMS', true);
define('prefix', 'test');
class StaticFilter {}
class TestParse
{
    public function translit($value) { return $value; }
}
class TestDb
{
    public $db;
    public function __construct()
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->exec('CREATE TABLE test_blokmanager (id INTEGER PRIMARY KEY AUTOINCREMENT, blokcode TEXT, outerblok TEXT)');
        $this->db->exec('CREATE TABLE test_category (id INTEGER, name TEXT)');
        $this->db->exec('CREATE TABLE test_static (id INTEGER, title TEXT)');
    }
    public function query($sql) { $this->db->exec(preg_replace('/ limit 1$/i', '', $sql)); return []; }
    public function record($sql) { return $this->db->query($sql)->fetch(PDO::FETCH_ASSOC); }
    public function select($sql) { return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC); }
    public function lastid($table = '') { return $this->db->lastInsertId(); }
}
class TestTpl
{
    public $calls = [];
    public function template($name, $path) {}
    public function vars($name, $vars) { $this->calls[$name][] = $vars; }
    public function show($name) { return ''; }
}
function check($condition, $message) { if (!$condition) throw new RuntimeException($message); }
function add_act($name, $callback) { $GLOBALS['acts'][$name] = $callback; }
function register_filter($name, $plugin, $filter) {}
function pluginGetVariable($plugin, $name) { return $GLOBALS['settings'][$name] ?? null; }
function pluginSetVariable($plugin, $name, $value) { $GLOBALS['settings'][$name] = $value; }
function pluginsLoadConfig() {}
function pluginsSaveConfig() { return true; }
function LoadPluginLang() {}
function genUToken($scope) { return 'token'; }
function msgSticker($message, $type = '') { $GLOBALS['messages'][] = [$message, $type]; }
function msg($message) {}
function locatePluginTemplates($names, $plugin, $source) { return array_fill_keys($names, ''); }
function db_squote($value) { return $GLOBALS['mysql']->db->quote((string) $value); }
function secure_html($value) { return $value; }
function convert($value) { return $value; }
function cacheRetrieveFile($name, $ttl, $plugin) { return $GLOBALS['cache'][$name] ?? false; }
function cacheStoreFile($name, $value, $plugin) { $GLOBALS['cache'][$name] = $value; }
function get_plugcache_dir($plugin) { return false; }
function MakeDropDown($options, $name, $value) { return ''; }
function generateLink($module, $action, $params) { return '/category/' . $params['category']; }
function fixdb_plugin_install($plugin, $schema, $mode, $silent) { $GLOBALS['install_schema'] = $schema; return true; }
function plugin_mark_installed($plugin) { $GLOBALS['installed_plugin'] = $plugin; }
function generate_install_page($plugin, $message) { $GLOBALS['install_message'] = $message; }

$mysql = new TestDb();
$tpl = new TestTpl();
$userROW = ['status' => 1];
$testLanguage = getenv('BLOKMANAGER_TEST_LANG') ?: 'russian';
$lang = parse_ini_file(dirname(__DIR__) . '/lang/' . $testLanguage . '/config.ini');
$lang = array_combine(array_map(function ($key) { return 'blokmanager:' . $key; }, array_keys($lang)), array_values($lang));
$settings = ['locationlist' => ['left' => 'Left'], 'data' => []];
$catz = [];
$catmap = [];
$CurrentHandler = ['params' => ['/']];
$template = ['vars' => []];
$cache = [];
$_REQUEST = ['action' => 'list'];
$_POST = [];
$_SERVER['REQUEST_METHOD'] = 'GET';
if (isset($argv[1])) {
    $settings['data']['left'][42] = ['state' => 1, 'perms' => 3];
    $_REQUEST = ['action' => 'on_off', 'id' => 42];
    if ($argv[1] === 'permission') {
        $userROW['status'] = 2;
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = ['token' => 'token', 'id' => 42];
    }
}
require dirname(__DIR__) . '/blokmanager.php';
ob_start();
require dirname(__DIR__) . '/config.php';
ob_end_clean();
if (isset($argv[1])) {
    check(http_response_code() === 403 && $settings['data']['left'][42]['state'] === 1, 'Unauthorized modification was not rejected');
    echo "Access check passed\n";
    exit;
}
check(isset($acts['index_post']) && !isset($acts['index']), 'Wrong render hook');
$russian = parse_ini_file(dirname(__DIR__) . '/lang/russian/config.ini');
$english = parse_ini_file(dirname(__DIR__) . '/lang/english/config.ini');
check(is_array($russian) && is_array($english), 'Could not load plugin translations');
check(!array_diff_key($russian, $english) && !array_diff_key($english, $russian), 'Plugin translation keys do not match');
$languageSources = array_merge(glob(dirname(__DIR__) . '/tpl/*.tpl'), [
    dirname(__DIR__) . '/config.php', dirname(__DIR__) . '/install.php', dirname(__DIR__) . '/uninstall.php',
]);
foreach ($languageSources as $source) {
    preg_match_all('/(?:blokmanager_lang\\(\'|blokmanager:)([a-z_]+)(?:\'|\\})/', file_get_contents($source), $keys);
    foreach ($keys[1] as $key) {
        check(isset($english[$key]), 'Missing translation: ' . $key);
    }
}
$button = blokmanager_button('dell', 1, $lang['blokmanager:button_dell'], true);
$buttonDocument = new DOMDocument();
@$buttonDocument->loadHTML('<?xml encoding="UTF-8">' . $button);
$confirm = $buttonDocument->getElementsByTagName('form')->item(0)->getAttribute('onsubmit');
check(strpos($confirm, json_encode($lang['blokmanager:confirm_action'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) !== false, 'Confirmation was not localized safely');
$parse = new TestParse();
$_REQUEST = ['blocation' => 'left => Left'];
ob_start(); save_bloklocation(); ob_end_clean();
check($settings['locationlist'] === ['left' => 'Left'], 'Positions were not saved without editor settings');
check(end($messages)[0] === $lang['blokmanager:settings_saved'], 'Settings notification was not localized');
require dirname(__DIR__) . '/install.php';
check(plugin_blokmanager_install('confirm') && $install_message === $lang['blokmanager:install_confirm'], 'Installation confirmation was not localized');
check(plugin_blokmanager_install('apply') && $installed_plugin === 'blokmanager', 'Installation failed');
foreach ($install_schema[0]['fields'] as $field) {
    if ($field['type'] === 'text') {
        check(stripos($field['params'], 'DEFAULT') === false, 'MySQL TEXT column has an unsupported default');
    }
}
check(blokmanager_timestamp('') === null && blokmanager_timestamp('2026.02.30 12:00') === null && blokmanager_timestamp('2026.02.28 12:00') !== null, 'Date validation failed');
$_REQUEST = ['action' => 'add'];
ob_start(); add(); ob_end_clean();
$formVars = end($tpl->calls['conf.add_edit.form'])['vars'];
check(strpos($formVars['recursiv'], json_encode($lang['blokmanager:category_recursive'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) !== false, 'Category options were not localized');
$_REQUEST = ['action' => 'menuadd'];
ob_start(); menuadd(); ob_end_clean();

$_REQUEST = ['action' => 'add_submit'];
$_POST = ['id' => 0, 'name' => 'left', 'description' => 'Example', 'type' => '0', 'state' => '1',
    'period' => '', 'blokcode' => 'Value $1 \\ text', 'outerblok' => '<b>[blokname]:[blokcode]</b>', 'perms' => '0',
    'start_view' => '2026.02.28 12:05', 'end_view' => '2026.03.01 13:15', 'start_viewperiod' => '2026.02.27 09:30'];
ob_start(); add_submit(); ob_end_clean();
$ids = array_keys($settings['data']['left']);
check(count($ids) === 1 && $ids[0] > 0, 'Block not created');
$id = $ids[0];
foreach (['start_view', 'end_view', 'start_viewperiod'] as $dateField) {
    check(date('Y.m.d H:i', $settings['data']['left'][$id][$dateField]) === $_POST[$dateField], 'Date did not round-trip: ' . $dateField);
}
plugin_blokmanager();
check($template['vars']['left'] === '<b>Example:Value $1 \\ text</b>', 'HTML block not rendered correctly');

$_REQUEST = ['action' => 'edit_submit'];
$_POST['id'] = $id;
$_POST['blokcode'] = 'Changed';
ob_start(); add_submit(); ob_end_clean();
check($mysql->record('SELECT blokcode FROM test_blokmanager WHERE id=' . $id)['blokcode'] === 'Changed', 'Block not updated');

$cache = [];
$settings['data']['left'][$id]['location'] = [['mode' => 4, 'view' => 0, 'id' => 7]];
$template['vars'] = [];
(new BlokManagerStaticFilter())->showStatic(7, [], $unused, []);
plugin_blokmanager();
check($template['vars']['left'] === '<b>Example:Changed</b>', 'Static page condition failed');

$settings['data']['left'][$id]['state'] = 2;
$settings['data']['left'][$id]['start_view'] = time() + 60;
$template['vars'] = [];
plugin_blokmanager();
check($template['vars']['left'] === '', 'Schedule ignored');

$settings['data']['left'][$id]['state'] = 1;
$settings['data']['left'][$id]['location'] = [];
$settings['data']['right'][99] = $settings['data']['left'][$id];
$mysql->query("INSERT INTO test_blokmanager (id, blokcode, outerblok) VALUES (99, 'Second', '')");
$cache = [];
$template['vars'] = [];
plugin_blokmanager();
check($template['vars']['left'] === '<b>Example:Changed</b>' && $template['vars']['right'] === 'Second', 'Multiple positions not rendered');

$_REQUEST = ['action' => 'menuadd_submit'];
$_POST = ['id' => 'ab', 'menuname' => 'Menu', 'menulevel' => 0, 'levelmark' => '', 'menutemplate' => '', 'menucatids' => []];
$_REQUEST = array_merge($_REQUEST, $_POST);
ob_start(); menuadd_submit(); ob_end_clean();
check(isset($settings['menudata']['ab']), 'Menu not created');
$_POST['menuname'] = 'Duplicate';
$_REQUEST = array_merge($_REQUEST, $_POST);
ob_start(); menuadd_submit(); ob_end_clean();
check($settings['menudata']['ab']['menuname'] === 'Menu', 'Duplicate menu overwritten');
$settings['menudata']['ab']['menucatids'] = '5';
$settings['menudata']['ab']['menutemplate'] = '<a href="[caturl]">[catname]</a>';
$catz = [['id' => 5, 'parent' => 0, 'poslevel' => 1, 'flags' => '1', 'alt' => 'example', 'name' => 'Category', 'icon' => '', 'posts' => 0]];
$settings['data']['menu'][100] = ['state' => 1, 'type' => 3, 'menuid' => 'ab', 'description' => 'Menu', 'location' => []];
$mysql->query("INSERT INTO test_blokmanager (id, blokcode, outerblok) VALUES (100, '', '')");
$cache = [];
$template['vars'] = [];
plugin_blokmanager();
check($template['vars']['menu'] === '<a href="/category/example">Category</a>', 'Menu link not rendered');

$settings['data']['rotation'][101] = ['state' => 1, 'type' => 4, 'description' => '', 'location' => [], 'period' => 1, 'start_viewperiod' => time()];
$mysql->query("INSERT INTO test_blokmanager (id, blokcode, outerblok) VALUES (101, 'First###NEXT###Second', '')");
$template['vars'] = [];
plugin_blokmanager();
check($template['vars']['rotation'] === 'First', 'Initial rotation incorrect');
$settings['data']['rotation'][101]['start_viewperiod'] -= 60;
$template['vars'] = [];
plugin_blokmanager();
check($template['vars']['rotation'] === 'Second', 'Cached rotation did not advance');

$settings['data']['php'][102] = ['state' => 1, 'type' => 1, 'description' => 'PHP', 'location' => []];
$mysql->query("INSERT INTO test_blokmanager (id, blokcode, outerblok) VALUES (102, 'echo \"ok\";', '[blokcode]')");
$template['vars'] = [];
plugin_blokmanager();
check($template['vars']['php'] === 'ok', 'PHP block not executed');
$userROW['status'] = 2;
$_REQUEST = ['action' => 'add_submit'];
$_POST = ['id' => 0, 'name' => 'left', 'description' => 'test', 'type' => '1', 'state' => '1', 'period' => '0', 'blokcode' => 'echo 1;'];
$before = (int) $mysql->db->query('SELECT COUNT(*) FROM test_blokmanager')->fetchColumn();
add_submit();
check((int) $mysql->db->query('SELECT COUNT(*) FROM test_blokmanager')->fetchColumn() === $before, 'Non-admin created PHP block');

require dirname(__DIR__, 4) . '/vendor/autoload.php';
$twig = new Twig\Environment(new Twig\Loader\FilesystemLoader(dirname(__DIR__) . '/tpl'));
foreach (['general', 'menulist', 'menuadd', 'list', 'add'] as $activeTab) {
    $html = $twig->load('conf.main.tpl')->render(['lang' => $lang, 'action' => 'Test', 'entries' => '<b>content</b>', 'active_tab' => $activeTab]);
    $doc = new DOMDocument();
    @$doc->loadHTML('<?xml encoding="UTF-8">' . $html);
    $xpath = new DOMXPath($doc);
    $active = $xpath->query('//a[contains(concat(" ", normalize-space(@class), " "), " nav-link ") and contains(concat(" ", normalize-space(@class), " "), " active ")]');
    $expectedLabel = ['general' => 'button_general', 'menulist' => 'button_menu_list', 'menuadd' => 'button_menu_add', 'list' => 'button_list', 'add' => 'button_add'][$activeTab];
    check($active->length === 1 && trim($active->item(0)->textContent) === $lang['blokmanager:' . $expectedLabel], 'Wrong active tab: ' . $activeTab);
    check(strpos($html, '<b>content</b>') !== false && strpos($html, 'data-plugin-settings-header') !== false, 'Settings wrapper did not render');
}

$userROW['status'] = 1;
$settings['data'] = ['left' => [
    201 => ['description' => 'Off', 'type' => 0, 'state' => 0],
    202 => ['description' => 'On', 'type' => 0, 'state' => 1],
    203 => ['description' => 'Scheduled', 'type' => 0, 'state' => 2, 'start_view' => time() + 3600],
    204 => ['description' => 'Scheduled', 'type' => 0, 'state' => 2, 'start_view' => time() - 3600],
    205 => ['description' => 'Expired', 'type' => 0, 'state' => 2, 'end_view' => time() - 3600],
]];
$tpl->calls = [];
ob_start(); showlist(); ob_end_clean();
$rows = $tpl->calls['conf.list.row'];
check(count($rows) === 5, 'Block status rows not rendered');
foreach ([0 => 'secondary', 1 => 'success', 2 => 'secondary', 3 => 'success', 4 => 'secondary'] as $index => $color) {
    check(strpos($rows[$index]['vars']['status'], 'badge-' . $color) !== false, 'Incorrect block status');
    check(strpos($rows[$index]['vars']['online'], 'method="post"') !== false &&
        strpos($rows[$index]['vars']['online'], 'name="token" value="token"') !== false, 'Status action is not protected');
}
check($tpl->calls['conf.main'][0]['vars']['active_tab'] === 'list', 'Block list tab not selected');
foreach ([
    ['action' => 'general', 'callback' => 'main', 'tab' => 'general'],
    ['action' => 'menulist', 'callback' => 'menushowlist', 'tab' => 'menulist'],
    ['action' => 'menuadd', 'callback' => 'menuadd', 'tab' => 'menuadd'],
    ['action' => 'menuedit', 'id' => 'ab', 'callback' => 'menuadd', 'tab' => 'menulist'],
    ['action' => 'add', 'callback' => 'add', 'tab' => 'add'],
] as $page) {
    $_REQUEST = ['action' => $page['action']];
    if (isset($page['id'])) $_REQUEST['id'] = $page['id'];
    $tpl->calls = [];
    ob_start(); $page['callback'](); ob_end_clean();
    check($tpl->calls['conf.main'][0]['vars']['active_tab'] === $page['tab'], 'Incorrect active tab for ' . $page['action']);
}
$settings['data']['left'][201]['perms'] = 3;
$userROW['status'] = 2;
$tpl->calls = [];
ob_start(); showlist(); ob_end_clean();
check($tpl->calls['conf.list.row'][0]['vars']['online'] === '' && $tpl->calls['conf.list.row'][0]['vars']['movebuttons'] === '', 'Protected block controls are visible');
echo "blokmanager tests passed\n";
