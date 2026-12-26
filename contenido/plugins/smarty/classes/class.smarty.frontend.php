<?php

/**
 * This file contains the frontend class for smarty wrapper plugin.
 *
 * @package    Plugin
 * @subpackage SmartyWrapper
 * @author     Andreas Dieter
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * Wrapper class for integration of smarty in CONTENIDO frontend.
 *
 * @package    Plugin
 * @subpackage SmartyWrapper
 * @method static cSmartyFrontend getInstance(bool $resetTemplate = false)
 */
class cSmartyFrontend extends cSmartyBase
{
    /**
     * cSmartyFrontend constructor.
     *
     * @inheritDoc
     */
    public function __construct(array $cfg, array $clientCfg, bool $sanityCheck = false)
    {
        parent::__construct($cfg, $clientCfg, $sanityCheck);
    }
}
