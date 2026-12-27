<?php

/**
 * Facebook socialmedia module
 * @package    Module
 * @subpackage ContentSocialMediaFacebook
 * @author     alexander.scheider@4fb.de
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

//get smarty instance
$template = cSmartyFrontend::getInstance();

//init vars and objects
$urlLabel = mi18n("URL");
$pluginLabel = mi18n("PLUGIN");
$likeButtonLabel = mi18n("LIKE_BUTTON");
$likeBoxLabel = mi18n("LIKE_BOX");
$layoutLabel = mi18n("LAYOUT");
$standardLabel = mi18n("STANDARD");
$buttonCountLabel = mi18n("BUTTON_COUNT");
$boxCountLabel = mi18n("BOX_COUNT");
$buttonLabel = mi18n("BUTTON");
$showFacesLabel = mi18n("SHOW_FACES");
$showPostsLabel = mi18n("SHOW_POSTS");
$widthLabel = mi18n("WIDTH");
$heightLabel = mi18n("HEIGHT");
$saveLabel = mi18n("SAVE");
$label_overview = mi18n("OVERVIEW_LABEL");
$automaticURLLabel = mi18n("AUTOMATIC_URL_LABEL");
$idartlang = cRegistry::getArticleLanguageId();
$idlang = cRegistry::getLanguageId();
$idclient = cRegistry::getClientId();

//create article object
$art = new cApiArticleLanguage($idartlang);

//if post save values in db
if (cRegistry::isBackendEditMode() && 'POST' === cString::toUpperCase($_SERVER['REQUEST_METHOD']) && $_POST['plugin_type'] == 'facebook') {
    conSaveContentEntry($idartlang, 'CMS_HTML', 1000, $_POST['url']);
    conSaveContentEntry($idartlang, 'CMS_HTML', 1001, $_POST['plugin']);
    conSaveContentEntry($idartlang, 'CMS_HTML', 1002, $_POST['layout']);
    conSaveContentEntry($idartlang, 'CMS_HTML', 1003, $_POST['faces']);
    conSaveContentEntry($idartlang, 'CMS_HTML', 1004, $_POST['posts']);
    conSaveContentEntry($idartlang, 'CMS_HTML', 1005, $_POST['width']);
    conSaveContentEntry($idartlang, 'CMS_HTML', 1006, $_POST['height']);
    conSaveContentEntry($idartlang, 'CMS_HTML', 1007, $_POST['automaticURL']);
}

//get saved content
$url = $art->getContent('CMS_HTML', 1000);
$pluginvalue = $art->getContent('CMS_HTML', 1001);
$layoutvalue = $art->getContent('CMS_HTML', 1002);
$facesvalue = $art->getContent('CMS_HTML', 1003);
$postsvalue = $art->getContent('CMS_HTML', 1004);
$width = $art->getContent('CMS_HTML', 1005);
$height = $art->getContent('CMS_HTML', 1006);
$useAutomaticURL = $art->getContent('CMS_HTML', 1007);
if ($useAutomaticURL == '1') {
    $url = cRegistry::getFrontendUrl() . $art->getLink();
}

//if backend mode set some values and display config tpl
if (cRegistry::isBackendEditMode()) {
    $template->assign('url', $url);
    $template->assign('pluginvalue', $pluginvalue);
    $template->assign('layoutvalue', $layoutvalue);
    $template->assign('facesvalue', $facesvalue);
    $template->assign('postsvalue', $postsvalue);
    $template->assign('width', $width);
    $template->assign('height', $height);
    $template->assign('urlLabel', $urlLabel);
    $template->assign('pluginLabel', $pluginLabel);
    $template->assign('likeButtonLabel', $likeButtonLabel);
    $template->assign('likeBoxLabel', $likeBoxLabel);
    $template->assign('layoutLabel', $layoutLabel);
    $template->assign('standardLabel', $standardLabel);
    $template->assign('buttonCountLabel', $buttonCountLabel);
    $template->assign('boxCountLabel', $boxCountLabel);
    $template->assign('buttonLabel', $buttonLabel);
    $template->assign('showFacesLabel', $showFacesLabel);
    $template->assign('showPostsLabel', $showPostsLabel);
    $template->assign('widthLabel', $widthLabel);
    $template->assign('heightLabel', $heightLabel);
    $template->assign('save', $saveLabel);
    $template->assign('label_overview', $label_overview);
    $template->assign('automaticURLLabel', $automaticURLLabel);
    $template->assign('useAutomaticURL', $useAutomaticURL);

    $template->assign('autoUrlHelp', new cGuiBackendHelpbox(conHtmlSpecialChars(mi18n("AUTO_URL_HELP"))));
    $template->assign('likeButtonHelp', new cGuiBackendHelpbox(conHtmlSpecialChars(mi18n("LIKE_BUTTON_HELP"))));
    $template->assign('likeBoxHelp', new cGuiBackendHelpbox(conHtmlSpecialChars(mi18n("LIKE_BOX_HELP"))));
    $template->assign('standardHelp', new cGuiBackendHelpbox(conHtmlSpecialChars(mi18n("STANDARD_HELP"))));
    $template->assign('buttonCountHelp', new cGuiBackendHelpbox(conHtmlSpecialChars(mi18n("BUTTON_COUNT_HELP"))));
    $template->assign('boxCountHelp', new cGuiBackendHelpbox(conHtmlSpecialChars(mi18n("BOX_COUNT_HELP"))));
    $template->assign('buttonHelp', new cGuiBackendHelpbox(conHtmlSpecialChars(mi18n("BUTTON_HELP"))));
    $template->assign('showFacesHelp', new cGuiBackendHelpbox(conHtmlSpecialChars(mi18n("SHOW_FACES_HELP"))));
    $template->assign('showPostsHelp', new cGuiBackendHelpbox(conHtmlSpecialChars(mi18n("SHOW_POSTS_HELP"))));

    $template->display('facebook_config_view.tpl');
} else {
    //if no url set, set default contenido url
    if ($url == '') {
        $url = 'https://facebook.com/cms.contenido';
    }
    //if no type is set default type
    if ($pluginvalue == '') {
        $pluginvalue = 'like_box';
    }

    cApiPropertyCollection::reset();
    $propColl = new cApiPropertyCollection();
    $propColl->changeClient($idclient);

    $language = $propColl->getValue('idlang', $idlang, 'language', 'code', '');
    $country = $propColl->getValue('idlang', $idlang, 'country', 'code', '');

    $locale = $language . '_' . cString::toUpperCase($country);

    if ($facesvalue != 'true') {
        $facesvalue = 'false';
    }

    if ($postsvalue != 'true') {
        $postsvalue = 'false';
    }

    $template->assign('SHOW_FACES', $facesvalue);
    $template->assign('SHOW_POSTS', $postsvalue);
    $template->assign('LOCALE', $locale);
    $template->assign('WIDTH', $width);
    $template->assign('HEIGHT', $height);
    $template->assign('LAYOUT', $layoutvalue);

    switch ($pluginvalue) {
        case 'like_button':
            $template->assign('URL', urlencode($url));
            $template->display('facebook_like_button.tpl');
            break;
        case 'like_box':
            $template->assign('URL', $url);
            $template->display('facebook_like_box.tpl');
            break;
        default:
            $display = new cGuiNotification();
            $display->displayMessageBox(cGuiNotification::LEVEL_ERROR, 'Please configure facebook plugin!');
    }
}

?>
