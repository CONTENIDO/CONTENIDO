<?php

/**
 * description: top login
 *
 * @package    Module
 * @subpackage LoginTop
 * @author     Timo.trautmann@4fb.de
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

// assert framework initialization
defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

// get client settings
$loginIdart = getEffectiveSetting('login', 'idart', 1);

$active = '';
$link = 'front_content.php?idart=' . $loginIdart;
$label = mi18n("LOGIN");

$curIdart = cRegistry::getArticleId();
if ($curIdart == $loginIdart) {
    $active = 'active';
}

$curAuth = cRegistry::getAuth();
if ($curAuth->getUserId() != '' && $curAuth->getUserId() != cAuth::AUTH_UID_NOBODY) {
    $link = 'front_content.php?logout=true';
    $label = mi18n("LOGOUT");
}

// use template to display navigation
$template = cSmartyFrontend::getInstance();
$template->assign('link', $link);
$template->assign('active', $active);
$template->assign('label', $label);
$template->display('get.tpl');

?>
