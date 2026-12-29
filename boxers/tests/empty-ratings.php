<?php

define('NGCMS', true);
define('extras_dir', dirname(__DIR__, 2));

function register_plugin_page() {}
function add_act() {}
function LoadPluginLang() {}
function pluginGetVariable($plugin, $name)
{
    return $name === 'ratings.count' ? $GLOBALS['ratingCount'] : ($GLOBALS['ratingSettings'][$name] ?? null);
}
function cacheRetrieveFile($name, $ttl, $plugin) { return '<p>Cached rating</p>'; }

require dirname(__DIR__).'/boxers.php';

foreach ([null, 0, -1] as $ratingCount) {
    $template = ['vars' => []];
    showRatings();
    if ($template['vars']['boxer_random'] !== '') {
        throw new RuntimeException('An empty rating must not produce a random block');
    }
}
$ratingCount = 1;
$template = ['vars' => []];
showRatings();
if ($template['vars'] !== ['boxer_random' => '', 'boxer_rating_1' => '']) {
    throw new RuntimeException('An incomplete rating block must not be rendered');
}
$ratingCount = 2;
$ratingSettings = ['orgs_2' => 'wbc', 'weight_2' => 1, 'rating.count_2' => 10, 'cache' => 1];
$template = ['vars' => []];
showRatings();
if ($template['vars']['boxer_rating_1'] !== '' || $template['vars']['boxer_rating_2'] !== '<p>Cached rating</p>' || $template['vars']['boxer_random'] !== $template['vars']['boxer_rating_2']) {
    throw new RuntimeException('The random block must come from configured ratings');
}

echo "Boxers empty rating tests passed\n";
