<?php

// Protect against hack attempts
if (!defined('NGCMS')) die('HAL');
pluginsLoadConfig();
$db_update = array(
	array(
		'table'		=>	'blokmanager',
		'action'	=>	'drop',
	),
);
if ($_REQUEST['action'] == 'commit') {
	if (fixdb_plugin_install($plugin, $db_update, 'deinstall')) {
		plugin_mark_deinstalled($plugin);
	}
} else {
	LoadPluginLang('blokmanager', 'config', '', '', ':');
	$text = $lang['blokmanager:uninstall_confirm'];
	generate_install_page('blokmanager', $text, 'deinstall');
}
