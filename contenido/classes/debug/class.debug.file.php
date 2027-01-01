<?php

/**
 * This file contains the file debug class.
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
 * Debug object to write info to a file.
 * In case you cannot output directly to screen when debugging a live system,
 * this object writes the info to a file located in /data/logs/$cfg['log_file_names']['debug_log'].
 *
 * @package    Core
 * @subpackage Debug
 */
class cDebugFile implements cDebugInterface
{
    /** Singleton instance */
    private static ?cDebugFile $instance = null;

    private string $file;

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
     *
     * Opens file handle for debug logfile.
     */
    private function __construct()
    {
        $cfg = cRegistry::getConfig();
        $this->file = $cfg['path']['contenido_logs'] . $cfg['log_file_names']['debug_log'];
    }

    /**
     * @inheritDoc
     * @throws cInvalidArgumentException
     */
    public function out(string $message): void
    {
        $date = date('Y-m-d H:i:s');
        $message = $this->indentLines($message);
        cFileHandler::write($this->file, $date . ": " . $message . "\n", true);
    }

    /**
     * Outputs contents of passed variable in a preformatted, readable way.
     *
     * @inheritDoc
     * @throws cInvalidArgumentException
     */
    public function show(mixed $var, string $label = '', bool $exit = false): void
    {
        if (cFileHandler::writeable($this->file)) {
            $date = date('Y-m-d H:i:s');
            $content = '#################### ' . $date . ' ####################' . "\n"
                . $label . "\n"
                . print_r($var, true) . "\n"
                . '#################### /' . $date . ' ###################' . "\n\n";
            cFileHandler::write($this->file, $content, true);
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

    /**
     * Indents each line of the message by the defined spaces.
     *
     * @return string The indented message
     */
    protected function indentLines(mixed $message, int $spaces = 4): string
    {
        if (is_string($message) && !empty($message)) {
            $prefix = str_pad(' ', $spaces);
            $lines = explode("\n", $message);
            $lines = array_map(function ($item) use ($prefix) {
                return $prefix . $item;
            }, $lines);
            $message = implode("\n", $lines);
        }
        return trim($message);
    }

}
