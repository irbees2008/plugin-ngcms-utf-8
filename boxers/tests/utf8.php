<?php

define('NGCMS', true);
define('prefix', 'content');
define('uprefix', 'users');

$userROW = ['id' => 1];

function rpcRegisterFunction($name, $handler) {}
function db_squote($value) { return $GLOBALS['mysql']->db->quote($value); }

class Utf8Database
{
    public $db;

    public function __construct()
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->exec('CREATE TABLE content_boxers (full_name TEXT)');
        $this->db->exec("INSERT INTO content_boxers VALUES ('Олександр Усик'), ('Віталій Кличко')");
    }

    public function select($sql)
    {
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }
}

function verifyUtf8($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$mysql = new Utf8Database();
require dirname(__DIR__).'/boxers_ajax.php';

$result = plugin_boxer_ajax_get_name('Усик');
verifyUtf8($result['status'] === 1 && $result['data'] === ['Усик', [['Олександр Усик']]], 'UTF-8 search or response is incorrect');
$userROW = null;
verifyUtf8(plugin_boxer_ajax_get_name('Усик')['status'] === 0, 'Unauthenticated search must be rejected');

$base = dirname(__DIR__);
$extensions = ['php', 'tpl', 'ini', 'csv', 'md', 'txt', 'js', 'css', 'html', 'xml', 'json'];
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
foreach ($files as $file) {
    if (!$file->isFile() || !in_array(strtolower($file->getExtension()), $extensions, true)) {
        continue;
    }
    $content = file_get_contents($file->getPathname());
    verifyUtf8($content !== false && mb_check_encoding($content, 'UTF-8'), 'Invalid UTF-8: '.$file->getPathname());
    verifyUtf8(strncmp($content, "\xef\xbb\xbf", 3) !== 0, 'Unexpected BOM: '.$file->getPathname());
}

$flags = parse_ini_file($base.'/flags.ini');
verifyUtf8(isset($flags['Україна']) && $flags['Україна'] === 'ukr.gif', 'UTF-8 flag names were not preserved');
$language = parse_ini_file($base.'/lang/ukraine/main.ini');
verifyUtf8($language['all'] === 'Всі', 'UTF-8 language text was not preserved');
echo "Boxers UTF-8 tests passed\n";
