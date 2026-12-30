<?php

/**
 * This file contains the hidden debug class.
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
 * Debug object to show info hidden in HTML comment-blocks.
 *
 * @package    Core
 * @subpackage Debug
 */
class cDebugHidden implements cDebugInterface
{

    use cDebugVisibleTrait;

    /** Singleton instance */
    private static ?cDebugHidden $instance = null;

    /**
     * Return singleton instance.
     */
    static public function getInstance(): static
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
        echo "\n" . implode("\n", ['<!-- dbg', $message, '-->']) . "\n";
    }

    /**
     * Outputs contents of passed variable in a preformatted, readable way.
     *
     * @inheritDoc
     */
    public function show(mixed $var, string $label = '', bool $exit = false): void
    {
        $out = ['<!-- dbg -->', '<!--'];
        if (!empty($label)) {
            $out[] = 'Description: ' . $label;
        }

        $out[] = conHtmlSpecialChars($this->preparePlainDumpValue($var));
        $out[] = '-->';
        $out[] = '<!-- /dbg -->';

        echo "\n" . implode("\n", $out) . "\n";

        if ($exit) {
            die();
        }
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
