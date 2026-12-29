<?php
define('NGCMS', true);
define('prefix', 'site');
define('admin_url', '/engine');
define('root', dirname(__DIR__, 3) . DIRECTORY_SEPARATOR);
require dirname(__DIR__, 4) . '/vendor/autoload.php';
function pluginsLoadConfig() {}
function pluginGetVariable($plugin, $key) { return $GLOBALS['settings'][$key] ?? null; }
function pluginSetVariable($plugin, $key, $value) { $GLOBALS['settings'][$key] = $value; }
function pluginsSaveConfig() { $GLOBALS['saved'] = true; return true; }
function generate_config_page($plugin, $cfg)
{
    $GLOBALS['form'] = $cfg;
    $rows = '';
    foreach ($cfg as $item) {
        if (($item['type'] ?? '') === 'flat') $rows .= $item['input'];
    }
    $GLOBALS['main_admin'] = '<div class="breadcrumb">breadcrumb</div><form><div class="card"><table><tbody>'
        . $rows . '</tbody></table></div></form>';
}
function print_commit_complete($plugin) { $GLOBALS['complete'] = true; }
function genUToken($scope) { return 'test-token'; }
function msgSticker($message, $type = '') { $GLOBALS['toasts'][] = [$message, $type]; }
function db_squote($value) { return $GLOBALS['mysql']->db->quote($value); }
function generateAdminPagelist($options) { $GLOBALS['pagination_options'] = $options; return '<nav>pages</nav>'; }
function check($condition, $message) { if (!$condition) throw new RuntimeException($message); }
class ConfigTestDb
{
    public $db;
    public $uncachedQueries = [];
    public function __construct()
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->exec('CREATE TABLE site_files (id INTEGER PRIMARY KEY, name TEXT, orig_name TEXT, folder TEXT, storage INTEGER, linked_ds INTEGER, date INTEGER)');
        $insert = $this->db->prepare('INSERT INTO site_files VALUES (?, ?, ?, ?, ?, ?, ?)');
        for ($i = 1; $i <= 27; $i++) {
            $insert->execute([$i, 'report' . $i . '.pdf', $i === 27 ? '<report>.pdf' : 'report' . $i . '.pdf', 'manuals', 0, 0, $i]);
        }
        $insert->execute([28, 'private.pdf', 'private.pdf', 'manuals', 2, 1, 28]);
        $insert->execute([30, 'other.pdf', 'other.pdf', 'other', 0, 0, 30]);
        $insert->execute([31, 'root.pdf', 'root.pdf', '', 0, 0, 31]);
        $insert->execute([33, 'upper.pdf', 'upper.pdf', 'MANUALS', 0, 0, 33]);
        $this->db->exec("UPDATE site_files SET name='report26.ZIP' WHERE id=26");
    }
    public function select($sql) { return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC); }
    public function record($sql) { return $this->db->query($sql)->fetch(PDO::FETCH_ASSOC); }
    public function selectUncached($sql) { $this->uncachedQueries[] = $sql; return $this->select($sql); }
    public function getDbType() { return 'sqlite'; }
}
class ConfigTestTwig
{
    public function loadTemplate($path)
    {
        $twig = new Twig\Environment(new Twig\Loader\FilesystemLoader(dirname($path)));
        return $twig->load(basename($path));
    }
}
$root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'library-config-' . bin2hex(random_bytes(6));
mkdir($root);
mkdir($root . DIRECTORY_SEPARATOR . 'manuals');
define('confroot', $root . DIRECTORY_SEPARATOR);
try {
    $mysql = new ConfigTestDb();
    $twig = new ConfigTestTwig();
    $config = ['files_dir' => $root, 'files_ext' => 'pdf,zip'];
    $settings = ['description_1' => 'old page two', 'description_27' => '<old>'];
    $toasts = [];
    $_SESSION = [];
    $_REQUEST = ['tab' => 'files'];
    include dirname(__DIR__) . '/config.php';
    check(count($fileEntries) === 0 && $pageCount === 1, 'No selected categories must produce an empty list');
    $mysql->uncachedQueries = [];
    $_REQUEST = [];
    include dirname(__DIR__) . '/config.php';
    check(count($form[1]['entries']) === 2 && count($form[2]['entries']) === 2, 'Settings choices missing');
    check(strpos($main_admin, 'tab=files') !== false && strpos($main_admin, 'description[') === false, 'Files are shown in settings');
    check(strpos($main_admin, '<div class="card"><table><tbody><tr><td colspan="2">') !== false, 'Tabs are outside the settings card');
    $category = file_library_setting_key('category', 'manuals');
    $pdf = file_library_setting_key('extension', 'pdf');
    $zip = file_library_setting_key('extension', 'zip');
    $_REQUEST = ['action' => 'commit'];
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST = ['token' => 'test-token', $category => '1', $pdf => '1',
        'display_mode' => 'page', 'per_page' => '20', 'widget_count' => '5', 'widget_sort' => 'popular', 'cache_seconds' => '60'];
    include dirname(__DIR__) . '/config.php';
    check(!empty($saved) && !empty($complete), 'Configuration not saved');
    check($settings[$category] === '1' && $settings[$pdf] === '1' && $settings[$zip] === '0', 'Incorrect choices saved');
    check($settings['register_url_command'] === '0', 'Unchecked URL command option was not saved');
    check($settings['description_1'] === 'old page two' && $settings['description_27'] === '<old>', 'Settings changed descriptions');
    $_POST['register_url_command'] = '1';
    include dirname(__DIR__) . '/config.php';
    $urlLibrary = new urlLibrary();
    check($urlLibrary->loadConfig() && $urlLibrary->fetchCommand('file_library', '') !== false, 'URL command was not registered');
    check($settings['register_url_command'] === '1', 'URL command option was not saved');
    $_REQUEST = [];
    $_SERVER['REQUEST_METHOD'] = 'GET';
    include dirname(__DIR__) . '/config.php';
    check($form[4]['entries'][0]['value'] === '1', 'URL command checkbox did not stay checked');
    $_REQUEST = ['action' => 'commit'];
    $_SERVER['REQUEST_METHOD'] = 'POST';
    unset($_POST['register_url_command']);
    include dirname(__DIR__) . '/config.php';
    check($settings['register_url_command'] === '0', 'URL command option did not stay unchecked');
    $urlLibrary = new urlLibrary();
    check($urlLibrary->loadConfig() && $urlLibrary->fetchCommand('file_library', '') !== false, 'Unchecking removed the URL command');
    $_REQUEST = [];
    $_SERVER['REQUEST_METHOD'] = 'GET';
    include dirname(__DIR__) . '/config.php';
    check($form[4]['entries'][0]['value'] === '0', 'URL command checkbox was not rendered unchecked');
    $insert = $mysql->db->prepare('INSERT INTO site_files VALUES (?, ?, ?, ?, ?, ?, ?)');
    $insert->execute([34, 'notpdf.pdfx', 'notpdf.pdfx', 'manuals', 0, 0, 34]);
    $insert->execute([35, 'accent.zíp', 'accent.zíp', 'manuals', 0, 0, 35]);
    $insert->execute([36, 'noextension', 'noextension', 'manuals', 0, 0, 36]);
    $_REQUEST = ['tab' => 'files'];
    $_SERVER['REQUEST_METHOD'] = 'GET';
    include dirname(__DIR__) . '/config.php';
    check(count($fileEntries) === 25 && $pageCount === 2 && $fileEntries[1]['id'] === 25, 'Unselected format was not excluded');
    $settings[$pdf] = '0';
    include dirname(__DIR__) . '/config.php';
    check(count($fileEntries) === 0 && $pageCount === 1, 'No selected formats must produce an empty list');
    $settings[$zip] = '1';
    include dirname(__DIR__) . '/config.php';
    check(count($fileEntries) === 1 && $fileEntries[0]['id'] === 26, 'Uppercase selected extension was not matched');
    $settings[$pdf] = '1';
    $mysql->uncachedQueries = [];
    include dirname(__DIR__) . '/config.php';
    check(count($fileEntries) === 25 && $pageCount === 2, 'File page size incorrect');
    check($fileEntries[0]['id'] === 27 && $fileEntries[1]['id'] === 26, 'Multiple selected formats or categories filtered incorrectly');
    check(strpos($main_admin, 'class="breadcrumb"') !== false && strpos($main_admin, '<div class="card"><table><tbody><tr><td colspan="2">') !== false, 'File tab is outside the standard configuration page');
    check(substr_count($main_admin, '<form') === 1 && strpos($main_admin, 'name="tab" value="files"') !== false
        && strpos($main_admin, 'name="page" value="1"') !== false, 'File tab form is invalid');
    check(count($mysql->uncachedQueries) === 3 && strpos($mysql->uncachedQueries[0], 'DISTINCT') !== false
        && strpos($mysql->uncachedQueries[1], 'COUNT(*)') !== false
        && strpos($mysql->uncachedQueries[2], 'LIMIT 25 OFFSET 0') !== false, 'File page queries must bypass the query cache');
    check(strpos($main_admin, '&lt;report&gt;.pdf') !== false && strpos($main_admin, '&lt;old&gt;') !== false, 'HTML was not escaped');
    check($pagination_options['count'] === 2 && strpos($pagination_options['url'], 'tab=files&page=%page%') !== false, 'File pagination incorrect');
    $_REQUEST = ['tab' => 'files', 'page' => '2'];
    include dirname(__DIR__) . '/config.php';
    check(count($fileEntries) === 2 && $fileEntries[1]['id'] === 1, 'Second page incorrect');
    check(strpos($main_admin, 'name="page" value="2"') !== false, 'Second page is missing from the form');
    $_REQUEST = ['tab' => 'files', 'page' => '1', 'action' => 'commit'];
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST = ['token' => 'test-token', 'file_ids' => [], 'description' => []];
    for ($i = 27; $i >= 3; $i--) {
        $_POST['file_ids'][] = (string)$i;
        $_POST['description'][$i] = 'updated ' . $i;
    }
    $settings[$zip] = '0';
    try {
        include dirname(__DIR__) . '/config.php';
        throw new RuntimeException('Save accepted after format was deselected');
    } catch (RuntimeException $error) {
        check(strpos($error->getMessage(), 'file list changed') !== false, 'Unexpected changed-format error');
    }
    $settings[$zip] = '1';
    $mysql->db->exec("INSERT INTO site_files VALUES (29, 'new.pdf', 'new.pdf', 'manuals', 0, 0, 29)");
    try {
        include dirname(__DIR__) . '/config.php';
        throw new RuntimeException('Changed file list accepted');
    } catch (RuntimeException $error) {
        check(strpos($error->getMessage(), 'file list changed') !== false, 'Unexpected changed-list error');
    }
    check($settings['description_27'] === '<old>', 'Changed file list was partially saved');
    $mysql->db->exec('DELETE FROM site_files WHERE id = 29');
    include dirname(__DIR__) . '/config.php';
    check($settings['description_27'] === 'updated 27' && $settings['description_1'] === 'old page two', 'Page save changed other descriptions');
    check($settings['display_mode'] === 'page' && !empty($_SESSION['file_library_descriptions_saved']), 'Page save changed options or missing confirmation');
    $firstPagePost = $_POST;
    $_REQUEST = ['tab' => 'files', 'page' => '1'];
    $_SERVER['REQUEST_METHOD'] = 'GET';
    include dirname(__DIR__) . '/config.php';
    check($toasts === [['Описания сохранены.', 'success']] && empty($_SESSION['file_library_descriptions_saved'])
        && strpos($main_admin, 'alert-success') === false, 'Save confirmation was not shown as a toast');
    include dirname(__DIR__) . '/config.php';
    check(count($toasts) === 1, 'Save confirmation was repeated on reload');
    $_REQUEST = ['tab' => 'files', 'page' => '2', 'action' => 'commit'];
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST = ['token' => 'test-token', 'file_ids' => ['2', '1'], 'description' => [2 => 'second page 2', 1 => 'second page 1']];
    include dirname(__DIR__) . '/config.php';
    check($settings['description_1'] === 'second page 1' && $settings['description_27'] === 'updated 27', 'Second page save failed');
    $settings[$category] = '0';
    try {
        include dirname(__DIR__) . '/config.php';
        throw new RuntimeException('Save accepted after category was deselected');
    } catch (RuntimeException $error) {
        check(strpos($error->getMessage(), 'file list changed') !== false, 'Unexpected changed-category error');
    }
    $settings[$category] = '1';
    $_REQUEST = ['tab' => 'files', 'page' => '1', 'action' => 'commit'];
    $_POST = $firstPagePost;
    $_POST['file_ids'][0] = '28';
    try {
        include dirname(__DIR__) . '/config.php';
        throw new RuntimeException('Unexpected file accepted');
    } catch (RuntimeException $error) {
        check(strpos($error->getMessage(), 'file list changed') !== false, 'Unexpected save error');
    }
    $_POST['token'] = 'bad';
    try {
        include dirname(__DIR__) . '/config.php';
        throw new RuntimeException('Invalid token was accepted');
    } catch (RuntimeException $error) {
        check($error->getMessage() === 'Invalid file library configuration request.', 'Unexpected token error');
    }
    $settings[$category] = '0';
    $settings[file_library_setting_key('category', '')] = '1';
    $_REQUEST = ['tab' => 'files'];
    $_SERVER['REQUEST_METHOD'] = 'GET';
    include dirname(__DIR__) . '/config.php';
    check(count($fileEntries) === 1 && $fileEntries[0]['id'] === 31, 'Uncategorized files are not filtered correctly');
    mkdir($root . DIRECTORY_SEPARATOR . "o'brien");
    $mysql->db->exec("INSERT INTO site_files VALUES (32, 'quoted.pdf', 'quoted.pdf', 'o''brien', 0, 0, 32)");
    $settings[file_library_setting_key('category', "o'brien")] = '1';
    include dirname(__DIR__) . '/config.php';
    check(count($fileEntries) === 2 && $fileEntries[0]['id'] === 32, 'Quoted category or multiple categories failed');
    $mysql->db->exec('DELETE FROM site_files');
    $_REQUEST = ['action' => 'commit'];
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST = ['token' => 'test-token', 'display_mode' => 'invalid', 'per_page' => '20', 'widget_count' => '5', 'widget_sort' => 'popular', 'cache_seconds' => '60'];
    try {
        include dirname(__DIR__) . '/config.php';
        throw new RuntimeException('Invalid option accepted with no files');
    } catch (RuntimeException $error) {
        check(strpos($error->getMessage(), 'Invalid file library option') !== false, 'Unexpected validation error');
    }
    echo "file_library config tests passed\n";
} finally {
    if (is_file($root . DIRECTORY_SEPARATOR . 'urlconf.php')) unlink($root . DIRECTORY_SEPARATOR . 'urlconf.php');
    if (is_dir($root . DIRECTORY_SEPARATOR . "o'brien")) rmdir($root . DIRECTORY_SEPARATOR . "o'brien");
    rmdir($root . DIRECTORY_SEPARATOR . 'manuals');
    rmdir($root);
}
