<?php

/**
 * This file contains the workflow task overview mask.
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

plugin_include('workflow', 'includes/functions.workflow.php');

/**
 * @var cTemplate $tpl
 * @var string $sFlagTitle
 * @var int $idtpl
 */

$wfa = new WorkflowArtAllocations();
$wfu = new WorkflowUserSequences();
$user = new cApiUser();

$db = cRegistry::getDb();
$db2 = cRegistry::getDb();
$auth = cRegistry::getAuth();
$sess = cRegistry::getSession();
$perm = cRegistry::getPerm();
$cfg = cRegistry::getConfig();
$languageId = cRegistry::getLanguageId();
$clientId = cRegistry::getClientId();
$area = cRegistry::getArea();
$frame = cRegistry::getFrame();

$action = $action ?? '';

$usershow = $usershow ?? '';
$modidartlang = cSecurity::toInteger($modidartlang ?? '0');

ob_start();

if ($usershow == '') {
    $usershow = $auth->getUserId();
}

if (!$perm->have_perm_area_action($area, 'workflow_task_user_select')) {
    $usershow = $auth->getUserId();
}

if ($action === 'workflow_do_action') {
    $selectedAction = "wfselect" . $modidartlang;
    piwf_doWorkflowAction($modidartlang, $GLOBALS[$selectedAction] ?? '');
}

$userSequences = [];
$lastUserSequences = [];
$articles = [];
$currentUserSequenceData = [];

$wfa->select();
while ($wfaItem = $wfa->next()) {
    $wfaId = $wfaItem->get('idartallocation');
    $userSequences[$wfaId] = $wfaItem->get('idusersequence');
    $lastUserSequences[$wfaId] = $wfaItem->get('lastusersequence');
    $articles[$wfaId] = $wfaItem->get('idartlang');
}

$userIds = [];
foreach ($userSequences as $key => $value) {
    $wfu->select("idusersequence = '$value'");
    if (($obj = $wfu->next()) !== false) {
        $userIds[$key] = $obj->get('iduser');
    }
}

foreach ($userIds as $key => $value) {
    $currentUserSequenceData[$key] = false;

    if ($usershow == $value) {
        $currentUserSequenceData[$key] = true;
    }

    if (!$user->loadByPrimaryKey($value)) {
        // Yes, it's a group. Let's try to load the group members!
        $sql = "SELECT user_id FROM " . cDb::getTableName('groupmembers') . " WHERE group_id = '" . $db2->escape($value) . "'";
        $db2->query($sql);

        while ($db2->nextRecord()) {
            if ($db2->f('user_id') == $usershow) {
                $currentUserSequenceData[$key] = true;
            }
        }
    } else {
        if ($value == $usershow) {
            $currentUserSequenceData[$key] = true;
        }
    }

    if ($lastUserSequences[$key] == $userSequences[$key]) {
        $currentUserSequenceData[$key] = false;
    }
}

$tpl->reset();
$tpl->setEncoding('iso-8859-1');
$iIDCat = 0;
$iIDTpl = 0;

if ($perm->have_perm_area_action($area, 'workflow_task_user_select')) {
    $form = new cHTMLForm('showusers', $sess->url("main.php?area=$area&frame=$frame"));
    $form->setVar('area', $area);
    $form->setEvent("submit", "setUsershow();");
    $form->setVar('frame', $frame);
    $form->setVar('action', 'workflow_task_user_select');
    $form->appendContent(i18n("Show users") . ": " . piwf_getUsers("show", $usershow));
    $form->appendContent('<input class="align_middle" type="image" src="' . cRegistry::getBackendUrl() . $cfg['path']['images'] . "submit.gif" . '">');

    $tpl->set('s', 'USERSELECT', $form->render());
} else {
    $tpl->set('s', 'USERSELECT', '');
}

$pageTitle = i18n('Search results') . ' - ' . i18n('Workflow tasks', 'workflow');
$tpl->set('s', 'PAGE_TITLE', $pageTitle);

$tpl->set('s', 'TH_START', i18n("Article"));
$tpl->set('s', 'TH_TEMPLATE', i18n("Template"));
$tpl->set('s', 'TH_ACTIONS', i18n("Actions"));
$tpl->set('s', 'TH_TITLE', i18n("Title"));
$tpl->set('s', 'TH_CHANGED', i18n("Changed"));
$tpl->set('s', 'TH_PUBLISHED', i18n("Published"));
$tpl->set('s', 'TH_WORKFLOW_STEP', i18n("Workflow Step", 'workflow'));
$tpl->set('s', 'TH_WORKFLOW_ACTION', i18n("Workflow Action", 'workflow'));
$tpl->set('s', 'TH_WORKFLOW_EDITOR', i18n("Workflow Editor"));
$tpl->set('s', 'TH_LAST_STATUS', i18n("Last status", 'workflow'));

$currentUserSequence = new WorkflowUserSequence();

$articlesCount = 0;

foreach ($currentUserSequenceData as $key => $value) {
    if ($value) {
        $idartlang = cSecurity::toInteger($articles[$key]);

        $sql = "SELECT B.idcat AS idcat, A.title AS title, A.created AS created, A.lastmodified AS changed,
                       A.idart as idart, E.name as tpl_name, A.idartlang as idartlang, F.idcatlang as idcatlang,
                       B.idcatart as idcatart, A.idlang as art_lang, F.startidartlang as startidartlang
                FROM (" . cDb::getTableName('art_lang') . " AS A,
                     " . cDb::getTableName('cat_art') . " AS B,
                      " . cDb::getTableName('art') . " AS C)
                      LEFT JOIN " . cDb::getTableName('tpl_conf') . " as D ON A.idtplcfg = D.idtplcfg
                      LEFT JOIN " . cDb::getTableName('tpl') . " as E ON D.idtpl = E.`idtpl`
                      LEFT JOIN " . cDb::getTableName('cat_lang') . " as F ON B.idcat = F.`idcat`
                     WHERE A.idartlang = '$idartlang' AND
                           A.idart = B.idart AND
                           A.idart = C.idart AND
                           A.idlang = $languageId AND
                            C.idclient = $clientId;";

        $db->query($sql);

        if ($db->nextRecord()) {
            // $area = 'con';
            $idcat = $db->f('idcat');
            $idart = $db->f('idart');

            // Create javascript multilink
            $multilink = sprintf(
                '<a href="javascript:void(0)" onclick="Con.multiLink(\'%s\', \'%s\', \'%s\', \'%s\')"  title="idart: %d idcatart: %d">%s</a>',
                'right_top',
                $sess->url("main.php?area=con&frame=3&idcat=$idcat&idtpl=$idtpl"),
                'right_bottom',
                $sess->url("main.php?area=con_editart&action=con_edit&frame=4&idcat=$idcat&idtpl=$idtpl&idart=$idart"),
                $db->f('idart'),
                $db->f('idcatart'),
                $db->f('title')
            );

            $laststatus = piwf_getLastWorkflowStatus($idartlang);
            $username = getGroupOrUserName($userIds[$key]);
            $actionSelect = piwf_renderColumn($idcat, $idart, $db->f('idartlang'), 'wfaction');

            $currentUserSequence->loadByPrimaryKey($userSequences[$key]);
            $workflowItem = $currentUserSequence->getWorkflowItem();
            $step = $workflowItem->get('name');
            $description = $workflowItem->get('description');

            $sRowId = sprintf(
                '%d-%d-%d-%d-%d-%d',
                $db->f('idart'),
                $db->f('idartlang'),
                $db->f('idcat'),
                $db->f('idcatlang'),
                $db->f('idcatart'),
                $db->f('art_lang')
            );

            $startFlagTitle = $sFlagTitle ?? '';
            if ($db->f('startidartlang') == $db->f('idartlang')) {
                $makeStartArticleImage = cHTMLImage::img($cfg['path']['images'] . 'isstart1.gif', $startFlagTitle);
            } else {
                $makeStartArticleImage = cHTMLImage::img($cfg['path']['images'] . 'isstart0.gif', $startFlagTitle);
            }

            $_url = sprintf(
                'main.php?subject=%s&amp;area=todo&amp;frame=1&amp;itemtype=idart&amp;itemid=%d&amp;contenido=%s',
                i18n("Reminder"),
                $idart,
                $sess->getId(),
            );
            $reminderHtml = sprintf(
                "<a id=\"m1\" onclick=\"window.open('%s', 'todo', 'scrollbars=yes, height=300, width=550');\" href=\"#\">%s</a>",
                $_url,
                cHTMLImage::img($cfg['path']['images'] . 'but_setreminder.gif', i18n("Set reminder / add to todo list"), ['id' => 'm2'])
            );

            $templateName = $db->f('tpl_name');
            $templateName = empty($templateName)
                ? '--- ' . i18n("None") . ' ---'
                : conHtmlentities($templateName);

            if ($articlesCount === 0) {
                $iIDCat = $db->f('idcat');
                $iIDTpl = $idtpl;
                $tpl->set('s', 'FIRST_ROWID', $sRowId);
            }

            $tpl->set('d', 'START', $makeStartArticleImage);
            $tpl->set('d', 'TITLE', $multilink);
            $tpl->set('d', 'LAST_STATUS', $laststatus);
            $tpl->set('d', 'WORKFLOW_EDITOR', $username);
            $tpl->set('d', 'WORKFLOW_STEP', $step);
            $tpl->set('d', 'WORKFLOW_ACTION', $actionSelect);
            $tpl->set('d', 'TEMPLATE', $templateName);
            $tpl->set('d', 'ROWID', $sRowId);
            $tpl->set('d', 'ACTIONS', $reminderHtml);
            $tpl->next();
            $articlesCount++;
        }
    }
}

if ($articlesCount > 0) {
    $tpl->set('s', 'NO_ARTICLES_ROW', '');
} else {
    $sRow = '<tr><td colspan="8" class="bordercell">' . i18n("No article found.") . '</td></tr>';
    $tpl->set('s', 'NO_ARTICLES_ROW', $sRow);
}

$loadSubNavigation = 'Con.getFrame(\'right_top\').location.href = \'main.php?area=con&frame=3&idcat=' . $iIDCat . '&idtpl=' . $iIDTpl . '&contenido=' . $sess->getId() . "';";
$tpl->set('s', 'SUBNAVI', $loadSubNavigation);

$frame = ob_get_contents();
ob_end_clean();

$tpl->generate(cRegistry::getBackendPath() . $cfg['path']['plugins'] . "workflow/templates/template.workflow_tasks.html");
