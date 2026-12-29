<?php
if(!defined('NGCMS')) exit('HAL');

pluginsLoadConfig();
LoadPluginLang('blokmanager', 'config', '', '', ':');

$action = $_REQUEST['action'] ?? '';
$mutations = ['add_submit', 'edit_submit', 'menuadd_submit', 'menuedit_submit', 'move_up', 'move_down',
	'menudell', 'dell', 'on_off', 'copy', 'menucopy', 'save_bloklocation', 'save_deftemplates', 'clear_cash'];
if (in_array($action, $mutations, true)) {
	if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !is_string($_POST['token'] ?? null) ||
		!hash_equals((string) genUToken('admin.extra-config'), $_POST['token'])) {
		http_response_code(403);
		msgSticker(blokmanager_lang('invalid_request'), 'error');
		return;
	}
	$_REQUEST = array_merge($_REQUEST, $_POST);
	$_REQUEST['action'] = $action;
	if (in_array($action, ['edit_submit', 'move_up', 'move_down', 'dell', 'on_off', 'copy'], true)) {
		$block = blokmanager_find_block(pluginGetVariable('blokmanager', 'data'), (int) ($_POST['id'] ?? 0));
		if (!$block) {
			msgSticker(blokmanager_lang('block_not_found'), 'error');
			return;
		}
		$perms = (int) ($block[1]['perms'] ?? 0);
		if (($userROW['status'] ?? 0) != 1 && ($perms >= 3 || ($action === 'dell' && $perms >= 1) || ($action === 'copy' && $perms >= 2))) {
			http_response_code(403);
			msgSticker(blokmanager_lang('block_permission_denied'), 'error');
			return;
		}
	}
}

switch ($action) {
	case 'list': showlist(); break;
	case 'menulist': menushowlist(); break;
	case 'add': add(); break;
	case 'edit': add(); break;
	case 'menuadd': menuadd(); break;
	case 'menuedit': menuadd(); break;
	case 'add_submit': add_submit(); break;
	case 'edit_submit': add_submit(); break;
	case 'menuadd_submit': menuadd_submit(); break;
	case 'menuedit_submit': menuadd_submit(); break;
	case 'move_up': move('up'); break;
	case 'move_down': move('down'); break;
	case 'menudell': menudelete(); break;
	case 'dell': delete(); break;
	case 'on_off': blokonoff(); break;
	case 'copy':blokcopy();break;
	case 'menucopy':menucopy();break;
	case 'save_bloklocation':save_bloklocation();break;
	case 'save_deftemplates':save_deftemplates();break;
	case 'clear_cash': clear_cash(); msgSticker(blokmanager_lang('cache_cleared'), 'info'); main(); break;
	default: main();
}

function blokmanager_lang($key)
{
	global $lang;
	return $lang['blokmanager:' . $key];
}

function blokmanager_main_vars(&$tvars, $activeTab)
{
	global $lang;
	$tvars['vars']['lang'] = $lang;
	$tvars['vars']['active_tab'] = $activeTab;
	$tvars['vars']['documentation_button'] = '';
	$tvars['vars']['documentation_modal'] = '';
	if (function_exists('plugin_documentation_markup')) {
		list($tvars['vars']['documentation_button'], $tvars['vars']['documentation_modal']) = plugin_documentation_markup('blokmanager');
	}
}

function blokmanager_button($action, $id, $title, $confirm = false, $enabled = false)
{
	$styles = [
		'clear_cash' => ['btn-warning', 'fa-refresh'],
		'on_off' => [$enabled ? 'btn-outline-success' : 'btn-outline-secondary', 'fa-power-off'],
		'move_up' => ['btn-outline-primary', 'fa-arrow-up'],
		'move_down' => ['btn-outline-primary', 'fa-arrow-down'],
		'dell' => ['btn-outline-danger', 'fa-trash-o'],
		'menudell' => ['btn-outline-danger', 'fa-trash-o'],
		'copy' => ['btn-outline-secondary', 'fa-copy'],
		'menucopy' => ['btn-outline-secondary', 'fa-copy'],
	];
	$style = $styles[$action];
	$token = htmlspecialchars((string) genUToken('admin.extra-config'), ENT_QUOTES, 'UTF-8');
	$id = htmlspecialchars((string) $id, ENT_QUOTES, 'UTF-8');
	$title = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
	$confirmText = htmlspecialchars(json_encode(blokmanager_lang('confirm_action'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8');
	$confirmAttr = $confirm ? ' onsubmit="return confirm(' . $confirmText . ')"' : '';
	return '<form method="post" action="?mod=extra-config&amp;plugin=blokmanager" class="d-inline"' . $confirmAttr . '>' .
		'<input type="hidden" name="token" value="' . $token . '"><input type="hidden" name="action" value="' . $action .
		'"><input type="hidden" name="id" value="' . $id . '"><button class="btn btn-sm ' . $style[0] .
		'" type="submit" title="' . $title . '" aria-label="' . $title . '"><i class="fa ' . $style[1] . '" aria-hidden="true"></i>' .
		($action === 'clear_cash' ? ' ' . $title : '') . '</button></form> ';
}

function blokmanager_dropdown($options, $name, $value, $inline = false)
{
	$class = $inline ? 'form-control form-control-sm d-inline-block w-auto mr-2' : 'form-control';
	return str_replace('<select ', '<select class="' . $class . '" ', MakeDropDown($options, $name, $value));
}

function blokmanager_find_block($data, $id)
{
	foreach ((array) $data as $name => $blocks) {
		if (is_array($blocks) && isset($blocks[$id])) {
			return [$name, $blocks[$id]];
		}
	}
	return null;
}

function main()
{
	global $tpl, $lang,$userROW;
	$defs = (array) pluginGetVariable('blokmanager', 'deftemplates');
	$tpath = locatePluginTemplates(array('conf.main', 'conf.general'), 'blokmanager', 1);
	if ($userROW['status']!=1)
	{
		$tvars['regx']["'\[locationlist\](.*?)\[/locationlist\]'si"] = '';		
	}
	else
	{
		$tvars['regx']["'\[locationlist\](.*?)\[/locationlist\]'si"] = '$1';
		$pos = pluginGetVariable('blokmanager', 'locationlist');
		
		$defs = pluginGetVariable('blokmanager', 'deftemplates');
		$llist=array();
		if($pos)
		{
			foreach($pos as $k=>$v)
			{
				array_push($llist,$k.' => '.$v);
			}
	}
    $ttvars['vars']['locationlist']=htmlspecialchars(implode("\n", $llist), ENT_QUOTES, 'UTF-8');
	}
	$ttvars['vars']['defblokouter']=htmlspecialchars($defs['defblokouter'] ?? '<h2>[blokname]</h2><p>[blokcode]</p>', ENT_QUOTES, 'UTF-8');
	$ttvars['vars']['defmenurow']=htmlspecialchars($defs['defmenurow'] ?? '<li>[caticon][mark]<a href="[caturl]">[catname]</a></li>', ENT_QUOTES, 'UTF-8');
	$ttvars['vars']['token'] = htmlspecialchars((string) genUToken('admin.extra-config'), ENT_QUOTES, 'UTF-8');
	$ttvars['vars']['clear_button'] = blokmanager_button('clear_cash', '', $lang['blokmanager:button_clear_cash']);
	$ttvars['vars']['action'] = $lang['blokmanager:button_general'];
	
	$tpl->template('conf.general', $tpath['conf.general']);
	$tpl->vars('conf.general', $ttvars);
	$tvars['vars']['entries'] = $tpl->show('conf.general');
	$tvars['vars']['action'] = $lang['blokmanager:button_general'];
	blokmanager_main_vars($tvars, 'general');
	$tpl->template('conf.main', $tpath['conf.main']);
	$tpl->vars('conf.main', $tvars);
	print $tpl->show('conf.main');
}

function showlist()
{
	global $tpl, $lang,$userROW;
	
	$tpath = locatePluginTemplates(array('conf.main', 'conf.list', 'conf.list.row'), 'blokmanager', 1);
	
	$var = pluginGetVariable('blokmanager', 'data');

	$output = '';
	$t_time = time();
	$t_type = array(0 => $lang['blokmanager:html'], 1 => $lang['blokmanager:php'], 2 => $lang['blokmanager:text'],3 => $lang['blokmanager:menu'],4 => $lang['blokmanager:datarotate']);
	foreach ((array) $var as $k => $v)
	{
		foreach ($v as $kk => $vv)
		{
			$pvars['vars']['name'] = htmlspecialchars((string) $k, ENT_QUOTES, 'UTF-8');
			$pvars['vars']['id'] = $kk;
			$pvars['vars']['description'] = htmlspecialchars((string) $vv['description'], ENT_QUOTES, 'UTF-8');
			$state = (int) $vv['state'];
			$visible = $state === 1 || ($state === 2 &&
				(empty($vv['start_view']) || $vv['start_view'] <= $t_time) &&
				(empty($vv['end_view']) || $vv['end_view'] > $t_time));
			$stateLabel = $state === 2 ? $lang['blokmanager:label_sched'] :
				($visible ? $lang['blokmanager:label_on'] : $lang['blokmanager:label_off']);
			$toggleLabel = $state === 2 ? ($visible ? $lang['blokmanager:online_ton'] : $lang['blokmanager:online_toff']) :
				($visible ? $lang['blokmanager:online_on'] : $lang['blokmanager:online_off']);
			$pvars['vars']['status'] = '<span class="badge badge-' . ($visible ? 'success' : 'secondary') . '">' .
				htmlspecialchars($stateLabel, ENT_QUOTES, 'UTF-8') . '</span>';
			$pvars['vars']['type'] = htmlspecialchars(($vv['type']==3)?$t_type[$vv['type']].' ('.$vv['menuid'].')':$t_type[$vv['type']], ENT_QUOTES, 'UTF-8');
			$canChange = $userROW['status'] == 1 || ($vv['perms'] ?? 0) < 3;
			$pvars['vars']['online'] = $canChange ? blokmanager_button('on_off', $kk, $toggleLabel, false, $visible) : '';
			$pvars['vars']['movebuttons'] = $canChange ? blokmanager_button('move_up', $kk, $lang['blokmanager:button_up']) . blokmanager_button('move_down', $kk, $lang['blokmanager:button_down']) : '';
			$editTitle = htmlspecialchars($lang['blokmanager:button_edit'], ENT_QUOTES, 'UTF-8');
			$pvars['vars']['editbutton'] = $canChange ? '<a class="btn btn-sm btn-outline-primary" title="' . $editTitle . '" aria-label="' . $editTitle . '" href="?mod=extra-config&amp;plugin=blokmanager&amp;action=edit&amp;id=' . (int) $kk . '"><i class="fa fa-pencil" aria-hidden="true"></i></a>' : '';
			$pvars['vars']['dellbutton'] = ($userROW['status'] == 1 || ($vv['perms'] ?? 0) < 1) ? blokmanager_button('dell', $kk, $lang['blokmanager:button_dell'], true) : '';
			$pvars['vars']['copybutton'] = ($userROW['status'] == 1 || ($vv['perms'] ?? 0) < 2) ? blokmanager_button('copy', $kk, $lang['blokmanager:copy'], true) : '';
			$tpl->template('conf.list.row', $tpath['conf.list.row']);
			$tpl -> vars('conf.list.row', $pvars);
			$output .= $tpl->show('conf.list.row');
		}
	}
	$ttvars['vars']['entries'] = $output;
	
	$tpl->template('conf.list', $tpath['conf.list']);
	$tpl->vars('conf.list', $ttvars);
	$tvars['vars']['entries'] = $tpl->show('conf.list');
	
	$tvars['vars']['action'] = $lang['blokmanager:button_list'];
	blokmanager_main_vars($tvars, 'list');
	
	$tpl->template('conf.main', $tpath['conf.main']);
	$tpl->vars('conf.main', $tvars);
	print $tpl->show('conf.main');
}

function menushowlist()
{
	global $tpl, $lang;
	
	$tpath = locatePluginTemplates(array('conf.main', 'conf.menulist', 'conf.menulist.row'), 'blokmanager', 1);
	
	$menuarray = pluginGetVariable('blokmanager', 'menudata');
	$output = '';
	$t_type = array('static' => $lang['blokmanager:menustatic'], 'dynamic' => $lang['blokmanager:menudynamic']);
	foreach ((array) $menuarray as $menu => $param)
	{
			$pvars['vars']['menuname'] = htmlspecialchars((string) ($param['menuname'] ?? ''), ENT_QUOTES, 'UTF-8');
			$pvars['vars']['id'] = htmlspecialchars((string) $menu, ENT_QUOTES, 'UTF-8');
			$pvars['vars']['editurl'] = '?mod=extra-config&amp;plugin=blokmanager&amp;action=menuedit&amp;id=' . rawurlencode((string) $menu);
			$pvars['vars']['buttons'] = blokmanager_button('menudell', $menu, $lang['blokmanager:button_dell'], true) . blokmanager_button('menucopy', $menu, $lang['blokmanager:menucopy'], true);
			$tpl->template('conf.menulist.row', $tpath['conf.menulist.row']);
			$tpl -> vars('conf.menulist.row', $pvars);
			$output .= $tpl->show('conf.menulist.row');

	}
	$ttvars['vars']['entries'] = $output;
	
	$tpl->template('conf.menulist', $tpath['conf.menulist']);
	$tpl->vars('conf.menulist', $ttvars);
	$tvars['vars']['entries'] = $tpl->show('conf.menulist');
	
	$tvars['vars']['action'] = $lang['blokmanager:button_menu_list'];
	blokmanager_main_vars($tvars, 'menulist');
	
	$tpl->template('conf.main', $tpath['conf.main']);
	$tpl->vars('conf.main', $tvars);
	print $tpl->show('conf.main');
}

function menuadd()
{
	global $mysql,$catz,$tpl, $lang,$userROW;
	$id = isset($_REQUEST['id'])?$_REQUEST['id']:0;
	$var = [];
	$catselected=array();
	if ($id)
	{
		$menuarray = (array) pluginGetVariable('blokmanager', 'menudata');
		foreach ($menuarray as $k => $v)
		{
				if ($id == $k)
				{
					$var = $v;
					break;
				}
		}
		if (!isset($menuarray[$id])) {
			msgSticker(blokmanager_lang('menu_not_found'), 'error');
			menushowlist();
			return;
		}
		if (!empty($var['menucatids']))
		$catselected=explode('|',$var['menucatids']);
	}

	$tpath = locatePluginTemplates(array('conf.main', 'conf.menuadd_edit.form'), 'blokmanager', 1);
	$ttvars['vars']['token'] = htmlspecialchars((string) genUToken('admin.extra-config'), ENT_QUOTES, 'UTF-8');
	$catlist = '';
	foreach($catz as $k => $v){
		if (!substr($v['flags'],0,1)) continue;
		if (!empty($catselected))
		{ 
			$catlist.='<option value="'.(int) $v['id'].'" '.(in_array($v['id'],$catselected)?"selected":"").' >'.str_repeat('&#8212;', max(0, (int) $v['poslevel'])).htmlspecialchars((string) $v['name'], ENT_QUOTES, 'UTF-8').'</option>';
		}
		else
		{
			$catlist.='<option value="'.(int) $v['id'].'">'.str_repeat('&#8212;', max(0, (int) $v['poslevel'])).htmlspecialchars((string) $v['name'], ENT_QUOTES, 'UTF-8').'</option>';
		}
	}
	$ttvars['vars']['catlist'] = $catlist;
	$defs = pluginGetVariable('blokmanager', 'deftemplates');
	if ($id)
	{
		$ttvars['vars']['id'] = htmlspecialchars((string) $id, ENT_QUOTES, 'UTF-8');
		$ttvars['vars']['menuname'] = htmlspecialchars((string) $var['menuname'], ENT_QUOTES, 'UTF-8');
		$ttvars['vars']['menulevel'] = $var['menulevel'];
		$ttvars['vars']['levelmark'] = htmlspecialchars((string) $var['levelmark'], ENT_QUOTES, 'UTF-8');
		$ttvars['vars']['menutemplate'] = htmlspecialchars((string) ($var['menutemplate'] ?: ($defs['defmenurow'] ?? '')), ENT_QUOTES, 'UTF-8');
	}
    else
    {
		$ttvars['vars']['menutemplate'] = htmlspecialchars((string) ($defs['defmenurow'] ?? ''), ENT_QUOTES, 'UTF-8');
	}
	$ttvars['regx']['/\[add\](.*?)\[\/add\]/si'] = $id?'':'$1';
	$ttvars['regx']['/\[edit\](.*?)\[\/edit\]/si'] = $id?'$1':'';
	
	$tpl->template('conf.menuadd_edit.form', $tpath['conf.menuadd_edit.form']);
	$tpl->vars('conf.menuadd_edit.form', $ttvars);
	$tvars['vars']['entries'] = $tpl->show('conf.menuadd_edit.form');
	
	$tvars['vars']['action'] = $id?$lang['blokmanager:button_edit']:$lang['blokmanager:button_add'];
	blokmanager_main_vars($tvars, $id ? 'menulist' : 'menuadd');
	
	$tpl->template('conf.main', $tpath['conf.main']);
	$tpl->vars('conf.main', $tvars);
	print $tpl->show('conf.main');
}
function add()
{
	global $mysql, $tpl, $lang,$userROW;
	$id = isset($_REQUEST['id'])?intval($_REQUEST['id']):0;
	$var = ['perms' => 0, 'period' => 0, 'start_viewperiod' => null];
	$name = '';
	
	if ($id)
	{
		$t_var = (array) pluginGetVariable('blokmanager', 'data');
		$if_brek = false;
		foreach ($t_var as $k => $v)
		{
			foreach ($v as $kk => $vv)
			{
				if ($id == $kk)
				{
					$var = $vv;
					$name = $k?$k:'';
					$if_brek = true;
					break;
				}
			}
			if ($if_brek)
				break;
		}
		if (!$if_brek) {
			msgSticker(blokmanager_lang('block_not_found'), 'error');
			showlist();
			return;
		}
	}
if($userROW['status']!=1&&$id&&$var['perms']==3)
{
	msg(array("type" => "error", "text" => $lang['blokmanager:nopermedit']));
		$error = 1;
		showlist();
}
else
{
	$pos = pluginGetVariable('blokmanager', 'locationlist');
	$defs = pluginGetVariable('blokmanager', 'deftemplates');
	if ($pos)
	{
		$locationlist='';
		foreach($pos as $k=>$v)
		{
			$safeKey = htmlspecialchars((string) $k, ENT_QUOTES, 'UTF-8');
			$safeValue = htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
			$locationlist.='<option value="'.$safeKey.'"'.(($k==$name)?' selected':'').'>'.$safeValue.'</option>';
		}
	}else
	{
		$locationlist=htmlspecialchars(blokmanager_lang('positions_required'), ENT_QUOTES, 'UTF-8');
	}
	$tpath = locatePluginTemplates(array('conf.main', 'conf.add_edit.form'), 'blokmanager', 1);
	$ttvars['vars']['token'] = htmlspecialchars((string) genUToken('admin.extra-config'), ENT_QUOTES, 'UTF-8');
	
	$ttvars['vars']['category_list'] = '';
	$ttvars['vars']['category_list'] .= 'subsubel = document.createElement("option");';
	$ttvars['vars']['category_list'] .= 'subsubel.setAttribute("value", "0");';
	$ttvars['vars']['category_list'] .= 'subsubel.appendChild(document.createTextNode("'.$lang['blokmanager:all'].'"));';
	$ttvars['vars']['category_list'] .= 'subel.appendChild(subsubel);';
	$t_category_list = array(0 => $lang['blokmanager:all']);
	foreach ($mysql->select('select `id`, `name` from '.prefix.'_category') as $row)
	{
		$t_category_list[$row['id']] = $row['name'];
		$ttvars['vars']['category_list'] .= 'subsubel = document.createElement("option");';
		$ttvars['vars']['category_list'] .= 'subsubel.setAttribute("value", "'.$row['id'].'");';
		$ttvars['vars']['category_list'] .= 'subsubel.appendChild(document.createTextNode('.json_encode($row['name'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT).'));';
		$ttvars['vars']['category_list'] .= 'subel.appendChild(subsubel);';
	}

	$ttvars['vars']['static_list'] = '';
	$ttvars['vars']['static_list'] .= 'subsubel = document.createElement("option");';
	$ttvars['vars']['static_list'] .= 'subsubel.setAttribute("value", "0");';
	$ttvars['vars']['static_list'] .= 'subsubel.appendChild(document.createTextNode("'.$lang['blokmanager:all'].'"));';
	$ttvars['vars']['static_list'] .= 'subel.appendChild(subsubel);';
	$t_static_list = array(0 => $lang['blokmanager:all']);
	foreach ($mysql->select('select `id`, `title` from '.prefix.'_static') as $row)
	{
		$t_static_list[$row['id']] = $row['title'];
		$ttvars['vars']['static_list'] .= 'subsubel = document.createElement("option");';
		$ttvars['vars']['static_list'] .= 'subsubel.setAttribute("value", "'.$row['id'].'");';
		$ttvars['vars']['static_list'] .= 'subsubel.appendChild(document.createTextNode('.json_encode($row['title'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT).'));';
		$ttvars['vars']['static_list'] .= 'subel.appendChild(subsubel);';
	}	
	$ttvars['vars']['locationlist']=$locationlist;
	$ttvars['vars']['recursiv'] = '';
	$ttvars['vars']['recursiv'] .= 'catsubsubel = document.createElement("option");';
	$ttvars['vars']['recursiv'] .= 'catsubsubel.setAttribute("value", "0");';
	$ttvars['vars']['recursiv'] .= 'catsubsubel.appendChild(document.createTextNode(' . json_encode(blokmanager_lang('category_only'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . '));';
	$ttvars['vars']['recursiv'] .= 'catsubel.appendChild(catsubsubel);';
	$ttvars['vars']['recursiv'] .= 'catsubsubel = document.createElement("option");';
	$ttvars['vars']['recursiv'] .= 'catsubsubel.setAttribute("value", "1");';
	$ttvars['vars']['recursiv'] .= 'catsubsubel.appendChild(document.createTextNode(' . json_encode(blokmanager_lang('category_recursive'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . '));';
	$ttvars['vars']['recursiv'] .= 'catsubel.appendChild(catsubsubel);';
	if ($id)
	{
		$ttvars['vars']['id'] = htmlspecialchars((string) $id, ENT_QUOTES, 'UTF-8');
		$ttvars['vars']['name'] = $name;
		$ttvars['vars']['description'] = htmlspecialchars((string) $var['description'], ENT_QUOTES, 'UTF-8');
		$ttvars['vars']['start_view'] = $var['start_view']?date('Y.m.d H:i', $var['start_view']):'';
		$ttvars['vars']['end_view'] = $var['end_view']?date('Y.m.d H:i', $var['end_view']):'';
		$ttvars['vars']['location_list'] = '';
		foreach((array) ($var['location'] ?? []) as $k => $v)
		{
			$ttvars['vars']['location_list'] .= '<tr><td>'.($k).': </td><td align="left">';
			$ttvars['vars']['location_list'] .= blokmanager_dropdown(array(0 => $lang['blokmanager:around'], 1 => $lang['blokmanager:main'], 2 => $lang['blokmanager:not_main'], 3 => $lang['blokmanager:category'], 4 => $lang['blokmanager:static']), 'location['.($k).'][mode]" onchange="AddSubBlok(this, '.($k).');', $v['mode'], true);
			if ($v['mode'] == 3) $ttvars['vars']['location_list'] .= blokmanager_dropdown(array(0 => blokmanager_lang('category_only'), 1 => blokmanager_lang('category_recursive')),'location['.($k).'][recursiv]',$v['recursiv'], true);
			if ($v['mode'] == 3) $ttvars['vars']['location_list'] .= blokmanager_dropdown($t_category_list, 'location['.($k).'][id]', $v['id'], true);
			if ($v['mode'] == 4) $ttvars['vars']['location_list'] .= blokmanager_dropdown($t_static_list, 'location['.($k).'][id]', $v['id'], true);
			$ttvars['vars']['location_list'] .= blokmanager_dropdown(array(0 => $lang['blokmanager:view'], 1 => $lang['blokmanager:not_view']), 'location['.($k).'][view]', $v['view'], true);
			$ttvars['vars']['location_list'] .= '</td></tr>';
		}
		$ttvars['vars']['blokcode'] = '';
		$ttvars['vars']['outerblok'] = '';
		foreach ($mysql->select('select `blokcode`,`outerblok` from '.prefix.'_blokmanager where `id`='.db_squote($id).' limit 1') as $row)
		{
			 $ttvars['vars']['outerblok'] = $row['outerblok'];
			 $ttvars['vars']['blokcode'] = htmlspecialchars($row['blokcode']);
			 if ($var['type']==4){$ttvars['vars']['blokchangecode'] = htmlspecialchars($row['blokcode'], ENT_QUOTES, 'UTF-8');}
		 }
	}
	$ttvars['vars']['outerblok'] = !empty($ttvars['vars']['outerblok']) ? htmlspecialchars($ttvars['vars']['outerblok'], ENT_QUOTES, 'UTF-8') : htmlspecialchars($defs['defblokouter'] ?? '<h2>[blokname]</h2><p>[blokcode]</p>', ENT_QUOTES, 'UTF-8');
	$ttvars['vars']['type_list'] = '<option value="0">'.$lang['blokmanager:html'].'</option><option value="1">'.$lang['blokmanager:php'].'</option><option value="2">'.$lang['blokmanager:text'].'</option><option value="3">'.$lang['blokmanager:menu'].'</option><option value="4">'.$lang['blokmanager:datarotate'].'</option>';
	 $ttvars['vars']['type']=($id)?$var['type']:0;
	 $ttvars['vars']['menu_list'] ='';
	$menuarray = pluginGetVariable('blokmanager', 'menudata'); 
	if (empty($menuarray))	 
	{
		$ttvars['vars']['menu_list'] ='<option>'.$lang['blokmanager:nomenu'].'</option>';
	} else
	{
		foreach($menuarray as $menu=>$param)
		{
			$ttvars['vars']['menu_list'].='<option value="'.htmlspecialchars((string) $menu, ENT_QUOTES, 'UTF-8').'" '.(($var['menuid'] ?? '') == $menu ? 'selected':'').'>'.htmlspecialchars((string) $param['menuname'], ENT_QUOTES, 'UTF-8').'</option>';
		}
	}
	$ttvars['vars']['permlist'] = blokmanager_dropdown(array(0 => $lang['blokmanager:perm_full'], 1 => $lang['blokmanager:perm_nodelete'], 2 => $lang['blokmanager:perm_noeditcont'], 3 => $lang['blokmanager:perm_noanychange']),'perms' , $var['perms']);
	$ttvars['vars']['menuid']=(($id)&&($var['type']==3))?$var['menuid']:0;
	$ttvars['vars']['state_list'] = blokmanager_dropdown(array(0 => $lang['blokmanager:label_off'], 1 => $lang['blokmanager:label_on'], 2 => $lang['blokmanager:label_sched']), 'state', $id?$var['state']:0);
	$ttvars['vars']['period']=$var['period'];
	$ttvars['vars']['start_viewperiod'] = !empty($var['start_viewperiod'])?date('Y.m.d H:i', $var['start_viewperiod']):'';
	$ttvars['regx']['/\[editcontent\](.*?)\[\/editcontent\]/si'] = ($userROW['status']==1||!$id||$var['perms']<2)?'$1':'';
	$ttvars['regx']['/\[add\](.*?)\[\/add\]/si'] = $id?'':'$1';
	$ttvars['regx']['/\[edit\](.*?)\[\/edit\]/si'] = $id?'$1':'';
	$ttvars['regx']['/\[outerblok\](.*?)\[\/outerblok\]/si'] = ($userROW['status']==1)?'$1':'';
	$tpl->template('conf.add_edit.form', $tpath['conf.add_edit.form']);
	$tpl->vars('conf.add_edit.form', $ttvars);
	$tvars['vars']['entries'] = $tpl->show('conf.add_edit.form');
	
	$tvars['vars']['action'] = $id?$lang['blokmanager:button_edit']:$lang['blokmanager:button_add'];
	blokmanager_main_vars($tvars, $id ? 'list' : 'add');
	
	$tpl->template('conf.main', $tpath['conf.main']);
	$tpl->vars('conf.main', $tvars);
	print $tpl->show('conf.main');
}
}
function menuadd_submit()
{
	global $mysql, $parse, $lang;
	$id = $_POST['id'] ?? '';
	$menuarray = (array) pluginGetVariable('blokmanager', 'menudata');
	$isEdit = ($_REQUEST['action'] ?? '') === 'menuedit_submit';
	if (!is_string($id) || !preg_match('/\A[a-zA-Z0-9]{2,5}\z/D', $id) ||
		($isEdit ? !isset($menuarray[$id]) : isset($menuarray[$id]))) {
		msgSticker($lang['blokmanager:msge_errid'], 'error');
		menushowlist();
		return;
	}
	$menuarray[$id]['menuname'] = secure_html($_REQUEST['menuname']);
	$menuarray[$id]['menulevel'] = max(0, intval($_REQUEST['menulevel']));
	$menuarray[$id]['levelmark'] = (string) ($_REQUEST['levelmark'] ?? '');
	$defs = (array) pluginGetVariable('blokmanager', 'deftemplates');
	$menuarray[$id]['menutemplate'] = !empty($_REQUEST['menutemplate']) ? $_REQUEST['menutemplate'] : ($defs['defmenurow'] ?? '<li>[caticon][mark]<a href="[caturl]">[catname]</a></li>');
	$menuarray[$id]['menucatids'] = implode('|', array_map('intval', (array) ($_REQUEST['menucatids'] ?? [])));
	pluginSetVariable('blokmanager', 'menudata', $menuarray);
	if (!pluginsSaveConfig()) {
		msgSticker(blokmanager_lang('menu_save_failed'), 'error');
		menushowlist();
		return;
	}
	clear_cash();
	msgSticker(blokmanager_lang('menu_saved'), 'info');
	menushowlist();
}
function add_submit()
{
	global $mysql, $parse, $lang,$userROW;
	$id = (int) ($_POST['id'] ?? 0);
	$isEdit = ($_REQUEST['action'] ?? '') === 'edit_submit';
	$var = (array) pluginGetVariable('blokmanager', 'data');
	$old = $isEdit ? blokmanager_find_block($var, $id) : null;
	$positions = (array) pluginGetVariable('blokmanager', 'locationlist');
	$name = $_POST['name'] ?? '';
	$type = filter_var($_POST['type'] ?? null, FILTER_VALIDATE_INT);
	$state = filter_var($_POST['state'] ?? null, FILTER_VALIDATE_INT);
	$period = filter_var(($_POST['period'] ?? '') === '' ? '0' : $_POST['period'], FILTER_VALIDATE_INT);
	$dates = [];
	foreach (['start_view', 'end_view', 'start_viewperiod'] as $field) {
		$value = trim((string) ($_POST[$field] ?? ''));
		$dates[$field] = blokmanager_timestamp($value);
		if ($value !== '' && $dates[$field] === null) {
			msgSticker(blokmanager_lang('invalid_date') . ': ' . $field, 'error');
			add();
			return;
		}
	}
	if (!is_string($name) || !array_key_exists($name, $positions) || !in_array($type, [0, 1, 2, 3, 4], true) ||
		!in_array($state, [0, 1, 2], true) || $period === false || $period < 0 || $period > intdiv(PHP_INT_MAX, 60) ||
		($dates['start_view'] && $dates['end_view'] && $dates['end_view'] <= $dates['start_view']) ||
		($isEdit && !$old) || (!$isEdit && $id !== 0)) {
		msgSticker(blokmanager_lang('invalid_block_settings'), 'error');
		add();
		return;
	}
	$admin = ($userROW['status'] ?? 0) == 1;
	$canEditContent = !$isEdit || $admin || (int) ($old[1]['perms'] ?? 0) < 2;
	if (!$admin && $canEditContent && ($type === 1 || ($old && (int) $old[1]['type'] === 1))) {
		http_response_code(403);
		msgSticker(blokmanager_lang('php_admin_only'), 'error');
		return;
	}
	$location = [];
	foreach ((array) ($_POST['location'] ?? []) as $rule) {
		if (!is_array($rule) || !in_array((int) ($rule['mode'] ?? -1), [0, 1, 2, 3, 4], true) ||
			!in_array((int) ($rule['view'] ?? -1), [0, 1], true)) {
			msgSticker(blokmanager_lang('invalid_location'), 'error');
			return;
		}
		$location[] = ['mode' => (int) $rule['mode'], 'view' => (int) $rule['view'],
			'id' => max(0, (int) ($rule['id'] ?? 0)), 'recursiv' => !empty($rule['recursiv']) ? 1 : 0];
	}
	$defs = (array) pluginGetVariable('blokmanager', 'deftemplates');
	$code = (string) ($type === 3 ? ($_POST['menulist'] ?? '') : ($type === 4 ? ($_POST['blokchangecode'] ?? '') : ($_POST['blokcode'] ?? '')));
	$outer = (string) ($_POST['outerblok'] ?? ($defs['defblokouter'] ?? '<h2>[blokname]</h2><p>[blokcode]</p>'));
	if ($canEditContent && $type === 3 && !isset(((array) pluginGetVariable('blokmanager', 'menudata'))[$code])) {
		msgSticker(blokmanager_lang('select_existing_menu'), 'error');
		return;
	}
	if (!$isEdit) {
		$result = $mysql->query('INSERT INTO ' . prefix . '_blokmanager (`blokcode`, `outerblok`) VALUES (' . db_squote($code) . ', ' . db_squote($outer) . ')');
		$id = (int) $mysql->lastid();
	} else {
		$sql = $canEditContent ? '`blokcode`=' . db_squote($code) : '';
		if ($admin) {
			$sql .= ($sql !== '' ? ', ' : '') . '`outerblok`=' . db_squote($outer);
		}
		$result = $sql === '' ? [] : $mysql->query('UPDATE ' . prefix . '_blokmanager SET ' . $sql . ' WHERE `id`=' . db_squote($id));
	}
	if ($result === false || $result === null || $id <= 0) {
		msgSticker(blokmanager_lang('block_content_save_failed'), 'error');
		return;
	}
	$record = $old ? $old[1] : [];
	if ($canEditContent) {
		$record['type'] = $type;
		$record['menuid'] = $type === 3 ? $code : 0;
	}
	$record['description'] = trim(secure_html(convert((string) ($_POST['description'] ?? ''))));
	$record['state'] = $state;
	$record['start_view'] = $dates['start_view'];
	$record['end_view'] = $dates['end_view'];
	$record['start_viewperiod'] = $dates['start_viewperiod'] ?? ($old[1]['start_viewperiod'] ?? time());
	$record['period'] = $period;
	$record['location'] = $location;
	$record['perms'] = $admin ? max(0, min(3, (int) ($_POST['perms'] ?? 0))) : (int) ($record['perms'] ?? 0);
	if ($old && $old[0] !== $name) {
		unset($var[$old[0]][$id]);
		if (!$var[$old[0]]) unset($var[$old[0]]);
	}
	$var[$name][$id] = $record;
	pluginSetVariable('blokmanager', 'data', $var);
	if (!pluginsSaveConfig()) {
		msgSticker(blokmanager_lang('block_settings_save_failed'), 'error');
		return;
	}
	clear_cash();
	msgSticker(blokmanager_lang('block_saved'), 'info');
	showlist();
}

function move($action)
{
	$id = intval($_REQUEST['id']);
	$var = pluginGetVariable('blokmanager', 'data');
	
	$keys = array_keys($var);
	$values = array_values($var);
	$count = count($keys);
	$if_break = false;
	
	for ($i = 0; $i < $count; $i++)
	{
		$sub_keys = array_keys($var[$keys[$i]]);
		$sub_values = array_values($var[$keys[$i]]);
		$sub_count = count($sub_keys);
		for ($j = 0; $j < $sub_count; $j++)
		{
			if ($id == $sub_keys[$j])
			{
				$if_break = true;
				if ($action == 'up')
				{
					if ($j == 0 && $i != 0)
					{
						array_splice($keys, $i - 1, 2, array($keys[$i], $keys[$i - 1]));
						array_splice($values, $i - 1, 2, array($values[$i], $values[$i - 1]));
						$var = array_combine($keys, $values);
						break;
					}
					else if ($j != 0)
					{
						array_splice($sub_keys, $j - 1, 2, array($sub_keys[$j], $sub_keys[$j - 1]));
						array_splice($sub_values, $j - 1, 2, array($sub_values[$j], $sub_values[$j - 1]));
						$var[$keys[$i]] = array_combine($sub_keys, $sub_values);
						break;
					}
				}
				else if ($action == 'down')
				{
					if ($j == $sub_count - 1 && $i != $count - 1)
					{
						array_splice($keys, $i, 2, array($keys[$i + 1], $keys[$i]));
						array_splice($values, $i, 2, array($values[$i + 1], $values[$i]));
						$var = array_combine($keys, $values);
						break;
					}
					else if ($j != $sub_count - 1)
					{
						array_splice($sub_keys, $j, 2, array($sub_keys[$j + 1], $sub_keys[$j]));
						array_splice($sub_values, $j, 2, array($sub_values[$j + 1], $sub_values[$j]));
						$var[$keys[$i]] = array_combine($sub_keys, $sub_values);
						break;
					}
				}
			}
		}
		if ($if_break)
			break;
	}
	pluginSetVariable('blokmanager', 'data', $var);
	if (!pluginsSaveConfig()) {
		msgSticker(blokmanager_lang('block_order_save_failed'), 'error');
		return;
	}
	msgSticker(blokmanager_lang('block_order_saved'), 'info');
	showlist();
}

function blokmanager_timestamp($date)
{
	if ($date === '') return null;
	if (!preg_match('/\A(\d{4})\.(\d{2})\.(\d{2})(?:\s+(\d{2}):(\d{2}))?\z/D', $date, $m)) return null;
	$hour = isset($m[4]) ? (int) $m[4] : 0;
	$minute = isset($m[5]) ? (int) $m[5] : 0;
	if (!checkdate((int) $m[2], (int) $m[3], (int) $m[1]) || $hour > 23 || $minute > 59) return null;
	return mktime($hour, $minute, 0, (int) $m[2], (int) $m[3], (int) $m[1]);
}

function delete()
{
	global $mysql, $lang,$userROW;

	$id = intval($_REQUEST['id']);
	$var = pluginGetVariable('blokmanager', 'data');
	$if_brek = false;
	$name = '';
	$title = '';
	foreach ($var as $k => $v)
	{
		foreach ($v as $kk => $vv)
		{
			if ($id == $kk)
			{
				$title = $vv['description'];
				$name = $k;
				$if_brek = true;
				break;
			}
		}
		if ($if_brek)
			break;
	}
	if ($var[$name][$id]['perms']<1 || $userROW['status']==1)
	{
		$result = $mysql->query('delete from '.prefix.'_blokmanager where `id`='.db_squote($id));
		if ($result === false || $result === null) {
			msgSticker(blokmanager_lang('block_delete_failed'), 'error');
			return;
		}
		unset($var[$name][$id]);
		if (!count($var[$name])) unset($var[$name]);
		pluginSetVariable('blokmanager', 'data', $var);
		if (!pluginsSaveConfig()) {
			msgSticker(blokmanager_lang('block_deleted_settings_failed'), 'error');
			return;
		}
		msgSticker(blokmanager_lang('block_deleted'), 'info');
		clear_cash();
	}
	else
	{
		msg(array("type" => "error", "text" => $lang['blokmanager:nopermdelete']));
			$error = 1;
	}
	showlist();
}
function menudelete()
{
	global $mysql, $lang;

	$id = $_REQUEST['id'];
	$menuarray = pluginGetVariable('blokmanager', 'menudata');
	$title ='';
	foreach ($menuarray as $menu => $param)
	{
			if ($id == $menu)
			{
				$title = $param['menuname'];
					break;
			}
	}
	unset($menuarray[$id]);
	pluginSetVariable('blokmanager', 'menudata', $menuarray);
	if (!pluginsSaveConfig()) {
		msgSticker(blokmanager_lang('menu_delete_failed'), 'error');
		return;
	}
	msgSticker(blokmanager_lang('menu_deleted'), 'info');
	clear_cash();
	menushowlist();
}


function save_bloklocation()
{
	global $userROW,$parse,$lang;
	if ($userROW['status']==1)
	{
		if ($_REQUEST['blocation'])
		{
			$opts = $_REQUEST['blocation'];
			$locationlist = array();
			foreach (explode("\n", $opts) as $line) {
				$line = trim($line);
				if (preg_match('/^(.+?) *\=\> *(.+?)$/', $line, $match)) {
					$match[1]=$parse->translit(trim(secure_html(convert($match[1]))));
					$match[2]=trim(secure_html($match[2]));
					$locationlist[$match[1]] = $match[2];
				} 
			}
			if(empty($locationlist))
			{
				msg(array("type" => "error", "text" => $lang['blokmanager:msge_errlocation']));
				main();
				return;
			}
			pluginSetVariable('blokmanager', 'locationlist', $locationlist);
			if (pluginsSaveConfig()) {
				clear_cash();
				msgSticker(blokmanager_lang('settings_saved'), 'info');
			} else {
				msgSticker(blokmanager_lang('settings_save_failed'), 'error');
			}
		}
		else
		{
			msg(array("type" => "error", "text" => $lang['blokmanager:msge_errlocation']));
			$error = 1;
		}
	}
	main();
}
function save_deftemplates()
{
	global $userROW,$parse;
	if ($userROW['status']==1)
	{
		if (($_REQUEST['defmenurow'])||($_REQUEST['defblokouter']))
		{
			$defs=array();
			$defs['defmenurow']=($_REQUEST['defmenurow'])?$_REQUEST['defmenurow']:'<li>[caticon][mark]<a href="[caturl]">[catname]</a></li>';
			$defs['defblokouter']=($_REQUEST['defblokouter'])?$_REQUEST['defblokouter']:'<h2>[blokname]</h2><p>[blokcode]</p>';
			pluginSetVariable('blokmanager', 'deftemplates', $defs);
			if (pluginsSaveConfig()) {
				clear_cash();
				msgSticker(blokmanager_lang('templates_saved'), 'info');
			} else {
				msgSticker(blokmanager_lang('templates_save_failed'), 'error');
			}
		}

	}
	main();
}
function blokonoff()
{
	$id = intval($_REQUEST['id']);
	$var = pluginGetVariable('blokmanager', 'data');
	$t_time = time();
	$if_brek = false;
	foreach ($var as $k => $v)
	{
		foreach ($v as $kk => $vv)
		{
			if ($id == $kk)
			{
				$name = $k;
				$if_brek = true;
				break;
			}
		}
		if ($if_brek)
			break;
	}
	switch ($var[$name][$id]['state'])
				{
					case 0:$var[$name][$id]['state']=1;break;
					case 1:$var[$name][$id]['state']=0;break;
					case 2:{
						if (($var[$name][$id]['start_view'] && $var[$name][$id]['start_view'] > $t_time)||($var[$name][$id]['end_view'] && $var[$name][$id]['end_view'] <= $t_time))
						{
							$var[$name][$id]['start_view']='';
							$var[$name][$id]['end_view']='';
							$var[$name][$id]['state']=1;							
						}
						else
						{
							$var[$name][$id]['start_view']='';
							$var[$name][$id]['end_view']='';
							$var[$name][$id]['state']=0;		
						}
						break;
					}				
				}
	pluginSetVariable('blokmanager', 'data', $var);
	if (!pluginsSaveConfig()) {
		msgSticker(blokmanager_lang('block_state_save_failed'), 'error');
		return;
	}
	clear_cash();
	msgSticker(blokmanager_lang('block_state_saved'), 'info');
	showlist();
}

function menucopy()
{
	global $lang;

	$id = $_REQUEST['id'];
 	$menuarray = pluginGetVariable('blokmanager', 'menudata');
	$title ='';
		$newname=sprintf("%04u",rand(1,9999));
	$exname=array();
foreach ($menuarray as $menu => $param)
	{
			if ($id == $menu)
			{
				$title = $param['menuname'];
			}
			$exname[]=$menu;
	}
	if ($title=='')
	{
		msg(array("type" => "error", "text" => $lang['blokmanager:mcopy_errnoid']));
		return 1;
	}
	else
	{
		if (in_array($newname,$exname)) 
		{
			$try = 0;
			do {
				$newname = sprintf("%04u",rand(1,9999));
				$try++;
			} while (($try < 100) && (in_array($newname,$exname)));
					if ($try == 100) {
				// Can't create RAND name - all values are occupied
				msg(array("type" => "error", "text" => $lang['blokmanager:mcopy_errnewid']));
				return 1;
			}

		}
	$menuarray[$newname]=$menuarray[$id];
	$menuarray[$newname]['menuname']=$menuarray[$newname]['menuname'].$lang['blokmanager:copyl'];
 	pluginSetVariable('blokmanager', 'menudata', $menuarray);
 	if (!pluginsSaveConfig()) {
		msgSticker(blokmanager_lang('menu_copy_failed'), 'error');
		return;
	}
	msgSticker(blokmanager_lang('menu_copied'), 'info');
	menushowlist();
	}
		clear_cash(); 
}
function blokcopy()
{
	global $lang, $mysql;
	$id = intval($_REQUEST['id']);
	$var = pluginGetVariable('blokmanager', 'data');
	$name='';
	$if_brek = false;
	foreach ($var as $k => $v)
	{
		foreach ($v as $kk => $vv)
		{
			if ($id == $kk)
			{
				$name = $k;
				$if_brek = true;
				break;
			}
		}
		if ($if_brek)
			break;
	}
	if ($name=='')
	{
		msg(array("type" => "error", "text" => $lang['blokmanager:bcopy_errnoid']));
				return;
	}
	else
	{
		$row=$mysql->record("select `blokcode`,`outerblok` from ".prefix."_blokmanager where `id`=".db_squote($id)."");
		if (!is_array($row)) {
			msgSticker(blokmanager_lang('block_content_not_found'), 'error');
			return;
		}
		$result = $mysql->query("insert into ".prefix."_blokmanager (`blokcode`,`outerblok`) values (".db_squote($row['blokcode']).",".db_squote($row['outerblok']).")");
		$newid=intval($mysql->lastid());
		if ($result === false || $result === null || !$newid) {
			msgSticker(blokmanager_lang('block_copy_failed'), 'error');
			return;
		}
		$var[$name][$newid]=$var[$name][$id];
		$var[$name][$newid]['description']=$var[$name][$newid]['description'].$lang['blokmanager:copyl'];
		$var[$name][$newid]['state']=0;
			pluginSetVariable('blokmanager', 'data', $var);
	if (!pluginsSaveConfig()) {
		msgSticker(blokmanager_lang('block_copy_settings_failed'), 'error');
		return;
	}
	msgSticker(blokmanager_lang('block_copied'), 'info');
	clear_cash();
	showlist();

	}
}
function clear_cash()
{
	if (($dir = get_plugcache_dir('blokmanager'))) {
		if ($handle = opendir($dir)) {
			while (false !== ($file = readdir($handle))) { 
				if ($file == "." || $file == "..")
					continue;
				unlink ($dir.$file);
			}
			closedir($handle); 
		}
	}
}
