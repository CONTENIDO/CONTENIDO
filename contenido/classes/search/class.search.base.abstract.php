<?php

/**
 * This file contains the base class for content search.
 *
 * @package    Core
 * @subpackage Frontend_Search
 * @author     Willi Man
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

cInclude('includes', 'functions.encoding.php');

/**
 * Abstract base search class.
 *
 * Provides general properties and functions for child implementations.
 * @author     Murat Purc <murat@purc.de>
 * @package    Core
 * @subpackage Frontend_Search
 */
abstract class cSearchBaseAbstract
{
    /** Database instance. */
    protected cDb $db;

    /** CONTENIDO configuration data. */
    protected array $cfg;

    /** Language id of a client. */
    protected int $lang;

    /** Client id. */
    protected int $client;

    /**
     * @deprecated [2023-02-13] Since CONTENIDO 4.10.2, debug flag is no longer needed since 05/2015.
     *      Handle this with {@see cDebug}.
     */
    protected bool $bDebug;

    /**
     * Constructor to create an instance of this class.
     *
     * Initializes some properties.
     *
     * @param ?cDb $db CONTENIDO database object
     * @param bool $bDebug Flag to enable debugging, deprecated since CONTENIDO 4.10.2, see {@link bDebug}
     */
    protected function __construct(?cDb $db = null, bool $bDebug = false)
    {
        $this->cfg = cRegistry::getConfig();
        $this->lang = cRegistry::getLanguageId();
        $this->client = cRegistry::getClientId();
        $this->bDebug = $bDebug;
        $this->db = $db ?? cRegistry::getDb();
    }

    /**
     * Main debug function, prints dumps parameter if debugging is enabled.
     *
     * @param string $msg Some text
     * @param mixed $var The variable to dump
     * @throws cInvalidArgumentException
     */
    protected function _debug(string $msg, mixed $var): void
    {
        $dump = $msg . ': ';
        if (is_array($var) || is_object($var)) {
            $dump .= print_r($var, true);
        } else {
            $dump .= $var;
        }
        cDebug::out($dump);
    }
}
