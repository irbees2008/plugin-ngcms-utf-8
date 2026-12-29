<?php

define('NGCMS', true);
define('prefix', 'test');
define('admin_url', '/engine');

$_REQUEST = ['action' => 'weights'];
$_GET = ['weight' => ''];
$config = ['images_dir' => 'C:/site/uploads/images/', 'images_url' => 'https://example.test/uploads/images'];
$photoSettings = [];
$lang = [
    'boxers:button_list.weights' => 'Weights',
    'boxers:button_list.boxers' => 'Boxers',
    'boxers:msgi_not.weight.boxers' => 'No boxers',
    'boxers:invalid_profile_date' => 'Invalid date',
    'boxers:profile_save_failed' => 'Save failed',
    'boxers:photo_upload_failed' => 'Upload failed',
    'boxers:photo_invalid' => 'Invalid image',
    'boxers:msgi_not.boxer.name' => 'Name required',
];
$notifications = [];

function pluginsLoadConfig() {}
function LoadPluginLang() {}
function genUToken($scope) { return 'boxers-test-token'; }
function locatePluginTemplates($names, $plugin, $admin) { return array_fill_keys($names, ''); }
function pluginGetVariable($plugin, $name) { return $name === 'organization' ? serialize([]) : ($name === 'pagination' ? 10 : ($GLOBALS['photoSettings'][$name] ?? '')); }
function secure_html($value) { return $value; }
function db_squote($value) { return $GLOBALS['mysql']->db->quote((string) $value); }
function msg($message) {}
function msgSticker($message, $type) { $GLOBALS['notifications'][] = [$message, $type]; }

class ProfileDatabase
{
    public $db;
    public $fail = false;
    public $queries = 0;

    public function __construct()
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->exec('CREATE TABLE test_boxers (
            id INTEGER PRIMARY KEY, full_name TEXT, weight_class INTEGER,
            birthday TEXT CHECK(birthday IS NULL OR length(birthday) = 10),
            country TEXT, translit_name TEXT, wins INTEGER, defeats INTEGER,
            draws INTEGER, height INTEGER, reach INTEGER, stance TEXT, boxrecid INTEGER,
            www TEXT, nickname TEXT, debut TEXT CHECK(debut IS NULL OR length(debut) = 10),
            biography TEXT, hometown TEXT, knockouts INTEGER, photo TEXT
        )');
    }

    public function select($sql, $mode = 1)
    {
        return strpos($sql, 'test_boxers_weight_class') !== false ? [] : $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }
    public function result($sql) { return $this->db->query($sql)->fetchColumn(); }
    public function query($sql)
    {
        $this->queries++;
        return $this->fail ? null : $this->db->query($sql);
    }
}

class ProfileTemplates
{
    public function template($name, $path) {}
    public function vars($name, $values) {}
    public function show($name) { return ''; }
}

class ProfileParser
{
    public function translit($value) { return 'boxer'; }
}

function verifyProfile($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$mysql = new ProfileDatabase();
$tpl = new ProfileTemplates();
$parse = new ProfileParser();
ob_start();
require dirname(__DIR__).'/config.php';
ob_end_clean();

verifyProfile(boxers_photo_path('dir') === 'C:/site/uploads/images/photos/', 'Default directory must use the CMS image folder');
verifyProfile(boxers_photo_path('url') === 'https://example.test/uploads/images/photos/', 'Default URL must use the CMS image URL');
$photoSettings = ['photos.dir' => 'C:/custom', 'photos.url' => 'https://example.test/custom'];
verifyProfile(boxers_photo_path('dir') === 'C:/custom/' && boxers_photo_path('url') === 'https://example.test/custom/', 'Custom photo paths must be preserved and normalized');
$photoSettings = [];

$_POST = [
    'full_name' => 'Боксёр', 'weight_list' => '1', 'birthday' => '1978-07-17',
    'flags' => '', 'translit_name' => 'boxer', 'wins' => '23', 'defeats' => '2',
    'draws' => '3', 'height' => '170', 'reach' => '89', 'stance' => '',
    'boxrecid' => '777', 'www' => '', 'nickname' => '', 'debut' => '',
    'biography' => '', 'hometown' => '', 'knockouts' => '3', 'photo' => '',
];
$_FILES = ['photofile' => ['name' => '', 'tmp_name' => '']];

$_FILES['photofile'] = ['name' => 'photo.jpg', 'error' => UPLOAD_ERR_INI_SIZE];
$count = $mysql->queries;
ob_start(); addBoxerSave(); editBoxerSave(); ob_end_clean();
verifyProfile($mysql->queries === $count && end($notifications) === ['Upload failed', 'error'], 'Upload errors must prevent saving');
$_FILES['photofile'] = ['name' => 'photo.png', 'tmp_name' => __FILE__, 'error' => UPLOAD_ERR_OK];
ob_start(); addBoxerSave(); editBoxerSave(); ob_end_clean();
verifyProfile($mysql->queries === $count && end($notifications) === ['Invalid image', 'error'], 'Invalid images must prevent saving');
$_FILES = ['photofile' => ['name' => '', 'tmp_name' => '']];

ob_start(); addBoxerSave(); ob_end_clean();
$row = $mysql->db->query('SELECT * FROM test_boxers')->fetch(PDO::FETCH_ASSOC);
verifyProfile($row && $row['birthday'] === '1978-07-17' && $row['debut'] === null, 'Adding with empty debut failed');

$_POST['id'] = $row['id'];
$_POST['birthday'] = '';
$_POST['debut'] = '2000-02-29';
ob_start(); editBoxerSave(); ob_end_clean();
$row = $mysql->db->query('SELECT * FROM test_boxers')->fetch(PDO::FETCH_ASSOC);
verifyProfile($row['birthday'] === null && $row['debut'] === '2000-02-29', 'Editing dates failed');

foreach (['2023-02-29', '0000-00-00', '2020-1-01'] as $invalid) {
    $_POST['birthday'] = $invalid;
    $count = $mysql->queries;
    ob_start(); addBoxerSave(); editBoxerSave(); ob_end_clean();
    verifyProfile($mysql->queries === $count && end($notifications) === ['Invalid date', 'error'], 'Invalid date was not rejected');
}

$_POST['birthday'] = '';
$_POST['debut'] = '';
ob_start(); editBoxerSave(); ob_end_clean();
$row = $mysql->db->query('SELECT * FROM test_boxers')->fetch(PDO::FETCH_ASSOC);
verifyProfile($row['birthday'] === null && $row['debut'] === null, 'Both dates should be nullable');

$mysql->fail = true;
ob_start(); addBoxerSave(); $addOutput = ob_get_clean();
ob_start(); editBoxerSave(); $editOutput = ob_get_clean();
verifyProfile(end($notifications) === ['Save failed', 'error'] && strpos($editOutput, 'META') === false && $addOutput === '', 'Database error was reported as success');
echo "Boxers profile date tests passed\n";
