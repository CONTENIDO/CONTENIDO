<?php

/**
 * This file contains the CONTENIDO encodings bootstrap class.
 *
 * @since      CONTENIDO 4.11.0-alpha
 * @package    Core
 * @subpackage Bootstrap
 * @author     Murat Purc <murat@purc.de>
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */
class cBootstrapEncodings
{
    /**
     * Initializes the encoding array if it has been not initialized yet.
     */
    public static function initialize(bool $forceRefresh = false): void
    {
        // NOTE: The global variable is needed, since some parts still rely on it!
        global $encoding;

        $sess = cRegistry::getSession();
        $sess->register('encoding');

        $languageEncodings = cRegistry::getAppVar('languageEncodings', []);

        if ($forceRefresh || $languageEncodings === []) {
            try {
                $languageCollection = new cApiLanguageCollection();
                $languageEncodings = $languageCollection->getLanguageIdEncodingMap();
            } catch (cDbException|cException $e) {
                cError($e->getMessage());
                $languageEncodings = [];
            }

            cRegistry::setAppVar('languageEncodings', $languageEncodings);
        }

        $encoding = $languageEncodings;
    }
}
