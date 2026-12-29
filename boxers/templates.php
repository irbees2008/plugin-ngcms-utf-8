<?php

if (!defined('NGCMS')) die('Galaxy in danger');

function boxers_tpl_vars($name, $values)
{
    global $tpl, $lang;

    if (!is_array($values)) {
        $values = array();
    }
    if (!isset($values['vars']) || !is_array($values['vars'])) {
        $values['vars'] = array();
    }
    $values['vars']['lang'] = $lang;
    $values['vars']['token'] = (string) genUToken('admin.extra-config');
    foreach (array('admin_url', 'skins_url', 'tpl_url') as $constant) {
        if (defined($constant)) {
            $values['vars'][$constant] = constant($constant);
        }
    }
    $tpl->vars($name, $values);
}

function boxers_fight_delete_form($who, $with, $date)
{
    $who = (int) $who;
    $with = (int) $with;
    $date = htmlspecialchars((string) $date, ENT_QUOTES, 'UTF-8');
    $token = htmlspecialchars((string) genUToken('admin.extra-config'), ENT_QUOTES, 'UTF-8');
    $action = htmlspecialchars(admin_url . '/admin.php?mod=extra-config&plugin=boxers&action=delfight', ENT_QUOTES, 'UTF-8');

    return '<form method="post" action="' . $action . '">'
        . '<input type="hidden" name="token" value="' . $token . '">'
        . '<input type="hidden" name="id_who" value="' . $who . '">'
        . '<input type="hidden" name="id_with" value="' . $with . '">'
        . '<input type="hidden" name="date" value="' . $date . '">'
        . '<button type="submit" class="button" aria-label="Delete fight">X</button></form>';
}
