<?php

/**
 * description: standard image
 *
 * @package    Module
 * @subpackage ContentImage
 * @author     marcus.gnass@4fb.de
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

// assert framework initialization
defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

// get image source from content type IMG with index 1
$imageSource = "CMS_IMG[1]";
// get description as content type IMGDESCR with index 1
$imageDescription = "CMS_IMGDESCR[1]";

// get editor as content type IMGEDITOR with index 1
// skip IMGEDITOR in frontend cause it displays the image too!
if (cRegistry::isBackendEditMode()) {
    $imageEditor = "CMS_IMGEDITOR[1]";
} else {
    $imageEditor = '';
}

$image = null;

// build class containing all data necessary to display image
// therefor the image dimensions have to be determined
if (0 < cString::getStringLength($imageSource)) {
    $clientConfig = cRegistry::getClientConfig(cRegistry::getClientId());
    $filename = str_replace($clientConfig['upl']['htmlpath'], $clientConfig['upl']['path'], $imageSource);
    $result = getimagesize($filename);
    if ($result !== false) {
        $image = new stdClass();
        $image->src = $imageSource;
        $image->alt = $imageDescription;
        $image->width = $result[0];
        $image->height = $result[1];
    } else {
        cWarning(sprintf('Module content_image: Unable to get image size of %s', $filename));
    }
}

// When in backend edit mode add a label so the author
// knows what to type in the shown field.
if (cRegistry::isBackendEditMode()) {
    $label = mi18n("LABEL_IMAGE");
} else {
    $label = '';
}

// use smarty template to output header text
$template = cSmartyFrontend::getInstance();
$template->assign('label', $label);
$template->assign('editor', $imageEditor);
$template->assign('image', $image);
$template->display('get.tpl');

?>
