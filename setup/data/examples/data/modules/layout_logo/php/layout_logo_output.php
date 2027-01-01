<?php

/**
 * description: site logo
 *
 * @package    Module
 * @subpackage LayoutLogo
 * @author     Timo.trautmann@4fb.de
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

// use template to display navigation
$template = cSmartyFrontend::getInstance();
$template->assign('href', cUri::getInstance()->build(['lang' => cRegistry::getLanguageId()]));
$template->display('get.tpl');

?>
