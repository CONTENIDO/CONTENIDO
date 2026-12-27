<?php

/**
 * This file contains the autoloader class.
 *
 * @package    Core
 * @subpackage Backend
 * @author     Murat Purc <murat@purc.de>
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * Implements autoload feature for a CONTENIDO project.
 *
 * Autoload for CONTENIDO is provided via a generated class map configuration file,
 * which is available inside the data/config/{environment}/ folder.
 * - data/config/{environment}/config.autoloader.php
 *
 * Autoload is extendable by adding a class map file inside the same folder, which could contain
 * further class map settings or could overwrite settings of the main class map file.
 * - data/config/{environment}/contenido/includes/config.autoloader.local.php
 *
 * You can also add additional class map configuration by using the function following functions:
 * - cAutoload::addClassmapConfig(array $config)
 * - cAutoload::addClassmapConfigFile(string $configFile)
 *
 * Read also docs/techref/backend/backend.autoloader.html to get involved in the CONTENIDO autoloader mechanism.
 *
 * @package    Core
 * @subpackage Backend
 */
class cAutoload
{
    /**
     * @var string Identifier for error if a class file could not be found.
     */
    public const ERROR_FILE_NOT_FOUND = 'file_not_found';

    /**
     * @var string Identifier for error if the class already exists.
     */
    public const ERROR_CLASS_EXISTS = 'class_exists';

    /**
     * CONTENIDO root path. Path to the folder which contains the CONTENIDO installation.
     */
    private static string $conRootPath = '';

    /**
     * Array of interface/class names with related files to include
     */
    private static array $includeFiles = [];

    /**
     * Flag containing initialized status
     */
    private static bool $isInitialized = false;

    /**
     * Array to keep track of loaded classnames and the paths to the class files.
     * Note, if a class file contains multiple symbols, e.g. `cApiArticleCollection`
     * and `cApiArticle`, then only the first required symbol will land in the array.
     * <pre>
     * $loadedClassFiles['classname'] = '/path/to/the/class.php';
     * </pre>
     *
     * @var array<string, string>
     */
    private static array $loadedClassFiles = [];

    /**
     * Array to store invalid classnames and the paths to the class files.
     * <pre>
     * $errors[pos] = [
     *     'class' => classname,
     *     'file' => file,
     *     'error' => errorType
     * ];
     * </pre>
     *
     * @var array<int, array{class: string, file: string, error: string}>
     */
    private static array $errors = [];

    /**
     * Initialization of CONTENIDO autoloader, it is to call at least once.
     *
     * Registers itself as a __autoload implementation, includes the class map file,
     * and if it exists, the user-defined class map file, containing the includes.
     *
     * @param array $cfg The CONTENIDO cfg array
     */
    public static function initialize(array $cfg): void
    {
        if (self::$isInitialized) {
            return;
        }

        self::$conRootPath = str_replace(
            '\\', '/',
            realpath($cfg['path']['contenido'] . '/../')
        ) . '/';

        // load n' store autoloader class map file
        $file = $cfg['path']['contenido_config'] . 'config.autoloader.php';
        $arr = include_once $file;
        if ($arr) {
            self::addClassmapConfig($arr);
        }

        // load n' store additional autoloader class map file, if exists
        $file = $cfg['path']['contenido_config'] . 'config.autoloader.local.php';
        if (is_file($file)) {
            self::addClassmapConfigFile($file);
        }

        spl_autoload_register([__CLASS__, 'autoload']);

        self::$isInitialized = true;
    }

    /**
     * Adding additional autoloader class map configuration.
     * NOTE:
     * Since this autoloader is implemented for CONTENIDO, it doesn't support
     * loading class-files being located outside the CONTENIDO installation folder.
     *
     * @param array $config Associative class map array as follows:
     *      <pre>
     *      // Structure is:
     *      // "Classname" => "Path to class file from CONTENIDO installation folder"
     *      $classMapArray = [
     *          'myPluginsClass' => 'contenido/plugins/my_plugin/classes/class.myPluginClass.php',
     *          'myPluginsOtherClass' => 'contenido/plugins/my_plugin/classes/class.myPluginsOtherClass.php',
     *          'myCmsClass' => 'cms/includes/class.myCmsClass.php',
     *           // When defining a fully qualified class name with namespace in string
     *           // context, then use double backslash '\\' as the namespace separator.
     *          'myNamespace\\myPackage\\myClass' => '.../path/to/myNamespace/myPackage/myClass.php',
     *      ];
     *      </pre>
     */
    public static function addClassmapConfig(array $config): void
    {
        $newConfig = self::normalizeConfig($config);
        if (!is_array(self::$includeFiles)) {
            self::$includeFiles = [];
        }
        self::$includeFiles = array_merge(self::$includeFiles, $newConfig);
    }

    /**
     * Register a PSR-4 autoloader for a namespace.
     *
     * @param string $prefix The namesspace prefix with an ending separator, e.g. 'Foo\\' or 'Foo\\Bar\\'.
     * @param string $dir The source directory to search for the class files.
     *      The directory should have an ending directory separator, e.g. '/var/www/html/contenido/plugins/foo/classes/'.
     * @since CONTENIDO 4.11.0-alpha
     */
    public static function registerAutoload(string $prefix, string $dir): void
    {
        $prefix .= str_ends_with($prefix, '\\') ? '' : '\\';
        $dir = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR;

        spl_autoload_register(function (string $class) use ($prefix, $dir): void {
            $len = strlen($prefix);

            // Ignore classes outside the defined namespace
            if (strncmp($prefix, $class, $len) !== 0) {
                return;
            }

            // Convert namespace separators to directory separators
            $relativeClass = substr($class, $len);
            $file = $dir . str_replace('\\', '/', $relativeClass) . '.php';

            if (self::validateClassAndFile($class, $file)) {
                require_once $file;
                self::$loadedClassFiles[$class] = $file;
            }
        });
    }

    /**
     * Adding an autoloader class map configuration file.
     * NOTE:
     * Since this autoloader is implemented for CONTENIDO, it doesn't support
     * loading class-files being located outside the CONTENIDO installation folder.
     *
     * @param string $configFile Full path to the class map configuration file. The provided file
     *      must return a class map configuration array as follows:
     *      <pre>
     *      // Structure is:
     *      // "Classname" => "Path to class file from CONTENIDO installation folder"
     *      return [
     *          'myPluginsClass' => 'contenido/plugins/my_plugin/classes/class.myPluginClass.php',
     *          'myPluginsOtherClass' => 'contenido/plugins/my_plugin/classes/class.myPluginsOtherClass.php',
     *          'myCmsClass' => 'cms/includes/class.myCmsClass.php',
     *           // When defining a fully qualified class name with namespace in string
     *           // context, then use double backslash '\\' as the namespace separator.
     *          'myNamespace\\myPackage\\myClass' => '.../path/to/myNamespace/myPackage/myClass.php',
     *      ];
     *      </pre>
     */
    public static function addClassmapConfigFile(string $configFile): void
    {
        if (is_file($configFile)) {
            $arr = include_once $configFile;
            if ($arr) {
                self::addClassmapConfig($arr);
            }
        }
    }

    /**
     * The main __autoload() implementation.
     * Tries to include the file of the passed classname.
     *
     * @param string $className The classname
     * @throws cBadMethodCallException If autoloader wasn't initialized before
     */
    public static function autoload(string $className): void
    {
        if (!self::$isInitialized) {
            throw new cBadMethodCallException(
                'Autoloader has to be initialized by calling method initialize()'
            );
        }

        if (isset(self::$loadedClassFiles[$className])) {
            return;
        }

        $file = self::getContenidoClassFile($className);
        if (!$file) {
            return;
        }

        // load class file from a class map
        self::loadFile($file);

        self::$loadedClassFiles[$className] = $file;
    }

    /**
     * Checks if the passed filename is a file, which will be included by the autoloader.
     *
     * @param string $file Filename or Filename with a part of the path, e.g.
     *      - class.foobar.php
     *      - classes/class.foobar.php
     *      - contenido/classes/class.foobar.php
     */
    public static function isAutoloadable(string $file): bool
    {
        $normalizePath = static function (string $path): string {
            $path = str_replace('\\', '/', $path);
            $path = preg_replace('#/+#', '/', $path) ?? $path;

            return trim($path, '/');
        };

        $file = $normalizePath($file);

        foreach (self::$includeFiles as $includeFile) {
            $includeFile = $normalizePath($includeFile);
            if ($includeFile === $file || str_ends_with($includeFile, '/' . $file)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @deprecated [2026-12-20] - CONTENIDO 4.11.0-alpha - Use {@see cAutoload::getLoadedClassFiles()} instead.
     */
    public static function getLoadedClasses(): array
    {
        return self::getLoadedClassFiles();
    }

    /**
     * Returns the loaded classes.
     * @since CONTENIDO 4.11.0-alpha
     */
    public static function getLoadedClassFiles(): array
    {
        return self::$loadedClassFiles;
    }

    /**
     * Returns the error-list containing invalid classes.
     */
    public static function getErrors(): array
    {
        return self::$errors;
    }

    /**
     * Returns the path to a CONTENIDO class file by processing the given classname.
     *
     * @return ?string String if validation was successful, otherwise null
     */
    private static function getContenidoClassFile(string $className): ?string
    {
        $classNameLower = cString::toLowerCase($className);
        $file = isset(self::$includeFiles[$classNameLower])
            ? self::$conRootPath . self::$includeFiles[$classNameLower] : '';
        return self::validateClassAndFile($className, $file);
    }

    /**
     * Validates the given classname and filename.
     *
     * @return ?string String if validation was successful, otherwise null
     */
    private static function validateClassAndFile(string $classname, string $filename): ?string
    {
        if (class_exists($classname, false)) {
            self::$errors[] = [
                'class' => $classname,
                'file' => $filename,
                'error' => self::ERROR_CLASS_EXISTS
            ];
            return null;
        } elseif (!empty($filename) && !is_file($filename)) {
            self::$errors[] = [
                'class' => $classname,
                'file' => $filename,
                'error' => self::ERROR_FILE_NOT_FOUND
            ];
            return null;
        }

        return empty($filename) ? null : $filename;
    }

    /**
     * Normalizes the provided configuration array by returning a new copy of it which contains
     * the keys in lowercase.
     * This prevents errors by trying to load class 'foobar' if the real class name is 'FooBar'.
     */
    private static function normalizeConfig(array $config): array
    {
        $newConfig = [];
        foreach ($config as $name => $file) {
            $newConfig[cString::toLowerCase($name)] = $file;
        }
        return $newConfig;
    }

    /**
     * Loads the desired file by including it
     */
    private static function loadFile(string $filePathName): void
    {
        // Use require_once because class_exists() may autoload another symbol mapped to this same file.
        // Using require could execute the file recursively and cause a "Cannot redeclare class" error.
        require_once $filePathName;
    }
}
