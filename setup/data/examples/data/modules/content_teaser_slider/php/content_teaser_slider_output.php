<?php

/**
 * description: standard teaser - sliding element
 *
 * @package    Module
 * @subpackage ContentTeaserSlider
 * @author     Timo.trautmann@4fb.de
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

mi18n("MORE");

// Get teaser output

ob_start();

echo "CMS_TEASER[1]";

$teaser = ob_get_contents();

ob_end_clean();

// use smarty template to output header text
$template = cSmartyFrontend::getInstance();
$template->assign('backend', cRegistry::isBackendEditMode());
$template->assign('label', mi18n("LABEL_TEXT"));
$template->assign('teaser', $teaser);
$template->display('get.tpl');

?>
