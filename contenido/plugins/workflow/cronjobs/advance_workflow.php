<?php

/**
 * This file contains the advances to the next step if the time limit is "over".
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

$cfg = cRegistry::getConfig();

require_once $cfg['path']['contenido_config'] . 'cfg_actions.inc.php';
cInclude('includes', 'functions.con.php');
plugin_include('workflow', 'includes/functions.workflow.php');

$workflowUserSequences = new WorkflowUserSequences();

$workflowArtAllocations = new WorkflowArtAllocations();
$workflowArtAllocations->select();

foreach ($workflowArtAllocations->getItems() as $workflowArtAllocation) {
    $startTime = $workflowArtAllocation->get('starttime');
    $articleLanguageId = $workflowArtAllocation->get('idartlang');
    $lastUserSequenceId = $workflowArtAllocation->get('lastusersequence');

    $userSequence = piwf_getCurrentUserSequence((int) $articleLanguageId, 0);
    if (!$userSequence) {
        continue;
    }

    if ($userSequence != $lastUserSequenceId) {
        $workflowUserSequences->select('`idusersequence` = ' . $userSequence);

        $workflowUserSequence = $workflowUserSequences->next();
        if (!$workflowUserSequence) {
            cWarning("Could not load workflow user sequence '$userSequence'.");
            continue;
        }

        $workflowItemId = cSecurity::toInteger($workflowUserSequence->get('idworkflowitem'));
        $pos = cSecurity::toInteger($workflowUserSequence->get('position'));
        $timeUnit = $workflowUserSequence->get('timeunit');
        $timeLimit = cSecurity::toInteger($workflowUserSequence->get('timelimit'));

        $startTime = strtotime($startTime);
        $maxTime = WorkflowHelper::makeMaxTime($startTime, $timeLimit, $timeUnit);

        if ($maxTime < time()) {
            $pos = $pos + 1;
            $workflowUserSequences->select("`idworkflowitem` = '$workflowItemId' AND `position` = $pos");
            if ($workflowUserSequence = $workflowUserSequences->next()) {
                $workflowArtAllocation->set('idusersequence', $workflowUserSequence->get('idusersequence'));
                $workflowArtAllocation->store();
            }
        }
    }
}
