<?php

/**
 * This file contains the cronjob to send the reminder items.
 *
 * @package    Core
 * @subpackage Cronjob
 * @author     Timo Hummel
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

require_once __DIR__ . '/index.php';

$cronjobRunner = new cCronjobRunner();

$cronjobRunner->run(function () {
    // Get all clients
    $clientColl = new cApiClientCollection();
    $clientColl->select();

    foreach ($clientColl->getItemsArray() as $clientItem) {
        $_clientId = (int) $clientItem->get('idclient');
        $currentDate = time();

        // Get all todo reminder properties in the past for current client
        $propertyColl = new cApiPropertyCollection();
        $propertyColl->select(sprintf(
            "`itemtype` = 'idcommunication' AND `type` = 'todo' AND `name` = 'reminderdate' AND "
            . "`value` < %d AND `value` != 0 AND `idclient` = %d",
            $currentDate,
            $_clientId
        ));

        $todoItem = new TODOItem();

        while ($propertyItem = $propertyColl->next()) {
            $todoItem->loadByPrimaryKey($propertyItem->get('itemid'));

            if ((int) $todoItem->get('idclient') !== $_clientId) {
                continue;
            }

            // Check if email notification is active
            if (
                $todoItem->getProperty('todo', 'emailnoti') == 1
                && $todoItem->getProperty('todo', 'emailnoti-sent') == 0
            ) {
                $user = new cApiUser($todoItem->get('recipient'));
                $realname = $user->get('realname');
                $clientName = (string) $clientItem->get('name');
                if ($clientName == '') {
                    $clientName = i18n("No client");
                }

                $todoItem->setProperty('todo', 'emailnoti-sent', '1');
                $todoItem->setProperty('todo', 'emailnoti', '0');

                $message = i18n("Hello %s,\n\nyou've got a new reminder for the client '%s' at\n%s:\n\n%s");
                $path = cRegistry::getBackendUrl();
                $message = sprintf($message, $realname, $clientName, $path, $todoItem->get('message'));

                $mailer = new cMailer();
                $mailer->sendMail(
                    getEffectiveSetting('system', 'mail_sender', 'info@contenido.org'),
                    $user->get('email'),
                    $todoItem->get('subject'), $message
                );
            }

            $todoItem->setProperty('todo', 'reminderdate', '0');
        }
    }
});
