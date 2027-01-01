<?php

/**
 * This file contains the setup not installable class.
 *
 * @package    Setup
 * @subpackage Setup
 * @author     Unknown
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

session_unset();

/**
 * Setup not installable class
 *
 * @package    Setup
 * @subpackage Setup
 */
class cSetupNotInstallable extends cSetupMask
{
    public function __construct(string $reason)
    {
        parent::__construct("templates/notinstallable.tpl");

        $reasonTexts = [
            'session_use_cookies' => [
                'de' => "Sie müssen die PHP-Konfigurationsdirektive <code>'session.use_cookies'</code> auf 1 setzen und Cookies in Ihrem Browser aktivieren. Ohne das funktioniert dieses Setup nicht.",
                'en' => "You need to set the PHP configuration directive <code>'session.use_cookies'</code> to 1 and enable cookies in your browser. This setup won't work without that.",
            ],
            'database_extension' => [
                'de' => "Die MySQLi-Erweiterung konnte nicht erkannt werden. Sie müssen diese in der PHP-Konfiguration aktivieren (siehe Abschnitt „Dynamic Extensions“ in Ihrer php.ini). Ohne sie kann CONTENIDO nicht funktionieren.",
                'en' => "Couldn't detect the MySQLi extension. You need to enable one of them in the PHP configuration (see dynamic extensions section in your php.ini). CONTENIDO won't work without that.",
            ],
            'php_version' => [
                'de' => sprintf(
                    "Leider erfüllt Ihr Webserver nicht die Voraussetzung von PHP. Bitte installieren Sie PHP zwischen %s und %s, um mit dem Setup fortzufahren.",
                    CON_MIN_PHP_VERSION,
                    CON_MAX_PHP_VERSION,
                ),
                'en' => sprintf(
                    "Unfortunately, your web server does not meet the PHP requirements. Please install a version of PHP between %s and %s in order to proceed with the setup.",
                    CON_MIN_PHP_VERSION,
                    CON_MAX_PHP_VERSION,
                ),
            ],
            'default' => [
                'de' => "Grund unbekannt.",
                'en' => "Reason unknown.",
            ],
        ];

        $this->setHeader("CONTENIDO Version " . CON_VERSION);
        $this->_stepTemplateClass->set('s', 'TITLE', "Willkommen zu dem Setup von CONTENIDO / Welcome to the CONTENIDO Setup");
        $this->_stepTemplateClass->set('s', 'ERRORTEXT', "Setup nicht ausführbar / Setup not runnable");

        $texts = $reasonTexts[$reason] ?? $reasonTexts['default'];

        $this->_stepTemplateClass->set('s', 'REASONTEXT', implode('<br><br>', array_values($texts)));
    }

}

$cNotInstallable = new cSetupNotInstallable(cRegistry::getAppVar('notInstallableReason', ''));
$cNotInstallable->render();

die();
