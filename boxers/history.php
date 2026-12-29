<?php

if (!defined('NGCMS')) die('Galaxy in danger');

function boxers_history_table()
{
    return prefix . '_boxers_ratings_dates';
}

function boxers_valid_org_code($code)
{
    return is_string($code) && preg_match('/\A[a-z][a-z0-9_]{0,55}\z/', $code) === 1;
}

function boxers_get_organizations()
{
    $value = pluginGetVariable('boxers', 'organization');
    if ($value === null || $value === '') {
        return array();
    }
    if (!is_string($value)) {
        throw new RuntimeException('The boxer organizations configuration is invalid.');
    }

    $organizations = unserialize($value, array('allowed_classes' => false));
    if (!is_array($organizations)) {
        throw new RuntimeException('The boxer organizations configuration is invalid.');
    }

    $codes = array();
    foreach ($organizations as $organization) {
        if (!is_array($organization)) {
            throw new RuntimeException('The boxer organizations configuration is invalid.');
        }
        $code = $organization['db_name'] ?? null;
        if (!boxers_valid_org_code($code)
            || !isset($organization['name']) || !is_string($organization['name'])
            || isset($codes[$code])) {
            throw new RuntimeException('The boxer organizations configuration is invalid.');
        }
        $codes[$code] = true;
    }

    return array_values($organizations);
}

function boxers_legacy_history_dates()
{
    $path = extras_dir . '/boxers/history.txt';
    if (!is_file($path)) {
        return array();
    }

    $contents = file_get_contents($path);
    if ($contents === false) {
        throw new RuntimeException('Unable to read the legacy boxer ratings archive.');
    }
    if ($contents === '') {
        return array();
    }

    $dates = unserialize($contents, array('allowed_classes' => false));
    if (!is_array($dates)) {
        throw new RuntimeException('The legacy boxer ratings archive is invalid.');
    }

    $valid = array();
    foreach ($dates as $date) {
        if (!is_string($date)) {
            throw new RuntimeException('The legacy boxer ratings archive contains an invalid date.');
        }
        $parsed = DateTime::createFromFormat('!Y-m-d', $date);
        if (!$parsed || $parsed->format('Y-m-d') !== $date) {
            throw new RuntimeException('The legacy boxer ratings archive contains an invalid date.');
        }
        $valid[$date] = $date;
    }

    return array_values($valid);
}

function boxers_history_dates()
{
    global $mysql;

    if (pluginGetVariable('boxers', 'history.migrated') !== '1'
        && pluginGetVariable('boxers', 'history.migrated') !== 1) {
        return boxers_legacy_history_dates();
    }

    $rows = $mysql->select('SELECT date FROM ' . boxers_history_table() . ' ORDER BY date DESC', 1);
    if ($rows === null || $rows === false) {
        throw new RuntimeException('Unable to load boxer ratings archive dates.');
    }

    return array_values(array_map(function ($row) {
        return $row['date'];
    }, $rows));
}

function boxers_migrate_history()
{
    global $mysql, $lang;

    if (pluginGetVariable('boxers', 'history.migrated') === '1'
        || pluginGetVariable('boxers', 'history.migrated') === 1) {
        return true;
    }

    $legacyDates = boxers_legacy_history_dates();
    $table = boxers_history_table();
    $create = $mysql->query(
        'CREATE TABLE IF NOT EXISTS `' . $table . '` ('
        . '`date` date NOT NULL, PRIMARY KEY (`date`)'
        . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
    if ($create === null || $create === false) {
        msgSticker($lang['boxers:history_migration_failed'], 'error');
        return false;
    }

    $snapshotDates = $mysql->select(
        'SELECT DISTINCT date FROM ' . prefix . '_boxers_ratings_history ORDER BY date',
        1
    );
    if ($snapshotDates === null || $snapshotDates === false) {
        msgSticker($lang['boxers:history_migration_failed'], 'error');
        return false;
    }

    $dates = array();
    foreach (array_merge($legacyDates, array_column($snapshotDates, 'date')) as $date) {
        if (!is_string($date)) {
            msgSticker($lang['boxers:history_migration_failed'], 'error');
            return false;
        }
        $parsed = DateTime::createFromFormat('!Y-m-d', $date);
        if (!$parsed || $parsed->format('Y-m-d') !== $date) {
            msgSticker($lang['boxers:history_migration_failed'], 'error');
            return false;
        }
        $dates[$date] = $date;
    }

    $begin = $mysql->query('START TRANSACTION');
    if ($begin === null || $begin === false) {
        msgSticker($lang['boxers:history_migration_failed'], 'error');
        return false;
    }

    foreach ($dates as $date) {
        $result = $mysql->query(
            'INSERT IGNORE INTO `' . $table . '` (`date`) VALUES (' . db_squote($date) . ')'
        );
        if ($result === null || $result === false) {
            boxers_rollback_and_report($mysql, $lang['boxers:history_migration_failed'], $lang['boxers:history_rollback_failed']);
            return false;
        }
    }

    $commit = $mysql->query('COMMIT');
    if ($commit === null || $commit === false) {
        boxers_rollback_and_report($mysql, $lang['boxers:history_migration_failed'], $lang['boxers:history_rollback_failed']);
        return false;
    }

    pluginSetVariable('boxers', 'history.migrated', 1);
    if (!pluginsSaveConfig()) {
        msgSticker($lang['boxers:history_migration_failed'], 'error');
        return false;
    }

    return true;
}

function boxers_history_is_migrated()
{
    $value = pluginGetVariable('boxers', 'history.migrated');
    return $value === '1' || $value === 1;
}

function boxers_valid_date($value)
{
    if (!is_string($value)) {
        return false;
    }
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value;
}

function boxers_db_rollback($mysql)
{
    $result = $mysql->query('ROLLBACK');
    return $result !== null && $result !== false;
}

function boxers_rollback_and_report($mysql, $failureMessage, $rollbackFailureMessage)
{
    msgSticker(boxers_db_rollback($mysql) ? $failureMessage : $rollbackFailureMessage, 'error');
}
