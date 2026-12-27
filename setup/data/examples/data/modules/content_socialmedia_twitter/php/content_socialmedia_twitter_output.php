<?php

/**
 * Description: Twitter module
 *
 * @package    Module
 * @subpackage ContentSocialMediaTwitter
 * @version    1.0.1
 * @author     konstantinos.katikak
 * @author     alexander.scheider@4fb.de
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

//get smarty instance
$template = cSmartyFrontend::getInstance();

//get translations
$label_overview = mi18n("OVERVIEW");
$nameLabel = mi18n("TWITTERNAME");
$labelWidth = mi18n("WIDTH");
$labelHeight = mi18n("HEIGHT");
$themeLabel = mi18n("THEME");
$lightThemeLabel = mi18n("LIGHT_THEME");
$darkThemeLabel = mi18n("DARK_THEME");
$showRepliesLabel = mi18n("SHOW_REPLIES");
$labelLinkColor = mi18n("LINK_COLOR");
$labelBorderColor = mi18n("BORDER_COLOR");
$labelRelated = mi18n("LABEL_RELATED");
$labelRelatedExplanation = mi18n("RELATED_EXPLANATION");
$save = mi18n("SAVE");

//get id's
$idartlang = cRegistry::getArticleLanguageId();
$idlang = cRegistry::getLanguageId();
$idclient = cRegistry::getClientId();

//create article object
$art = new cApiArticleLanguage($idartlang);

if (cRegistry::isBackendEditMode()) {
    conSaveContentEntry($idartlang, 'CMS_HTML', 4004, $_POST['show_replies'] ?? '');
}

//if post save values in db
if (cRegistry::isBackendEditMode() && 'POST' === cString::toUpperCase($_SERVER['REQUEST_METHOD']) && $_POST['plugin_type'] == 'twitter') {
    conSaveContentEntry($idartlang, 'CMS_HTML', 4000, $_POST['twitter_name'] ?? '');
    conSaveContentEntry($idartlang, 'CMS_HTML', 4001, $_POST['width'] ?? '');
    conSaveContentEntry($idartlang, 'CMS_HTML', 4002, $_POST['height'] ?? '');
    conSaveContentEntry($idartlang, 'CMS_HTML', 4003, $_POST['theme'] ?? '');
    conSaveContentEntry($idartlang, 'CMS_HTML', 4004, $_POST['show_replies'] ?? '');
    conSaveContentEntry($idartlang, 'CMS_HTML', 4005, $_POST['link_color'] ?? '');
    conSaveContentEntry($idartlang, 'CMS_HTML', 4006, $_POST['border_color'] ?? '');
    conSaveContentEntry($idartlang, 'CMS_HTML', 4007, $_POST['related'] ?? '');
}

//get saved content
$twitterName = strip_tags($art->getContent('CMS_HTML', 4000));
$twitterWidth = strip_tags($art->getContent('CMS_HTML', 4001));
$twitterHeight = strip_tags($art->getContent('CMS_HTML', 4002));
$twitterTheme = strip_tags($art->getContent('CMS_HTML', 4003));
$twitterShowReplies = strip_tags($art->getContent('CMS_HTML', 4004));
$twitterLinkColor = strip_tags($art->getContent('CMS_HTML', 4005));
$twitterBorderColor = strip_tags($art->getContent('CMS_HTML', 4006));
$twitterRelated = strip_tags($art->getContent('CMS_HTML', 4007));


$template->assign('twitterName', $twitterName);
$template->assign('twitterWidth', $twitterWidth);
$template->assign('twitterHeight', $twitterHeight);
$template->assign('twitterTheme', $twitterTheme);
$template->assign('twitterShowReplies', $twitterShowReplies);
$template->assign('twitterLinkColor', $twitterLinkColor);
$template->assign('twitterBorderColor', $twitterBorderColor);
$template->assign('twitterRelated', $twitterRelated);
//if backend mode set some values and display config tpl
if (cRegistry::isBackendEditMode()) {
    $template->assign('label_overview', $label_overview);
    $template->assign('nameLabel', $nameLabel);
    $template->assign('labelWidth', $labelWidth);
    $template->assign('labelHeight', $labelHeight);
    $template->assign('themeLabel', $themeLabel);
    $template->assign('lightThemeLabel', $lightThemeLabel);
    $template->assign('darkThemeLabel', $darkThemeLabel);
    $template->assign('showRepliesLabel', $showRepliesLabel);
    $template->assign('labelLinkColor', $labelLinkColor);
    $template->assign('labelBorderColor', $labelBorderColor);
    $template->assign('labelRelated', $labelRelated);
    $template->assign('labelRelatedExplanation', $labelRelatedExplanation);
    $template->assign('save', $save);

    $template->assign('showRepliesHelp', new cGuiBackendHelpbox(conHtmlSpecialChars(mi18n("SHOWREPLIES_HELP"))));
    $template->assign('relatedExplanationHelp', new cGuiBackendHelpbox(conHtmlSpecialChars(mi18n("RELATEDEXPLANATION_HELP"))));

    $template->display('twitter_config_view.tpl');
} else {
    $template->display('twitter_embed_timeline.tpl');
}

?>
