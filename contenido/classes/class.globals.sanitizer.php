<?php
/**
 * This file contains the globals sanitizer class.
 *
 * @since      CONTENIDO 4.10.2
 * @package    Core
 * @subpackage Security
 * @author     Murat Purc <murat@purc.de>
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * Class to sanitize global variables.
 *
 * By default, the sanitization definitions are in the main configuration file:
 * - 'data/config/{ENVIRONMENT}/config.globals.sanitizer.php'
 *
 * It is possible to overwrite them by the sanitization definitions in a custom local configuration file:
 * - 'data/config/{ENVIRONMENT}/config.globals.sanitizer.local.php'
 *
 * This is the default behavior, and the sanitization of the globals is done during the
 * CONTENIDO bootstrap process.
 *
 * A custom sanitization can also be done by setting them like:
 * <pre>
 * // e.g. $GLOBALS['id'] and $GLOBALS['age'] must be of type integer
 * $globalsSanitizer = cGlobalsSanitizer::getInstance();
 * $globalsSanitizer->setCustomConfigurationByType($globalsSanitizer::TYPE_INTEGER, ['id', 'age'])
 *     ->sanitize();
 * </pre>
 *
 * Or by setting a custom configuration file, which must have the same
 * structure as in 'data/config/{ENVIRONMENT}/config.globals.sanitizer.php':
 * <pre>
 * // Use a custom configuration file
 * $globalsSanitizer = cGlobalsSanitizer::getInstance();
 * $globalsSanitizer->setCustomConfigurationByFile($pathToFile)
 *     ->sanitize();
 * </pre>
 *
 * @package    Core
 * @subpackage Security
 */
class cGlobalsSanitizer
{
    /** @var string */
    private const TYPE_INTEGER = 'integer';

    /** @var string */
    private const TYPE_FLOAT = 'float';

    /** @var string */
    private const TYPE_STRING = 'string';

    /** @var string */
    private const TYPE_BOOLEAN = 'boolean';

    /** @var string[] Supported types */
    private const TYPES = [
        self::TYPE_INTEGER,
        self::TYPE_FLOAT,
        self::TYPE_STRING,
        self::TYPE_BOOLEAN,
    ];

    /**
     * List of configuration files.
     * The order is important, the local configuration file overrides the global configuration file.
     *
     * @var string[]
     */
    private const CONFIGURATION_FILENAMES = [
        'config.globals.sanitizer.php',
        'config.globals.sanitizer.local.php',
    ];

    /** Instance of this class. */
    private static ?cGlobalsSanitizer $instance = null;

    private string $configurationPath;

    /**
     * Configuration for sanitizing globals.
     *
     * Example:
     * <pre>
     * [
     *     'integer' => ['id', 'age'],
     *     'float' => ['price'],
     *     'string' => ['name'],
     *     'boolean' => ['active'],
     * ]
     * </pre>
     *
     * @var array<array<int, string>>.
     */
    private array $configuration = [];

    /**
     * Custom configuration for sanitizing globals, see
     * {@link self::$configuration}.
     * @var array<array<int, string>>
     */
    private array $customConfiguration = [];

    private function __construct()
    {
        $cfg = cRegistry::getConfig();

        $this->configurationPath = $cfg['path']['contenido_config'];
    }

    /**
     * Returns the instance of this class.
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Set custom configuration for a specific type.
     *
     * @param string $type The type to set the configuration fpr See {@link self::TYPES}.
     * @param string[] $configuration List of global variable names to sanitize.
     */
    public function setCustomConfigurationByType(string $type, array $configuration): static
    {
        if (in_array($type, self::TYPES)) {
            $this->customConfiguration[$type] = $this->validateConfiguration($configuration);
        }

        return $this;
    }

    /**
     * Set custom configuration by a configuration file.
     */
    public function setCustomConfigurationByFile(string $pathToFile): static
    {
        if (is_file($pathToFile)) {
            $sanitizerConfig = include_once $pathToFile;
            $this->customConfiguration = $this->validateConfiguration($sanitizerConfig);
        }

        return $this;
    }

    public function sanitize(): void
    {
        if (empty($this->configuration)) {
            $this->initializeConfiguration();
        }

        $this->sanitizeIntegerTypes($this->configuration[self::TYPE_INTEGER] ?? []);
        $this->sanitizeFloatTypes($this->configuration[self::TYPE_FLOAT] ?? []);
        $this->sanitizeStringTypes($this->configuration[self::TYPE_STRING] ?? []);
        $this->sanitizeBooleanTypes($this->configuration[self::TYPE_BOOLEAN] ?? []);

        $this->sanitizeIntegerTypes($this->customConfiguration[self::TYPE_INTEGER] ?? []);
        $this->sanitizeFloatTypes($this->customConfiguration[self::TYPE_FLOAT] ?? []);
        $this->sanitizeStringTypes($this->customConfiguration[self::TYPE_STRING] ?? []);
        $this->sanitizeBooleanTypes($this->customConfiguration[self::TYPE_BOOLEAN] ?? []);
    }

    private function initializeConfiguration(): void
    {
        // Get configuration, each file overrides previous configuration.
        $sanitizerConfig = [];
        foreach (self::CONFIGURATION_FILENAMES as $filename) {
            $configFile = $this->configurationPath . $filename;
            if (is_file($configFile)) {
                $sanitizerConfig = include_once $configFile;
                $sanitizerConfig = $this->validateConfiguration($sanitizerConfig);
            }
        }

        $this->configuration = $sanitizerConfig;
    }

    private function validateConfiguration(mixed $configuration): array
    {
        if (!is_array($configuration)) {
            return [];
        }

        $newConfiguration = [];
        foreach ($configuration as $key => $values) {
            if (!in_array($key, self::TYPES) || !is_array($values)) {
                continue;
            }

            $newConfiguration[$key] = $values;
        }

        return $newConfiguration;
    }

    private function sanitizeIntegerTypes(array $integerTypes): void
    {
        $this->sanitizeTypes($integerTypes, FILTER_VALIDATE_INT);
    }

    private function sanitizeFloatTypes(array $floatTypes): void
    {
        $this->sanitizeTypes($floatTypes, FILTER_VALIDATE_FLOAT);
    }

    private function sanitizeStringTypes(array $stringTypes): void
    {
        foreach ($stringTypes as $key) {
            if (!isset($GLOBALS[$key])) {
                continue;
            }

            if (!is_string($GLOBALS[$key])) {
                unset($GLOBALS[$key]);
            }
        }
    }

    private function sanitizeBooleanTypes(array $booleanTypes): void
    {
        $this->sanitizeTypes($booleanTypes, FILTER_VALIDATE_BOOL);
    }

    private function sanitizeTypes(array $types, int $filterTypeConst): void
    {
        foreach ($types as $type) {
            if (!isset($GLOBALS[$type])) {
                continue;
            }

            // Returns the type value on success, or false on failure
            $filtered = filter_var($GLOBALS[$type], $filterTypeConst);

            if ($filtered === false) {
                unset($GLOBALS[$type]);
            } else {
                // Reassign the actual type back to $GLOBALS
                $GLOBALS[$type] = $filtered;
            }
        }
    }
}
