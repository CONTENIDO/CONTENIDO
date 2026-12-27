<?php

/**
 * This file runs the cronjob of the linkchecker plugin.
 *
 * @since      CONTENIDO 4.11.0-alpha
 * @package    Plugin
 * @subpackage Linkchecker
 * @author     Murat Purç <murat@purc.de>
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
        plugin_include('linkchecker', 'cronjobs/linkchecker.php');
    }
});
