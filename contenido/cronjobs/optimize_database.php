<?php

/**
 * This file contains the cronjob to optimize all database tables.
 *
 * @package    Core
 * @subpackage Cronjob
 * @author     Timo Hummel
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

require_once __DIR__ . '/index.php';

$cronjobRunner = new cCronjobRunner();

$cronjobRunner->run(function () {
    $cfg = cRegistry::getConfig();
    $db = cRegistry::getDb();

    foreach ($cfg['tab'] as $tableName) {
        if (is_string($tableName) && !empty($tableName)) {
            $db->query('OPTIMIZE TABLE `%s`', $tableName);
        }
    }

    if ($cfg['statistics_heap_table']) {
        $sHeapTable = cDb::getTableName('stat_heap_table');
        buildHeapTable($sHeapTable, $db);
    }
});
