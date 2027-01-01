<?php

/**
 * This file contains the workflow list.
 *
 * @package    Plugin
 * @subpackage Workflow
 * @author     Timo Hummel
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

$requestIdWorkflow = cSecurity::toInteger($_GET['idworkflow'] ?? '0');

$page = new cGuiPage('workflow_list', 'workflow');
$page->addStyle('workflow.css');
$workflows = new Workflows();

$cfg = cRegistry::getConfig();
$clientId = cRegistry::getClientId();
$languageId = cRegistry::getLanguageId();
$delTitle = i18n('Delete workflow', 'workflow');

$page->addScript('parameterCollector.js');

$ui = new cGuiMenu();
$workflows->select("idclient = '$clientId' AND idlang = '$languageId'");

while ($workflow = $workflows->next()) {
    $wfId = cSecurity::toInteger($workflow->getField('idworkflow'));
    $wfName = preg_replace("/\"/", '', ($workflow->getField('name')));
    $wfDescription = preg_replace("/\"/", '', ($workflow->getField('description')));

    $ui->setId($wfId, $wfId);
    $ui->setTitle($wfId, $wfName);

    // Create the link to show/edit the workflow
    $link = new cHTMLLink();
    $link->setClass('show_item')
        ->setLink('javascript:void(0)')
        ->setAlt($wfDescription)
        ->setAttribute('data-action', 'workflow_show');
    $ui->setLink($wfId, $link);

    // Delete recipient
    $image = new cHTMLImage($cfg['path']['images'] . 'delete.gif');
    $image->setAlt($delTitle);
    $delete = new cHTMLLink();
    $delete->setLink('javascript:void(0)')
        ->setClass('con_img_button')
        ->setAlt($delTitle)
        ->setAttribute('data-action', 'workflow_delete')
        ->setContent($image->render());
    $ui->setActions($wfId, 'delete', $delete->render());

    if ($wfId == $requestIdWorkflow) {
        $ui->setMarked($wfId);
    }
}

$page->set('s', 'DELETE_MESSAGE', i18n("Do you really want to delete the following workflow:<br><br>%s<br>", 'workflow'));
$page->set('s', 'CONTENT', $ui->render(0));

$page->render();
