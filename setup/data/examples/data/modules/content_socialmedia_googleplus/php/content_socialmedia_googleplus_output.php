<?php

/**
 * Description: Google Plus
 *
 * @package    Module
 * @subpackage ContentSocialMediaGooglePlus
 * @version    1.0.0
 * @author     unknown
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

$template = cSmartyFrontend::getInstance();

$urlLabel = mi18n("URL");
$automaticURLLabel = mi18n("AUTOMATIC_URL_LABEL");
$lookLabel = mi18n("LOOK");
$normalLabel = mi18n("NORMAL") . ' (24px)';
$smallLabel = mi18n("SMALL") . ' (15px)';
$mediumLabel = mi18n("MEDIUM") . ' (20px)';
$tallLabel = mi18n("TALL") . ' (60px)';
$displayCounterLabel = mi18n("DISPLAY_COUNTER");
$label_overview = mi18n("OVERVIEW");
$saveLabel = mi18n("SAVE");

$idartlang = cRegistry::getArticleLanguageId();
$idlang = cRegistry::getLanguageId();
$idclient = cRegistry::getClientId();

//create article object
$art = new cApiArticleLanguage($idartlang);

//if post save values in db
if (cRegistry::isBackendEditMode() && 'POST' === cString::toUpperCase($_SERVER['REQUEST_METHOD']) && $_POST['plugin_type'] == 'gplus') {

    // CON-2174
    $url = $_POST['url'];
    if (null === parse_url($url, PHP_URL_SCHEME)) {
        $url = 'https://' . $url;
    }

    conSaveContentEntry($idartlang, 'CMS_HTML', 3000, $url);
    conSaveContentEntry($idartlang, 'CMS_HTML', 3001, $_POST['size']);
    conSaveContentEntry($idartlang, 'CMS_HTML', 3002, $_POST['counter']);
    conSaveContentEntry($idartlang, 'CMS_HTML', 3003, $_POST['currentArticleUrl']);
}

//get saved content
$url = $art->getContent('CMS_HTML', 3000);
$size = $art->getContent('CMS_HTML', 3001);
$counter = $art->getContent('CMS_HTML', 3002);
$currentArticleUrl = $art->getContent('CMS_HTML', 3003);

if ($currentArticleUrl == '1') {
    $url = cRegistry::getFrontendUrl() . $art->getLink();
}

//if backend mode set some values and display config tpl
if (cRegistry::isBackendEditMode()) {
    $template->assign('url', $url);
    $template->assign('size', $size);
    $template->assign('counter', $counter);
    $template->assign('urlLabel', $urlLabel);
    $template->assign('lookLabel', $lookLabel);
    $template->assign('normalLabel', $normalLabel);
    $template->assign('smallLabel', $smallLabel);
    $template->assign('mediumLabel', $mediumLabel);
    $template->assign('tallLabel', $tallLabel);
    $template->assign('displayCounterLabel', $displayCounterLabel);
    $template->assign('save', $saveLabel);
    $template->assign('label_overview', $label_overview);
    $template->assign('automaticURLLabel', $automaticURLLabel);
    $template->assign('currentArticleUrl', $currentArticleUrl);

    $template->assign('urlHelp', new cGuiBackendHelpbox(conHtmlSpecialChars(mi18n("URL_HELP"))));
    $template->assign('normalHelp', new cGuiBackendHelpbox(conHtmlSpecialChars(mi18n("NORMAL_HELP"))));
    $template->assign('smallHelp', new cGuiBackendHelpbox(conHtmlSpecialChars(mi18n("SMALL_HELP"))));
    $template->assign('mediumHelp', new cGuiBackendHelpbox(conHtmlSpecialChars(mi18n("MEDIUM_HELP"))));
    $template->assign('tallHelp', new cGuiBackendHelpbox(conHtmlSpecialChars(mi18n("TALL_HELP"))));
    $template->assign('counterHelp', new cGuiBackendHelpbox(conHtmlSpecialChars(mi18n("COUNTER_HELP"))));

    $template->display('google_plus_config_view.tpl');
} else {

    if ($size == 'standard') {
        $template->assign('LAYOUT', '');
    } else {
        $template->assign('LAYOUT', ' size="' . conHtmlSpecialChars($size) . '"');
    }

    if ($counter) {
        $template->assign('SHOW_COUNT', '');
    } else {
        $template->assign('SHOW_COUNT', ' annotation="none"');
    }

    if ($url != '') {
        $template->assign('URL', ' href="' . urlencode($url) . '"');
    } else {
        $template->assign('URL', '');
    }

    $langObj = new cApiLanguage($idlang);
    $locale = $langObj->getProperty('language', 'code');

    $template->assign('LOCALE', $locale);
    $template->display('google_plus.tpl');
}

?>
