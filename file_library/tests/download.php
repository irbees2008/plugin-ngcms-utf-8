<?php
define('NGCMS', true);
define('prefix', 'site');
function add_act(...$args) {}
function register_plugin_page(...$args) {}
function twigRegisterFunction(...$args) {}
function pluginGetVariable($plugin, $key) { return $GLOBALS['settings'][$key] ?? null; }
class DownloadTestDb
{
    public $db;
    public function __construct()
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->exec("CREATE TABLE site_files (id INTEGER PRIMARY KEY, name TEXT, folder TEXT, storage INTEGER, linked_ds INTEGER)");
        $this->db->exec("CREATE TABLE site_file_library (file_id INTEGER PRIMARY KEY, downloads INTEGER)");
        $this->db->exec("INSERT INTO site_files VALUES (1, 'plugin.md', '', 0, 0), (2, 'plugin.md', '', 2, 1)");
    }
    public function selectUncached($sql) { return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC); }
    public function getDbType() { return 'sqlite'; }
    public function query($sql) { return $this->db->query($sql); }
}
require dirname(__DIR__) . '/file_library.php';
$mysql = new DownloadTestDb();
$config = ['files_dir' => dirname(__DIR__), 'files_url' => '/files'];
$settings = [
    file_library_setting_key('category', '') => '1',
    file_library_setting_key('extension', 'md') => '1',
];
$case = $argv[1] ?? '';
$cases = [
    'get' => ['GET', 1, 302, 1],
    'head' => ['HEAD', 1, 302, 0],
    'private' => ['GET', 2, 404, 0],
    'missing' => ['GET', 3, 404, 0],
    'method' => ['POST', 1, 400, 0],
];
if (!isset($cases[$case])) throw new InvalidArgumentException('Unknown download test case.');
[$method, $id, $status, $downloads] = $cases[$case];
$_SERVER['REQUEST_METHOD'] = $method;
register_shutdown_function(static function () use ($mysql, $case, $status, $downloads) {
    $count = (int)$mysql->db->query('SELECT COALESCE(SUM(downloads), 0) FROM site_file_library')->fetchColumn();
    if (http_response_code() !== $status || $count !== $downloads) {
        fwrite(STDERR, 'Download test failed: ' . $case . PHP_EOL);
        exit(1);
    }
    echo 'Download test passed: ' . $case . PHP_EOL;
});
file_library_download(['id' => $id]);
