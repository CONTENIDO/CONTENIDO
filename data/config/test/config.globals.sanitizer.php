<?php

/**
 * This file contains the configuration for the globals sanitizer class `cGlobalsSanitizer`.
 *
 * Do not edit or add anything in check array here, use `config.globals.sanitizer.local.php`
 * for custom entries. Otherwise, your changes could be damaged on next update!
 *
 * Configuration of sanitization definitions for following types:
 * - integer: The content of the global variable has to be of type integer.
 * - float: The content of the global variable has to be of type float.
 * - string: The content of the global variable has to be of type string.
 * - boolean: The content of the global variable has to be of type boolean.
 *
 * See also {@see cGlobalsSanitizer} for more details.
 *
 * @since      CONTENIDO 4.11.0-alpha
 * @package    Core
 * @subpackage Backend_ConfigFile
 * @author     Murat Purç <murat@purc.de>
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

return [
    // (array) List of global variable names that must be of type integer
    'integer' => [
        'idart',
        'idcat',
        'idartlang',
        'idcatart',
        'lang',
        'changelang',
        'idcatlang',
        'client',
        'frame',
        'tmpchangelang',
        'changeclient',
        'page',
    ],

    // (array) List of global variable names that must be of type float
    'float' => [],

    // (array) List of global variable names that must be of type string
    'string' => [
        'contenido'
    ],

    // (array) List of global variable names that must be of type boolean
    'boolean' => [],
];
