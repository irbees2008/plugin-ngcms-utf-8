<?php
if (!defined('NGCMS')) die ('HAL');

function events_cache_is_valid($path)
{
	if (!is_file($path)) {
		return false;
	}

	$contents = file_get_contents($path);
	if ($contents === false) {
		return false;
	}

	json_decode($contents, true);
	return json_last_error() === JSON_ERROR_NONE;
}

function generate_entries_cnt_cache($load = false)
{global $mysql, $config;
	
	$events_dir = get_plugcfg_dir('events');
	$cache_file = $events_dir . '/cache_entries_cnt.php';

	if (!events_cache_is_valid($cache_file) || $load) {
		$result = $mysql->result('SELECT COUNT(id) FROM '.prefix.'_events WHERE expired != \'1\' ');
		$encoded = json_encode((int)$result);
		if ($encoded === false || file_put_contents($cache_file, $encoded, LOCK_EX) === false) {
			error_log('Events: unable to write event-count cache.');
		}
		return (int)$result;
	}

	return (int)json_decode((string)file_get_contents($cache_file), true);
}

function generate_catz_cache($load = false)
{global $mysql, $config;

	$events_dir = get_plugcfg_dir('events');
	$cache_file = $events_dir . '/cache_catz.php';

	if (!events_cache_is_valid($cache_file) || $load) {
		
		$catt = array(); 
		$cats = array();
		foreach ($mysql->select('SELECT cat_id, COUNT(id) as num FROM '.prefix.'_events WHERE expired != \'1\' GROUP BY cat_id ') as $rows)
		{
			$catt[$rows['cat_id']] = (int)$rows['num'];
		}
		
		foreach ($mysql->select('SELECT * FROM '.prefix.'_events_cat ORDER BY position ASC') as $cat_row)
		{

			$catlink = checkLinkAvailable('events', '')?
					generateLink('events', '', array('cat' => $cat_row['id'])):
					generateLink('core', 'plugin', array('plugin' => 'events'), array('cat' => $cat_row['id']));
			
			
			$cats[$cat_row['parent_id']][$cat_row['id']] =  $cat_row;
			$cats[$cat_row['parent_id']][$cat_row['id']]['url'] =  $catlink;
			$cats[$cat_row['parent_id']][$cat_row['id']]['num'] =  $catt[$cat_row['id']] ?? 0;
		}
		
		$catz_tree = build_tree_catz($cats,0);
		$encoded = json_encode($catz_tree);
		if ($encoded === false || file_put_contents($cache_file, $encoded, LOCK_EX) === false) {
			error_log('Events: unable to write category-tree cache.');
		}
		return $catz_tree;
	}

	return json_decode((string)file_get_contents($cache_file), true);
}

function build_tree_catz($cats,$parent_id,$only_parent = false){
    if(is_array($cats) and isset($cats[$parent_id])){
        $tree = '<ul>';
        if($only_parent==false){
            foreach($cats[$parent_id] as $cat){
                $tree .= '<li><a href="'.htmlspecialchars((string)$cat['url'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').'">'
					.htmlspecialchars((string)$cat['cat_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
					.'</a> ('.(int)$cat['num'].')';
                $tree .=  build_tree_catz($cats,$cat['id']);
                $tree .= '</li>';
            }
        }elseif(is_numeric($only_parent)){
            $cat = $cats[$parent_id][$only_parent];
            $tree .= '<li>'.htmlspecialchars((string)$cat['cat_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').' #'.(int)$cat['id'];
            $tree .=  build_tree_catz($cats,$cat['id']);
            $tree .= '</li>';
        }
        $tree .= '</ul>';
    }
    else return null;
    return $tree;
}