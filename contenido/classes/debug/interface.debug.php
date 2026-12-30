<?php

/**
 * This file contains the debug interface.
 *
 * @package    Core
 * @subpackage Debug
 * @author     Rudi Bieller
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * Debug interface.
 * Can be extended to a visible, invisible, logged, ...
 *
 * @package    Core
 * @subpackage Debug
 */
interface cDebugInterface
{
    /** Self instance */
    static public function getInstance(): static;

    /**
     * Outputs/writes contents of passed variable depending on the concrete implementation.
     *
     * @param mixed $var The variable to be displayed
     * @param string $label The variable's name or description
     * @param bool $exit If set to true, your app will NOT die() after output of current var
     */
    public function show(mixed $var, string $label = '', bool $exit = false): void;

    /**
     * Adds the passed variable to the item collection of the concrete implementation.
     *
     * @param mixed $var The variable to be displayed
     * @param string $label The variable's name or description
     */
    public function add(mixed $var, string $label = ''): void;

    /**
     * Resets internal data of the concrete implementation.
     */
    public function reset(): void;

    /**
     * Outputs/writes contents of collected debug items depending on the concrete implementation.
     */
    public function showAll(): void;

    /**
     * Outputs/writes a line.
     */
    public function out(string $message): void;
}
