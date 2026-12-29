<?php

require_once dirname(__DIR__, 4).'/vendor/autoload.php';

class BoxerTestTwig
{
    public $loader;
    private $environment;

    public function __construct()
    {
        $this->loader = new Twig\Loader\ArrayLoader();
        $this->environment = new Twig\Environment($this->loader, ['autoescape' => false]);
    }

    public function loadTemplate($name) { return $this->environment->load($name); }
}

$twig = new BoxerTestTwig();
$testTemplateCache = [];

if (!function_exists('genUToken')) {
    function genUToken($scope) { return 'boxers&test-token'; }
}

function cacheRetrieveFile($name, $ttl, $plugin)
{
    return $GLOBALS['testTemplateCache'][$name] ?? false;
}

function cacheStoreFile($name, $content, $plugin)
{
    $GLOBALS['testTemplateCache'][$name] = $content;
    $GLOBALS['twig']->loader->setTemplate($name, $content);
}

function get_plugcache_dir($plugin) { return ''; }
