<?php

/**
 * This file contains the cDebugDevNull class.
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
 * Debug object to not output info at all.
 * Note: Be careful when using $exit = true as this will NOT cause a die() in
 * this object!
 *
 * @package    Core
 * @subpackage Debug
 */
class cDebugDevNull implements cDebugInterface
{
    /** Singleton instance */
    private static ?cDebugDevNull $instance = null;

    /**
     * Return singleton instance.
     */
    public static function getInstance(): static
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Constructor to create an instance of this class.
     */
    private function __construct()
    {
    }

    /**
     * @inheritDoc
     */
    public function out(string $message): void
    {
    }

    /**
     * Outputs contents of passed variable to /dev/null
     *
     * @inheritDoc
     */
    public function show(mixed $var, string $label = '', bool $exit = false): void
    {
    }

    /**
     * This method does nothing!
     * @inheritDoc
     */
    public function add(mixed $var, string $label = ''): void
    {
    }

    /**
     * This method does nothing!
     * @inheritDoc
     */
    public function reset(): void
    {
    }

    /**
     * This method does nothing!
     * @inheritDoc
     */
    public function showAll(): void
    {
    }

}
