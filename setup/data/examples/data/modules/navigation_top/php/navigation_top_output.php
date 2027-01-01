<?php

/**
 * description: top navigation
 *
 * @package    Module
 * @subpackage NavigationTop
 * @author     marcus.gnass@4fb.de
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

// assert framework initialization
defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

// get client settings
$rootIdcat = cSecurity::toInteger(getEffectiveSetting('navigation_top', 'idcat', 1));
$depth = cSecurity::toInteger(getEffectiveSetting('navigation_top', 'depth', 3));

// get category tree
$categoryHelper = cCategoryHelper::getInstance();
$categoryHelper->setAuth(cRegistry::getAuth());
$tree = $categoryHelper->getSubCategories($rootIdcat, $depth);

// get path (breadcrumb) of current category
$path = array_map(function (cApiCategoryLanguage $categoryLanguage) {
    return $categoryLanguage->get('idcat');
}, $categoryHelper->getCategoryPath(cRegistry::getCategoryId()));

// use template to display navigation
$template = cSmartyFrontend::getInstance();
$template->assign('tree', $tree);
$template->assign('path', $path);
$template->display('get.tpl');

?>
