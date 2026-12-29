<?php
define('NGCMS', true);
define('prefix', 'site');
require dirname(__DIR__, 4) . '/vendor/autoload.php';

function add_act($action, $callback) { $GLOBALS['registered'][$action] = $callback; }
function register_plugin_page($plugin, $handler, $callback, $mode) { $GLOBALS['registered'][$handler] = $callback; }
function twigRegisterFunction($plugin, $name, $callback) { $GLOBALS['registered'][$name] = $callback; }
function pluginGetVariable($plugin, $key) { return $GLOBALS['settings'][$key] ?? null; }
function checkLinkAvailable($plugin, $handler) { return $GLOBALS['customRoute'] ?? false; }
function generatePluginLink($module, $handler, $params = [], $extra = []) {
    return $handler === 'download' ? '/download?id=' . $extra['id'] : ($module === 'news' ? '/' : '/plugin/file_library/');
}
function ngSitePagination($page, $pages, $params) { $GLOBALS['paginationParams'] = $params; return $pages > 1 ? '<nav>pagination</nav>' : ''; }
function cacheRetrieveFile($key, $ttl, $plugin) { return $GLOBALS['cache'][$key] ?? false; }
function cacheStoreFile($key, $value, $plugin) { $GLOBALS['cache'][$key] = $value; return true; }
function locatePluginTemplates($names, $plugin, $source) { return [$names[0] => dirname(__DIR__) . '/tpl/']; }
function check($condition, $message) { if (!$condition) throw new RuntimeException($message); }

class LibraryTestDb
{
    public $db;
    public function __construct()
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->exec("CREATE TABLE site_files (id INTEGER PRIMARY KEY, name TEXT, orig_name TEXT, folder TEXT, storage INTEGER, linked_ds INTEGER, date INTEGER)");
        $this->db->exec("CREATE TABLE site_file_library (file_id INTEGER PRIMARY KEY, downloads INTEGER NOT NULL DEFAULT 0)");
    }
    public function selectUncached($sql) { return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC); }
    public function query($sql) { return $this->db->query($sql); }
    public function getDbType() { return 'sqlite'; }
}
class LibraryTestTwig
{
    public $vars;
    public function loadTemplate($path)
    {
        $owner = $this;
        $twig = new Twig\Environment(new Twig\Loader\FilesystemLoader(dirname($path)));
        return new class($owner, $twig->load(basename($path))) {
            public function __construct(private $owner, private $template) {}
            public function render($vars) { $this->owner->vars = $vars; return $this->template->render($vars); }
        };
    }
}

require dirname(__DIR__) . '/file_library.php';
$root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'library-test-' . bin2hex(random_bytes(6));
mkdir($root);
mkdir($root . DIRECTORY_SEPARATOR . 'public');
$created = [];
try {
    $mysql = new LibraryTestDb();
    $twig = new LibraryTestTwig();
    $config = ['files_dir' => $root, 'files_url' => '/files'];
    $CurrentHandler = ['pluginName' => 'news', 'handlerName' => 'main'];
    $settings = [];
    $template = ['vars' => ['mainblock' => 'original']];
    $SYSTEM_FLAGS = [];
    $insert = $mysql->db->prepare('INSERT INTO site_files VALUES (?, ?, ?, ?, ?, ?, ?)');
    for ($i = 1; $i <= 21; $i++) {
        $name = $i . '.txt';
        $path = $root . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . $name;
        file_put_contents($path, 'file ' . $i);
        $created[] = $path;
        $insert->execute([$i, $name, $i === 21 ? '<script>.txt' : $name, 'public', 0, 0, 1704067200 + $i]);
    }
    $insert->execute([22, '1.txt', 'private.txt', 'public', 2, 1, 22]);
    $insert->execute([23, '1.txt', 'attachment.txt', 'public', 0, 1, 23]);
    $insert->execute([24, '1.txt', 'other.txt', 'other', 0, 0, 24]);
    file_library_home();
    check(count($twig->vars['entries']) === 0, 'Files must not be public before selection');
    $settings[file_library_setting_key('category', 'public')] = '1';
    $settings[file_library_setting_key('extension', 'txt')] = '1';
    $settings['description_21'] = '<b>description</b>';
    $settings['cache_seconds'] = '60';
    $cache = [];
    file_library_count_download(21);
    file_library_count_download(21);
    file_library_home();
    check($twig->vars['pages'] === 2 && count($twig->vars['entries']) === 20, 'Pagination or filtering failed');
    $entry = $twig->vars['entries'][0];
    check($entry['downloads'] === 2 && $entry['hash'] === hash('sha256', 'file 21'), 'Counter or hash is incorrect');
    check(count($cache) === 20, 'Hash cache not populated');
    $cachedCount = count($cache);
    file_library_count_download(21);
    file_library_home();
    check(count($cache) === $cachedCount && $twig->vars['entries'][0]['downloads'] === 3, 'Hash cache made download counts stale');
    file_put_contents($root . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . '21.txt', 'updated content');
    file_library_home();
    check($twig->vars['entries'][0]['hash'] === hash('sha256', 'updated content') && count($cache) === $cachedCount, 'Changed file hash cache was not refreshed');
    file_put_contents($root . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . '21.txt', 'file 21');
    check($paginationParams['pluginName'] === 'news' && strpos($template['vars']['mainblock'], '<nav>pagination</nav>') !== false, 'Theme pagination missing');
    check(strpos($template['vars']['mainblock'], '<script>') === false && strpos($template['vars']['mainblock'], '<b>description</b>') === false, 'HTML was not escaped');
    $_GET['flpage'] = '2';
    file_library_home();
    check(count($twig->vars['entries']) === 1 && $twig->vars['entries'][0]['name'] === '1.txt', 'Second page is incorrect');
    $_GET = ['fl_q' => 'script', 'fl_type' => 'TXT', 'fl_min_size' => '7', 'fl_max_size' => '7',
        'fl_from' => '2023-12-01', 'fl_to' => '2024-12-31', 'fl_min_downloads' => '2', 'fl_sort' => 'popular'];
    file_library_home();
    check(count($twig->vars['entries']) === 1 && $twig->vars['entries'][0]['downloads'] === 3, 'Combined filters failed');
    check($paginationParams['xparams']['fl_q'] === 'script', 'Pagination lost filters');
    $_GET = ['fl_min_size' => '-1'];
    file_library_home();
    check(!empty($twig->vars['errors']) && count($twig->vars['entries']) === 0, 'Invalid filter not reported');
    $_GET = [];
    $settings['display_mode'] = 'page';
    $customRoute = false;
    file_library_page();
    check($paginationParams['pluginName'] === 'core' && $paginationParams['pluginHandler'] === 'plugin'
        && $paginationParams['params'] === ['plugin' => 'file_library'], 'Default catalog route failed');
    $customRoute = true;
    $template['vars']['mainblock'] = 'unchanged';
    file_library_home();
    check($template['vars']['mainblock'] === 'unchanged', 'Page mode replaced homepage');
    file_library_page();
    check(count($twig->vars['entries']) === 20 && $paginationParams['pluginName'] === 'file_library', 'Standalone catalog failed');
    $widget = file_library_widget(['count' => 1, 'sort' => 'popular']);
    check(strpos($widget, '&lt;script&gt;.txt') !== false && strpos($widget, '(3)') !== false, 'Popular widget failed');
    $row = ['name' => '../1.txt', 'folder' => 'public', 'storage' => 0, 'linked_ds' => 0];
    check(file_library_path($row) === false, 'Path traversal accepted');
    $row['name'] = '1.txt';
    $row['storage'] = 2;
    check(!file_library_allowed($row), 'Private storage accepted');
    $CurrentHandler['handlerName'] = 'news';
    $template['vars']['mainblock'] = 'unchanged';
    file_library_home();
    check($template['vars']['mainblock'] === 'unchanged', 'Non-home page changed');
    check(isset($registered['index'], $registered['download'], $registered['widget'], $registered['']), 'Handlers not registered');
    echo "file_library tests passed\n";
} finally {
    foreach ($created as $path) unlink($path);
    rmdir($root . DIRECTORY_SEPARATOR . 'public');
    rmdir($root);
}
