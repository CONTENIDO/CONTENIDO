<?php

/**
 * This file contains the file and vis adv debug class.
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
 * Debug object to write info to a file and to show info on screen.
 * In case you cannot output directly to screen when debugging a live system,
 * this object writes the info to a file located in /data/logs/$cfg['log_file_names']['debug_log'].
 *
 * @package    Core
 * @subpackage Debug
 */
class cDebugFileAndVisAdv extends cDebugVisibleAdv
{
    /** Singleton instance */
    private static ?cDebugFileAndVisAdv $instance = null;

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
     */
    private function __construct()
    {
        parent::__construct();

        $cfg = cRegistry::getConfig();
        $this->file = $cfg['path']['contenido_logs'] . $cfg['log_file_names']['debug_log'];
    }

    /**
     * @inheritDoc
     * @throws cInvalidArgumentException
     */
    public function out(string $message): void
    {
        parent::out($message);

        $date = date('Y-m-d H:i:s');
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
        parent::show($var, $label, $exit);

        if (is_writeable($this->file)) {
            $date = date('Y-m-d H:i:s');
            $content = '#################### ' . $date . ' ####################' . "\n"
                . $label . "\n"
                . print_r($var, true) . "\n"
                . '#################### /' . $date . ' ###################' . "\n\n";
            cFileHandler::write($this->file, $content, true);
        }
    }

}
