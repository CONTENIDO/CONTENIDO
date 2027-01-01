<?php

/**
 * This file contains the PifaAbstractFormModule class.
 *
 * @package    Plugin
 * @subpackage FormAssistant
 * @author     Marcus Gnaß <marcus.gnass@4fb.de>
 * @copyright  four for business AG
 * @link       https://www.4fb.de
 */

// assert CONTENIDO framework
defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * Abstract base class for all classes that are used as PIFA form module.
 *
 * In order for an extension class to be displayed in the CMS_PIFAFORM's editor
 * as module class it has to extend this class and implement its abstract
 * methods doGet() & doPost().
 *
 * @author Marcus Gnaß <marcus.gnass@4fb.de>
 */
abstract class PifaAbstractFormModule
{
    /**
     * The HTTP GET request method.
     *
     * @var string
     */
    public const GET = 'GET';

    /**
     * The HTTP POST request method.
     *
     * @var string
     */
    public const POST = 'POST';

    /**
     * Array of settings as defined for a content type CMS_PIFAFORM.
     */
    protected array $settings = [];

    /**
     * The unique ID of the form to be displayed and processed by this module.
     * This ID is read from the given settings (pifaform_idform).
     */
    private int $idform;

    /**
     * The current template name to be used when displaying the form.
     * This name usually depends upon the request method to be used.
     * These names are read from the given settings.
     */
    private string $templateName = '';

    private cSmartyFrontend $template;

    /**
     * @param ?array $settings as defined for cContentTypePifaForm
     *
     * @throws cException
     */
    public function __construct(?array $settings = null)
    {
        $this->settings = $settings ?? [];
        $this->idform = cSecurity::toInteger($this->getSetting('pifaform_idform'));
        $this->template = cSmartyFrontend::getInstance(true);
    }

    public function getSettings(): array
    {
        return $this->settings;
    }

    public function getSetting(string $key, mixed $default = ''): mixed
    {
        return $this->settings[$key] ?? $default;
    }

    public function setSettings(array $settings): void
    {
        $this->settings = $settings;
    }

    public function getIdform(): int
    {
        return $this->idform;
    }

    public function setIdform(int $idform): void
    {
        $this->idform = $idform;
    }

    public function getTemplateName(): string
    {
        return $this->templateName;
    }

    public function setTemplateName(string $templateName): void
    {
        $this->templateName = $templateName;
    }

    public function getTemplate(): cSmartyFrontend
    {
        return $this->template;
    }

    public function setTemplate(cSmartyFrontend $template): void
    {
        $this->template = $template;
    }

    /**
     * Helper method to determine the current request method.
     * The request method is returned as uppercase string.
     */
    protected function _getRequestMethod(): string
    {
        return cString::toUpperCase($_SERVER['REQUEST_METHOD'] ?? '');
    }

    /**
     * @throws PifaException|\Smarty\Exception|cException
     */
    public function render(bool $return = false): ?string
    {
        // dispatch request method
        switch ($this->_getRequestMethod()) {
            case self::GET:
                $this->doGet();
                break;
            case self::POST:
                // always handle POST method in backend edit mode as GET action
                if (cRegistry::isBackendEditMode()) {
                    $this->doGet();
                    break;
                }

                // execute POST only if current form has been submitted
                // and just GET form if POST has another reason (other form etc.)
                if (isset($_POST['idform']) && $_POST['idform'] != $this->getSetting('pifaform_idform')) {
                    $this->doGet();
                    break;
                }

                // handle form as if it were posted
                $this->doPost();
                break;
            default:
                $msg = Pifa::i18n('UNKNOWN_REQUEST_METHOD');
                throw new PifaException($msg);
        }

        // fetch || display template
        $clientConfig = cRegistry::getClientConfig(cRegistry::getClientId());
        $path = $clientConfig['template']['path'];
        if ($return) {
            return $this->template->fetch($path . $this->getTemplateName());
        }

        $this->template->display($path . $this->getTemplateName());

        return null;
    }

    /**
     * Handle GET request.
     *
     * @param array $values to be displayed in form
     * @param array $errors to be displayed in form
     */
    abstract protected function doGet(array $values = [], array $errors = []);

    /**
     * Handle POST request.
     */
    abstract protected function doPost();
}
