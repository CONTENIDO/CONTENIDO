<?php

/**
 * This file contains the static debugger class.
 *
 * @package    Core
 * @subpackage Debug
 * @author     Rudi Bieller
 * @author     Murat Purc <murat@purc.de>
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * Debugger class
 *
 * @package    Core
 * @subpackage Debug
 */
class cDebug
{

    /**
     * @var string
     */
    public const DEBUGGER_VISIBLE = 'visible';

    /**
     * @var string
     */
    public const DEBUGGER_VISIBLE_ADV = 'visible_adv';

    /**
     * @var string
     */
    public const DEBUGGER_HIDDEN = 'hidden';

    /**
     * @var string
     */
    public const DEBUGGER_FILE = 'file';

    /**
     * @var string
     */
    public const DEBUGGER_VISIBLE_AND_FILE = 'vis_and_file';

    /**
     * @var string
     */
    public const DEBUGGER_DEVNULL = 'devnull';

    /**
     * Default debugger, defined in system settings
     */
    protected static ?string $defaultDebuggerName = null;

    /**
     * Returns instance of debugger.
     * If not defined, it returns the debugger from the current system settings.
     *
     * @param string $type The debugger to get, empty string to get debugger defined in system settings
     * @throws cInvalidArgumentException If type of debugger is unknown
     */
    public static function getDebugger(string $type = ''): cDebugInterface
    {
        if (empty($type)) {
            $type = self::getSystemSettingDebugger();
        }

        return match ($type) {
            self::DEBUGGER_VISIBLE => cDebugVisible::getInstance(),
            self::DEBUGGER_VISIBLE_ADV => cDebugVisibleAdv::getInstance(),
            self::DEBUGGER_HIDDEN => cDebugHidden::getInstance(),
            self::DEBUGGER_FILE => cDebugFile::getInstance(),
            self::DEBUGGER_VISIBLE_AND_FILE => cDebugFileAndVisAdv::getInstance(),
            self::DEBUGGER_DEVNULL => cDebugDevNull::getInstance(),
            default => throw new cInvalidArgumentException('This type of debugger is unknown to cDebug: ' . $type),
        };
    }

    /**
     * Prints a debug message if the settings allow it.
     * The debug messages will be in a textarea in the header and in the file `$cfg['log_file_names']['debug_log']`.
     * All messages are immediately written to the filesystem, but they will only show up when
     * cDebug::showAll() is called.
     *
     * @param string $message Message to display.
     *         NOTE: You can use buildStackString to show stacktrace
     * @throws cInvalidArgumentException
     */
    public static function out(string $message): void
    {
        self::getDebugger()->out($message);
    }

    /**
     * Adds a variable to the debugger.
     * This variable will be watched.
     *
     * @param mixed $var A variable or an object
     * @param string $label [optional] An optional description for the variable
     * @throws cInvalidArgumentException
     */
    public static function add(mixed $var, string $label = ''): void
    {
        self::getDebugger()->add($var, $label);
    }

    /**
     * Prints the cached debug messages to the screen
     *
     * @throws cInvalidArgumentException
     */
    public static function showAll(): void
    {
        self::getDebugger()->showAll();
    }

    /**
     * Returns default debugger name.
     *
     * @return string
     */
    public static function getDefaultDebuggerName(): string
    {
        return self::getSystemSettingDebugger();
    }

    /**
     * Returns the debugger defined in system settings.
     *
     * @return string
     */
    protected static function getSystemSettingDebugger(): string
    {
        if (isset(self::$defaultDebuggerName)) {
            return self::$defaultDebuggerName;
        }

        self::$defaultDebuggerName = self::DEBUGGER_DEVNULL;

        try {
            if (getSystemProperty('debug', 'debug_to_file') === 'true') {
                self::$defaultDebuggerName = self::DEBUGGER_FILE;
            } elseif (getSystemProperty('debug', 'debug_to_screen') === 'true') {
                self::$defaultDebuggerName = self::DEBUGGER_VISIBLE_ADV;
            }
            if (
                getSystemProperty('debug', 'debug_to_screen') === 'true'
                && getSystemProperty('debug', 'debug_to_file') === 'true'
            ) {
                self::$defaultDebuggerName = self::DEBUGGER_VISIBLE_AND_FILE;
            }
        } catch (cDbException|cException $e) {
            $e->log();
        }

        return self::$defaultDebuggerName;
    }

}
