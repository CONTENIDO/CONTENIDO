<?php

/**
 * This file contains the workflow functions.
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

cInclude('includes', 'functions.con.php');

/**
 * @throws cDbException|cException|cInvalidArgumentException
 */
function piwf_getUsers(int|string $listId, int|string $default): string
{
    $cfg = cRegistry::getConfig();
    $auth = cRegistry::getAuth();

    $userColl = new cApiUserCollection();
    $users = $userColl->getAccessibleUsers($auth->getPermsArray());
    $groupColl = new cApiGroupCollection();
    $groups = $groupColl->getAccessibleGroups($auth->getPermsArray());

    $tpl2 = new cTemplate();
    $tpl2->set('s', 'NAME', 'user' . $listId);
    $tpl2->set('s', 'CLASS', 'text_small');
    $tpl2->set('s', 'OPTIONS', 'size=1');

    $tpl2->set('d', 'VALUE', 0);
    $tpl2->set('d', 'CAPTION', '--- ' . i18n("None", "workflow") . ' ---');
    if ($default == 0) {
        $tpl2->set('d', 'SELECTED', 'SELECTED');
    } else {
        $tpl2->set('d', 'SELECTED', '');
    }
    $tpl2->next();

    foreach ($users as $key => $value) {
        $tpl2->set('d', 'VALUE', $key);
        $tpl2->set('d', 'CAPTION', $value['realname'] . " (" . $value['username'] . ")");

        if ($default == $key) {
            $tpl2->set('d', 'SELECTED', 'SELECTED');
        } else {
            $tpl2->set('d', 'SELECTED', '');
        }

        $tpl2->next();
    }

    $tpl2->set('d', 'VALUE', '0');
    $tpl2->set('d', 'CAPTION', '------------------------------------');
    $tpl2->set('d', 'SELECTED', 'disabled');
    $tpl2->next();

    foreach ($groups as $key => $value) {
        $tpl2->set('d', 'VALUE', $key);
        $tpl2->set('d', 'CAPTION', $value['groupname']);

        if ($default == $key) {
            $tpl2->set('d', 'SELECTED', 'SELECTED');
        } else {
            $tpl2->set('d', 'SELECTED', '');
        }

        $tpl2->next();
    }

    return $tpl2->generate($cfg['path']['templates'] . $cfg['templates']['generic_select'], true);
}

/**
 * @throws cDbException|cException
 */
function piwf_isCurrentEditor(string $userId): bool
{
    $auth = cRegistry::getAuth();

    // Check if the UID is a group. If yes, check if we are in it
    $user = new cApiUser();
    if (!$user->loadByPrimaryKey($userId)) {
        $db2 = cRegistry::getDb();

        // Yes, it's a group. Let's try to load the group members!
        $sql = "SELECT `user_id` FROM `%s` WHERE `group_id` = '%s'";
        $db2->query($sql, cDb::getTableName('groupmembers'), $userId);
        while ($db2->nextRecord()) {
            if ($db2->f('user_id') == $auth->getUserId()) {
                return true;
            }
        }
    } else {
        if ($userId == $auth->getUserId()) {
            return true;
        }
    }

    return false;
}

/**
 * @throws cDbException|cException|cInvalidArgumentException
 */
function piwf_getActionSelect(int $articleLanguageId, int $userSequenceId): ?string
{
    $articleLanguageId = cSecurity::toInteger($articleLanguageId);
    $userSequenceId = cSecurity::toInteger($userSequenceId);

    $cfg = cRegistry::getConfig();

    $workflowActions = new WorkflowActions();
    $allActions = $workflowActions->getAvailableWorkflowActions();

    $wfSelect = new cTemplate();
    $wfSelect->set('s', 'NAME', 'wfselect' . $articleLanguageId);
    $wfSelect->set('s', 'CLASS', 'text_medium');

    $userSequence = new WorkflowUserSequence();
    $userSequence->loadByPrimaryKey($userSequenceId);

    $workflowItem = $userSequence->getWorkflowItem();
    if (!$workflowItem) {
        return null;
    }

    $wfRights = $workflowItem->getStepRights();

    $lastStep = 0;
    $artAllocation = new WorkflowArtAllocations();
    $artAllocation->select("idartlang = '$articleLanguageId'");
    if (($obj = $artAllocation->next()) !== false) {
        $lastStep = cSecurity::toInteger($obj->get('lastusersequence'));
    }

    $bExistOption = false;
    if ($lastStep != $userSequenceId) {
        $wfSelect->set('d', 'VALUE', 'next');
        $wfSelect->set('d', 'CAPTION', i18n("Confirm", "workflow"));
        $wfSelect->set('d', 'SELECTED', 'SELECTED');
        $wfSelect->next();
        $bExistOption = true;
    }

    if ($wfRights['last']) {
        $wfSelect->set('d', 'VALUE', 'last');
        $wfSelect->set('d', 'CAPTION', i18n("Back to last editor", "workflow"));
        $wfSelect->set('d', 'SELECTED', '');
        $wfSelect->next();
        $bExistOption = true;
    }

    if ($wfRights['reject']) {
        $wfSelect->set('d', 'VALUE', 'reject');
        $wfSelect->set('d', 'CAPTION', i18n("Reject article", "workflow"));
        $wfSelect->set('d', 'SELECTED', '');
        $wfSelect->next();
        $bExistOption = true;
    }

    if ($wfRights['revise']) {
        $wfSelect->set('d', 'VALUE', 'revise');
        $wfSelect->set('d', 'CAPTION', i18n("Revise article", "workflow"));
        $wfSelect->set('d', 'SELECTED', '');
        $wfSelect->next();
        $bExistOption = true;
    }

    if ($bExistOption) {
        return (string) $wfSelect->generate(
            $cfg['path']['templates'] . $cfg['templates']['generic_select'],
            true
        );
    }

    return null;
}

/**
 * function for inserting todos in wokflow_art_allocation used, when a workflow
 * is associated with a category in content->category
 *
 * @throws cDbException|cException|cInvalidArgumentException
 */
function piwf_setUserSequence(int $articleLanguageId, int $defaultWorkflowId): bool
{
    $wfaa = new WorkflowArtAllocations();
    $wfaa->select("idartlang = $articleLanguageId");

    if (($associatedUserSequence = $wfaa->next()) !== false) {
        $idartallocation = $associatedUserSequence->get('idartallocation');
        $wfaa->delete($idartallocation);
    }

    if ($defaultWorkflowId > 0) {
        $newObj = $wfaa->create($articleLanguageId);
        if (!$newObj) {
            return false;
        }

        // Get the first idusersequence for the new item
        $workflowItems = new WorkflowItems();
        $workflowItems->select("idworkflow = $defaultWorkflowId AND position = 1");
        $firsItemId = 0;
        if (($obj = $workflowItems->next()) !== false) {
            $firsItemId = cSecurity::toInteger($obj->get('idworkflowitem'));
        }

        $workflowUserSequences = new WorkflowUserSequences();
        $workflowUserSequences->select("idworkflowitem = $firsItemId AND position = 1'");

        if (($obj = $workflowUserSequences->next()) !== false) {
            $firstIDUserSequence = $obj->get('idusersequence');
        }

        $newObj->set('idusersequence', $firstIDUserSequence ?? 0);
        $newObj->store();

        return true;
    }

    return false;
}

/**
 * Returns current user sequence, either from workflow article allocations or
 * from workflow user sequences.
 *
 * @return ?int Id of found user sequence or null
 * @throws cDbException|cException
 */
function piwf_getCurrentUserSequence(int $articleLanguageId, int $defaultWorkflowId): ?int
{
    $wfaa = new WorkflowArtAllocations();
    $wfaa->select("idartlang = $articleLanguageId");
    $userSequenceId = 0;

    if (($associatedUserSequence = $wfaa->next()) !== false) {
        $userSequenceId = $associatedUserSequence->get('idusersequence');
    }

    if ($userSequenceId == 0) {
        if ($associatedUserSequence) {
            $newObj = $associatedUserSequence;
        } else {
            $newObj = $wfaa->create($articleLanguageId);
            if (!$newObj) {
                return null;
            }
        }

        // Get the first idusersequence for the new item
        $workflowItems = new WorkflowItems();
        $workflowItems->select("idworkflow = $defaultWorkflowId AND position = 1");
        $firsItemId = 0;
        if (($obj = $workflowItems->next()) !== false) {
            $firsItemId = (int) $obj->get('idworkflowitem');
        }

        $workflowUserSequences = new WorkflowUserSequences();
        $workflowUserSequences->select("idworkflowitem = $firsItemId AND position = 1");

        if (($obj = $workflowUserSequences->next()) !== false) {
            $firstIDUserSequence = (int) $obj->get('idusersequence');
        }

        $newObj->set('idusersequence', $firstIDUserSequence ?? 0);
        $newObj->store();

        $userSequenceId = $newObj->get('idusersequence');
    }

    return (int) $userSequenceId;
}

/**
 * @throws cDbException|cException
 */
function piwf_getLastWorkflowStatus(int $articleLanguageId): ?string
{
    $articleLanguageId = cSecurity::toInteger($articleLanguageId);

    $wfaa = new WorkflowArtAllocations();
    $wfaa->select("idartlang = $articleLanguageId");
    $associatedUserSequence = $wfaa->next();
    if (!$associatedUserSequence) {
        return null;
    }

    $laststatus = $associatedUserSequence->get('laststatus');

    return match ($laststatus) {
        "reject" => (i18n("Rejected", "workflow")),
        "revise" => (i18n("Revised", "workflow")),
        "last" => (i18n("Last", "workflow")),
        "confirm" => (i18n("Confirmed", "workflow")),
        default => (i18n("None", "workflow")),
    };
}

/**
 * @throws cDbException|cException
 */
function piwf_doWorkflowAction(int $articleLanguageId, string $action): void
{
    $idcat = cRegistry::getCategoryId();

    switch ($action) {
        case "last":
            $artAllocations = new WorkflowArtAllocations();
            $artAllocations->select("idartlang = {$articleLanguageId}");

            if (($obj = $artAllocations->next()) !== false) {
                $userSequence = new WorkflowUserSequence();
                $userSequence->loadByPrimaryKey($obj->get('idusersequence'));

                $workflowItem = $userSequence->getWorkflowItem();
                if (!$workflowItem) {
                    return;
                }

                $idworkflow = cSecurity::toInteger($workflowItem->get('idworkflow'));
                $newPos = cSecurity::toInteger($workflowItem->get('position') - 1);
                if ($newPos < 1) {
                    $newPos = 1;
                }

                $workflowItems = new WorkflowItems();
                $workflowItems->select("idworkflow = $idworkflow AND position = " . $newPos);

                if (($nextObj = $workflowItems->next()) !== false) {
                    $userSequences = new WorkflowUserSequences();
                    $workflowItemId = cSecurity::toInteger($nextObj->get('idworkflowitem'));
                    $userSequences->select("idworkflowitem = $workflowItemId");

                    if (($nextSeqObj = $userSequences->next()) !== false) {
                        $obj->set('lastusersequence', $obj->get('idusersequence'));
                        $obj->set('idusersequence', $nextSeqObj->get('idusersequence'));
                        $obj->set('laststatus', "last");
                        $obj->store();
                    }
                }
            }
            break;
        case "next":
            $artAllocations = new WorkflowArtAllocations();
            $artAllocations->select("idartlang = {$articleLanguageId}");

            if (($obj = $artAllocations->next()) !== false) {
                $userSequence = new WorkflowUserSequence();
                $userSequence->loadByPrimaryKey($obj->get('idusersequence'));

                $workflowItem = $userSequence->getWorkflowItem();
                if (!$workflowItem) {
                    return;
                }

                $idworkflow = cSecurity::toInteger($workflowItem->get('idworkflow'));
                $newPos = cSecurity::toInteger($workflowItem->get('position') + 1);

                $workflowItems = new WorkflowItems();
                $workflowItems->select("idworkflow = $idworkflow AND position = " . $newPos);

                if (($nextObj = $workflowItems->next()) !== false) {
                    $userSequences = new WorkflowUserSequences();
                    $workflowItemId = cSecurity::toInteger($nextObj->get('idworkflowitem'));
                    $userSequences->select("idworkflowitem = $workflowItemId");

                    if (($nextSeqObj = $userSequences->next()) !== false) {
                        $obj->set('lastusersequence', '10');
                        $obj->set('idusersequence', $nextSeqObj->get('idusersequence'));
                        $obj->set('laststatus', "confirm");
                        $obj->store();
                    }
                } else {
                    $workflowItems->select("idworkflow = $idworkflow AND position = " . (int)$workflowItem->get('position'));
                    if (($nextObj = $workflowItems->next()) !== false) {
                        $userSequences = new WorkflowUserSequences();
                        $workflowItemId = cSecurity::toInteger($nextObj->get('idworkflowitem'));
                        $userSequences->select("idworkflowitem = $workflowItemId");

                        if (($nextSeqObj = $userSequences->next()) !== false) {
                            $obj->set('lastusersequence', $obj->get('idusersequence'));
                            $obj->set('idusersequence', $nextSeqObj->get('idusersequence'));
                            $obj->set('laststatus', "confirm");
                            $obj->store();
                        }
                    }
                }
            }
            break;
        case "reject":
            $artAllocations = new WorkflowArtAllocations();
            $artAllocations->select("idartlang = {$articleLanguageId}");

            if (($obj = $artAllocations->next()) !== false) {
                $userSequence = new WorkflowUserSequence();
                $userSequence->loadByPrimaryKey($obj->get('idusersequence'));

                $workflowItem = $userSequence->getWorkflowItem();
                if (!$workflowItem) {
                    return;
                }

                $idworkflow = cSecurity::toInteger($workflowItem->get('idworkflow'));
                $newPos = 1;

                $workflowItems = new WorkflowItems();
                $workflowItems->select("idworkflow = $idworkflow AND position = " . $newPos);

                if (($nextObj = $workflowItems->next()) !== false) {
                    $userSequences = new WorkflowUserSequences();
                    $workflowItemId = cSecurity::toInteger($nextObj->get('idworkflowitem'));
                    $userSequences->select("idworkflowitem = $workflowItemId");

                    if (($nextSeqObj = $userSequences->next()) !== false) {
                        $obj->set('lastusersequence', $obj->get('idusersequence'));
                        $obj->set('idusersequence', $nextSeqObj->get('idusersequence'));
                        $obj->set('laststatus', "reject");
                        $obj->store();
                    }
                }
            }
            break;

        case "revise":
            $db = cRegistry::getDb();
            $sql = "SELECT `idart`, `idlang` FROM `%s` WHERE `idartlang` = %d";
            $db->query($sql, cDb::getTableName('art_lang'), $articleLanguageId);
            $db->nextRecord();
            $articleId = (int) $db->f('idart');

            $newidart = conCopyArticle($articleId, $idcat, "foo");

            break;
        default:
    }
}

/**
 * @throws cDbException|cException
 */
function piwf_getWorkflowForUserSequence(int $userSequenceId): ?int
{
    $userSequences = new WorkflowUserSequences();
    $userSequences->select("`idusersequence` = $userSequenceId");

    if (($obj = $userSequences->next()) !== false) {
        $workflowItemId = cSecurity::toInteger($obj->get('idworkflowitem'));
        $workflowItems = new WorkflowItems();
        $workflowItems->select("`idworkflowitem` = '$workflowItemId'");
        if (($obj = $workflowItems->next()) !== false) {
            return (int) $obj->get('idworkflow');
        }
    }

    return null;
}

function piwf_workflowSelect(int|string $listId, int $default, int $categoryId): string
{
    global $workflowSelectBox;

    $cfg = cRegistry::getConfig();

    $oSelectBox = new cHTMLSelectElement('workflow');
    $oSelectBox = $workflowSelectBox;

    $default = cSecurity::toInteger($default);
    $workflowSelectBox->updateAttributes([
        "id" => "wfselect" . $categoryId
    ]);
    $workflowSelectBox->updateAttributes([
        "name" => "wfselect" . $categoryId
    ]);
    $workflowSelectBox->setDefault($default);

    $sButton = '<a href="javascript:setWorkflow(' . $categoryId . ', \'' . "wfselect" . $categoryId . '\')"><img src="' . $cfg['path']['images'] . 'submit.gif" alt="" class="spaced"></a>';

    return $workflowSelectBox->render() . $sButton;
}

function piwf_workflowInherit(int $categoryId): string
{
    $cfg = cRegistry::getConfig();
    $frame = cRegistry::getFrame();
    $area = cRegistry::getArea();
    $sess = cRegistry::getSession();

    $url = $sess->url("main.php?area=$area&frame=$frame&modidcat=$categoryId&action=workflow_inherit_down");

    return '<a class="con_img_button mgr5" href="' . $url . '"><img src="' . $cfg['path']['images'] . 'pfeil_runter.gif" alt="" title="' . i18n("Inherit workflow to sub-categories", "workflow") . '"></a>';
}

/**
 * @throws cDbException|cException
 */
function piwf_getWorkflowForCat(int $categoryId): int
{
    $lang = cRegistry::getLanguageId();

    $idcatlang = piwf_getCatLang($categoryId, $lang);
    if (!$idcatlang) {
        return 0;
    }
    $workflows = new WorkflowAllocations();
    $workflows->select('idcatlang = ' . $idcatlang);
    if (($obj = $workflows->next()) !== false) {
        // Sanity: Check if the workflow still exists
        $workflow = new Workflow();
        $res = $workflow->loadByPrimaryKey($obj->get('idworkflow'));
        return $res ? cSecurity::toInteger($obj->get('idworkflow')) : 0;
    }

    return 0;
}

/**
 * @throws cDbException
 */
function piwf_getCatLang(int $categoryId, int $languageId): int
{
    // Get the idcatlang
    $oCatLangColl = new cApiCategoryLanguageCollection();
    $aIds = $oCatLangColl->getIdsByWhereClause('idlang = ' . $languageId . ' AND idcat = ' . $categoryId);

    return (count($aIds) > 0) ? cSecurity::toInteger($aIds[0]) : 0;
}


/**
 * Returns the template (workflow select and button) to add to the category overview table.
 *
 * @throws cDbException|cException|cInvalidArgumentException
 */
function piwf_prepareWorkflowItems(): string
{
    global $modidcat, $workflowSelectBox, $workflowworkflows, $tpl;

    $action = cRegistry::getAction();
    $client = cRegistry::getClientId();
    $lang = cRegistry::getLanguageId();
    $cfg = cRegistry::getConfig();

    $workflowworkflows = new Workflows();

    if ($action === 'workflow_inherit_down') {
        $tmp = strDeeperCategoriesArray((int) $modidcat);
        $asWorkflowId = piwf_getWorkflowForCat((int) $modidcat);

        $wfa = new WorkflowAllocations();

        foreach ($tmp as $tmp_cat) {
            $idcatlang = piwf_getCatLang((int) $tmp_cat, $lang);

            if ($asWorkflowId == 0) {
                $wfa->select("idcatlang = $idcatlang");

                if (($item = $wfa->next()) !== false) {
                    $wfa->delete($item->get('idallocation'));
                    // delete user sequences for listing in tasklist for each
                    // included article
                    $oArticles = new cArticleCollector([
                        'idcat' => $idcatlang,
                        'start' => true,
                        'offline' => true
                    ]);
                    while ($oArticle = $oArticles->nextArticle()) {
                        piwf_setUserSequence((int) $oArticle->getField('idartlang'), -1);
                    }
                }
            } else {
                $wfa->select("idcatlang = $idcatlang");

                if (($item = $wfa->next()) !== false) {
                    $item->setWorkflow($asWorkflowId);
                    $item->store();
                } else {
                    $wfa->create($asWorkflowId, $idcatlang);
                    // generate user sequences for listing in tasklist for each
                    // included article
                    $oArticles = new cArticleCollector([
                        'idcat' => $tmp_cat,
                        'start' => true,
                        'offline' => true
                    ]);
                    while ($oArticle = $oArticles->nextArticle()) {
                        piwf_setUserSequence((int) $oArticle->getField('idartlang'), $asWorkflowId);
                    }
                }
            }
        }
    }

    if ($action === 'workflow_cat_assign') {
        $selKey = 'wfselect' . $modidcat;

        $wfa = new WorkflowAllocations();
        $idcatlang = piwf_getCatLang((int) $modidcat, $lang);

        // associate workflow with category
        $_workflowId = (int) ($GLOBALS[$selKey] ?? null);
        if ($_workflowId > 0) {
            $wfa->select("idcatlang = $idcatlang");
            if (($item = $wfa->next()) !== false) {
                $item->setWorkflow($_workflowId);
                $item->store();
            } else {
                $wfa->create($_workflowId, $idcatlang);
            }

            // generate user sequences for listing in tasklist for each included article
            $oArticles = new cArticleCollector([
                'idcat' => $modidcat,
                'start' => true,
                'offline' => true
            ]);
            while ($oArticle = $oArticles->nextArticle()) {
                piwf_setUserSequence((int) $oArticle->getField('idartlang'), $_workflowId);
            }
        } else {
            // unlink workflow with category
            $wfa->select("idcatlang = $idcatlang");
            if (($item = $wfa->next()) !== false) {
                $alloc = $item->get('idallocation');
                $wfa->delete($alloc);
            }

            // delete user sequences for listing in tasklist for each included
            // article
            $oArticles = new cArticleCollector([
                'idcat' => $modidcat,
                'start' => true,
                'offline' => true
            ]);
            while ($oArticle = $oArticles->nextArticle()) {
                piwf_setUserSequence((int) $oArticle->getField('idartlang'), -1);
            }
        }
    }

    $workflowSelectBox = new cHTMLSelectElement('foo');
    $workflowSelectBox->setClass('text_medium');
    $workflowworkflows->select("idclient = $client AND idlang = " . cSecurity::toInteger($lang));

    $workflowOption = new cHTMLOptionElement("--- " . i18n("None", "workflow") . " ---", '0');
    $workflowSelectBox->addOptionElement(0, $workflowOption);

    while ($workflow = $workflowworkflows->next()) {
        $idWorkflow = cSecurity::toInteger($workflow->get('idworkflow'));
        $wfa = new WorkflowItems();
        $wfa->select("idworkflow = " . $idWorkflow);

        if ($wfa->next() !== false) {
            $workflowOption = new cHTMLOptionElement($workflow->get('name'), $idWorkflow);
            $workflowSelectBox->addOptionElement($idWorkflow, $workflowOption);
        }
    }

    $workflowSelectBox->updateAttributes([
        'id' => 'wfselect{IDCAT}'
    ]);
    $workflowSelectBox->updateAttributes([
        'name' => 'wfselect{IDCAT}'
    ]);

    return $workflowSelectBox->render()
        . '<a class="con_img_button mgl5" href="javascript:void(0)" data-action-workflow="set_workflow"><img src="' . $cfg['path']['images'] . 'submit.gif" alt=""></a>';
}

/**
 * @param int $categoryId
 * @param string $type
 * @throws cDbException|cException
 * @cecFunction
 */
function piwf_categoryRenderColumn($categoryId, $type): string
{
    $categoryId = cSecurity::toInteger($categoryId);
    $value = '';
    if ($type === 'workflow') {
        $wfForCat = piwf_getWorkflowForCat($categoryId);
        $value = piwf_workflowInherit($categoryId);
        $value .= '<span data-action-workflow-init="render_select" data-idcat="' . $categoryId . '" data-workflow="' . $wfForCat . '"></span>';
    }

    return $value;
}

/**
 * Returns the code to add to the page end at the category overview page.
 *
 * @throws cDbException|cException|cInvalidArgumentException
 * @cecFunction
 */
function piwf_categoryPageEnd(): string
{
    // Get select/span template
    $template = piwf_prepareWorkflowItems();

    return '
<script type="text/javascript">
(function(Con, $) {
    var $root = $("#str_overview");

    /* Action function for setting Workflow */
    function actionSetWorkflow($element) {
        var $select = $element.parent().find("select");
        var idcat = $element.closest("tr").data("idcat");
        var params = {
            area: Con.cfg.area,
            action: "workflow_cat_assign",
            frame: Con.cfg.frame,
            modidcat: idcat
        };
        params[$select.attr("id")] = $select.val();
        console.log(params);

        window.location.href = Con.UtilUrl.build("main.php", params);
    }

    $(function() {
        // Initialize Workflows, render the Workflow controls into the categories overview table
        $root.find("[data-action-workflow-init]").each(function(pos, element) {
            var $element = $(element),
                action = $element.data("action-workflow-init");

            if (action === "render_select") {
                var idcat = $element.data("idcat"),
                    workflow = $element.data("workflow"),
                    template = \'' . $template . '\',
                    $span = $("<span>");

                $span.html(template.replace(/{IDCAT}/g, idcat));
                $element.replaceWith($span);
                $span.parent().find("select").val(workflow);
            }
        });

        $root.find("[data-action-workflow]").live("click", function() {
            var $element = $(this),
                action = $element.data("action-workflow");

            if (action === "set_workflow") {
                actionSetWorkflow($element);
            }
        });
    });
})(Con, Con.$);
</script>
';
}

/**
 * @throws cDbException|cException|cInvalidArgumentException
 * @cecFunction
 */
function piwf_categoryColumns(array $array): array
{
    return [
        'workflow' => i18n("Workflow", "workflow")
    ];
}

/**
 * @throws cDbException|cException
 * @cecFunction
 */
function piwf_processActions(array $array): array
{
    $categoryId = cRegistry::getCategoryId();

    $defaultWorkflowId = piwf_getWorkflowForCat($categoryId);
    if ($defaultWorkflowId != 0) {
        $newArray = [
            'todo',
            'wfartconf',
            'wftplconf',
            'wfonline',
            'wflocked',
            'duplicate',
            'delete',
            'usetime'
        ];
    } else {
        $newArray = $array;
    }

    return $newArray;
}

/**
 * @param int $categoryId
 * @param int $articleId
 * @param int $articleLanguageId
 * @param string $type
 * @return string
 * @throws cDbException|cException
 * @cecFunction
 */
function piwf_renderAction($categoryId, $articleId, $articleLanguageId, $type): string
{
    global $articleConfigurationLink, $onlineLink, $lockedLink, $templateConfigurationLink;

    $categoryId = cSecurity::toInteger($categoryId);
    $articleId = cSecurity::toInteger($articleId);
    $articleLanguageId = cSecurity::toInteger($articleLanguageId);

    $defaultWorkflowId = piwf_getWorkflowForCat($categoryId);

    $userSequenceId = piwf_getCurrentUserSequence($articleLanguageId, $defaultWorkflowId);
    $associatedUserSequence = new WorkflowUserSequence();
    $associatedUserSequence->loadByPrimaryKey($userSequenceId);

    $currentEditor = $associatedUserSequence->get('iduser');
    $workflowItem = $associatedUserSequence->getWorkflowItem();

    if (piwf_isCurrentEditor($associatedUserSequence->get('iduser'))) {
        // Query rights for this user
        $wfRights = $workflowItem ? $workflowItem->getStepRights() : [];
    } else {
        $wfRights = [];
    }

    switch ($type) {
        case 'wfartconf':
            if (!empty($wfRights['propertyedit'])) {
                return $articleConfigurationLink;
            }
            break;
        case 'wfonline':
            if (!empty($wfRights['publish'])) {
                return $onlineLink;
            }
            break;
        case 'wflocked':
            if (!empty($wfRights['lock'])) {
                return $lockedLink;
            }
            break;
        case 'wftplconf':
            if (!empty($wfRights['templateedit'])) {
                return $templateConfigurationLink;
            }
            break;
        default:
            break;
    }

    return '';
}

/**
 * @throws cDbException|cException
 * @cecFunction
 */
function piwf_processArticleColumns(array $array): array
{
    global $modidartlang;

    $categoryId = cRegistry::getCategoryId();
    $action = cRegistry::getAction();

    if ($action === 'workflow_do_action') {
        $selectedAction = 'wfselect' . $modidartlang;
        piwf_doWorkflowAction((int) $modidartlang, $GLOBALS[$selectedAction] ?? '');
    }

    $defaultWorkflowId = piwf_getWorkflowForCat($categoryId);

    if ($defaultWorkflowId != 0) {
        $newArray = [];
        $bInserted = false;
        foreach ($array as $sKey => $sValue) {
            $newArray[$sKey] = $sValue;
            if ($sKey == 'title' && !$bInserted) {
                $newArray['wftitle'] = $array['title'];
                $newArray['wfstep'] = i18n("Workflow Step", "workflow");
                $newArray['wfaction'] = i18n("Workflow Action", "workflow");
                $newArray['wfeditor'] = i18n("Workflow Editor", "workflow");
                $newArray['wflaststatus'] = i18n("Last status", "workflow");
                $bInserted = true;
            }
        }
        unset($newArray['title']);
        unset($newArray['changeddate']);
        unset($newArray['publisheddate']);
        unset($newArray['sortorder']);
    } else {
        $newArray = $array;
    }

    return $newArray;
}

/**
 * @param int $languageId
 * @param int $categoryId
 * @param int $articleId
 * @param string $user User id
 * @throws cDbException|cException
 * @cecFunction
 */
function piwf_allowArticleEdit($languageId, $categoryId, $articleId, $user): bool
{
    $languageId = cSecurity::toInteger($languageId);
    $categoryId = cSecurity::toInteger($categoryId);
    $articleId = cSecurity::toInteger($articleId);

    $defaultWorkflowId = piwf_getWorkflowForCat($categoryId);
    if ($defaultWorkflowId <= 0) {
        return true;
    }

    $articleLanguageId = getArtLang($articleId, $languageId);
    if ($articleLanguageId <= 0) {
        return true;
    }
    $userSequenceId = piwf_getCurrentUserSequence((int) $articleLanguageId, $defaultWorkflowId);
    if (!$userSequenceId) {
        return true;
    }
    $associatedUserSequence = new WorkflowUserSequence();
    $associatedUserSequence->loadByPrimaryKey($userSequenceId);

    $currentEditor = $associatedUserSequence->get('iduser');
    $workflowItem = $associatedUserSequence->getWorkflowItem();

    if (piwf_isCurrentEditor($associatedUserSequence->get('iduser'))) {
        $wfRights = $workflowItem ? $workflowItem->getStepRights() : [];
    } else {
        $wfRights = [];
    }

    if (!empty($wfRights['articleedit'])) {
        return true;
    }

    return false;
}

/**
 * @param int $categoryId
 * @param int $articleId
 * @param int $articleLanguageId
 * @param string $column
 * @throws cDbException|cException|cInvalidArgumentException
 * @cecFunction
 */
function piwf_renderColumn($categoryId, $articleId, $articleLanguageId, $column): string
{
    global $idtpl, $articleAltText, $articleTitleLink;

    $categoryId = cSecurity::toInteger($categoryId);
    $articleId = cSecurity::toInteger($articleId);
    $articleLanguageId = cSecurity::toInteger($articleLanguageId);

    $area = cRegistry::getArea();
    $frame = cRegistry::getFrame();
    $cfg = cRegistry::getConfig();

    $defaultWorkflowId = piwf_getWorkflowForCat($categoryId);

    $userSequenceId = piwf_getCurrentUserSequence($articleLanguageId, $defaultWorkflowId);
    $associatedUserSequence = new WorkflowUserSequence();
    $associatedUserSequence->loadByPrimaryKey($userSequenceId);

    $currentEditor = $associatedUserSequence->get('iduser');
    $workflowItem = $associatedUserSequence->getWorkflowItem();

    if (piwf_isCurrentEditor($associatedUserSequence->get('iduser'))) {
        $wfRights = $workflowItem ? $workflowItem->getStepRights() : [];
        $mayEdit = true;
    } else {
        $wfRights = '';
        $mayEdit = false;
    }

    switch ($column) {
        case 'wftitle':
            return $wfRights['articleedit'] ? $articleTitleLink : strip_tags($articleTitleLink);
        case 'wfstep':
            return $workflowItem
                ? $workflowItem->get('position') . '.) ' . $workflowItem->get('name')
                : 'nobody';
        case 'wfeditor':
            $editor = getGroupOrUserName($currentEditor);
            return $editor ?: 'nobody';
        case 'wfaction':
            $defaultWorkflowId = piwf_getWorkflowForCat($categoryId);
            $userSequenceId = piwf_getCurrentUserSequence($articleLanguageId, $defaultWorkflowId);
            if (!$userSequenceId) {
                return '';
            }

            $actionSelect = piwf_getActionSelect($articleLanguageId, $userSequenceId);
            if (!$actionSelect) {
                $mayEdit = false;
            }

            $form = new cHTMLForm('wfaction' . $articleLanguageId, 'main.php', 'get');
            $form->setVar('area', $area);
            $form->setVar('action', 'workflow_do_action');
            $form->setVar('frame', $frame);
            $form->setVar('idcat', $categoryId);
            $form->setVar('modidartlang', $articleLanguageId);
            $form->setVar('idtpl', $idtpl);
            $form->appendContent('<table cellspacing="0" border="0"><tr><td>' . $actionSelect . '</td><td>');
            $form->appendContent('<input type="image" src="' . cRegistry::getBackendUrl() . $cfg['path']['images'] . "submit.gif" . '" alt=""></tr></table>');

            return $mayEdit ? $form->render() : '--- ' . i18n("None") . ' ---';

        case 'wflaststatus':
            return piwf_getLastWorkflowStatus($articleLanguageId) ?? '--- ' . i18n("None") . ' ---';
    }

    return '';
}

/**
 * @cecFunction
 */
function piwf_createTasksFolder(): array
{
    $sess = cRegistry::getSession();
    $cfg = cRegistry::getConfig();

    $item = [];

    // Create workflow tasks folder
    $multiLink = sprintf(
        '<a href="javascript:void(0)" onclick="Con.multiLink(\'%s\', \'%s\', \'%s\', \'%s\')">%s</a>',
        'right_bottom',
        $sess->url("main.php?area=con_workflow&frame=4"),
        'right_top',
        $sess->url("main.php?area=con_workflow&frame=3"),
        'Workflow / Todo'
    );

    $item['image'] = '<img alt="" src="' . cRegistry::getBackendUrl() . $cfg['path']['plugins'] . 'workflow/images/workflow_erstellen.gif">';
    $item['title'] = $multiLink;

    return $item;
}

/**
 * @throws cInvalidArgumentException|cException
 */
function piwf_getTimeUnitSelector(int $listId, mixed $default): string
{
    $cfg = cRegistry::getConfig();
    $timeUnits = [];
    $timeUnits['Seconds'] = i18n("Seconds", "workflow");
    $timeUnits['Minutes'] = i18n("Minutes", "workflow");
    $timeUnits['Hours'] = i18n("Hours", "workflow");
    $timeUnits['Days'] = i18n("Days", "workflow");
    $timeUnits['Weeks'] = i18n("Weeks", "workflow");
    $timeUnits['Months'] = i18n("Months", "workflow");
    $timeUnits['Years'] = i18n("Years", "workflow");

    $tpl2 = new cTemplate();
    $tpl2->set('s', 'NAME', 'time' . $listId);
    $tpl2->set('s', 'CLASS', 'text_small');
    $tpl2->set('s', 'OPTIONS', 'size=1');

    foreach ($timeUnits as $key => $value) {
        $tpl2->set('d', 'VALUE', $key);
        $tpl2->set('d', 'CAPTION', $value);

        if ($default == $key) {
            $tpl2->set('d', 'SELECTED', 'SELECTED');
        } else {
            $tpl2->set('d', 'SELECTED', '');
        }

        $tpl2->next();
    }

    return $tpl2->generate($cfg['path']['templates'] . $cfg['templates']['generic_select'], true);
}

/**
 * @throws cDbException|cException|cInvalidArgumentException
 */
function piwf_getWorkflowList(int $workflowId, int $workflowItemId): string
{
    $cfg = cRegistry::getConfig();
    $backendUrl = cRegistry::getBackendUrl();

    $ui = new cGuiMenu();
    $workflowItems = new WorkflowItems();

    $workflowItems->select("idworkflow = $workflowId", "", "position ASC");

    while ($workflowItem = $workflowItems->next()) {
        $pos = $workflowItem->get('position');
        $name = preg_replace("/\"/", "", ($workflowItem->get('name')));
        $_workflowItemId = cSecurity::toInteger($workflowItem->get('idworkflowitem'));

        $editItem = new cHTMLLink();
        $editItem->setClass("con_img_button show_item");
        $editItem->setCLink("workflow_steps", 4, "workflow_step_edit");
        $editItem->setCustom('idworkflowitem', $_workflowItemId);
        $editItem->setCustom('idworkflow', $workflowId);

        $moveUp = new cHTMLLink();
        $moveUp->setClass('con_img_button');
        $moveUp->setCLink("workflow_steps", 4, "workflow_step_up");
        $moveUp->setCustom('idworkflowitem', $_workflowItemId);
        $moveUp->setCustom('idworkflow', $workflowId);
        $moveUp->setCustom('position', $pos);
        $moveUp->setAlt(i18n("Move step up", "workflow"));
        $moveUp->setContent('<img src="' . $backendUrl . $cfg['path']['plugins'] . "workflow/images/no_verschieben.gif" . '">');

        $moveDown = new cHTMLLink();
        $moveDown->setClass('con_img_button');
        $moveDown->setCLink("workflow_steps", 4, "workflow_step_down");
        $moveDown->setCustom('idworkflowitem', $_workflowItemId);
        $moveDown->setCustom('idworkflow', $workflowId);
        $moveDown->setCustom('position', $pos);
        $moveDown->setAlt(i18n("Move step down", "workflow"));
        $moveDown->setContent('<img src="' . $backendUrl . $cfg['path']['plugins'] . "workflow/images/nu_verschieben.gif" . '">');

        $deleteStep = new cHTMLLink();
        $deleteStep->setClass('con_img_button');
        $deleteStep->setCLink("workflow_steps", 4, "workflow_step_delete");
        $deleteStep->setCustom('idworkflowitem', $_workflowItemId);
        $deleteStep->setCustom('idworkflow', $workflowId);
        $deleteStep->setCustom('position', $pos);
        $deleteStep->setAlt(i18n("Delete step", "workflow"));
        $deleteStep->setContent('<img src="' . $backendUrl . $cfg['path']['plugins'] . "workflow/images/workflow_step_delete.gif" . '">');

        $ui->setTitle($_workflowItemId, "$pos. $name");
        $ui->setLink($_workflowItemId, $editItem);

        if ($pos > 1) {
            $ui->setActions($_workflowItemId, "moveup", $moveUp->render());
        } else {
            $ui->setActions($_workflowItemId, "moveup", '<span class="con_img_button_off"></span>');
        }

        if ($pos < $workflowItems->count()) {
            $ui->setActions($_workflowItemId, "movedown", $moveDown->render());
        } else {
            $ui->setActions($_workflowItemId, "movedown", '<span class="con_img_button_off"></span>');
        }

        $ui->setActions($_workflowItemId, "delete", $deleteStep->render());

        if ($workflowItemId === $_workflowItemId) {
            $ui->setMarked($_workflowItemId);
        }
    }

    return $ui->render(false);
}

/**
 * @throws cInvalidArgumentException|cException
 */
function piwf_createNewWorkflow(int $workflowId): string
{
    $cfg = cRegistry::getConfig();
    $backendUrl = cRegistry::getBackendUrl();

    $ui = new cGuiMenu('new_workflow_menu_list');
    $rowMark = false;

    $createStep = new cHTMLLink();
    $createStep->setCLink("workflow_steps", 4, "workflow_create_step");
    $createStep->setCustom('idworkflow', $workflowId);

    // ui->setLink("spacer", null);
    $ui->setTitle("create", i18n("Create new step", "workflow"));
    $ui->setImage("create", $backendUrl . $cfg['path']['plugins'] . "workflow/images/workflow_step_new.gif");
    $ui->setLink("create", $createStep);
    $ui->setRowmark($rowMark);

    return $ui->render(false);
}

/**
 * @throws cDbException|cException|cInvalidArgumentException
 */
function piwf_editWorkflowStep(int $workflowId, int $workflowItemId): string
{
    global $availableWorkflowActions;

    $workflowItem = new WorkflowItem();

    if (!$workflowItem->loadByPrimaryKey($workflowItemId)) {
        return '&nbsp;';
    }

    $area = cRegistry::getArea();
    $frame = cRegistry::getFrame();

    $workflowActions = new WorkflowActions();

    $stepName = str_replace('\\', '', conHtmlSpecialChars($workflowItem->get('name')));
    $stepDescription = str_replace('\\', '', conHtmlSpecialChars($workflowItem->get('description')));
    $workflowItemId = (int) $workflowItem->get('idworkflowitem');
    $task = $workflowItem->get('idtask');

    $form = new cGuiTableForm('workflow_edit');

    $form->setVar('area', $area);
    $form->setVar('action', 'workflow_save_step');
    $form->setVar('idworkflow', $workflowId);
    $form->setVar('idworkflowitem', $workflowItemId);
    $form->setVar('frame', $frame);

    $form->setHeader(i18n("Edit workflow step", "workflow"));
    $oTxtStep = new cHTMLTextbox('wfstepname', $stepName, 40, 255);
    $form->add(i18n("Step name", "workflow"), $oTxtStep->render());
    $oTxtStepDesc = new cHTMLTextarea('wfstepdescription', $stepDescription, 60, 10);
    $form->add(i18n("Step description", "workflow"), $oTxtStepDesc->render());

    $actions = '';

    foreach ($availableWorkflowActions as $key => $value) {
        $oCheckbox = new cHTMLCheckbox(
            "wfactions[" . $key . "]",
            "1",
            "wfactions[" . $key . "]1",
            $workflowActions->get($workflowItemId, $key)
        );
        $oCheckbox->setLabelText($value);
        $actions .= $oCheckbox->toHtml();
    }

    $form->add(i18n("Actions", "workflow"), $actions);
    $form->add(i18n("Assigned users", "workflow"), piwf_getWorkflowUsers($workflowId, $workflowItemId));

    return $form->render(true);
}

/**
 * @throws cDbException|cException|cInvalidArgumentException
 */
function piwf_getWorkflowUsers(int $workflowId, int $workflowItemId): string
{
    $cfg = cRegistry::getConfig();
    $backendUrl = cRegistry::getBackendUrl();

    $ui = new cGuiMenu('workflow_users_menu_list');
    $ui->setRowmark(false);
    $workflowUsers = new WorkflowUserSequences();

    $workflowUsers->select("idworkflowitem = '$workflowItemId'", "", "position ASC");

    while ($workflowItem = $workflowUsers->next()) {
        $pos = $workflowItem->get('position');
        $userId = $workflowItem->get('iduser');
        $timeLimit = $workflowItem->get('timelimit');
        $timeUnit = $workflowItem->get('timeunit');
        $email = $workflowItem->get('emailnoti');
        $escalation = $workflowItem->get('escalationnoti');
        $timeUnit = $workflowItem->get('timeunit');
        $userSequenceId = $workflowItem->get('idusersequence');

        $moveUp = new cHTMLLink();
        $moveUp->setCLink("workflow_steps", 4, "workflow_user_up");
        $moveUp->setCustom('idworkflowitem', $workflowItemId);
        $moveUp->setCustom('idworkflow', $workflowId);
        $moveUp->setCustom('position', $pos);
        $moveUp->setAlt(i18n("Move user up", "workflow"));
        $moveUp->setContent('<img src="' . $backendUrl . $cfg['path']['plugins'] . "workflow/images/no_verschieben.gif" . '">');

        $moveDown = new cHTMLLink();
        $moveDown->setCLink("workflow_steps", 4, "workflow_user_down");
        $moveDown->setCustom('idworkflowitem', $workflowItemId);
        $moveDown->setCustom('idworkflow', $workflowId);
        $moveDown->setCustom('position', $pos);
        $moveDown->setAlt(i18n("Move user down", "workflow"));
        $moveDown->setContent('<img src="' . $backendUrl . $cfg['path']['plugins'] . "workflow/images/nu_verschieben.gif" . '">');

        $deleteStep = new cHTMLLink();
        $deleteStep->setCLink("workflow_steps", 4, "workflow_user_delete");
        $deleteStep->setCustom('idworkflowitem', $workflowItemId);
        $deleteStep->setCustom('idworkflow', $workflowId);
        $deleteStep->setCustom('position', $pos);
        $deleteStep->setCustom('idusersequence', $userSequenceId);
        $deleteStep->setAlt(i18n("Delete user", "workflow"));
        $deleteStep->setContent('<img src="' . $backendUrl . $cfg['path']['plugins'] . "workflow/images/workflow_step_delete.gif" . '">');

        $title = "$pos. " . piwf_getUsers($userSequenceId, $userId);

        $oTxtTime = new cHTMLTextbox('wftimelimit' . $userSequenceId, $timeLimit, 3, 6);
        $title .= $oTxtTime->render();
        $title .= piwf_getTimeUnitSelector((int) $userSequenceId, $timeUnit);
        $altMail = i18n("Notify this user via E-Mail", "workflow");
        $altNoti = i18n("Escalate to this user via E-Mail", "workflow");

        $oCheckbox = new cHTMLCheckbox("wfemailnoti[" . $userSequenceId . "]", "1", "wfemailnoti[" . $userSequenceId . "]1", $email);
        $title .= $oCheckbox->toHtml(false) . '<label for="wfemailnoti[' . $userSequenceId . ']1"><img alt="' . $altMail . '" title="' . $altMail . '" src="' . $backendUrl . $cfg['path']['plugins'] . 'workflow/images/workflow_email_noti.gif"></label>';

        $oCheckbox = new cHTMLCheckbox("wfescalnoti[" . $userSequenceId . "]", "1", "wfescalnoti[" . $userSequenceId . "]1", $escalation);
        $title .= $oCheckbox->toHtml(false) . '<label for="wfescalnoti[' . $userSequenceId . ']1"><img alt="' . $altNoti . '" title="' . $altNoti . '" src="' . $backendUrl . $cfg['path']['plugins'] . 'workflow/images/workflow_escal_noti.gif"></label>';

        $ui->setTitle($userSequenceId, $title);
        $ui->setLink($userSequenceId, null);

        if ($pos > 1) {
            $ui->setActions($userSequenceId, "moveup", $moveUp->render());
        } else {
            $ui->setActions($userSequenceId, "moveup", '<img src="images/spacer.gif" width="15" height="1">');
        }

        if ($pos < $workflowUsers->count()) {
            $ui->setActions($userSequenceId, "movedown", $moveDown->render());
        } else {
            $ui->setActions($userSequenceId, "movedown", '<img src="images/spacer.gif" width="15" height="1">');
        }

        $ui->setActions($userSequenceId, "delete", $deleteStep->render());

        $ui->setImage($userSequenceId, $backendUrl . $cfg['path']['plugins'] . "workflow/images/workflow_user.gif");
    }

    $createStep = new cHTMLLink();
    $createStep->setCLink("workflow_steps", 4, "workflow_create_user");
    $createStep->setCustom('idworkflow', $workflowId);
    $createStep->setCustom('idworkflowitem', $workflowItemId);

    $ui->setLink("spacer", null);

    $ui->setTitle("create", '<input class="text_medium" type="submit" name="adduser" value="' . i18n("Add User", "workflow") . '">');
    $ui->setLink("create", null);

    return $ui->render(false);
}

/**
 * @deprecated Since Workflow 1.03, use {@see piwf_getUsers()} instead
 */
function getUsers($listId, $default)
{
    cDeprecated(__FUNCTION__ . ' is Since Workflow 1.03, use piwf_getUsers() instead');
    return piwf_getUsers($listId, $default);
}
/**
 * @deprecated Since Workflow 1.03, use {@see piwf_isCurrentEditor()} instead
 */
function isCurrentEditor($userId)
{
    cDeprecated(__FUNCTION__ . ' is Since Workflow 1.03, use piwf_isCurrentEditor() instead');
    return piwf_isCurrentEditor($userId);
}
/**
 * @deprecated Since Workflow 1.03, use {@see piwf_getActionSelect()} instead
 */
function getActionSelect($articleLanguageId, $userSequenceId)
{
    cDeprecated(__FUNCTION__ . ' is Since Workflow 1.03, use piwf_getActionSelect() instead');
    return piwf_getActionSelect($articleLanguageId, $userSequenceId);
}
/**
 * @deprecated Since Workflow 1.03, use {@see piwf_setUserSequence()} instead
 */
function setUserSequence($articleLanguageId, $defaultWorkflowId)
{
    cDeprecated(__FUNCTION__ . ' is Since Workflow 1.03, use piwf_setUserSequence() instead');
    return piwf_setUserSequence($articleLanguageId, $defaultWorkflowId);
}
/**
 * @deprecated Since Workflow 1.03, use {@see piwf_getCurrentUserSequence()} instead
 */
function getCurrentUserSequence($articleLanguageId, $defaultWorkflowId)
{
    cDeprecated(__FUNCTION__ . ' is Since Workflow 1.03, use piwf_getCurrentUserSequence() instead');
    return piwf_getCurrentUserSequence($articleLanguageId, $defaultWorkflowId);
}
/**
 * @deprecated Since Workflow 1.03, use {@see getLastWorkflowStatus()} instead
 */
function getLastWorkflowStatus($articleLanguageId)
{
    cDeprecated(__FUNCTION__ . ' is Since Workflow 1.03, use getLastWorkflowStatus() instead');
    return piwf_getLastWorkflowStatus($articleLanguageId);
}
/**
 * @deprecated Since Workflow 1.03, use {@see piwf_doWorkflowAction()} instead
 */
function doWorkflowAction($articleLanguageId, $action)
{
    cDeprecated(__FUNCTION__ . ' is Since Workflow 1.03, use piwf_doWorkflowAction() instead');
    piwf_doWorkflowAction($articleLanguageId, $action);
}
/**
 * @deprecated Since Workflow 1.03, use {@see piwf_getWorkflowForUserSequence()} instead
 */
function getWorkflowForUserSequence($userSequenceId)
{
    cDeprecated(__FUNCTION__ . ' is Since Workflow 1.03, use piwf_getWorkflowForUserSequence() instead');
    return piwf_getWorkflowForUserSequence($userSequenceId);
}
/**
 * @deprecated Since Workflow 1.03, use {@see piwf_workflowSelect()} instead
 */
function workflowSelect($listId, $default, $categoryId)
{
    cDeprecated(__FUNCTION__ . ' is Since Workflow 1.03, use piwf_workflowSelect() instead');
    return piwf_workflowSelect($listId, $default, $categoryId);
}
/**
 * @deprecated Since Workflow 1.03, use {@see piwf_workflowInherit()} instead
 */
function workflowInherit($categoryId)
{
    cDeprecated(__FUNCTION__ . ' is Since Workflow 1.03, use piwf_workflowInherit() instead');
    return piwf_workflowInherit($categoryId);
}
/**
 * @deprecated Since Workflow 1.03, use {@see piwf_getWorkflowForCat()} instead
 */
function getWorkflowForCat($categoryId)
{
    cDeprecated(__FUNCTION__ . ' is Since Workflow 1.03, use piwf_getWorkflowForCat() instead');
    return piwf_getWorkflowForCat($categoryId);
}
/**
 * @deprecated Since Workflow 1.03, use {@see piwf_getCatLang()} instead
 */
function getCatLang($categoryId, $languageId)
{
    cDeprecated(__FUNCTION__ . ' is Since Workflow 1.03, use piwf_getCatLang() instead');
    return piwf_getCatLang($categoryId, $languageId);
}
/**
 * @deprecated Since Workflow 1.03, use {@see piwf_prepareWorkflowItems()} instead
 */
function prepareWorkflowItems()
{
    cDeprecated(__FUNCTION__ . ' is Since Workflow 1.03, use piwf_prepareWorkflowItems() instead');
    return piwf_prepareWorkflowItems();
}
/**
 * @deprecated Since Workflow 1.03, use {@see piwf_categoryRenderColumn()} instead
 */
function piworkflowCategoryRenderColumn($categoryId, $type)
{
    cDeprecated(__FUNCTION__ . ' is Since Workflow 1.03, use piwf_categoryRenderColumn() instead');
    return piwf_categoryRenderColumn($categoryId, $type);
}
/**
 * @deprecated Since Workflow 1.03, use {@see piwf_categoryPageEnd()} instead
 */
function piworkflowCategoryPageEnd()
{
    cDeprecated(__FUNCTION__ . ' is Since Workflow 1.03, use piwf_categoryPageEnd() instead');
    return piwf_categoryPageEnd();
}
/**
 * @deprecated Since Workflow 1.03, use {@see piwf_categoryColumns()} instead
 */
function piworkflowCategoryColumns($array)
{
    cDeprecated(__FUNCTION__ . ' is Since Workflow 1.03, use piwf_categoryColumns() instead');
    return piwf_categoryColumns($array);
}
/**
 * @deprecated Since Workflow 1.03, use {@see piwf_processActions()} instead
 */
function piworkflowProcessActions($array)
{
    cDeprecated(__FUNCTION__ . ' is Since Workflow 1.03, use piwf_processActions() instead');
    return piwf_processActions($array);
}
/**
 * @deprecated Since Workflow 1.03, use {@see piwf_renderAction()} instead
 */
function piworkflowRenderAction($categoryId, $articleId, $articleLanguageId, $type)
{
    cDeprecated(__FUNCTION__ . ' is Since Workflow 1.03, use piwf_renderAction() instead');
    return piwf_renderAction($categoryId, $articleId, $articleLanguageId, $type);
}
/**
 * @deprecated Since Workflow 1.03, use {@see piwf_processArticleColumns()} instead
 */
function piworkflowProcessArticleColumns($array)
{
    cDeprecated(__FUNCTION__ . ' is Since Workflow 1.03, use piwf_processArticleColumns() instead');
    return piwf_processArticleColumns($array);
}
/**
 * @deprecated Since Workflow 1.03, use {@see piwf_allowArticleEdit()} instead
 */
function piworkflowAllowArticleEdit($languageId, $categoryId, $articleId, $user)
{
    cDeprecated(__FUNCTION__ . ' is Since Workflow 1.03, use piwf_allowArticleEdit() instead');
    return piwf_allowArticleEdit($languageId, $categoryId, $articleId, $user);
}
/**
 * @deprecated Since Workflow 1.03, use {@see piwf_renderColumn()} instead
 */
function piworkflowRenderColumn($categoryId, $articleId, $articleLanguageId, $column)
{
    cDeprecated(__FUNCTION__ . ' is Since Workflow 1.03, use piwf_renderColumn() instead');
    return piwf_renderColumn($categoryId, $articleId, $articleLanguageId, $column);
}
/**
 * @deprecated Since Workflow 1.03, use {@see piwf_createTasksFolder()} instead
 */
function piworkflowCreateTasksFolder()
{
    cDeprecated(__FUNCTION__ . ' is Since Workflow 1.03, use piwf_createTasksFolder() instead');
    return piwf_createTasksFolder();
}
/**
 * @deprecated Since Workflow 1.03, use {@see piwf_getTimeUnitSelector()} instead
 */
function getTimeUnitSelector($listId, $default)
{
    cDeprecated(__FUNCTION__ . ' is Since Workflow 1.03, use piwf_getTimeUnitSelector() instead');
    return piwf_getTimeUnitSelector($listId, $default);
}
/**
 * @deprecated Since Workflow 1.03, use {@see piwf_getWorkflowList()} instead
 */
function getWorkflowList($workflowId, $workflowItemId)
{
    cDeprecated(__FUNCTION__ . ' is Since Workflow 1.03, use piwf_getWorkflowList() instead');
    return piwf_getWorkflowList($workflowId, $workflowItemId);
}
/**
 * @deprecated Since Workflow 1.03, use {@see piwf_createNewWorkflow()} instead
 */
function createNewWorkflow($workflowId)
{
    cDeprecated(__FUNCTION__ . ' is Since Workflow 1.03, use piwf_createNewWorkflow() instead');
    return piwf_createNewWorkflow($workflowId);
}
/**
 * @deprecated Since Workflow 1.03, use {@see piwf_editWorkflowStep()} instead
 */
function editWorkflowStep($workflowId, $workflowItemId)
{
    cDeprecated(__FUNCTION__ . ' is Since Workflow 1.03, use piwf_editWorkflowStep() instead');
    return piwf_editWorkflowStep($workflowId, $workflowItemId);
}
/**
 * @deprecated Since Workflow 1.03, use {@see piwf_getWorkflowUsers()} instead
 */
function getWorkflowUsers($workflowId, $workflowItemId)
{
    cDeprecated(__FUNCTION__ . ' is Since Workflow 1.03, use piwf_getWorkflowUsers() instead');
    return piwf_getWorkflowUsers($workflowId, $workflowItemId);
}

