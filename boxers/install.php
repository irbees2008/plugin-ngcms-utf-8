<?php

/*
 * Install plugin "boxers" for NextGeneration CMS (http://ngcms.ru/)
 * Copyright (C) 2011 Alexey N. Zhukov (http://digitalplace.ru)
 * http://digitalplace.ru
 */
 
# protect against hack attempts
if (!defined('NGCMS'))die ('Galaxy in danger');

require_once __DIR__ . '/photo.php';
require_once __DIR__ . '/history.php';

function plugin_boxers_install($action) {
	global $lang, $mysql, $config;
	
	LoadPluginLang('boxers', 'config', '', '', ':');
		
	$db_create = array(
		array(
			'table' => 'boxers',
			'action' => 'cmodify',
			'key' => 'primary key (`id`)',
			'fields' => array(
				array('action' => 'cmodify', 'name' => 'id', 'type' => 'int(10)', 'params' => 'UNSIGNED NOT NULL AUTO_INCREMENT'),
				array('action' => 'cmodify', 'name' => 'full_name', 'type' => 'varchar(255)', 'params' => 'NOT NULL'),
				array('action' => 'cmodify', 'name' => 'weight_class', 'type' => 'smallint', 'params' => 'unsigned NOT NULL'),
				array('action' => 'cmodify', 'name' => 'birthday', 'type' => 'date'),
				array('action' => 'cmodify', 'name' => 'photo', 'type' => 'varchar(100)'),
				array('action' => 'cmodify', 'name' => 'country', 'type' => 'varchar(100)'),
				array('action' => 'cmodify', 'name' => 'translit_name', 'type' => 'varchar(255)'),
				array('action' => 'cmodify', 'name' => 'wins', 'type' => 'SMALLINT'),
				array('action' => 'cmodify', 'name' => 'defeats', 'type' => 'SMALLINT'),
				array('action' => 'cmodify', 'name' => 'draws', 'type' => 'SMALLINT'),
				array('action' => 'cmodify', 'name' => 'knockouts', 'type' => 'SMALLINT'),
				array('action' => 'cmodify', 'name' => 'debut', 'type' => 'date'),
				array('action' => 'cmodify', 'name' => 'height', 'type' => 'SMALLINT'),
				array('action' => 'cmodify', 'name' => 'reach', 'type' => 'SMALLINT'),
				array('action' => 'cmodify', 'name' => 'stance', 'type' => 'varchar(50)'),
				array('action' => 'cmodify', 'name' => 'boxrecid', 'type' => 'SMALLINT'),
				array('action' => 'cmodify', 'name' => 'www', 'type' => 'varchar(100)'),
				array('action' => 'cmodify', 'name' => 'nickname', 'type' => 'varchar(255)'),
				array('action' => 'cmodify', 'name' => 'hometown', 'type' => 'varchar(100)'),
				array('action' => 'cmodify', 'name' => 'biography', 'type' => 'text'),
			)
		),
		
		array(
			'table' => 'boxers_weight_class',
			'action' => 'cmodify',
			'key' => 'primary key (`id`)',
			'fields' => array(
				array('action' => 'cmodify', 'name' => 'id', 'type' => 'smallint', 'params' => 'UNSIGNED NOT NULL AUTO_INCREMENT'),
				array('action' => 'cmodify', 'name' => 'name', 'type' => 'varchar(100)', 'params' => 'NOT NULL')
			)
		),
		
		array(
			'table' => 'boxers_ratings_history',
			'action' => 'cmodify',
			'key' => 'primary key (id_boxers, date)',
			'fields' => array(
				array('action' => 'cmodify', 'name' => 'id_boxers', 'type' => 'smallint', 'params' => 'UNSIGNED NOT NULL'),
				array('action' => 'cmodify', 'name' => 'date', 'type' => 'date', 'params' => 'NOT NULL'),
				array('action' => 'cmodify', 'name' => 'weight', 'type' => 'smallint',  'params' => 'UNSIGNED')
			)
		),

		array(
			'table' => 'boxers_ratings_dates',
			'action' => 'cmodify',
			'key' => 'primary key (`date`)',
			'engine' => 'InnoDB',
			'charset' => 'utf8mb4',
			'fields' => array(
				array('action' => 'cmodify', 'name' => 'date', 'type' => 'date', 'params' => 'NOT NULL')
			)
		),
		
		array(
			'table' => 'boxers_fights',
			'action' => 'cmodify',
			'key' => 'primary key (id_who, id_with, date)',
			'fields' => array(
				array('action' => 'cmodify', 'name' => 'id_who', 'type' => 'int(10)', 'params' => 'NOT NULL'),
				array('action' => 'cmodify', 'name' => 'id_with', 'type' => 'int(10)', 'params' => 'NOT NULL'),
				array('action' => 'cmodify', 'name' => 'date', 'type' => 'date',  'params' => 'NOT NULL'),
				array('action' => 'cmodify', 'name' => 'news', 'type' => 'varchar(255)'),
				array('action' => 'cmodify', 'name' => 'photo', 'type' => 'varchar(255)'),
				array('action' => 'cmodify', 'name' => 'video', 'type' => 'varchar(255)'),
			)
		)
	);
	
	switch ($action) {
		case 'confirm': 
			 generate_install_page('boxers', $lang['boxers:install_msg']);
			 break;
		case 'autoapply':
		case 'apply':
			if (fixdb_plugin_install('boxers', $db_create, 'install', ($action=='autoapply')?true:false)) {
				$photoDirectory = rtrim($config['images_dir'], '/\\') . '/photos/';
				if (!boxers_prepare_photo_directory($photoDirectory)) {
					msgSticker($lang['boxers:photo_directory_failed'], 'error');
					return false;
				}
			
				if (($handle = fopen(extras_dir.'/boxers/install_boxers_weight_class.csv', 'r')) === false) {
					msgSticker('Boxers: cannot read weight class data', 'error');
					return false;
				}
				while (($data = fgetcsv($handle, 0, ';')) !== false) {
					$name = $data[0] ?? '';
					if ($name === '' || !mb_check_encoding($name, 'UTF-8')) {
						fclose($handle);
						msgSticker('Boxers: invalid weight class data', 'error');
						return false;
					}
					$existing = $mysql->select('SELECT id FROM '.prefix.'_boxers_weight_class WHERE name = '.db_squote($name));
					if ($existing === null || $existing === false) {
						fclose($handle);
						msgSticker('Boxers: cannot initialize weight classes', 'error');
						return false;
					}
					if (!$existing) {
						$result = $mysql->query('INSERT INTO '.prefix.'_boxers_weight_class (name) VALUES ('.db_squote($name).')');
						if ($result === null || $result === false) {
							fclose($handle);
							msgSticker('Boxers: cannot initialize weight classes', 'error');
							return false;
						}
					}
				}
				fclose($handle);
				
				$orgs = array();
				
				if (($handle = fopen(extras_dir.'/boxers/install_boxers_organization.csv', 'r')) === false) {
					msgSticker('Boxers: cannot read organization data', 'error');
					return false;
				}
				while (($data = fgetcsv($handle, 0, ';')) !== false) {
					$name = $data[0] ?? '';
					$code = $data[1] ?? '';
					if ($name === '' || !mb_check_encoding($name, 'UTF-8') || !preg_match('/\A[a-z][a-z0-9_]{0,55}\z/', $code)) {
						fclose($handle);
						msgSticker('Boxers: invalid organization data', 'error');
						return false;
					}
					$orgs[] = array('name' => $name, 'db_name' => $code);
					foreach (array('boxers', 'boxers_ratings_history') as $table) {
						$tableName = prefix.'_'.$table;
						$column = 'rating_'.$code;
						if (!get_mysql_field_type($tableName, $column)) {
							$result = $mysql->query('ALTER TABLE '.$tableName.' ADD `'.$column.'` int(5) DEFAULT NULL');
							if ($result === null || $result === false) {
								fclose($handle);
								msgSticker('Boxers: cannot initialize rating columns', 'error');
								return false;
							}
						}
					}
				}
				fclose($handle);
				
				if (pluginGetVariable('boxers', 'organization') === null)
					pluginSetVariable('boxers', 'organization', serialize($orgs));
				if (pluginGetVariable('boxers', 'pagination') === null)
					pluginSetVariable('boxers', 'pagination', 10);
				if (!boxers_history_is_migrated()) {
					$dates = $mysql->select('SELECT DISTINCT date FROM '.prefix.'_boxers_ratings_history ORDER BY date', 1);
					if ($dates === null || $dates === false) {
						msgSticker('Boxers: cannot initialize rating archive dates', 'error');
						return false;
					}
					$archiveDates = array_merge(array_column($dates, 'date'), boxers_legacy_history_dates());
					$begin = $mysql->query('START TRANSACTION');
					if ($begin === null || $begin === false) {
						msgSticker('Boxers: cannot initialize rating archive dates', 'error');
						return false;
					}
					foreach ($archiveDates as $date) {
						$result = $mysql->query('INSERT IGNORE INTO '.prefix.'_boxers_ratings_dates (`date`) VALUES ('.db_squote($date).')');
						if ($result === null || $result === false) {
							$rollback = $mysql->query('ROLLBACK');
							msgSticker($rollback === null || $rollback === false
								? 'Boxers: archive migration failed and rollback could not be confirmed'
								: 'Boxers: cannot initialize rating archive dates', 'error');
							return false;
						}
					}
					$commit = $mysql->query('COMMIT');
					if ($commit === null || $commit === false) {
						$rollback = $mysql->query('ROLLBACK');
						msgSticker($rollback === null || $rollback === false
							? 'Boxers: archive migration failed and rollback could not be confirmed'
							: 'Boxers: cannot initialize rating archive dates', 'error');
						return false;
					}
					pluginSetVariable('boxers', 'history.migrated', 1);
				}
				if (!pluginGetVariable('boxers', 'photos.dir'))
					pluginSetVariable('boxers', 'photos.dir', $photoDirectory);
				if (!pluginGetVariable('boxers', 'photos.url'))
					pluginSetVariable('boxers', 'photos.url', rtrim($config['images_url'], '/\\') . '/photos/');
				if (!pluginsSaveConfig())
					return false;
				
				$ULIB = new urlLibrary();
				if (!$ULIB->loadConfig()) {
					msgSticker('Boxers: cannot load URL configuration', 'error');
					return false;
				}
			
				$ULIB->registerCommand('boxers', 'profile',
					array ('vars' => array(
						'name' => array(
							'matchRegex' => '.+?', 
							'descr' => array(
								$config['default_lang'] => $lang['boxers:ULIB_boxer']
								)
							),
					),
					'descr'	=> array ($config['default_lang'] => $lang['boxers:ULIB_boxer_d']),
					)
				);
				if (!$ULIB->saveConfig()) {
					msgSticker('Boxers: cannot save URL configuration', 'error');
					return false;
				}
				
				if (!plugin_mark_installed('boxers')) {
					msgSticker('Boxers: cannot save installation status', 'error');
					return false;
				}
			} else {
				return false;
			}
			break;
	}
	return true;
}
