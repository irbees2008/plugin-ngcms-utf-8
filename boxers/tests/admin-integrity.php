<?php

define('NGCMS', true);
define('prefix', 'test');
define('admin_url', '/engine');

$temporaryRoot = sys_get_temp_dir() . '/boxers-integrity-' . bin2hex(random_bytes(6));
mkdir($temporaryRoot . '/boxers', 0777, true);
define('extras_dir', $temporaryRoot);
$legacyDates = array('2011-01-01', '2011-01-02', '2011-01-02');
$legacyContents = serialize($legacyDates);
file_put_contents($temporaryRoot . '/boxers/history.txt', $legacyContents);

$settings = array(
    'organization' => serialize(array(array('name' => 'WBC', 'db_name' => 'wbc'))),
    'history.migrated' => 0,
);
$messages = array();
$saveSucceeds = true;
$lang = array();
foreach (array(
    'invalid_admin_request', 'invalid_organization', 'invalid_organization_code',
    'organization_save_failed', 'organization_rollback_failed', 'msgi_orgcolexists',
    'msgi_notdelorg', 'history_migration_failed', 'history_migration_complete',
    'history_save_failed', 'history_delete_failed', 'history_rollback_failed',
    'history_migration_required', 'fight_save_failed', 'fight_delete_failed',
    'fight_rollback_failed', 'invalid_fight', 'fight_opponent_missing',
    'delete_failed',
) as $key) {
    $lang['boxers:' . $key] = $key;
}

class BoxerIntegrityDatabase
{
    public $db;
    public $failContains = '';
    public $failAfter = 0;

    public function __construct()
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->exec('CREATE TABLE test_boxers (id INTEGER PRIMARY KEY, full_name TEXT, weight_class INTEGER, rating_wbc INTEGER)');
        $this->db->exec('CREATE TABLE test_boxers_ratings_history (id_boxers INTEGER, date TEXT, weight INTEGER, rating_wbc INTEGER, PRIMARY KEY (id_boxers, date))');
        $this->db->exec('CREATE TABLE test_boxers_ratings_dates (date TEXT PRIMARY KEY)');
        $this->db->exec('CREATE TABLE test_boxers_fights (id_who INTEGER, id_with INTEGER, date TEXT, video TEXT, photo TEXT, news TEXT, PRIMARY KEY (id_who, id_with, date))');
        $this->db->exec("INSERT INTO test_boxers VALUES (1, 'One', 1, 5), (2, 'Two', 1, NULL)");
        $this->db->exec("INSERT INTO test_boxers_ratings_history VALUES (1, '2011-01-02', 1, 5)");
    }

    public function select($sql, $mode = 1)
    {
        try {
            return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return null;
        }
    }

    public function record($sql, $mode = 1)
    {
        $rows = $this->select($sql, $mode);
        return $rows === null ? null : ($rows ? $rows[0] : null);
    }

    public function query($sql)
    {
        if ($this->failContains !== '' && strpos($sql, $this->failContains) !== false) {
            if ($this->failAfter > 0) {
                $this->failAfter--;
            } else {
                $this->failContains = '';
                return null;
            }
        }

        if ($sql === 'START TRANSACTION') {
            return $this->db->beginTransaction() ? true : null;
        }
        if ($sql === 'COMMIT') {
            return $this->db->commit() ? true : null;
        }
        if ($sql === 'ROLLBACK') {
            return $this->db->rollBack() ? true : null;
        }
        $sql = preg_replace('/^INSERT IGNORE INTO/i', 'INSERT OR IGNORE INTO', $sql);
        $sql = preg_replace('/\) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4$/i', ')', $sql);
        if (preg_match('/^ALTER TABLE ([^ ]+) CHANGE `([^`]+)` `([^`]+)` int\\(5\\) DEFAULT NULL$/', $sql, $match)) {
            $sql = 'ALTER TABLE ' . $match[1] . ' RENAME COLUMN `' . $match[2] . '` TO `' . $match[3] . '`';
        } elseif (preg_match('/^ALTER TABLE ([^ ]+) DROP `([^`]+)`$/', $sql, $match)) {
            $sql = 'ALTER TABLE ' . $match[1] . ' DROP COLUMN `' . $match[2] . '`';
        }
        try {
            return $this->db->query($sql);
        } catch (PDOException $e) {
            return null;
        }
    }
}

$mysql = new BoxerIntegrityDatabase();

function pluginsLoadConfig() {}
function LoadPluginLang() {}
function genUToken($scope) { return 'boxers-integrity-token'; }
function pluginGetVariable($plugin, $key) { return $GLOBALS['settings'][$key] ?? null; }
function pluginSetVariable($plugin, $key, $value) { $GLOBALS['settings'][$key] = $value; }
function pluginsSaveConfig() { return $GLOBALS['saveSucceeds']; }
function msgSticker($message, $type) { $GLOBALS['messages'][] = array($message, $type); }
function db_squote($value) { return $GLOBALS['mysql']->db->quote((string) $value); }
function secure_html($value) { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
function get_mysql_field_type($table, $column)
{
    foreach ($GLOBALS['mysql']->db->query('PRAGMA table_info(' . $table . ')') as $field) {
        if ($field['name'] === $column) {
            return $field['type'];
        }
    }
    return false;
}

function verifyBoxerIntegrity($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$_SERVER['REQUEST_METHOD'] = 'GET';
$_REQUEST = array('action' => 'history-ratings-migrate');
$_POST = array();
ob_start();
require dirname(__DIR__) . '/config.php';
ob_end_clean();

verifyBoxerIntegrity($settings['history.migrated'] === 0, 'A mutation route must not run for GET without a token');
verifyBoxerIntegrity(boxers_require_write_request() === false, 'GET must not authorize an administrative mutation');
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = array('token' => 'wrong');
verifyBoxerIntegrity(boxers_require_write_request() === false, 'An invalid CSRF token must be rejected');
$_POST = array('token' => genUToken('admin.extra-config'));
verifyBoxerIntegrity(boxers_require_write_request() === true, 'A valid NGCMS token must authorize a POST');

$mysql->failContains = 'INSERT IGNORE INTO `test_boxers_ratings_dates`';
$mysql->failAfter = 0;
verifyBoxerIntegrity(boxers_migrate_history() === false
    && count($mysql->select('SELECT date FROM test_boxers_ratings_dates')) === 0
    && $settings['history.migrated'] === 0,
    'A failed archive migration must roll back date inserts and leave migration pending');
verifyBoxerIntegrity(boxers_migrate_history(), 'Archive date migration failed');
$migratedDates = array_column($mysql->select('SELECT date FROM test_boxers_ratings_dates ORDER BY date'), 'date');
verifyBoxerIntegrity($migratedDates === array('2011-01-01', '2011-01-02'), 'Legacy and existing dates must be imported once without duplicates');
verifyBoxerIntegrity(file_get_contents($temporaryRoot . '/boxers/history.txt') === $legacyContents, 'Migration must preserve the legacy archive file');
verifyBoxerIntegrity(boxers_migrate_history() && count($mysql->select('SELECT date FROM test_boxers_ratings_dates')) === 2, 'Migration must be idempotent');

$originalOrganizations = $settings['organization'];
$_POST = array('name' => 'Unsafe', 'db_name' => 'wbc; DROP TABLE test_boxers');
ob_start(); addOrganizationSave(); ob_end_clean();
verifyBoxerIntegrity($settings['organization'] === $originalOrganizations, 'Unsafe organization codes must not be saved');
$_POST = array('name' => 'Newline', 'db_name' => "neworg\n");
ob_start(); addOrganizationSave(); ob_end_clean();
verifyBoxerIntegrity($settings['organization'] === $originalOrganizations, 'Organization codes must reject trailing newlines');
$_POST = array('name' => 'Already exists', 'db_name' => 'wbc');
ob_start(); addOrganizationSave(); ob_end_clean();
verifyBoxerIntegrity($settings['organization'] === $originalOrganizations, 'Duplicate organization codes must not be saved');

$mysql->failContains = 'ALTER TABLE test_boxers_ratings_history ADD `rating_wbo`';
$mysql->failAfter = 0;
$_POST = array('name' => 'World Boxing Organization', 'db_name' => 'wbo');
ob_start(); addOrganizationSave(); ob_end_clean();
verifyBoxerIntegrity(get_mysql_field_type('test_boxers', 'rating_wbo') === false
    && $settings['organization'] === $originalOrganizations, 'A failed history-column migration must roll back before saving settings');

$saveSucceeds = false;
$_POST = array('name' => 'World Boxing Organization', 'db_name' => 'wbo');
ob_start(); addOrganizationSave(); ob_end_clean();
verifyBoxerIntegrity(get_mysql_field_type('test_boxers', 'rating_wbo') === false
    && get_mysql_field_type('test_boxers_ratings_history', 'rating_wbo') === false
    && $settings['organization'] === $originalOrganizations, 'A failed settings save must roll back added rating columns');
$saveSucceeds = true;

$_POST = array('name' => 'International Boxing Federation', 'db_name' => 'ibf');
ob_start(); addOrganizationSave(); ob_end_clean();
verifyBoxerIntegrity(get_mysql_field_type('test_boxers', 'rating_ibf') !== false
    && get_mysql_field_type('test_boxers_ratings_history', 'rating_ibf') !== false, 'New organization columns were not created');
$mysql->failContains = 'ALTER TABLE test_boxers_ratings_history CHANGE `rating_ibf`';
$mysql->failAfter = 0;
$_POST = array('id' => 'ibf', 'name' => 'International Boxing Federation', 'db_name' => 'ifb');
ob_start(); editOrganizationSave(); ob_end_clean();
verifyBoxerIntegrity(get_mysql_field_type('test_boxers', 'rating_ibf') !== false
    && get_mysql_field_type('test_boxers_ratings_history', 'rating_ibf') !== false,
    'A failed second rename must restore the first rating column');
$mysql->failContains = '';
$_POST = array('id' => 'ibf', 'name' => 'International Boxing Federation', 'db_name' => 'ifb');
ob_start(); editOrganizationSave(); ob_end_clean();
verifyBoxerIntegrity(get_mysql_field_type('test_boxers', 'rating_ifb') !== false
    && get_mysql_field_type('test_boxers_ratings_history', 'rating_ifb') !== false, 'Both rating columns must be renamed');

$_POST = array('id' => 'wbc');
ob_start(); delOrganization(); ob_end_clean();
verifyBoxerIntegrity(get_mysql_field_type('test_boxers', 'rating_wbc') !== false
    && strpos($settings['organization'], 'wbc') !== false, 'An organization with ratings must not be deleted');
$_POST = array('id' => 'ifb');
$mysql->failContains = 'ALTER TABLE test_boxers_ratings_history DROP `rating_ifb`';
$mysql->failAfter = 0;
ob_start(); delOrganization(); ob_end_clean();
verifyBoxerIntegrity(get_mysql_field_type('test_boxers', 'rating_ifb') !== false
    && strpos($settings['organization'], 'ifb') !== false,
    'A failed second drop must restore the first rating column and preserve settings');
$mysql->failContains = '';
$_POST = array('id' => 'ifb');
ob_start(); delOrganization(); ob_end_clean();
verifyBoxerIntegrity(get_mysql_field_type('test_boxers', 'rating_ifb') === false
    && get_mysql_field_type('test_boxers_ratings_history', 'rating_ifb') === false, 'An empty organization should be removable');

$today = date('Y-m-d');
ob_start(); saveRatingsHistory(); ob_end_clean();
$todayCount = $mysql->select("SELECT id_boxers FROM test_boxers_ratings_history WHERE date = '$today'");
verifyBoxerIntegrity(count($todayCount) === 2, 'A rating snapshot must include all boxers');
ob_start(); saveRatingsHistory(); ob_end_clean();
verifyBoxerIntegrity(count($mysql->select("SELECT id_boxers FROM test_boxers_ratings_history WHERE date = '$today'")) === 2
    && count($mysql->select("SELECT date FROM test_boxers_ratings_dates WHERE date = '$today'")) === 1,
    'Saving twice on one date must replace, not duplicate, the snapshot');

$mysql->failContains = 'INSERT INTO test_boxers_ratings_history';
$mysql->failAfter = 1;
ob_start(); saveRatingsHistory(); ob_end_clean();
verifyBoxerIntegrity(count($mysql->select("SELECT id_boxers FROM test_boxers_ratings_history WHERE date = '$today'")) === 2,
    'A failed snapshot insertion must restore the previous snapshot');

$mysql->failContains = 'id_with, id_who';
$mysql->failAfter = 0;
$_POST = array('id' => 1, 'f_name' => 'Two', 'f_date' => '2020-05-01', 'f_video' => '', 'f_photo' => '', 'f_news' => '');
ob_start(); addFightSave(); ob_end_clean();
verifyBoxerIntegrity(count($mysql->select('SELECT id_who FROM test_boxers_fights')) === 0, 'A failed second fight insertion must roll back the first');
$mysql->failContains = '';
ob_start(); addFightSave(); ob_end_clean();
verifyBoxerIntegrity(count($mysql->select('SELECT id_who FROM test_boxers_fights')) === 2, 'Both mirrored fight rows must save together');

$mysql->failContains = 'UPDATE test_boxers_fights SET';
$mysql->failAfter = 1;
$_POST = array('id_who' => 1, 'id_with' => 2, 'date' => '2020-05-01', 'f_date' => '2020-05-02', 'f_video' => '', 'f_photo' => '', 'f_news' => '');
ob_start(); editFightSave(); ob_end_clean();
verifyBoxerIntegrity(count($mysql->select("SELECT id_who FROM test_boxers_fights WHERE date = '2020-05-01'")) === 2,
    'A failed mirrored fight update must roll back the first update');
$mysql->failContains = '';
$_POST = array('id_who' => 1, 'id_with' => 2, 'date' => '2020-05-01', 'f_date' => '2020-05-02', 'f_video' => '', 'f_photo' => '', 'f_news' => '');
ob_start(); editFightSave(); ob_end_clean();
verifyBoxerIntegrity(count($mysql->select("SELECT id_who FROM test_boxers_fights WHERE date = '2020-05-02'")) === 2,
    'Both mirrored fight dates must update together');

$mysql->failContains = 'DELETE FROM test_boxers_fights WHERE id_who = ';
$mysql->failAfter = 1;
$_POST = array('id_who' => 1, 'id_with' => 2, 'date' => '2020-05-02');
ob_start(); delFight(); ob_end_clean();
verifyBoxerIntegrity(count($mysql->select("SELECT id_who FROM test_boxers_fights WHERE date = '2020-05-02'")) === 2,
    'A failed mirrored fight deletion must restore both rows');
$mysql->failContains = '';
ob_start(); delFight(); ob_end_clean();
verifyBoxerIntegrity(count($mysql->select('SELECT id_who FROM test_boxers_fights')) === 0, 'Both mirrored fight rows must delete together');

$_POST = array('history' => $today);
ob_start(); deleteRatingsHistory(); ob_end_clean();
verifyBoxerIntegrity(count($mysql->select("SELECT id_boxers FROM test_boxers_ratings_history WHERE date = '$today'")) === 0
    && count($mysql->select("SELECT date FROM test_boxers_ratings_dates WHERE date = '$today'")) === 0,
    'Deleting an archive date must remove its snapshots and date index together');
verifyBoxerIntegrity(file_get_contents($temporaryRoot . '/boxers/history.txt') === $legacyContents,
    'Archive operations must never overwrite the legacy file');

$mysql->db = null;
unlink($temporaryRoot . '/boxers/history.txt');
rmdir($temporaryRoot . '/boxers');
rmdir($temporaryRoot);
echo "Boxers admin integrity tests passed\n";
