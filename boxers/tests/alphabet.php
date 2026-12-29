<?php

define('NGCMS', true);
define('prefix', 'test');

function register_plugin_page() {}
function add_act() {}
function LoadPluginLang() {}
function locatePluginTemplates($names, $plugin, $local)
{
    return array_fill_keys($names, dirname(__DIR__).'/tpl');
}
function generatePluginLink($plugin, $action, $params, $query, $a, $b)
{
    return '/boxer/'.$params['name'];
}

class AlphabetDatabase
{
    public $rows = [];
    public $fail = false;

    public function select($sql, $mode)
    {
        if ($this->fail) {
            return null;
        }
        if (strpos($sql, 'GROUP BY') !== false) {
            $letters = array_unique(array_column($this->rows, 'letter'));
            sort($letters);
            return array_map(function ($letter) { return ['letter' => $letter]; }, $letters);
        }
        return $this->rows;
    }
}

function verifyAlphabet($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

require dirname(__DIR__, 3).'/includes/classes/templates.class.php';
require __DIR__.'/twig-bootstrap.php';
require dirname(__DIR__).'/boxers.php';

$mysql = new AlphabetDatabase();
$tpl = new tpl();
$lang = ['boxers:no_boxers' => 'Боксёры пока не добавлены.'];
$template = ['vars' => ['mainblock' => '']];
$PHP_SELF = '';
$config = [];

showAllBoxers();
$html = $template['vars']['mainblock'];
verifyAlphabet(strpos($html, $lang['boxers:no_boxers']) !== false, 'Empty list message is missing');
verifyAlphabet(strpos($html, '{entries}') === false, 'Empty list placeholder was not replaced');

$mysql->rows = [
    ['letter' => 'В', 'full_name' => 'Виталий Кличко', 'translit_name' => 'klitschko'],
    ['letter' => 'А', 'full_name' => 'Александр Усик', 'translit_name' => 'usyk'],
];
$template['vars']['mainblock'] = '';
showAllBoxers();
$html = $template['vars']['mainblock'];
verifyAlphabet(strpos($html, '<b>В</b>') !== false && strpos($html, '<b>А</b>') !== false, 'Letter groups are missing');
verifyAlphabet(strpos($html, '/boxer/klitschko') !== false && strpos($html, 'Виталий Кличко') !== false, 'First boxer is missing');
verifyAlphabet(strpos($html, '/boxer/usyk') !== false && strpos($html, 'Александр Усик') !== false, 'Second boxer is missing');
verifyAlphabet(strpos($html, $lang['boxers:no_boxers']) === false && strpos($html, '{entries}') === false, 'Nonempty list contains an empty message or placeholder');

$mysql->fail = true;
try {
    showAllBoxers();
    throw new RuntimeException('Database failure was mistaken for an empty list');
} catch (RuntimeException $error) {
    verifyAlphabet($error->getMessage() === 'Unable to load boxers list', 'Unexpected database error');
}

echo "Boxers alphabet tests passed\n";
