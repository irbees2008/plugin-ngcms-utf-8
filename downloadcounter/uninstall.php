<?php
/*
 * Uninstall plugin "downloadcounter" for NextGeneration CMS (http://ngcms.ru/)
 * Copyright (C) 2010 Alexey N. Zhukov (http://digitalplace.ru)
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or (at
 * your option) any later version.
 *
 * This program is distributed in the hope that it will be useful, but
 * WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the GNU
 * General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 59 Temple Place - Suite 330, Boston, MA  02111-1307, USA.
 */
if (!defined('NGCMS')) {
    die('Galaxy in danger');
}
LoadPluginLang('downloadcounter', 'config', '', 'downloadcounter', ':');

if (($_REQUEST['action'] ?? '') === 'commit') {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !isset($_POST['token']) || !is_string($_POST['token'])
        || !hash_equals((string)genUToken('admin.extra-config'), $_POST['token'])) {
        http_response_code(403);
        msgSticker($lang['downloadcounter:invalid_request'], 'error');
    } elseif (!plugin_mark_deinstalled('downloadcounter')) {
        msgSticker($lang['downloadcounter:uninstall_failed'], 'error');
    } else {
        msgSticker($lang['downloadcounter:uninstall_success'], 'success');
        return;
    }
}
$escape = static function ($value) { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
$main_admin = '<form method="post" action="' . $escape($PHP_SELF) . '?mod=extra-config">'
    . '<input type="hidden" name="plugin" value="downloadcounter">'
    . '<input type="hidden" name="stype" value="deinstall">'
    . '<input type="hidden" name="action" value="commit">'
    . '<input type="hidden" name="token" value="' . $escape(genUToken('admin.extra-config')) . '">'
    . '<div class="card"><div class="card-body">' . $escape($lang['downloadcounter:uninstall'])
    . '</div><div class="card-footer"><button class="btn btn-outline-danger" type="submit">'
    . $escape($lang['downloadcounter:uninstall_button']) . '</button></div></div></form>';
