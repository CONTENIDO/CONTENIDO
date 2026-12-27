<?php

/**
 * Description: Newsletter form output
 *
 * @package    Module
 * @subpackage FormNewsletterSubscription
 * @author     Unknown
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

if (class_exists('NewsletterJobCollection')) {

    // Initialisation
    $oClientLang = new cApiClientLanguage(false, cRegistry::getClientId(), cRegistry::getLanguageId());

    /*
     * Used variables: JoinSel: Selection, which group will be joined (Default,
     * Selected, UserSelected) JoinMultiple: If JoinSel = UserSelected then: If
     * more than one group has been specified, select more than one JoinGroups:
     * Selected group(s) JoinMessageType: Message type for new recipients: User
     * select (user), text or html OptNewWindow: Open handler window in new
     * browser window?
     */
    $aSettings = [
        'JoinSel' => $oClientLang->getProperty('newsletter', 'joinsel'),
        'JoinMultiple' => $oClientLang->getProperty('newsletter', 'joinmultiple'),
        'JoinGroups' => $oClientLang->getProperty('newsletter', 'joingroups'),
        'JoinMessageType' => $oClientLang->getProperty('newsletter', 'joinmessagetype'),
        'OptNewWindow' => "CMS_VALUE[4]",
    ];

    $sTemplate = 'get.tpl';
    $cmsLinkeditor = "CMS_LINKEDITOR[1]";
    if ($aSettings['JoinSel'] == '' || ($aSettings['JoinSel'] == "UserSelected" && $aSettings['JoinGroups'] == '')) {
        $aSettings['JoinSel'] = "Default";
    }

    $template = cSmartyFrontend::getInstance();

    $template->assign('FORM_ACTION', 'front_content.php?changelang=' . cRegistry::getLanguageId() . '&idcatart=' . $oClientLang->getProperty('newsletter', 'idcatart'));
    unset($oClientLang);

    if ($aSettings['OptNewWindow']) {
        $template->assign('FORM_TARGET', ' target="_blank"');
    } else {
        $template->assign('FORM_TARGET', '');
    }
    $template->assign('EMAILNAME', mi18n("NAME"));
    $template->assign('EMAIL', mi18n("E_MAIL"));

    $aAdditionalRows = [];

    if ($aSettings['JoinSel'] == "UserSelected") {
        // Late include to increase performance

        $oRcpGroups = new NewsletterRecipientGroupCollection();
        $oRcpGroups->setWhere('idclient', cRegistry::getClientId());
        $oRcpGroups->setWhere('idlang', cRegistry::getLanguageId());
        $oRcpGroups->setWhere('defaultgroup', '0');
        $oRcpGroups->setWhere('idnewsgroup', explode(',', $aSettings['JoinGroups']), 'IN');
        $oRcpGroups->setOrder('groupname ASC');
        $oRcpGroups->query();

        // oRcpGroups->select("idclient = '$client' AND idlang = '$lang' AND
        // defaultgroup = '0' AND idnewsgroup IN
        // (".$aSettings['JoinGroups'].")","",
        // "groupname ASC");

        if ($oRcpGroups->count() > 0) {
            $oSelGroup = new cHTMLSelectElement('selNewsletterGroup[]', '', 'selNewsletterGroup');
            $oSelGroup->setSize(2);
            $oSelGroup->setClass('');

            if ($aSettings['JoinMultiple'] == 'enabled') {
                $oSelGroup->setMultiselect();
            }

            while ($oRcpGroup = $oRcpGroups->next()) {
                $iID = $oRcpGroup->get('idnewsgroup');
                $oOption = new cHTMLOptionElement($oRcpGroup->get('groupname'), $iID);
                $oSelGroup->addOptionElement($iID, $oOption);
            }

            $aAdditionalRows[] = [
                'id' => 'selNewsletterGroup',
                'cssClass' => 'contact_rowNlGroup',
                'label' => mi18n("SELECT"),
                'elementHtml' => $oSelGroup->render()
            ];
        }
    }
    // You may like to add here additional rows for fields used in recipient- or
    // frontenduser-plugins
    // $aAdditionalRows[] = [...];

    if ($aSettings['JoinMessageType'] == 'user') {
        $oSelType = new cHTMLSelectElement('selNewsletterType', '', 'selNewsletterType');
        $oSelType->setSize(1);
        $oSelType->setClass('');

        $oOption = new cHTMLOptionElement(mi18n("TEXT_ONLY"), 0);
        $oSelType->addOptionElement(0, $oOption);
        $oOption = new cHTMLOptionElement(mi18n("HTML"), 1);
        $oSelType->addOptionElement(1, $oOption);

        $aAdditionalRows[] = [
            'id' => 'selNewsletterType',
            'cssClass' => 'contact_rowNlType',
            'label' => mi18n("TYPE"),
            'elementHtml' => $oSelType->render()
        ];
    }

    $template->assign('ADDITIONAL_ROWS', $aAdditionalRows);

    $template->assign('NEWSLETTER', mi18n("NEWSLETTER_SRC"));
    $template->assign('SUBSCRIBE', mi18n("SUBSCRIBE_SRC"));
    $template->assign('DELETE', mi18n("UNSUBSCRIBE"));

    $template->assign("ABSCHICKEN", mi18n("SUBMIT"));
    $template->assign("LOESCHEN", mi18n("DELETE"));
    $template->assign('JOIN', mi18n("JOIN"));
    $template->assign('LINKEDITOR', $cmsLinkeditor);
    $template->assign('PRIVACY_TEXT_PART1', mi18n("READ_AND_ACCEPT_1"));

    $template->assign('PRIVACY_TEXT_PART2', mi18n("READ_AND_ACCEPT_2"));

    $template->display($sTemplate);
}

?>
