<?php

/**
 * This file contains the cronjob to advance workflow.
 * Advances to the next step if the time limit is 'over'
 *
 * @package    Plugin
 * @subpackage Workflow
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
    if ($cfg['debug']['disable_plugins'] === false) {
        // Include the cronjob script from plugin
        plugin_include('workflow', 'cronjobs/advance_workflow.php');
    }
});
