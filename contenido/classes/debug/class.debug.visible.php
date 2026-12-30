<?php

/**
 * This file contains the visible debug class.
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
 * Debug object to show info on screen.
 * In case you cannot output directly to screen when debugging a live system,
 * this object writes* the info to a file located in /data/log/$cfg['log_file_names']['debug_log'].
 *
 * @package    Core
 * @subpackage Debug
 */
class cDebugVisible implements cDebugInterface
{

    use cDebugVisibleTrait;

    /** Singleton instance */
    private static ?cDebugVisible $instance = null;
    private cTemplate $template;
    private string $templateFile;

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
        $cfg = cRegistry::getConfig();

        $this->template = new cTemplate();
        $this->templateFile = cRegistry::getBackendPath() . $cfg['path']['templates'] . $cfg['templates']['debug_visible'];
    }

    /**
     * This method does nothing!
     * @inheritDoc
     */
    public function out(string $message): void
    {
    }

    /**
     * Outputs contents of passed variable in a preformatted, readable way.
     *
     * @inheritDoc
     */
    public function show(mixed $var, string $label = '', bool $exit = false): void
    {
        $varText = $this->prepareDumpValue($var);

        $this->template->set('s', 'STYLES', $this->getStyles());
        $this->template->set('s', 'VAR_DESCRIPTION', $label);
        $this->template->set('s', 'VAR_TEXT', $varText);
        $this->template->display($this->templateFile);

        if ($exit) {
            die('<p class="cms_debug_footer"><b>debugg\'ed</b></p>');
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
