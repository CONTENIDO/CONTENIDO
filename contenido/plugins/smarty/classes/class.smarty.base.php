<?php

/**
 * This file contains the base class for the Smarty wrapper plugin.
 *
 * @package    Plugin
 * @subpackage SmartyWrapper
 * @author     Murat Purç <murat@purc.de>
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * Base class for the frontend and backend Smarty singleton wrappers.
 *
 * @package    Plugin
 * @subpackage SmartyWrapper
 */
abstract class cSmartyBase extends cSmartyWrapper
{
    /**
     * Singleton instances keyed by their concrete wrapper class.
     *
     * @var array<class-string<cSmartyBase>, cSmartyBase>
     */
    protected static array $instances = [];

    /**
     * Smarty plugin frontend/backend integration configuration.
     */
    protected array $config;

    /**
     * @var string[] Default paths.
     */
    protected array $defaultPaths;

    /**
     * Constructor
     *
     * @param array $cfg contenido cfg array
     * @param array $clientCfg contenido client cfg array of the specific client
     * @throws cException
     */
    public function __construct(array $cfg, array $clientCfg, bool $sanityCheck = false)
    {
        $className = static::class;
        if (isset(self::$instances[$className])) {
            throw new cException(sprintf('%s is a singleton. Use getInstance().', $className));
        }

        if (!isset($cfg['pi_smarty'][$className]) || !is_array($cfg['pi_smarty'][$className])) {
            throw new cException(sprintf('Missing Smarty configuration for %s.', $className));
        }

        parent::__construct();

        $this->config = $cfg['pi_smarty'][$className];
        $this->defaultPaths = $this->config['defaultPaths'];

        if (!is_dir($this->defaultPaths['compile_dir'])) {
            mkdir($this->defaultPaths['compile_dir'], cDirHandler::getDefaultPermissions(), true);
        }

        if ($sanityCheck) {
            foreach ($this->defaultPaths as $key => $value) {
                if (!file_exists($value)) {
                    throw new cException(sprintf(
                        "Class %s Error: Folder %s does not exist. Please create.",
                        $className,
                        $value
                    ));
                }
                if ($key === 'cache_dir' || $key === 'compile_dir') {
                    if (!cFileHandler::writeable($value)) {
                        throw new cException(sprintf(
                            "Class %s Error: Folder %s is not writable. Please check for sufficient rights.",
                            $className,
                            $value
                        ));
                    }
                }
            }
        }

        $this->initializeInstance();
        self::$instances[$className] = $this;
    }

    /**
     * Prevent users from cloning instance
     *
     * @throws cException if this function is called
     */
    public function __clone()
    {
        throw new cException(sprintf('%s is a singleton. Do not clone it.', static::class));
    }

    /**
     * Kept for backwards compatibility. Singleton state remains cached for the request.
     */
    public function __destruct()
    {
    }

    /**
     * Returns the singleton Smarty wrapper for the called class.
     *
     * @param bool $resetTemplate Whether to clear assigned values and reapply defaults
     * @throws cException If the class-specific Smarty configuration is unavailable
     */
    public static function getInstance(bool $resetTemplate = false): static
    {
        $className = static::class;
        if (!isset(self::$instances[$className])) {
            $cfg = cRegistry::getConfig();
            $clientConfigs = cRegistry::getClientConfig();
            $clientId = cRegistry::getClientId();
            new static($cfg, $clientConfigs[$clientId] ?? []);
        }

        $instance = self::$instances[$className];
        if ($resetTemplate) {
            $instance->clearAllAssign();
            $instance->initializeInstance();
        }

        return $instance;
    }

    /**
     * Reapplies the configured paths to the singleton instance.
     */
    public static function resetPaths(): void
    {
        static::getInstance()->applyDefaultPaths();
    }

    /**
     * @since CONTENIDO 4.10.2
     */
    protected function initializeInstance(): void
    {
        $this->applyDefaultPaths();
        $this->registerConfiguredLegacyPlugins();
    }

    private function applyDefaultPaths(): void
    {
        $this->setTemplateDir($this->defaultPaths['template_dir']);
        $this->setCacheDir($this->defaultPaths['cache_dir']);
        $this->setCompileDir($this->defaultPaths['compile_dir']);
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
     * TODO This is a temporary solution, remove this later!
     *
     * @since CONTENIDO 4.10.2
     * @link https://github.com/CONTENIDO/CONTENIDO/issues/453
     */
    private function registerConfiguredLegacyPlugins(): void
    {
        try {
            foreach ($this->config['smartyLegacyPlugins'] ?? [] as $plugin) {
                if (!$this->getRegisteredPlugin($plugin['type'], $plugin['name'])) {
                    $this->registerPlugin($plugin['type'], $plugin['name'], $plugin['callback']);
                }
            }
        } catch (\Smarty\Exception $e) {
            if (function_exists('cError')) {
                cError($e->getMessage());
            }
        }
    }
}
