<?php

define('NGCMS', true);
define('admin_url', '/engine');
require __DIR__.'/twig-bootstrap.php';
require dirname(__DIR__, 3).'/includes/classes/templates.class.php';
require dirname(__DIR__).'/templates.php';

function verifyBoxerTemplates($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$directory = dirname(__DIR__).'/tpl';
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));
$compiler = new Twig\Environment(new Twig\Loader\ArrayLoader(), ['autoescape' => false]);
$count = 0;
foreach ($files as $file) {
    if ($file->getExtension() !== 'tpl') {
        continue;
    }
    $content = file_get_contents($file->getPathname());
    verifyBoxerTemplates(!preg_match('/(?<!\{)\{[a-zA-Z_][\w.:]*\}(?!\})/', $content), 'Legacy placeholder remains in '.$file->getPathname());
    $compiler->parse($compiler->tokenize(new Twig\Source($content, $file->getPathname())));
    $count++;
}
verifyBoxerTemplates($count > 0, 'No bundled templates were found');

$tpl = new tpl();
$lang = ['boxers:ratings.count' => 'Blocks', 'boxers:button_save' => 'Save'];
$tpl->template('conf.ratings', $directory);
boxers_tpl_vars('conf.ratings', ['vars' => [
    'ratings.count' => 2,
    'ratings' => '<strong>{{ boxer_rating_2|raw }}</strong>',
    'history' => '<select name="history"></select>',
]]);
$html = $tpl->show('conf.ratings');
verifyBoxerTemplates(strpos($html, 'value="2"') !== false && strpos($html, '<strong>{{ boxer_rating_2|raw }}</strong>') !== false, 'Rating settings did not render Twig variables correctly');
verifyBoxerTemplates(strpos($html, '<select name="history"></select>') !== false, 'Generated form HTML was escaped');
verifyBoxerTemplates(substr_count($html, 'name="token" value="boxers&amp;test-token"') === 3, 'Rating forms must carry the NGCMS token');
$tpl->template('conf.main', $directory);
boxers_tpl_vars('conf.main', ['vars' => ['entries' => $html, 'active_tab' => 'ratings']]);
$outerHtml = $tpl->show('conf.main');
verifyBoxerTemplates(strpos($outerHtml, '<strong>{{ boxer_rating_2|raw }}</strong>') !== false, 'Twig usage example must remain visible in the admin page');

$tpl->template('plugin.rating.entries.all.one', $directory);
boxers_tpl_vars('plugin.rating.entries.all.one', ['vars' => ['position' => '<h4>Champion</h4>']]);
$html = $tpl->show('plugin.rating.entries.all.one');
verifyBoxerTemplates(strpos($html, '<h4>Champion</h4>') !== false, 'Formatted ranking position must remain HTML');

$tpl->template('conf.edit.weight.form', $directory);
boxers_tpl_vars('conf.edit.weight.form', ['vars' => ['name' => 'A &amp; B']]);
$html = $tpl->show('conf.edit.weight.form');
verifyBoxerTemplates(strpos($html, 'value="A &amp; B"') !== false, 'Previously escaped category names must not be double-escaped');

$tpl->data['legacy'] = '<span>{full_name}</span>';
boxers_tpl_vars('legacy', ['vars' => ['full_name' => 'Legacy']]);
verifyBoxerTemplates($tpl->show('legacy') === '<span>Legacy</span>', 'Legacy custom templates must still render');

$deleteFightForm = boxers_fight_delete_form(12, 34, '2024-01-02');
$formDoc = new DOMDocument();
@$formDoc->loadHTML('<?xml encoding="UTF-8">'.$deleteFightForm);
$formXpath = new DOMXPath($formDoc);
verifyBoxerTemplates($formXpath->query('//form[@method="post" and contains(@action,"action=delfight")]//input[@name="token" and @value="boxers&test-token"]')->length === 1, 'Fight deletion must be a token-protected POST form');

$main = $compiler->createTemplate('{{ boxer_rating_2|raw }} {{ boxer_random|raw }}');
$html = $main->render(['boxer_rating_2' => '<p>Block</p>', 'boxer_random' => '<p>Random</p>']);
verifyBoxerTemplates($html === '<p>Block</p> <p>Random</p>', 'Main template rating variables must render HTML');

echo "Boxers Twig template tests passed\n";
