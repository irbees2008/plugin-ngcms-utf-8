<?php

# protect against hack attempts
if (!defined('NGCMS')) die('Galaxy in danger');

require_once __DIR__ . '/photo.php';
require_once __DIR__ . '/templates.php';
require_once __DIR__ . '/history.php';

pluginsLoadConfig();

LoadPluginLang('boxers', 'config', '', '', ':');

function boxers_prepare_main(&$tvars)
{
    global $lang;

    $action = $_REQUEST['action'] ?? '';
    $tabs = array(
        'weights' => array('weights', 'addweight', 'addweight-save', 'editweight', 'editweight-save', 'delweight'),
        'organization' => array('organization', 'addorganization', 'addorganization-save', 'editorganization', 'editorganization-save', 'delorganization'),
        'ratings' => array('ratings', 'ratings-save', 'history-ratings-save', 'history-ratings-delete', 'history-ratings-migrate'),
        'config' => array('config', 'config-save'),
    );
    $activeTab = 'boxers';
    foreach ($tabs as $tab => $actions) {
        if (in_array($action, $actions, true)) {
            $activeTab = $tab;
            break;
        }
    }

    $tvars['vars']['lang'] = $lang;
    $tvars['vars']['active_tab'] = $activeTab;
    $tvars['vars']['documentation_button'] = '';
    $tvars['vars']['documentation_modal'] = '';
    if (function_exists('plugin_documentation_markup')) {
        list($tvars['vars']['documentation_button'], $tvars['vars']['documentation_modal']) = plugin_documentation_markup('boxers');
    }
}

function boxers_require_write_request()
{
    global $lang;

    $token = $_POST['token'] ?? null;
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
        || !is_string($token)
        || !hash_equals((string) genUToken('admin.extra-config'), $token)) {
        msgSticker($lang['boxers:invalid_admin_request'], 'error');
        return false;
    }

    return true;
}

$boxersWriteActions = array(
    'config-save', 'addboxer-save', 'editboxer-save', 'delboxer',
    'addweight-save', 'editweight-save', 'delweight',
    'addorganization-save', 'editorganization-save', 'delorganization',
    'ratings-save', 'history-ratings-save', 'history-ratings-delete', 'history-ratings-migrate',
    'addfight-save', 'delfight', 'editfight-save',
);
if (in_array($_REQUEST['action'] ?? '', $boxersWriteActions, true) && !boxers_require_write_request()) {
    return;
}

switch ($_REQUEST['action']) {
    case 'config':
        showConfig();
        break;
    case 'config-save':
        saveConfig();
        break;
    case 'boxers':
        showBoxersList();
        break;
    case 'weights':
        showWeightList();
        break;
    case 'editboxer':
        editBoxer();
        break;
    case 'addboxer':
        addBoxer();
        break;
    case 'editboxer-save':
        editBoxerSave();
        break;
    case 'addboxer-save':
        addBoxerSave();
        break;
    case 'delboxer':
        delBoxer();
        break;
    case 'addweight':
        addWeight();
        break;
    case 'addweight-save':
        addWeightSave();
        break;
    case 'editweight':
        editWeight();
        break;
    case 'editweight-save':
        editWeightSave();
        break;
    case 'delweight':
        delWeight();
        break;
    case 'organization':
        showOrganization();
        break;
    case 'addorganization':
        addOrganization();
        break;
    case 'addorganization-save':
        addOrganizationSave();
        break;
    case 'editorganization':
        editOrganization();
        break;
    case 'editorganization-save':
        editOrganizationSave();
        break;
    case 'delorganization':
        delOrganization();
        break;
    case 'ratings':
        showRatings();
        break;
    case 'ratings-save':
        saveRatings();
        break;
    case 'history-ratings-save':
        saveRatingsHistory();
        break;
    case 'history-ratings-delete':
        deleteRatingsHistory();
        break;
    case 'history-ratings-migrate':
        migrateRatingsHistory();
        break;
    case 'addfight-save':
        addFightSave();
        break;
    case 'delfight':
        delFight();
        break;
    case 'editfight':
        editFight();
        break;
    case 'editfight-save':
        editFightSave();
        break;

    default:
        showBoxersList();
}

function MakeWeightList($options, $name, $selected = "FALSE")
{
    $output = "<select name=\"" . $name . "\">";
    foreach ($options as $k)
        $output .= "<option value=\"" . $k['id'] . "\"" . (($selected == $k['id']) ? " selected=\"selected\"" : '') . ">" . $k['name'] . "</option>";
    $output .= "</select>";

    return $output;
}

function MakeOrgList($options, $name, $selected = "FALSE")
{
    $output = "<select size=1 name=\"" . $name . "\">";
    foreach ($options as $k)
        $output .= "<option value=\"" . $k['db_name'] . "\"" . (($selected == $k['db_name']) ? " selected=\"selected\"" : '') . ">" . $k['name'] . "</option>";
    $output .= "</select>";

    return $output;
}

function showConfig()
{

    global $tpl, $lang;

    $tpath = locatePluginTemplates(array('conf.main', 'conf.config'), 'boxers', 1);

    $ttvars['vars']['photos.url'] = htmlspecialchars(boxers_photo_path('url'), ENT_QUOTES, 'UTF-8');
    $ttvars['vars']['photos.dir'] = htmlspecialchars(boxers_photo_path('dir'), ENT_QUOTES, 'UTF-8');
    $ttvars['vars']['pagination'] = pluginGetVariable('boxers', 'pagination');
    $ttvars['vars']['cacheExpire']  = pluginGetVariable('boxers', 'cacheExpire');

    if (pluginGetVariable('boxers', 'localsource') == 0) {
        $ttvars['vars']['selected_localsource_0'] = 'selected';
        $ttvars['vars']['selected_localsource_1'] = '';
    } else {
        $ttvars['vars']['selected_localsource_0'] = '';
        $ttvars['vars']['selected_localsource_1'] = 'selected';
    }

    if (pluginGetVariable('boxers', 'cache') == 0) {
        $ttvars['vars']['selected_cache_0'] = 'selected';
        $ttvars['vars']['selected_cache_1'] = '';
    } else {
        $ttvars['vars']['selected_cache_0'] = '';
        $ttvars['vars']['selected_cache_1'] = 'selected';
    }

    $tpl->template('conf.config', $tpath['conf.config']);
    boxers_tpl_vars('conf.config', $ttvars);
    $tvars['vars']['entries'] = $tpl->show('conf.config');


    $tvars['vars']['action'] = $lang['boxers:button_list.config'];

    $tpl->template('conf.main', $tpath['conf.main']);
    boxers_prepare_main($tvars);
    boxers_tpl_vars('conf.main', $tvars);
    print $tpl->show('conf.main');
}

function saveConfig()
{
    if (!empty($_POST['photos_url']))
        pluginSetVariable('boxers', 'photos.url', $_POST['photos_url']);
    if (!empty($_POST['photos_dir']))
        pluginSetVariable('boxers', 'photos.dir', $_POST['photos_dir']);
    if (!empty($_POST['pagination']))
        pluginSetVariable('boxers', 'pagination', intval($_POST['pagination']));
    if (!empty($_POST['cacheExpire']))
        pluginSetVariable('boxers', 'cacheExpire', intval($_POST['cacheExpire']));

    pluginSetVariable('boxers', 'localsource', $_POST['localsource']);
    pluginSetVariable('boxers', 'cache', $_POST['cache']);

    pluginsSaveConfig();

    echo '<META HTTP-EQUIV="refresh" CONTENT="0;URL=' . admin_url . '/admin.php?mod=extra-config&amp;plugin=boxers&amp;action=config">';
}

function showBoxersList()
{

    global $tpl, $lang, $mysql;

    $tpath = locatePluginTemplates(array('conf.main', 'conf.list.boxers', 'conf.list.boxers.row'), 'boxers', 1);

    if ($_GET['weight'])
        $where = ' WHERE weight_class = ' . intval($_GET['weight']);
    else
        $where = '';

    # messages per page
    $msg_per_page = (int) pluginGetVariable('boxers', 'pagination');
    if ($msg_per_page < 1) $msg_per_page = 10;
    $page = 1;
    if (isset($_REQUEST['page'])) $page = intval($_REQUEST['page']);
    # range of messages
    $limit = 'LIMIT ' . ($page - 1) * $msg_per_page . ', ' . $msg_per_page;
    # count all boxers
    $countMsg = $mysql->result('SELECT COUNT(*) FROM ' . prefix . '_boxers' . $where);

    $boxers = $mysql->select('SELECT * FROM ' . prefix . '_boxers ' . $where . ' ORDER BY full_name ASC ' . $limit);

    if (!$boxers)
        msg(array('type' => 'info', 'info' => $lang['boxers:msgi_not.weight.boxers']));

    $list_row = '';

    foreach ($boxers as $row) {

        $pvars['vars']['id'] = $row['id'];
        $pvars['vars']['full_name'] = $row['full_name'];

        $tpl->template('conf.list.boxers.row', $tpath['conf.list.boxers.row']);
        boxers_tpl_vars('conf.list.boxers.row', $pvars);
        $list_row .= $tpl->show('conf.list.boxers.row');
    }

    $ttvars['vars']['entries'] = $list_row;

    $pages_count = ceil($countMsg / $msg_per_page);

    # generate pagination if count of pages > 1
    if ($pages_count > 1) {
        $lang['nextpage'] = 'далее »';
        $lang['prevpage'] = '« назад';
        $ttvars['vars']['pagination'] = generateAdminPagelist(array('current' => $page, 'count' => $pages_count, 'url' => admin_url . '/admin.php?mod=extra-config&amp;plugin=boxers&amp;action=boxers&page=%page%'));
    } else $ttvars['vars']['pagination'] = '';


    $tpl->template('conf.list.boxers', $tpath['conf.list.boxers']);
    boxers_tpl_vars('conf.list.boxers', $ttvars);
    $tvars['vars']['entries'] = $tpl->show('conf.list.boxers');


    $tvars['vars']['action'] = $lang['boxers:button_list.boxers'];

    $tpl->template('conf.main', $tpath['conf.main']);
    boxers_prepare_main($tvars);
    boxers_tpl_vars('conf.main', $tvars);
    print $tpl->show('conf.main');
}

function showWeightList()
{

    global $tpl, $lang, $mysql;

    $tpath = locatePluginTemplates(array('conf.main', 'conf.list.weights', 'conf.list.weights.row'), 'boxers', 1);

    $boxers = $mysql->select('SELECT * FROM ' . prefix . '_boxers_weight_class');

    $list_row = '';

    foreach ($boxers as $row) {

        $pvars['vars']['id'] = $row['id'];
        $pvars['vars']['name'] = $row['name'];

        $tpl->template('conf.list.weights.row', $tpath['conf.list.weights.row']);
        boxers_tpl_vars('conf.list.weights.row', $pvars);
        $list_row .= $tpl->show('conf.list.weights.row');
    }

    $ttvars['vars']['entries'] = $list_row;

    $tpl->template('conf.list.weights', $tpath['conf.list.weights']);
    boxers_tpl_vars('conf.list.weights', $ttvars);
    $tvars['vars']['entries'] = $tpl->show('conf.list.weights');


    $tvars['vars']['action'] = $lang['boxers:button_list.weights'];

    $tpl->template('conf.main', $tpath['conf.main']);
    boxers_prepare_main($tvars);
    boxers_tpl_vars('conf.main', $tvars);
    print $tpl->show('conf.main');
}

function editBoxer()
{
    global $mysql, $tpl, $lang;

    $id = isset($_REQUEST['id']) ? intval($_REQUEST['id']) : 0;

    $tpath = locatePluginTemplates(array('conf.main', 'conf.edit.boxers.form', 'conf.fights'), 'boxers', 1);

    $boxer = $mysql->record('SELECT * FROM ' . prefix . '_boxers WHERE `id` = ' . db_squote($id));

    if (!$boxer)
        echo '<META HTTP-EQUIV="refresh" CONTENT="0;URL=' . admin_url . '/admin.php?mod=extra-config&amp;plugin=boxers&amp;action=boxer">';

    # load weight classes
    $weight_list = $mysql->select('SELECT * FROM ' . prefix . '_boxers_weight_class', 1);

    # load countries with flags
    $flags = parse_ini_file(extras_dir . '/boxers/flags.ini');
    $flag_options = '<option value="">—</option>';
    foreach ($flags as $key => $value)
        $flag_options .= ' <option value="' . $key . '" ' . ($key == $boxer['country'] ? 'selected="selected"' : '') . ' title="/engine/plugins/boxers/flags/' . $value . '">' . $key . '</option>';

    # these fields use as {field_name}
    $profile = array(
        'id',
        'full_name',
        'biography',
        'birthday',
        'hometown',
        'knockouts',
        'photo',
        'translit_name',
        'wins',
        'defeats',
        'draws',
        'debut',
        'height',
        'reach',
        'stance',
        'boxrecid',
        'www',
        'nickname'
    );
    foreach ($profile as $row)
        $ttvars['vars'][$row] = $boxer[$row];

    $ttvars['vars']['flags'] = $flag_options;
    $ttvars['vars']['weight_list'] = MakeWeightList($weight_list, 'weight_list', $boxer['weight_class']);

    # load organizations
    $orgs = array();
    $orgs = boxers_get_organizations();

    $extra_position =     array('—' => '—', '-6' => 'Чемпіон', '-5' => 'СуперЧемпіон', '-4' => 'Объединенный Чемпіон', '-3' => 'Регулярный Чемпіон', '-2' => 'Временный Чемпіон', '-1' => 'Официальный претендент');

    # generate ratings fields
    foreach ($orgs as $row)
        $ttvars['vars']['ratings'] .= '<tr>
<td width="50%" class="contentEntry1">' . $row['name'] . '</td>
<td width="50%" class="contentEntry2"><input type="text" size="80" style="width:400px;" name="rating_' . $row['db_name'] . '" value="' . $boxer['rating_' . $row['db_name']] . '" /></td>
</tr>
<tr>
<td width="50%" class="contentEntry1">' . $lang['boxers:extra_position'] . '</td>
<td width="50%" class="contentEntry2">
' . MakeDropDown($extra_position, 'extra_position_' . $row['db_name'], $boxer['rating_' . $row['db_name']]) . '</td>
</tr>';

    $fights = $mysql->select('SELECT f.*, b.translit_name, b.full_name FROM ' . prefix . '_boxers_fights f LEFT JOIN ' . prefix . '_boxers b ON f.id_with = b.id WHERE id_who = ' . $id . ' ORDER BY date DESC', 1);

    if ($fights) {
        $tpl->template('conf.fights', $tpath['conf.fights']);
    }

    $ttvars['vars']['fights'] = '';
    $i = count($fights);

    foreach ($fights as $fight) {
        $tvars['vars']['number'] = $i--;
        $tvars['vars']['date'] = $fight['date'];
        $tvars['vars']['boxer_link'] = generatePluginLink('boxers', 'profile', array('name' => $fight['translit_name']), array(), false, true);
        $tvars['vars']['boxer_name'] = $fight['full_name'];
        $tvars['vars']['news'] = $fight['news'] ? '<a target="_blank" href="' . $fight['news'] . '">Детальніше</a>' : '';
        $tvars['vars']['del_link'] = boxers_fight_delete_form($fight['id_who'], $fight['id_with'], $fight['date']);
        $tvars['vars']['edit_link'] = '/engine/admin.php?mod=extra-config&amp;plugin=boxers&amp;action=editfight&amp;id_who=' . $fight['id_who'] . '&amp;id_with=' . $fight['id_with'] . '&amp;date=' . $fight['date'];
        $tvars['vars']['photo'] = $fight['photo'] ? '<a target="_blank" href="' . $fight['photo'] . '">Фото</a>' : '';
        $tvars['vars']['video'] = $fight['video'] ? '<a target="_blank" href="' . $fight['video'] . '">Відео</a>' : '';
        boxers_tpl_vars('conf.fights', $tvars);
        $ttvars['vars']['fights'] .= $tpl->show('conf.fights');
    }

    unset($tvars);

    $tpl->template('conf.edit.boxers.form', $tpath['conf.edit.boxers.form']);
    boxers_tpl_vars('conf.edit.boxers.form', $ttvars);
    $tvars['vars']['entries'] = $tpl->show('conf.edit.boxers.form');

    $tvars['vars']['action'] = $lang['boxers:button_edit'];

    $tpl->template('conf.main', $tpath['conf.main']);
    boxers_prepare_main($tvars);
    boxers_tpl_vars('conf.main', $tvars);
    print $tpl->show('conf.main');
}

function boxers_profile_dates()
{
    global $lang;

    $dates = array();
    foreach (array('birthday', 'debut') as $field) {
        $value = $_POST[$field] ?? '';
        if (!is_string($value)) {
            msgSticker($lang['boxers:invalid_profile_date'], 'error');
            return false;
        }
        $value = trim($value);
        if ($value === '') {
            $dates[$field] = 'NULL';
            continue;
        }
        $date = DateTime::createFromFormat('!Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value || (int) $date->format('Y') < 1000) {
            msgSticker($lang['boxers:invalid_profile_date'], 'error');
            return false;
        }
        $dates[$field] = db_squote($value);
    }

    return $dates;
}

function editBoxerSave()
{

    global $mysql, $parse, $lang;

    if (empty($_POST['full_name'])) {
        msg(array('type' => 'info', 'info' => $lang['boxers:msgi_not.boxer.name']));
        return;
    }

    $dates = boxers_profile_dates();
    if ($dates === false) {
        return;
    }

    $full_name = secure_html($_POST['full_name']);

    $orgs = boxers_get_organizations();

    $db_column = array('full_name', 'weight_class', 'birthday', 'country', 'translit_name', 'wins', 'defeats', 'draws', 'height', 'reach', 'stance', 'boxrecid', 'www', 'nickname', 'debut', 'biography', 'hometown', 'knockouts');
    $db_value  = array(
        db_squote($full_name),
        intval($_POST['weight_list']),
        $dates['birthday'],
        ($_POST['flags'] != '—' ? db_squote($_POST['flags']) : 'NULL'),
        ($_POST['translit_name'] ? db_squote($_POST['translit_name']) : db_squote($parse->translit($full_name))),
        intval($_POST['wins']),
        intval($_POST['defeats']),
        intval($_POST['draws']),
        intval($_POST['height']),
        intval($_POST['reach']),
        db_squote($_POST['stance']),
        intval($_POST['boxrecid']),
        db_squote($_POST['www']),
        db_squote($_POST['nickname']),
        $dates['debut'],
        db_squote($_POST['biography']),
        db_squote($_POST['hometown']),
        intval($_POST['knockouts'])
    );

    foreach ($orgs as $row) {
        $column = 'rating_' . $row['db_name'];
        $extra = 'extra_position_' . $row['db_name'];

        if (isset($_POST[$column])) {
            array_push($db_column, $column);
            if ($_POST[$extra] != '—')
                array_push($db_value, intval($_POST[$extra]));
            elseif ($_POST[$column])
                array_push($db_value, intval($_POST[$column]));
            else
                array_push($db_value, 'NULL');
        }
    }

    $photo = boxers_uploaded_photo();
    if ($photo === false) {
        return;
    }
    array_push($db_column, 'photo');
    array_push($db_value, db_squote($photo));

    $setter = array();
    $count = count($db_column);
    for ($i = 0; $i < $count; $i++)
        array_push($setter, $db_column[$i] . ' = ' . $db_value[$i]);

    $result = $mysql->query('UPDATE ' . prefix . '_boxers SET
							' . implode(',', $setter) . '
							WHERE `id` = ' . intval($_POST['id']));

    if ($result === null || $result === false) {
        msgSticker($lang['boxers:profile_save_failed'], 'error');
        return;
    }

    echo '<META HTTP-EQUIV="refresh" CONTENT="0;URL=' . admin_url . '/admin.php?mod=extra-config&amp;plugin=boxers&amp;action=boxer">';
}

function addBoxer()
{
    global $mysql, $tpl, $lang;

    $tpath = locatePluginTemplates(array('conf.main', 'conf.add.boxers.form'), 'boxers', 1);

    $weight_list = $mysql->select('SELECT * FROM ' . prefix . '_boxers_weight_class', 1);
    $ttvars['vars']['weight_list'] = MakeWeightList($weight_list, 'weight_list');

    $flags = parse_ini_file(extras_dir . '/boxers/flags.ini');
    $flag_options = '<option value="">—</option>';
    foreach ($flags as $key => $value)
        $flag_options .= ' <option value="' . $key . '" title="/engine/plugins/boxers/flags/' . $value . '">' . $key . '</option>';

    $ttvars['vars']['flags'] = $flag_options;

    $orgs = array();
    $orgs = boxers_get_organizations();

    $extra_position =     array('—' => '—', '-6' => 'Чемпіон', '-5' => 'СуперЧемпіон', '-4' => 'Объединенный Чемпіон', '-3' => 'Регулярный Чемпіон', '-2' => 'Временный Чемпіон', '-1' => 'Официальный претендент');

    foreach ($orgs as $row)
        $ttvars['vars']['ratings'] .= '<tr>
<td width="50%" class="contentEntry1">' . $row['name'] . '</td>
<td width="50%" class="contentEntry2"><input type="text" size="80" style="width:400px;" name="rating_' . $row['db_name'] . '" value="' . $boxer['rating_' . $row['db_name']] . '" /></td>
</tr>
<tr>
<td width="50%" class="contentEntry1">' . $lang['boxers:extra_position'] . '</td>
<td width="50%" class="contentEntry2">
' . MakeDropDown($extra_position, 'extra_position_' . $row['db_name']) . '
</td>
</tr>';

    $tpl->template('conf.add.boxers.form', $tpath['conf.add.boxers.form']);
    boxers_tpl_vars('conf.add.boxers.form', $ttvars);
    $tvars['vars']['entries'] = $tpl->show('conf.add.boxers.form');

    $tvars['vars']['action'] = $lang['boxers:button_add'];

    $tpl->template('conf.main', $tpath['conf.main']);
    boxers_prepare_main($tvars);
    boxers_tpl_vars('conf.main', $tvars);
    print $tpl->show('conf.main');
}

function addBoxerSave()
{
    global $mysql, $parse, $lang;

    if (empty($_POST['full_name'])) {
        msg(array('type' => 'info', 'info' => $lang['boxers:msgi_not.boxer.name']));
        return;
    }

    $dates = boxers_profile_dates();
    if ($dates === false) {
        return;
    }

    $full_name = secure_html($_POST['full_name']);

    $orgs = boxers_get_organizations();

    $db_column = array('full_name', 'weight_class', 'birthday', 'country', 'translit_name', 'wins', 'defeats', 'draws', 'height', 'reach', 'stance', 'boxrecid', 'www', 'nickname', 'debut', 'biography', 'hometown', 'knockouts');
    $db_value  = array(
        db_squote($full_name),
        intval($_POST['weight_list']),
        $dates['birthday'],
        ($_POST['flags'] != '—' ? db_squote($_POST['flags']) : 'NULL'),
        ($_POST['translit_name'] ? db_squote($_POST['translit_name']) : db_squote($parse->translit($full_name))),
        intval($_POST['wins']),
        intval($_POST['defeats']),
        intval($_POST['draws']),
        intval($_POST['height']),
        intval($_POST['reach']),
        db_squote($_POST['stance']),
        intval($_POST['boxrecid']),
        db_squote($_POST['www']),
        db_squote($_POST['nickname']),
        $dates['debut'],
        db_squote($_POST['biography']),
        db_squote($_POST['hometown']),
        intval($_POST['knockouts'])
    );

    foreach ($orgs as $row) {
        $column = 'rating_' . $row['db_name'];
        $extra = 'extra_position_' . $row['db_name'];

        if (isset($_POST[$column])) {
            array_push($db_column, $column);
            if ($_POST[$extra] != '—')
                array_push($db_value, intval($_POST[$extra]));
            elseif ($_POST[$column])
                array_push($db_value, intval($_POST[$column]));
            else
                array_push($db_value, 'NULL');
        }
    }

    $photo = boxers_uploaded_photo();
    if ($photo === false) {
        return;
    }
    array_push($db_column, 'photo');
    array_push($db_value, db_squote($photo));

    $result = $mysql->query('INSERT INTO ' . prefix . '_boxers (' . implode(',', $db_column) . ') VALUES(' . implode(',', $db_value) . ')');
    if ($result === null || $result === false) {
        msgSticker($lang['boxers:profile_save_failed'], 'error');
        return;
    }

    showBoxersList();
}

function delBoxer()
{
    global $mysql, $lang;

    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1)));
    if ($id === false || $id === null) {
        msgSticker($lang['boxers:delete_failed'], 'error');
        return;
    }

    $result = $mysql->query('DELETE FROM ' . prefix . '_boxers WHERE id = ' . (int) $id);
    if ($result === null || $result === false) {
        msgSticker($lang['boxers:delete_failed'], 'error');
        return;
    }

    echo '<META HTTP-EQUIV="refresh" CONTENT="0;URL=' . admin_url . '/admin.php?mod=extra-config&amp;plugin=boxers&amp;action=boxer">';
}

function addWeight()
{
    global $mysql, $tpl, $lang;

    $tpath = locatePluginTemplates(array('conf.main', 'conf.add.weight.form'), 'boxers', 1);

    $tpl->template('conf.add.weight.form', $tpath['conf.add.weight.form']);
    boxers_tpl_vars('conf.add.weight.form', $ttvars);
    $tvars['vars']['entries'] = $tpl->show('conf.add.weight.form');

    $tvars['vars']['action'] = $lang['boxers:button_add'];

    $tpl->template('conf.main', $tpath['conf.main']);
    boxers_prepare_main($tvars);
    boxers_tpl_vars('conf.main', $tvars);
    print $tpl->show('conf.main');
}

function addWeightSave()
{
    global $mysql;

    if (empty($_POST['name'])) return;

    $name = secure_html($_POST['name']);

    $mysql->query('INSERT INTO ' . prefix . '_boxers_weight_class (`name`) VALUES(' . db_squote($name) . ')');

    echo '<META HTTP-EQUIV="refresh" CONTENT="0;URL=' . admin_url . '/admin.php?mod=extra-config&amp;plugin=boxers&amp;action=weights">';
}

function editWeight()
{
    global $mysql, $tpl, $lang;

    $tpath = locatePluginTemplates(array('conf.main', 'conf.edit.weight.form'), 'boxers', 1);

    $id = isset($_REQUEST['id']) ? intval($_REQUEST['id']) : 0;

    $weight = $mysql->record('SELECT * FROM ' . prefix . '_boxers_weight_class WHERE `id` = ' . db_squote($id));

    if (!$weight)
        echo '<META HTTP-EQUIV="refresh" CONTENT="0;URL=' . admin_url . '/admin.php?mod=extra-config&amp;plugin=boxers&amp;action=weights">';

    $ttvars['vars']['id'] = $weight['id'];
    $ttvars['vars']['name'] = $weight['name'];

    $tpl->template('conf.edit.weight.form', $tpath['conf.edit.weight.form']);
    boxers_tpl_vars('conf.edit.weight.form', $ttvars);
    $tvars['vars']['entries'] = $tpl->show('conf.edit.weight.form');

    $tvars['vars']['action'] = $lang['boxers:button_edit'];

    $tpl->template('conf.main', $tpath['conf.main']);
    boxers_prepare_main($tvars);
    boxers_tpl_vars('conf.main', $tvars);
    print $tpl->show('conf.main');
}

function editWeightSave()
{
    global $mysql;

    if (empty($_POST['name'])) return;

    $name = secure_html($_POST['name']);

    $mysql->query('UPDATE ' . prefix . '_boxers_weight_class SET
							name		=	' . db_squote($name) .
        'WHERE `id` = ' . intval($_POST['id']));

    echo '<META HTTP-EQUIV="refresh" CONTENT="0;URL=' . admin_url . '/admin.php?mod=extra-config&amp;plugin=boxers&amp;action=weights">';
}

function delWeight()
{
    global $mysql, $lang;

    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1)));
    if ($id === false || $id === null) {
        msgSticker($lang['boxers:delete_failed'], 'error');
        return;
    }

    $boxers = $mysql->select('SELECT id FROM ' . prefix . '_boxers WHERE weight_class = ' . (int) $id . ' LIMIT 1', 1);
    if ($boxers === null || $boxers === false) {
        msgSticker($lang['boxers:delete_failed'], 'error');
        return;
    }
    if ($boxers) {
        msgSticker($lang['boxers:msgi_notdelweight'], 'error');
        return;
    }

    $result = $mysql->query('DELETE FROM ' . prefix . '_boxers_weight_class WHERE id = ' . (int) $id);
    if ($result === null || $result === false) {
        msgSticker($lang['boxers:delete_failed'], 'error');
        return;
    }

    echo '<META HTTP-EQUIV="refresh" CONTENT="0;URL=' . admin_url . '/admin.php?mod=extra-config&amp;plugin=boxers&amp;action=weights">';
}

function showOrganization()
{

    global $tpl, $lang;

    $orgs = array();
    $orgs = boxers_get_organizations();

    $tpath = locatePluginTemplates(array('conf.main', 'conf.list.organization', 'conf.list.organization.row'), 'boxers', 1);

    $list_row = '';

    foreach ($orgs as $row) {

        $pvars['vars']['name'] = $row['name'];
        $pvars['vars']['db_name'] = $row['db_name'];

        $tpl->template('conf.list.organization.row', $tpath['conf.list.organization.row']);
        boxers_tpl_vars('conf.list.organization.row', $pvars);
        $list_row .= $tpl->show('conf.list.organization.row');
    }

    $ttvars['vars']['entries'] = $list_row;

    $tpl->template('conf.list.organization', $tpath['conf.list.organization']);
    boxers_tpl_vars('conf.list.organization', $ttvars);
    $tvars['vars']['entries'] = $tpl->show('conf.list.organization');


    $tvars['vars']['action'] = $lang['boxers:button_list.organization'];

    $tpl->template('conf.main', $tpath['conf.main']);
    boxers_prepare_main($tvars);
    boxers_tpl_vars('conf.main', $tvars);
    print $tpl->show('conf.main');
}

function addOrganization()
{

    global $mysql, $tpl, $lang;

    $tpath = locatePluginTemplates(array('conf.main', 'conf.add.organization.form'), 'boxers', 1);

    $tpl->template('conf.add.organization.form', $tpath['conf.add.organization.form']);
    boxers_tpl_vars('conf.add.organization.form', $ttvars);
    $tvars['vars']['entries'] = $tpl->show('conf.add.organization.form');

    $tvars['vars']['action'] = $lang['boxers:button_add'];

    $tpl->template('conf.main', $tpath['conf.main']);
    boxers_prepare_main($tvars);
    boxers_tpl_vars('conf.main', $tvars);
    print $tpl->show('conf.main');
}

function addOrganizationSave()
{
    global $mysql, $lang;

    $name = $_POST['name'] ?? '';
    $code = $_POST['db_name'] ?? '';
    $orgs = boxers_get_organizations();
    if (!is_string($name) || trim($name) === '' || !is_array($orgs)) {
        msgSticker($lang['boxers:invalid_organization'], 'error');
        return;
    }
    if (!boxers_valid_org_code($code)) {
        msgSticker($lang['boxers:invalid_organization_code'], 'error');
        return;
    }
    foreach ($orgs as $row) {
        if (($row['db_name'] ?? null) === $code) {
            msgSticker($lang['boxers:msgi_orgcolexists'], 'error');
            return;
        }
    }

    foreach (array(prefix . '_boxers', prefix . '_boxers_ratings_history') as $table) {
        if (get_mysql_field_type($table, 'rating_' . $code)) {
            msgSticker($lang['boxers:msgi_orgcolexists'], 'error');
            return;
        }
    }

    $first = $mysql->query('ALTER TABLE ' . prefix . '_boxers ADD `rating_' . $code . '` int(5) DEFAULT NULL');
    if ($first === null || $first === false) {
        msgSticker($lang['boxers:organization_save_failed'], 'error');
        return;
    }
    $second = $mysql->query('ALTER TABLE ' . prefix . '_boxers_ratings_history ADD `rating_' . $code . '` int(5) DEFAULT NULL');
    if ($second === null || $second === false) {
        $rollback = $mysql->query('ALTER TABLE ' . prefix . '_boxers DROP `rating_' . $code . '`');
        msgSticker($rollback === null || $rollback === false
            ? $lang['boxers:organization_rollback_failed']
            : $lang['boxers:organization_save_failed'], 'error');
        return;
    }

    $orgs[] = array('name' => secure_html($name), 'db_name' => $code);
    pluginSetVariable('boxers', 'organization', serialize($orgs));
    if (!pluginsSaveConfig()) {
        pluginSetVariable('boxers', 'organization', serialize(array_slice($orgs, 0, -1)));
        $rollbackBoxers = $mysql->query('ALTER TABLE ' . prefix . '_boxers DROP `rating_' . $code . '`');
        $rollbackHistory = $mysql->query('ALTER TABLE ' . prefix . '_boxers_ratings_history DROP `rating_' . $code . '`');
        msgSticker($rollbackBoxers === null || $rollbackBoxers === false
            || $rollbackHistory === null || $rollbackHistory === false
            ? $lang['boxers:organization_rollback_failed']
            : $lang['boxers:organization_save_failed'], 'error');
        return;
    }

    echo '<META HTTP-EQUIV="refresh" CONTENT="0;URL=' . admin_url . '/admin.php?mod=extra-config&amp;plugin=boxers&amp;action=organization">';
}

function editOrganization()
{

    global $mysql, $tpl, $lang;

    $tpath = locatePluginTemplates(array('conf.main', 'conf.edit.organization.form'), 'boxers', 1);

    $orgs = boxers_get_organizations();

    $flag = false;
    foreach ($orgs as $row) {
        if ($row['db_name'] == $_GET['id']) {
            $ttvars['vars']['name'] = $row['name'];
            $ttvars['vars']['db_name'] = $row['db_name'];
            $flag = true;
            break;
        }
    }

    if (!$flag)
        echo '<META HTTP-EQUIV="refresh" CONTENT="0;URL=' . admin_url . '/admin.php?mod=extra-config&amp;plugin=boxers&amp;action=organization">';

    $tpl->template('conf.edit.organization.form', $tpath['conf.edit.organization.form']);
    boxers_tpl_vars('conf.edit.organization.form', $ttvars);
    $tvars['vars']['entries'] = $tpl->show('conf.edit.organization.form');

    $tvars['vars']['action'] = $lang['boxers:button_edit'];

    $tpl->template('conf.main', $tpath['conf.main']);
    boxers_prepare_main($tvars);
    boxers_tpl_vars('conf.main', $tvars);
    print $tpl->show('conf.main');
}

function editOrganizationSave()
{
    global $mysql, $lang;

    $name = $_POST['name'] ?? '';
    $oldCode = $_POST['id'] ?? '';
    $newCode = $_POST['db_name'] ?? '';
    $orgs = boxers_get_organizations();
    if (!is_string($name) || trim($name) === '' || !is_array($orgs)) {
        msgSticker($lang['boxers:invalid_organization'], 'error');
        return;
    }
    if (!boxers_valid_org_code($newCode)) {
        msgSticker($lang['boxers:invalid_organization_code'], 'error');
        return;
    }

    $index = null;
    foreach ($orgs as $key => $row) {
        if (($row['db_name'] ?? null) === $oldCode) {
            $index = $key;
        } elseif (($row['db_name'] ?? null) === $newCode) {
            msgSticker($lang['boxers:msgi_orgcolexists'], 'error');
            return;
        }
    }
    if ($index === null || !boxers_valid_org_code($oldCode)) {
        msgSticker($lang['boxers:invalid_organization'], 'error');
        return;
    }

    $renamedTables = array();
    if ($oldCode !== $newCode) {
        foreach (array(prefix . '_boxers', prefix . '_boxers_ratings_history') as $table) {
            if (!get_mysql_field_type($table, 'rating_' . $oldCode)
                || get_mysql_field_type($table, 'rating_' . $newCode)) {
                msgSticker($lang['boxers:organization_save_failed'], 'error');
                return;
            }
        }
        $first = $mysql->query('ALTER TABLE ' . prefix . '_boxers CHANGE `rating_' . $oldCode . '` `rating_' . $newCode . '` int(5) DEFAULT NULL');
        if ($first === null || $first === false) {
            msgSticker($lang['boxers:organization_save_failed'], 'error');
            return;
        }
        $renamedTables[] = prefix . '_boxers';
        $second = $mysql->query('ALTER TABLE ' . prefix . '_boxers_ratings_history CHANGE `rating_' . $oldCode . '` `rating_' . $newCode . '` int(5) DEFAULT NULL');
        if ($second === null || $second === false) {
            $rollback = $mysql->query('ALTER TABLE ' . prefix . '_boxers CHANGE `rating_' . $newCode . '` `rating_' . $oldCode . '` int(5) DEFAULT NULL');
            msgSticker($rollback === null || $rollback === false
                ? $lang['boxers:organization_rollback_failed']
                : $lang['boxers:organization_save_failed'], 'error');
            return;
        }
        $renamedTables[] = prefix . '_boxers_ratings_history';
    } else {
        foreach (array(prefix . '_boxers', prefix . '_boxers_ratings_history') as $table) {
            if (!get_mysql_field_type($table, 'rating_' . $oldCode)) {
                msgSticker($lang['boxers:organization_save_failed'], 'error');
                return;
            }
        }
    }

    $oldOrganizations = $orgs;
    $orgs[$index]['name'] = secure_html($name);
    $orgs[$index]['db_name'] = $newCode;
    pluginSetVariable('boxers', 'organization', serialize($orgs));
    if (!pluginsSaveConfig()) {
        pluginSetVariable('boxers', 'organization', serialize($oldOrganizations));
        $rollbackSucceeded = true;
        foreach (array_reverse($renamedTables) as $table) {
            $rollback = $mysql->query('ALTER TABLE ' . $table . ' CHANGE `rating_' . $newCode . '` `rating_' . $oldCode . '` int(5) DEFAULT NULL');
            if ($rollback === null || $rollback === false) {
                $rollbackSucceeded = false;
            }
        }
        msgSticker($rollbackSucceeded ? $lang['boxers:organization_save_failed'] : $lang['boxers:organization_rollback_failed'], 'error');
        return;
    }

    echo '<META HTTP-EQUIV="refresh" CONTENT="0;URL=' . admin_url . '/admin.php?mod=extra-config&amp;plugin=boxers&amp;action=organization">';
}

function delOrganization()
{
    global $mysql, $lang;

    $code = $_POST['id'] ?? '';
    $orgs = boxers_get_organizations();
    if (!boxers_valid_org_code($code) || !is_array($orgs)) {
        msgSticker($lang['boxers:invalid_organization_code'], 'error');
        return;
    }
    $index = null;
    foreach ($orgs as $key => $row) {
        if (($row['db_name'] ?? null) === $code) {
            $index = $key;
            break;
        }
    }
    if ($index === null) {
        msgSticker($lang['boxers:invalid_organization_code'], 'error');
        return;
    }

    foreach (array(
        array(prefix . '_boxers', 'id'),
        array(prefix . '_boxers_ratings_history', 'id_boxers'),
    ) as $table) {
        $rows = $mysql->select('SELECT `' . $table[1] . '` FROM `' . $table[0] . '` WHERE `rating_' . $code . '` IS NOT NULL LIMIT 1', 1);
        if ($rows === null || $rows === false) {
            msgSticker($lang['boxers:organization_save_failed'], 'error');
            return;
        }
        if ($rows) {
            msgSticker($lang['boxers:msgi_notdelorg'], 'error');
            return;
        }
    }

    $first = $mysql->query('ALTER TABLE ' . prefix . '_boxers DROP `rating_' . $code . '`');
    if ($first === null || $first === false) {
        msgSticker($lang['boxers:organization_save_failed'], 'error');
        return;
    }
    $second = $mysql->query('ALTER TABLE ' . prefix . '_boxers_ratings_history DROP `rating_' . $code . '`');
    if ($second === null || $second === false) {
        $rollback = $mysql->query('ALTER TABLE ' . prefix . '_boxers ADD `rating_' . $code . '` int(5) DEFAULT NULL');
        msgSticker($rollback === null || $rollback === false
            ? $lang['boxers:organization_rollback_failed']
            : $lang['boxers:organization_save_failed'], 'error');
        return;
    }

    $oldOrganizations = $orgs;
    unset($orgs[$index]);
    $orgs = array_values($orgs);
    pluginSetVariable('boxers', 'organization', serialize($orgs));
    if (!pluginsSaveConfig()) {
        pluginSetVariable('boxers', 'organization', serialize($oldOrganizations));
        $rollbackBoxers = $mysql->query('ALTER TABLE ' . prefix . '_boxers ADD `rating_' . $code . '` int(5) DEFAULT NULL');
        $rollbackHistory = $mysql->query('ALTER TABLE ' . prefix . '_boxers_ratings_history ADD `rating_' . $code . '` int(5) DEFAULT NULL');
        msgSticker($rollbackBoxers === null || $rollbackBoxers === false
            || $rollbackHistory === null || $rollbackHistory === false
            ? $lang['boxers:organization_rollback_failed']
            : $lang['boxers:organization_save_failed'], 'error');
        return;
    }

    echo '<META HTTP-EQUIV="refresh" CONTENT="0;URL=' . admin_url . '/admin.php?mod=extra-config&amp;plugin=boxers&amp;action=organization">';
}

function showRatings()
{
    global $mysql, $tpl, $lang;

    $tpath = locatePluginTemplates(array('conf.ratings', 'conf.main'), 'boxers', 1);
    $count = max(0, (int) pluginGetVariable('boxers', 'ratings.count'));

    $ttvars['vars']['ratings.count'] = $count;
    $ttvars['vars']['ratings'] = '';

    $orgs = array();
    $orgs = boxers_get_organizations();

    $weight_list = $mysql->select('SELECT * FROM ' . prefix . '_boxers_weight_class', 1);

    for ($i = 1; $i <= $count; $i++) {
        $incomplete = !pluginGetVariable('boxers', 'orgs_' . $i)
            || (int) pluginGetVariable('boxers', 'weight_' . $i) < 1
            || (int) pluginGetVariable('boxers', 'rating.count_' . $i) < 1;
        $ttvars['vars']['ratings'] .= '<fieldset>
<legend><b>' . $i . '</b></legend>
' . ($incomplete ? '<p>' . $lang['boxers:rating_incomplete'] . '</p>' : '') . '
<table border="0" width="100%" cellspacing="0" cellpadding="0">
<tr>
<td width="50%" class="contentEntry1">' . $lang['boxers:button_list.organization'] . '</td>
<td width="50%" class="contentEntry2">' . MakeOrgList($orgs, 'orgs_' . $i, pluginGetVariable('boxers', 'orgs_' . $i)) . '</td>
</tr>
<tr>
<td width="50%" class="contentEntry1">' . $lang['boxers:button_list.weights'] . '</td>
<td width="50%" class="contentEntry2">' . MakeWeightList($weight_list, 'weight_' . $i, pluginGetVariable('boxers', 'weight_' . $i)) . '</td>
</tr>
<tr>
<td width="50%" class="contentEntry1">' . $lang['boxers:rating.boxers.count'] . '</td>
<td width="50%" class="contentEntry2"><input type="text" style="width:410px;" name="rating_count_' . $i . '" value="' . pluginGetVariable('boxers', 'rating.count_' . $i) . '"></td>
</tr>
<tr>
<td width="50%" class="contentEntry1">' . $lang['boxers:var'] . '<b>{{ boxer_rating_' . $i . '|raw }}</b></td>
</tr>
</table>
</fieldset>';
    }

    $historyDates = boxers_history_dates();
    $history = array_combine($historyDates, $historyDates) ?: array();

    $ttvars['vars']['history'] = MakeDropDown($history, 'history');
    $ttvars['vars']['history_migration_required'] = boxers_history_is_migrated() ? '' : '1';

    $tpl->template('conf.ratings', $tpath['conf.ratings']);
    boxers_tpl_vars('conf.ratings', $ttvars);
    $tvars['vars']['entries'] = $tpl->show('conf.ratings');

    $tvars['vars']['action'] = $lang['boxers:button_list.ratings'];

    $tpl->template('conf.main', $tpath['conf.main']);
    boxers_prepare_main($tvars);
    boxers_tpl_vars('conf.main', $tvars);
    print $tpl->show('conf.main');
}

function saveRatings()
{
    global $lang;

    $count = filter_var($_POST['ratings_count'] ?? null, FILTER_VALIDATE_INT, array('options' => array('min_range' => 0)));
    if ($count === false || $count === null) {
        msgSticker($lang['boxers:invalid_ratings_count'], 'error');
        return;
    }

    pluginSetVariable('boxers', 'ratings.count', $count);
    for ($i = 1; $i <= $count; $i++) {
        foreach (array('orgs_' => 'orgs_', 'weight_' => 'weight_', 'rating_count_' => 'rating.count_') as $field => $setting) {
            if (isset($_POST[$field . $i])) {
                pluginSetVariable('boxers', $setting . $i, $_POST[$field . $i]);
            }
        }
    }

    if (!pluginsSaveConfig()) {
        msgSticker($lang['boxers:ratings_save_failed'], 'error');
        return;
    }

    echo '<META HTTP-EQUIV="refresh" CONTENT="0;URL=' . admin_url . '/admin.php?mod=extra-config&amp;plugin=boxers&amp;action=ratings">';
}

function saveRatingsHistory()
{
    global $mysql, $lang;

    if (!boxers_history_is_migrated()) {
        msgSticker($lang['boxers:history_migration_required'], 'error');
        return;
    }

    $orgs = boxers_get_organizations();
    if (!is_array($orgs)) {
        msgSticker($lang['boxers:history_save_failed'], 'error');
        return;
    }

    $db_column = array('id_boxers', 'date', 'weight');
    $boxers = $mysql->select('SELECT * FROM ' . prefix . '_boxers');
    if ($boxers === null || $boxers === false) {
        msgSticker($lang['boxers:history_save_failed'], 'error');
        return;
    }

    foreach ($orgs as $row) {
        if (!isset($row['db_name']) || !boxers_valid_org_code($row['db_name'])) {
            msgSticker($lang['boxers:history_save_failed'], 'error');
            return;
        }
        array_push($db_column, 'rating_' . $row['db_name']);
    }

    $today = date('Y-m-d');
    $begin = $mysql->query('START TRANSACTION');
    if ($begin === null || $begin === false) {
        msgSticker($lang['boxers:history_save_failed'], 'error');
        return;
    }

    $result = $mysql->query(
        'DELETE FROM ' . prefix . '_boxers_ratings_history WHERE date = ' . db_squote($today)
    );
    if ($result === null || $result === false) {
        boxers_rollback_and_report($mysql, $lang['boxers:history_save_failed'], $lang['boxers:history_rollback_failed']);
        return;
    }

    $quotedColumns = array_map(function ($column) {
        return '`' . $column . '`';
    }, $db_column);
    foreach ($boxers as $boxer) {
        $dbValue = array((int) $boxer['id'], db_squote($today), (int) $boxer['weight_class']);
        foreach ($orgs as $row) {
            $rating = $boxer['rating_' . $row['db_name']] ?? null;
            if ($rating !== null && $rating !== '' && !is_numeric($rating)) {
                boxers_rollback_and_report($mysql, $lang['boxers:history_save_failed'], $lang['boxers:history_rollback_failed']);
                return;
            }
            $dbValue[] = $rating === null || $rating === '' ? 'NULL' : (string) (int) $rating;
        }
        $result = $mysql->query(
            'INSERT INTO ' . prefix . '_boxers_ratings_history ('
            . implode(',', $quotedColumns) . ') VALUES (' . implode(',', $dbValue) . ')'
        );
        if ($result === null || $result === false) {
            boxers_rollback_and_report($mysql, $lang['boxers:history_save_failed'], $lang['boxers:history_rollback_failed']);
            return;
        }
    }

    $result = $mysql->query(
        'INSERT IGNORE INTO `' . boxers_history_table() . '` (`date`) VALUES (' . db_squote($today) . ')'
    );
    if ($result === null || $result === false) {
        boxers_rollback_and_report($mysql, $lang['boxers:history_save_failed'], $lang['boxers:history_rollback_failed']);
        return;
    }
    $commit = $mysql->query('COMMIT');
    if ($commit === null || $commit === false) {
        boxers_rollback_and_report($mysql, $lang['boxers:history_save_failed'], $lang['boxers:history_rollback_failed']);
        return;
    }

    echo '<META HTTP-EQUIV="refresh" CONTENT="0;URL=' . admin_url . '/admin.php?mod=extra-config&amp;plugin=boxers&amp;action=ratings">';
}

function migrateRatingsHistory()
{
    global $lang;

    if (!boxers_migrate_history()) {
        return;
    }

    msgSticker($lang['boxers:history_migration_complete'], 'success');
    echo '<META HTTP-EQUIV="refresh" CONTENT="0;URL=' . admin_url . '/admin.php?mod=extra-config&amp;plugin=boxers&amp;action=ratings">';
}

function deleteRatingsHistory()
{
    global $mysql, $lang;

    $date = $_POST['history'] ?? null;
    if (!boxers_history_is_migrated() || !boxers_valid_date($date)) {
        msgSticker($lang['boxers:history_delete_failed'], 'error');
        return;
    }

    $begin = $mysql->query('START TRANSACTION');
    if ($begin === null || $begin === false) {
        msgSticker($lang['boxers:history_delete_failed'], 'error');
        return;
    }

    $snapshots = $mysql->query(
        'DELETE FROM ' . prefix . '_boxers_ratings_history WHERE date = ' . db_squote($date)
    );
    $archiveDate = $mysql->query(
        'DELETE FROM `' . boxers_history_table() . '` WHERE `date` = ' . db_squote($date)
    );
    if ($snapshots === null || $snapshots === false
        || $archiveDate === null || $archiveDate === false) {
        boxers_rollback_and_report($mysql, $lang['boxers:history_delete_failed'], $lang['boxers:history_rollback_failed']);
        return;
    }
    $commit = $mysql->query('COMMIT');
    if ($commit === null || $commit === false) {
        boxers_rollback_and_report($mysql, $lang['boxers:history_delete_failed'], $lang['boxers:history_rollback_failed']);
        return;
    }

    echo '<META HTTP-EQUIV="refresh" CONTENT="0;URL=' . admin_url . '/admin.php?mod=extra-config&amp;plugin=boxers&amp;action=ratings">';
}

function addFightSave()
{
    global $mysql, $lang;

    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1)));
    $opponentName = $_POST['f_name'] ?? null;
    $date = $_POST['f_date'] ?? null;
    if ($id === false || $id === null || !is_string($opponentName) || trim($opponentName) === ''
        || !boxers_valid_date($date)) {
        msgSticker($lang['boxers:invalid_fight'], 'error');
        return;
    }

    $with = $mysql->record('SELECT id FROM ' . prefix . '_boxers WHERE full_name = ' . db_squote($opponentName));

    if (!$with) {
        msgSticker($lang['boxers:fight_opponent_missing'], 'error');
        return;
    }
    if ((int) $with['id'] === (int) $id) {
        msgSticker($lang['boxers:invalid_fight'], 'error');
        return;
    }
    $boxer = $mysql->record('SELECT id FROM ' . prefix . '_boxers WHERE id = ' . (int) $id);
    if (!$boxer) {
        msgSticker($lang['boxers:invalid_fight'], 'error');
        return;
    }

    $begin = $mysql->query('START TRANSACTION');
    if ($begin === null || $begin === false) {
        msgSticker($lang['boxers:fight_save_failed'], 'error');
        return;
    }

    $values = array((int) $id, (int) $with['id'], db_squote($date));
    foreach (array('f_video', 'f_photo', 'f_news') as $field) {
        $values[] = db_squote(is_string($_POST[$field] ?? null) ? $_POST[$field] : '');
    }
    $first = $mysql->query('INSERT INTO ' . prefix . '_boxers_fights (id_who, id_with, date, video, photo, news) VALUES(' . implode(', ', $values) . ')');
    $second = $first === null || $first === false ? false : $mysql->query(
        'INSERT INTO ' . prefix . '_boxers_fights (id_with, id_who, date, video, photo, news) VALUES(' . implode(', ', $values) . ')'
    );
    if ($first === null || $first === false || $second === null || $second === false) {
        boxers_rollback_and_report($mysql, $lang['boxers:fight_save_failed'], $lang['boxers:fight_rollback_failed']);
        return;
    }
    $commit = $mysql->query('COMMIT');
    if ($commit === null || $commit === false) {
        boxers_rollback_and_report($mysql, $lang['boxers:fight_save_failed'], $lang['boxers:fight_rollback_failed']);
        return;
    }

    echo '<META HTTP-EQUIV="refresh" CONTENT="0;URL=' . admin_url . '/admin.php?mod=extra-config&amp;plugin=boxers&amp;action=editboxer&amp;id=' . (int) $id . '">';
}

function delFight()
{
    global $mysql, $lang;

    $who = filter_var($_POST['id_who'] ?? null, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1)));
    $with = filter_var($_POST['id_with'] ?? null, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1)));
    $date = $_POST['date'] ?? null;
    if ($who === false || $who === null || $with === false || $with === null
        || (int) $who === (int) $with || !boxers_valid_date($date)) {
        msgSticker($lang['boxers:fight_delete_failed'], 'error');
        return;
    }

    $begin = $mysql->query('START TRANSACTION');
    if ($begin === null || $begin === false) {
        msgSticker($lang['boxers:fight_delete_failed'], 'error');
        return;
    }
    $first = $mysql->query('DELETE FROM ' . prefix . '_boxers_fights WHERE id_who = ' . (int) $who . ' AND id_with = ' . (int) $with . ' AND date = ' . db_squote($date));
    $second = $mysql->query('DELETE FROM ' . prefix . '_boxers_fights WHERE id_who = ' . (int) $with . ' AND id_with = ' . (int) $who . ' AND date = ' . db_squote($date));
    if ($first === null || $first === false || $second === null || $second === false) {
        boxers_rollback_and_report($mysql, $lang['boxers:fight_delete_failed'], $lang['boxers:fight_rollback_failed']);
        return;
    }
    $commit = $mysql->query('COMMIT');
    if ($commit === null || $commit === false) {
        boxers_rollback_and_report($mysql, $lang['boxers:fight_delete_failed'], $lang['boxers:fight_rollback_failed']);
        return;
    }

    echo '<META HTTP-EQUIV="refresh" CONTENT="0;URL=' . admin_url . '/admin.php?mod=extra-config&amp;plugin=boxers&amp;action=editboxer&amp;id=' . (int) $who . '">';
}

function editFight()
{

    global $mysql, $tpl;

    $fight = $mysql->record('SELECT f.*, b.full_name FROM ' . prefix . '_boxers_fights f LEFT JOIN ' . prefix . '_boxers b ON f.id_with = b.id WHERE id_with = ' . intval($_GET['id_with']) . ' AND id_who = ' . intval($_GET['id_who']) . ' AND date = ' . db_squote($_GET['date']));

    if (!$fight)
        echo '<META HTTP-EQUIV="refresh" CONTENT="0;URL=' . admin_url . '/admin.php?mod=extra-config&amp;plugin=boxers&amp;action=boxer">';

    $tpath = locatePluginTemplates(array('conf.main', 'conf.edit.fights'), 'boxers', 1);

    $ttvars['vars']['id_who'] = $_GET['id_who'];
    $ttvars['vars']['id_with'] = $_GET['id_with'];
    $ttvars['vars']['date'] = $_GET['date'];

    $ttvars['vars']['f_name'] = $fight['full_name'];
    $ttvars['vars']['f_video'] = $fight['video'];
    $ttvars['vars']['f_photo'] = $fight['photo'];
    $ttvars['vars']['f_news'] = $fight['news'];
    $ttvars['vars']['f_date'] = $fight['date'];

    $tpl->template('conf.edit.fights', $tpath['conf.edit.fights']);
    boxers_tpl_vars('conf.edit.fights', $ttvars);
    $tvars['vars']['entries'] = $tpl->show('conf.edit.fights');

    $tvars['vars']['action'] = 'Редактировать бой';

    $tpl->template('conf.main', $tpath['conf.main']);
    boxers_prepare_main($tvars);
    boxers_tpl_vars('conf.main', $tvars);
    print $tpl->show('conf.main');
}

function editFightSave()
{

    global $mysql, $lang;

    $who = filter_var($_POST['id_who'] ?? null, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1)));
    $with = filter_var($_POST['id_with'] ?? null, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1)));
    $oldDate = $_POST['date'] ?? null;
    $newDate = $_POST['f_date'] ?? null;
    if ($who === false || $who === null || $with === false || $with === null
        || (int) $who === (int) $with || !boxers_valid_date($oldDate) || !boxers_valid_date($newDate)) {
        msgSticker($lang['boxers:invalid_fight'], 'error');
        return;
    }

    $db_column = array('date', 'video', 'photo', 'news');
    $db_value = array(db_squote($newDate));
    foreach (array('f_video', 'f_photo', 'f_news') as $field) {
        $db_value[] = db_squote(is_string($_POST[$field] ?? null) ? $_POST[$field] : '');
    }

    $setter = array();
    $count = count($db_column);
    for ($i = 0; $i < $count; $i++)
        array_push($setter, $db_column[$i] . ' = ' . $db_value[$i]);

    $begin = $mysql->query('START TRANSACTION');
    if ($begin === null || $begin === false) {
        msgSticker($lang['boxers:fight_save_failed'], 'error');
        return;
    }
    $pair = $mysql->select(
        'SELECT id_who FROM ' . prefix . '_boxers_fights WHERE date = ' . db_squote($oldDate)
        . ' AND ((id_who = ' . (int) $who . ' AND id_with = ' . (int) $with . ')'
        . ' OR (id_who = ' . (int) $with . ' AND id_with = ' . (int) $who . '))',
        1
    );
    if ($pair === null || $pair === false || count($pair) !== 2) {
        boxers_rollback_and_report($mysql, $lang['boxers:fight_save_failed'], $lang['boxers:fight_rollback_failed']);
        return;
    }
    $first = $mysql->query('UPDATE ' . prefix . '_boxers_fights SET ' . implode(', ', $setter) . ' WHERE id_who = ' . (int) $who . ' AND id_with = ' . (int) $with . ' AND date = ' . db_squote($oldDate));
    $second = $first === null || $first === false ? false : $mysql->query('UPDATE ' . prefix . '_boxers_fights SET ' . implode(', ', $setter) . ' WHERE id_who = ' . (int) $with . ' AND id_with = ' . (int) $who . ' AND date = ' . db_squote($oldDate));
    if ($first === null || $first === false || $second === null || $second === false) {
        boxers_rollback_and_report($mysql, $lang['boxers:fight_save_failed'], $lang['boxers:fight_rollback_failed']);
        return;
    }
    $commit = $mysql->query('COMMIT');
    if ($commit === null || $commit === false) {
        boxers_rollback_and_report($mysql, $lang['boxers:fight_save_failed'], $lang['boxers:fight_rollback_failed']);
        return;
    }

    echo '<META HTTP-EQUIV="refresh" CONTENT="0;URL=' . admin_url . '/admin.php?mod=extra-config&amp;plugin=boxers&amp;action=editboxer&amp;id=' . (int) $who . '">';
}
