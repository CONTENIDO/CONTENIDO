<?php

/**
 * This file contains the cronjob for time management and moving articles.
 *
 * @package    Core
 * @subpackage Cronjob
 * @author     Holger Librenz
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

require_once __DIR__ . '/index.php';

$cronjobRunner = new cCronjobRunner();

$cronjobRunner->run(function () {
    if (cIsCommandLineInterface()) {
        cApiCecHook::execute('Contenido.Frontend.AfterLoadPlugins');
    }

    cInclude('includes', 'functions.con.php');
    conFlagOnOffline();
    conMoveArticles();
});
