<?php

/**
 * This file contains the cronjob for moving old statistics into the stat_archive table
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

    // CON-2718
    $statisticMode = getSystemProperty('stats', 'tracking');
    if ($statisticMode === 'disabled') {
        return;
    }

    require_once $cfg['path']['contenido_config'] . 'cfg_actions.inc.php';
    require_once cRegistry::getBackendPath() . $cfg['path']['includes'] . 'functions.stat.php';

    $year = date('Y');
    $month = date('m');

    if ($month == 1) {
        $month = 12;
        $year = $year - 1;
    } else {
        $month = $month - 1;
    }

    statsArchive(sprintf('%04d%02d', $year, $month));
});
