<?php

define('NGCMS', true);
define('prefix', 'test');
$_REQUEST = ['action' => 'weights'];
$lang = [
    'extras' => 'Plugins',
    'boxers:button_list.boxers' => 'Boxers',
    'boxers:button_list.weights' => 'Weights',
    'boxers:button_list.organization' => 'Organizations',
    'boxers:button_list.ratings' => 'Ratings',
    'boxers:button_list.config' => 'Settings',
];

function pluginsLoadConfig() {}
function LoadPluginLang() {}
function genUToken($scope) { return 'boxers-test-token'; }
function locatePluginTemplates($names, $plugin, $admin) { return array_fill_keys($names, ''); }
function plugin_documentation_markup($plugin) { return ['<button data-plugin-documentation>Docs</button>', '<div id="pluginDocumentationModal"></div>']; }

class NavigationDatabase
{
    public function select($sql) { return []; }
}

class NavigationTemplates
{
    public $vars = [];
    public function template($name, $path) {}
    public function vars($name, $values) { $this->vars[$name] = $values; }
    public function show($name) { return ''; }
}

$mysql = new NavigationDatabase();
$tpl = new NavigationTemplates();
ob_start();
require dirname(__DIR__).'/config.php';
ob_end_clean();

function verifyNavigation($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

verifyNavigation($tpl->vars['conf.main']['vars']['active_tab'] === 'weights', 'The weights page did not prepare its navigation');

require dirname(__DIR__, 4).'/vendor/autoload.php';
$twig = new Twig\Environment(new Twig\Loader\FilesystemLoader(dirname(__DIR__).'/tpl'));
$cases = [
    '' => 'boxers',
    'boxers' => 'boxers',
    'addboxer' => 'boxers',
    'editboxer' => 'boxers',
    'editfight' => 'boxers',
    'weights' => 'weights',
    'addweight' => 'weights',
    'editweight' => 'weights',
    'organization' => 'organization',
    'addorganization' => 'organization',
    'editorganization' => 'organization',
    'ratings' => 'ratings',
    'config' => 'config',
];

foreach ($cases as $action => $expected) {
    $_REQUEST = ['action' => $action];
    $vars = ['vars' => ['action' => '<Edit>', 'entries' => '<strong>Content</strong>']];
    boxers_prepare_main($vars);
    verifyNavigation($vars['vars']['active_tab'] === $expected, 'Wrong tab for '.$action);
    $html = $twig->load('conf.main.tpl')->render($vars['vars']);
    $doc = new DOMDocument();
    @$doc->loadHTML('<?xml encoding="UTF-8">'.$html);
    $xpath = new DOMXPath($doc);
    $active = $xpath->query('//a[contains(concat(" ", normalize-space(@class), " "), " nav-link ") and contains(concat(" ", normalize-space(@class), " "), " active ")]');
    verifyNavigation($active->length === 1 && strpos($active->item(0)->getAttribute('href'), 'action='.$expected) !== false, 'Wrong active link for '.$action);
    verifyNavigation($xpath->query('//*[@data-plugin-settings-header]')->length === 1, 'Settings header is missing');
    verifyNavigation($xpath->query('//*[@data-plugin-documentation]')->length === 1 && $xpath->query('//*[@id="pluginDocumentationModal"]')->length === 1, 'Documentation controls are missing');
    verifyNavigation(strpos($html, '&lt;Edit&gt;') !== false && strpos($html, '<strong>Content</strong>') !== false, 'Breadcrumb escaping or page content is incorrect');
}

$_REQUEST = ['action' => 'editfight'];
$vars = ['vars' => ['action' => 'Редактировать', 'entries' => '']];
boxers_prepare_main($vars);
verifyNavigation($vars['vars']['action'] === 'Редактировать', 'UTF-8 breadcrumb changed');
echo "Boxers admin navigation tests passed\n";
