<?php

/**
 * Description: XING social plugin
 *
 * @package    Module
 * @subpackage ContentSocialMediaXing
 * @version    1.0.0
 * @author     alexander.scheider@4fb.de
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

$template = cSmartyFrontend::getInstance();

$urlProfileLabel = mi18n("URL_PROFILE");
$lookLabel = mi18n("LOOK");
$nameLabel = mi18n("NAME");
$save = mi18n("SAVE");
$label_overview = mi18n("OVERVIEW");
$idartlang = cRegistry::getArticleLanguageId();
$idlang = cRegistry::getLanguageId();
$idclient = cRegistry::getClientId();
$label_optionIcon = mi18n("OPTIONICON");
$label_optionButton = mi18n("OPTIONBUTTON");

//create article object
$art = new cApiArticleLanguage($idartlang);

//if post save values in db
if (cRegistry::isBackendEditMode() && 'POST' === cString::toUpperCase($_SERVER['REQUEST_METHOD']) && $_POST['plugin_type'] == 'xing') {
    conSaveContentEntry($idartlang, 'CMS_HTML', 2000, $_POST['profile']);
    conSaveContentEntry($idartlang, 'CMS_HTML', 2001, $_POST['look']);
    conSaveContentEntry($idartlang, 'CMS_HTML', 2002, $_POST['name']);
}

//get saved content
$profile = $art->getContent('CMS_HTML', 2000);
$look = $art->getContent('CMS_HTML', 2001);
$name = $art->getContent('CMS_HTML', 2002);

//if backend mode set some values and display config tpl
if (cRegistry::isBackendEditMode()) {
    $template->assign('urlProfileLabel', $urlProfileLabel);
    $template->assign('lookLabel', $lookLabel);
    $template->assign('nameLabel', $nameLabel);
    $template->assign('save', $save);
    $template->assign('label_overview', $label_overview);

    $template->assign('label_optionIcon', $label_optionIcon);
    $template->assign('label_optionButton', $label_optionButton);

    $template->assign('profile', $profile);
    $template->assign('look', $look);
    $template->assign('name', $name);

    $template->display('xing_config_view.tpl');
} else {
    if ($profile != '' && $look != '') {
        $template->assign('NAME', $name);
        $template->assign('URL', $profile);

        if ($look == 'small') {
            $template->display('xing_small.tpl');
        } elseif ($look == 'big') {
            $template->display('xing_big.tpl');
        }
    }
}

?>
