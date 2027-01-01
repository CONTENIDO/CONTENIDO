<?php

/**
 * This file contains the cronjob runner bootstrapping.
 * Works in two modes:
 * - Prevents direct call from web or CLI
 * - Includes cronjob runner
 *
 * @package    Core
 * @subpackage Cronjob
 * @author     Holger Librenz
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

// Prevent direct request from web or execution from CLI
if (realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    header('Location:/index.php');
    exit;
}

// Initialize framework and include cronjob runner
if (!defined('CON_FRAMEWORK')) {
    define('CON_FRAMEWORK', true);
}

require_once __DIR__ . '/../includes/startup.php';
require_once __DIR__ . '/../includes/functions.general.php';
