<?php

/**
 * AMR abstract controller class
 *
 * @package    Plugin
 * @subpackage ModRewrite
 * @author     Murat Purc <murat@purc.de>
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * Abstract controller for all concrete mod_rewrite controller implementations.
 *
 * @author     Murat Purc <murat@purc.de>
 * @package    Plugin
 * @subpackage ModRewrite
 */
abstract class PiModRewriteControllerAbstract
{
    protected PiModRewriteConfigurationService $mrConfigurationService;

    /** View object, holds all view variables */
    protected stdClass $view;

    /** Global CONTENIDO $cfg variable */
    protected array $cfg;

    /** Global CONTENIDO $client variable (client id) */
    protected int $clientId;

    /** Global CONTENIDO $area variable (area name/id) */
    protected string|int $area;

    /** Global CONTENIDO $action variable (send by request) */
    protected string $action;

    /** Global CONTENIDO $frame variable (current frame in backend) */
    protected string|int $frame;

    /** Global CONTENIDO $contenido variable (session id) */
    protected string $contenido;

    /** Plugin name */
    protected string $pluginName;

    /** Template file or template string to render */
    protected ?string $template = null;

    /** Additional properties list */
    protected array $properties = [];

    /**
     * Sets some properties by assigning global variables to them.
     */
    public function __construct()
    {
        $this->view = new stdClass();
        $this->cfg = cRegistry::getConfig();
        $this->area = cRegistry::getArea();
        $this->action = cRegistry::getAction();
        $this->frame = cRegistry::getFrame();
        $this->clientId = cRegistry::getClientId();
        $this->contenido = cRegistry::getBackendSessionId();
        $this->pluginName = (string) $this->cfg['pi_mod_rewrite']['pluginName'];
        $this->mrConfigurationService = PiModRewriteConfigurationService::getInstance();
        $sess = cRegistry::getSession();

        $this->view->area = $this->area;
        $this->view->frame = $this->frame;
        $this->view->contenido = $this->contenido;
        $this->view->sessid = $sess->getId();
        $this->view->lng_more_information = i18n('More information', $this->pluginName);

        $this->init();
    }

    /**
     * Initializer method, it could be overwritten by children.
     * This method will be invoked in the constructor of PiModRewriteControllerAbstract.
     */
    public function init()
    {
    }

    /**
     * View property setter.
     */
    public function setView(stdClass $view): static
    {
        $this->view = $view;

        return $this;
    }

    /**
     * View getter.
     */
    public function getView(): stdClass
    {
        return $this->view;
    }

    /**
     * Property setter.
     */
    public function setProperty(string $key, mixed $value): static
    {
        $this->properties[$key] = $value;

        return $this;
    }

    /**
     * Property getter.
     */
    public function getProperty(string $key, mixed $default = null): mixed
    {
        return $this->properties[$key] ?? $default;
    }

    /**
     * Template setter.
     *
     * @param string $template Either the full path and name of the template file or a template string.
     */
    public function setTemplate(string $template): static
    {
        $this->template = $template;

        return $this;
    }

    /**
     * Template getter.
     */
    public function getTemplate(): ?string
    {
        return $this->template;
    }

    /**
     * Renders template by replacing all view variables in template.
     *
     * @param ?string $template Either the full path and name of the template file or a template string.
     *                If not passed, the previous set template will be used.
     * @throws cException if no template is set
     */
    public function render(?string $template = null): void
    {
        if ($template === null) {
            $template = $this->getTemplate();
        }

        if ($template === null) {
            throw new cException('Missing template to render.');
        }

        $tplObj = new cTemplate();
        foreach ($this->view as $k => $v) {
            $tplObj->set('s', cString::toUpperCase($k), $v);
        }
        $tplObj->generate($template, 0, 0);
    }

    /**
     * @see PiModRewriteRequestUtil::getRequestParam()
     */
    protected function getRequestParam(string $key, mixed $default = null): mixed
    {
        return PiModRewriteRequestUtil::getRequestParam($key, $default);
    }

    /**
     * Returns rendered notification markup by using the global $notification variable.
     *
     * @param string $type One of cGuiNotification::LEVEL_* constants
     * @param string $message The message to display
     */
    protected function renderNotification(string $type, string $message): string
    {
        global $notification;
        return $notification->returnNotification($type, $message) . '<br>';
    }

}

/**
 * @deprecated Since Advanced Mod Rewrite 2.1.0, use {@see PiModRewriteControllerAbstract instead.
 */
abstract class ModRewrite_ControllerAbstract extends PiModRewriteControllerAbstract
{}
