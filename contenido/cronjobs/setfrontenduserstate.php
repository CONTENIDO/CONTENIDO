<?php

/**
 * This file contains the cronjob to activate/deactivate frontend users by time.
 *
 * @package    Core
 * @subpackage Cronjob
 * @author     Rudi Bieller
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

require_once __DIR__ . '/index.php';

$cronjobRunner = new cCronjobRunner();

$cronjobRunner->run(function () {
    $db = cRegistry::getDb();

    $sSql = "UPDATE " . cDb::getTableName('frontendusers') . "
            SET `active` = 0
            WHERE (`valid_to` < NOW() AND `valid_to` != '0000-00-00 00:00:00')
            OR (`valid_from` > NOW() AND `valid_from` != '0000-00-00 00:00:00')";
    $db->query($sSql);
});
