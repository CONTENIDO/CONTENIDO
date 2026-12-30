<?php

/**
 * This file contains the visible adv debug class.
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
 * Debug object to show info on screen in a box / HTML Block at the top of page.
 * Instead of doing the output immediately using method show, values can be
 * collected and printed to screen in one go.
 * Therefore, there's a box positioned at the left top of the page that can be
 * toggled and hidden.
 *
 * Please note:
 * When using method Debug_VisibleAdv::showAll() you'll produce invalid HTML
 * when having an XHTML doctype.
 *
 * @package    Core
 * @subpackage Debug
 */
class cDebugVisibleAdv implements cDebugInterface, Countable
{

    use cDebugVisibleTrait;

    /** Singleton instance */
    private static ?cDebugVisibleAdv $instance = null;

    /** @var cDebugVisibleAdvItem[] */
    protected array $items;

    private cTemplate $template;
    protected string $buffer;
    private string $templateFile;
    private string $templateHeaderFile;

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
    protected function __construct()
    {
        $cfg = cRegistry::getConfig();

        $this->template = new cTemplate();
        $this->templateFile = cRegistry::getBackendPath() . $cfg['path']['templates'] . $cfg['templates']['debug_visibleadv'];
        $this->templateHeaderFile = cRegistry::getBackendPath() . $cfg['path']['templates'] . $cfg['templates']['debug_header'];
        $this->items = [];
        $this->buffer = '';
    }

    /**
     * @inheritDoc
     */
    public function add(mixed $var, string $label = ''): void
    {
        $item = new cDebugVisibleAdvItem();
        $item->setValue($var);
        $item->setDescription($label);
        $this->items[] = $item;
    }

    /**
     * This method does nothing!
     * @inheritDoc
     */
    public function reset(): void
    {
        $this->items = [];
    }

    /**
     * This method does nothing!
     * @inheritDoc
     */
    public function out(string $message): void
    {
        $this->buffer .= $message . "\n";
    }

    /**
     * Outputs all Debug items in collection to screen in a HTML Box at left top
     * of the page.
     *
     * The alignment can be configured via setting:
     * - Type: 'debug'
     * - Name: 'debug_to_screen_align'
     * - Value: 'left' or 'right' (default is 'left')
     *
     * The output of the debug box can be configured for specific backend frame/frames via setting:
     * - Type: 'debug'
     * - Name: 'debug_to_screen_in_backend_frames'
     * - Value: Comma separated list of frame numbers, e.g.
     *      - '1,2' (frame 1 & 2)
     *      - '3,4' (frame 3 & 4)
     *      - '2,3,' (frame 2 & 3, and other frame having no number)
     *
     * No output happens in case of an Ajax request.
     *
     * @inheritDoc
     * @throws cInvalidArgumentException
     */
    public function showAll(): void
    {
        if (cIsAjaxRequest() || cIsCommandLineInterface() || !headers_sent()) {
            return;
        }

        $cssClass = $this->getAlignmentCssClass();

        // Check if the debug box is to show in current backend frame
        if (!$this->isDebugBoxToShow()) {
            return;
        }

        if (!empty($this->buffer)) {
            // Add buffer as a debug item
            $this->add($this->buffer, 'Buffer');
        }

        $output = '';
        if ($this->count() > 0) {
            $this->template->set('s', 'STYLES', $this->getStyles());
            $this->template->set('s', 'DBG_BOX_CSS_CLASS', $cssClass);

            $i = 1;
            foreach ($this->items as $oItem) {
                $sItemName = cString::getStringLength($oItem->getDescription()) > 0 ? $oItem->getDescription() : ('debug item #' . $i);
                $sItemValue = $this->prepareValue($oItem->getValue());

                $this->template->set('d', 'DBG_ITEM_COUNT', $i);
                $this->template->set('d', 'DBG_ITEM_NAME', $sItemName);
                $this->template->set('d', 'DBG_ITEM_VALUE', $sItemValue);
                $this->template->next();

                ++$i;
            }
            $output .= $this->template->fetch($this->templateFile);
        }

        $buffer = str_replace("\'", "\\'", $this->buffer);
        $buffer = str_replace("\"", "\\\"", $buffer);
        $buffer = str_replace("\n", '\n', $buffer);
        $buffer = str_replace("\r", '', $buffer);

        // making sure that the working directory is right
        $dir = getcwd();
        chdir(cRegistry::getBackendPath());

        $this->template->reset();
        $this->template->set('s', 'DBG_MESSAGE_CONTENT', $buffer);
        $output .= $this->template->fetch($this->templateHeaderFile);

        // switching back to the old directory if needed
        chdir($dir);

        echo $output;
    }

    /**
     * Prepares Debug item value for output as string representation.
     */
    private function prepareValue(mixed $value): string
    {
        return $this->prepareDumpValue($value);
    }

    /**
     * Implementation of Countable interface
     */
    public function count(): int
    {
        return count($this->items);
    }

    /**
     * Outputs contents of passed variable in a preformatted, readable way.
     *
     * @inheritDoc
     */
    public function show(mixed $var, string $label = '', bool $exit = false): void
    {
        try {
            $oDbgVisible = cDebug::getDebugger(cDebug::DEBUGGER_VISIBLE);
            $oDbgVisible->show($var, $label, $exit);
        } catch (Exception $e) {
            // throw $e;
            echo $e->getMessage();
        }
    }

    protected function getAlignmentCssClass(): string
    {
        $alignment = cEffectiveSetting::get('debug', 'debug_to_screen_align', 'left');
        return $alignment === 'right' ? 'cms_debug_box_align_right' : 'cms_debug_box_align_left';
    }

    protected function isDebugBoxToShow(): bool
    {
        if (cRegistry::getBackendSessionId()) {
            $showInFrames = cEffectiveSetting::get('debug', 'debug_to_screen_in_backend_frames');
            if (!empty($showInFrames)) {
                $showInFrames = explode(',', $showInFrames);
                $showInFrames = array_map('trim', $showInFrames);
                if (!in_array(cRegistry::getFrame(), $showInFrames)) {
                    return false;
                }
            }
        }

        return true;
    }

}
