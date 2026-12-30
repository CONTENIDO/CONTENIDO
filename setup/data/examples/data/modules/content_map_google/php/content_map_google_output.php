<?php

/**
 * description: google map
 *
 * @package    Module
 * @subpackage ContentMapGoogle
 * @author     alexander.scheider@4fb.de
 * @author     marcus.gnass@4fb.de
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

$template = cSmartyFrontend::getInstance();
$template->assign('isBackendEditMode', cRegistry::isBackendEditMode());
$template->assign(
    'trans',
    [
        'header' => mi18n("HEADER"),
        'address' => mi18n("ADDRESS"),
        'latitude' => mi18n("LATITUDE"),
        'longitude' => mi18n("LONGITUDE"),
        'markerTitle' => mi18n("MARKER_TITLE"),
        'wayDescription' => mi18n("WAY_DESCRIPTION"),
    ]
);
$template->assign('header', "CMS_HTMLHEAD[600]");
$template->assign('address', "CMS_HTML[601]");
$template->assign('lat', "CMS_TEXT[602]");
$template->assign('lng', "CMS_TEXT[603]");
$template->assign('googlekey', conHtmlEntityDecode(getEffectiveSetting('maps', 'googlekey')));
$template->assign('markerTitle', "CMS_HTML[604]");
$template->assign('way', "CMS_HTML[605]");
$template->display('get.tpl');

?>
