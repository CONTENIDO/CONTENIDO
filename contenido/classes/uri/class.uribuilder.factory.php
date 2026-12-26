<?php

/**
 * This file contains the uri builder factory class.
 *
 * @package    Core
 * @subpackage Frontend_URI
 * @author     Rudi Bieller
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * Factory for retrieving required cUriBuilder object.
 *
 * @package    Core
 * @subpackage Frontend_URI
 */
class cUriBuilderFactory
{
    /**
     * Returns desired cUriBuilder object.
     *
     * @param string $builderName For now, those are valid: front_content, custom, custom_path
     *      or a user-defined cUriBuilder name. The name must be a subpart of the cUriBuilder class,
     *      e.g. 'MyUriBuilder' for cUriBuilderMyUriBuilder. The class file must be named like
     *      class.uribuilder.myuribuilder.php, and it must reside in /contenido/classes/uri/ folder.
     * @return cUriBuilder
     * @throws cInvalidArgumentException In case unknown type of builder is requested you'll get an Exception
     */
    public static function getUriBuilder(string $builderName)
    {
        if (empty($builderName)) {
            throw new cInvalidArgumentException(
                'Empty cUriBuilder passed to cUriBuilderFactory!',
            );
        }

        switch ($builderName) {
            case 'front_content':
                return cUriBuilderFrontcontent::getInstance();
            case 'custom':
                return cUriBuilderCustom::getInstance();
            case 'custom_path':
                return cUriBuilderCustomPath::getInstance();
            default:
                $blassName = 'cUriBuilder' . $builderName;

                if (!class_exists($blassName)) {
                    throw new cInvalidArgumentException(sprintf(
                        'The class file of cUriBuilder could not included by cUriBuilderFactory: %s!',
                        $blassName
                    ));
                }

                return call_user_func([$blassName, 'getInstance']);
        }
    }
}
