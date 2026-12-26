<?php

/**
 * This file contains the wrapper class for smarty wrapper plugin.
 *
 * @package    Plugin
 * @subpackage SmartyWrapper
 * @author     Andreas Dieter
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

use Smarty\Exception;
use Smarty\Smarty;

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * Wrapper class for Integration of smarty.
 *
 * @package    Plugin
 * @subpackage SmartyWrapper
 */
class cSmartyWrapper extends Smarty
{
    public function __construct()
    {
        require_once __DIR__ . '/../smarty_source/functions.php';

        parent::__construct();
        //$path = realpath(__DIR__ . '/../includes/smarty_plugins');
        //$this->addPluginsDir($path);
        $this->registerPlugin('modifier', 'i18n', 'i18n');
    }

    /**
     * @param string $template the resource handle of the template file or template object
     * @param mixed $cache_id cache id to be used with this template
     * @param mixed $compile_id compile id to be used with this template
     * @return string|false|mixed
     * @throws Exception|cException
     * @see Smarty::fetch()
     */
    public function fetch($template = null, $cache_id = null, $compile_id = null) {
        $template = $this->processTemplate($template);

        return parent::fetch($template, $cache_id, $compile_id);
    }

    /**
     * @param string $template the resource handle of the template file or template object
     * @param mixed $cache_id cache id to be used with this template
     * @param mixed $compile_id compile id to be used with this template
     * @return string|false|mixed
     * @throws Exception|cException
     * @see Smarty::fetch()
     */
    public function fetchGeneral($template = null, $cache_id = null, $compile_id = null) {
        $template = cRegistry::getFrontendPath() . 'templates/' . $template;

        return parent::fetch($template, $cache_id, $compile_id);
    }

    /**
     * @param string $template the resource handle of the template file or template object
     * @param mixed $cache_id cache id to be used with this template
     * @param mixed $compile_id compile id to be used with this template
     * @throws Exception|cException
     * @see Smarty::display()
     */
    public function display($template = null, $cache_id = null, $compile_id = null)
    {
        global $frontend_debug;

        $template = $this->processTemplate($template);

        // NOTE: We don't have $frontend_debug when Smarty runs in backend context!
        if (isset($frontend_debug['template_display']) && $frontend_debug['template_display']) {
            echo("<!-- SMARTY TEMPLATE " . $template . " -->");
        }

        parent::display($template, $cache_id, $compile_id);
    }

    /**
     * @param string $template the resource handle of the template file or template object
     * @param mixed $cache_id cache id to be used with this template
     * @param mixed $compile_id compile id to be used with this template
     * @throws Exception|cException
     * @see Smarty::display()
     */
    public function displayGeneral($template = null, $cache_id = null, $compile_id = null)
    {
        parent::display($template, $cache_id, $compile_id);
    }

    /**
     * Empty cache for a specific template
     *
     * @param string $template template name
     * @param string $cache_id cache id
     * @param string $compile_id compile id
     * @param int $exp_time expiration time
     * @return int number of cache files deleted
     * @throws Exception|cException
     * @see Smarty::clearCache()
     */
    public function clearCache($template_name, $cache_id = null, $compile_id = null, $exp_time = null)
    {
        $template_name = $this->processTemplate($template_name);

        return parent::clearCache($template_name, $cache_id, $compile_id, $exp_time);
    }

    /**
     * @param string|mixed $template
     * @throws Exception|cException
     */
    protected function processTemplate(mixed $template): mixed
    {
        if (!$this->templateExists($template)) {
            $moduleId = cRegistry::getCurrentModuleId();
            if ($moduleId > 0) {
                $module = new cModuleHandler($moduleId);
                $template = $module->getTemplatePath($template);
            }
        }

        return $template;
    }

    /**
     * Function to register deprecated PHP functions as modifier.
     * This is deprecated as of Smarty 4.3.0, therefore we want to give the CONTENIDO
     * community some time to adapt their templates.
     *
     * The list of registered modifier plugins is based on the CONTENIDO source
     * (plugins and example client), this may differ on installations with custom and
     * modified templates.
     *
     * @since CONTENIDO 4.11.0-alpha
     */
    private function registerLegacyPlugins(): void
    {
        try {
            $this->registerPlugin('modifier', 'trim', 'trim');
            $this->registerPlugin('modifier', 'strlen', 'strlen');
            $this->registerPlugin('modifier', 'htmlentities', 'htmlentities');
            $this->registerPlugin('modifier', 'strtoupper', 'strtoupper');
            $this->registerPlugin('modifier', 'is_array', 'is_array');
            $this->registerPlugin('modifier', 'in_array', 'in_array');
            $this->registerPlugin('modifier', 'array_keys', 'array_keys');
        } catch (\Smarty\Exception $e) {
            if (function_exists('cError')) {
                cError($e->getMessage());
            }
        }
    }
}
