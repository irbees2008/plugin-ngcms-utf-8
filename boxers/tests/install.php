<?php

define('NGCMS', true);
define('extras_dir', dirname(__DIR__, 2));
define('prefix', 'test');

$testImages = sys_get_temp_dir().'/boxers-install-'.bin2hex(random_bytes(8));
$config = ['default_lang' => 'russian', 'images_dir' => $testImages, 'images_url' => 'https://example.test/images'];
$lang = ['boxers:ULIB_boxer' => 'Boxer', 'boxers:ULIB_boxer_d' => 'Profile', 'boxers:photo_directory_failed' => 'Photo directory failed'];
$settings = [];
$installed = false;
$messages = [];
$legacyHistoryContents = is_file(extras_dir.'/boxers/history.txt') ? file_get_contents(extras_dir.'/boxers/history.txt') : null;

class TestDatabase
{
    public $db;
    public $failRatingColumn = true;

    public function __construct()
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function select($sql)
    {
        try {
            return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return null;
        }
    }

    public function query($sql)
    {
        if ($this->failRatingColumn && strpos($sql, 'ALTER TABLE test_boxers_ratings_history ADD `rating_wbc`') === 0) {
            $this->failRatingColumn = false;
            return null;
        }
        if ($sql === 'START TRANSACTION') return $this->db->beginTransaction() ? true : null;
        if ($sql === 'COMMIT') return $this->db->commit() ? true : null;
        if ($sql === 'ROLLBACK') return $this->db->rollBack() ? true : null;
        $sql = preg_replace('/^INSERT IGNORE INTO/i', 'INSERT OR IGNORE INTO', $sql);
        try {
            return $this->db->query($sql);
        } catch (PDOException $e) {
            return null;
        }
    }
}

$mysql = new TestDatabase();

function LoadPluginLang() {}
function msgSticker($message, $type) { $GLOBALS['messages'][] = [$message, $type]; }
function db_squote($value) { return $GLOBALS['mysql']->db->quote($value); }
function pluginGetVariable($plugin, $key) { return $GLOBALS['settings'][$key] ?? null; }
function pluginSetVariable($plugin, $key, $value) { $GLOBALS['settings'][$key] = $value; }
function pluginsSaveConfig() { return true; }
function plugin_mark_installed($plugin) { $GLOBALS['installed'] = true; return true; }
function generate_install_page($plugin, $message) {}

function fixdb_plugin_install($plugin, $schema, $mode, $silent)
{
    $db = $GLOBALS['mysql']->db;
    $db->exec('CREATE TABLE IF NOT EXISTS test_boxers (id INTEGER PRIMARY KEY)');
    $db->exec('CREATE TABLE IF NOT EXISTS test_boxers_weight_class (id INTEGER PRIMARY KEY, name TEXT NOT NULL)');
    $db->exec('CREATE TABLE IF NOT EXISTS test_boxers_ratings_history (id_boxers INTEGER, date TEXT)');
    $db->exec('CREATE TABLE IF NOT EXISTS test_boxers_ratings_dates (date TEXT PRIMARY KEY)');
    $db->exec('CREATE TABLE IF NOT EXISTS test_boxers_fights (id_who INTEGER, id_with INTEGER, date TEXT)');
    return true;
}

function get_mysql_field_type($table, $column)
{
    foreach ($GLOBALS['mysql']->db->query('PRAGMA table_info('.$table.')') as $field) {
        if ($field['name'] === $column) {
            return $field['type'];
        }
    }
    return false;
}

class urlLibrary
{
    public function loadConfig() { return true; }
    public function registerCommand($plugin, $command, $params) { return true; }
    public function saveConfig() { return true; }
}

function verify($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

require dirname(__DIR__).'/install.php';

verify(plugin_boxers_install('apply') === false, 'An SQL failure must stop installation');
verify(!$installed && count($messages) === 1, 'A failed installation must be reported and remain uninstalled');
verify(plugin_boxers_install('apply') === true && $installed, 'A partially completed installation must be retryable');
verify(is_dir($testImages.'/photos'), 'Default photo directory must be created');
verify($settings['photos.dir'] === $testImages.'/photos/' && $settings['photos.url'] === 'https://example.test/images/photos/', 'Default photo paths must be configured');
$settings['photos.dir'] = '/custom/photos/';
$settings['photos.url'] = 'https://example.test/custom/';
verify(plugin_boxers_install('autoapply') === true, 'Repeated initialization must succeed');
verify($settings['photos.dir'] === '/custom/photos/' && $settings['photos.url'] === 'https://example.test/custom/', 'Existing photo paths must be preserved');

$weights = $mysql->db->query('SELECT name FROM test_boxers_weight_class ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
verify(count($weights) === 17, 'Weight classes must not be duplicated on retry');
verify($weights[0] === 'Супертяжёлый вес (Свыше 90,892)', 'UTF-8 weight names must be preserved');
$organizations = unserialize($settings['organization'], ['allowed_classes' => false]);
verify(count($organizations) === 4 && $organizations[0]['db_name'] === 'wbc', 'Default organizations must be saved');
verify($organizations[0]['name'] === 'Всемирный боксёрский совет (ВБС, WBC)', 'UTF-8 organization names must be preserved');
verify($settings['pagination'] === 10, 'Default pagination must be initialized');
verify($legacyHistoryContents === null || file_get_contents(extras_dir.'/boxers/history.txt') === $legacyHistoryContents, 'Installation must preserve the legacy ratings archive file');
foreach ($organizations as $organization) {
    foreach (['test_boxers', 'test_boxers_ratings_history'] as $table) {
        verify(get_mysql_field_type($table, 'rating_'.$organization['db_name']) !== false, 'Rating column is missing');
    }
}
verify(rmdir($testImages.'/photos') && rmdir($testImages), 'Test directories must be removed');
echo "Boxers installer tests passed\n";
