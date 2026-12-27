<?php

/**
 * This file contains the cronjob of the linkchecker plugin.
 * Moved from:
 * - contenido/cronjobs/linkchecker.php
 *
 * @since CONTENIDO 4.11.0-alpha
 * @package    Plugin
 * @subpackage Linkchecker
 * @author     Frederic Schneider
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

// TODO Get rid of this globals!
global $aUrl, $aSearchIDInfosNonID;
global $aErrors, $aCacheName;
global $aSearchIDInfosArt, $aSearchIDInfosCat, $aSearchIDInfosCatArt, $aSearchIDInfosNonID;

$area = cRegistry::getArea();
$sess = cRegistry::getSession();
$client = cRegistry::getClientId();

$backendPath = cRegistry::getBackendPath();

// Start linkchecker
cRegistry::setAppVar('pluginLinkcheckerIsCronjob', true);
$_REQUEST['mode'] = 2;

include_once __DIR__ . '/../includes/include.linkchecker.php';
