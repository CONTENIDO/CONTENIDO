<?php

/**
 * This file contains the request validator class.
 *
 * @package    Core
 * @subpackage Security
 * @author     Mischa Holz
 * @author     Andreas Kummer
 * @copyright  four for business AG <www.4fb.de>
 * @license    https://www.contenido.org/license/LIZENZ.txt
 * @link       https://www.4fb.de
 * @link       https://www.contenido.org
 */

defined('CON_FRAMEWORK') || die('Illegal call: Missing framework initialization - request aborted.');

/**
 * Class to check get and post variables
 *
 * @package    Core
 * @subpackage Security
 */
class cRequestValidator
{
    /**
     * @var string[] List of supported types.
     */
    public const SUPPORTED_TYPES = [
        'GET',
        'POST',
        'COOKIE'
    ];

    /**
     * @var string Regexp for integers (>= 0).
     */
    public const CHECK_INTEGER = '/^[0-9]+$/';

    /**
     * @var string Regexp for positive integers (> 0).
     * @since CONTENIDO 4.11.0-alpha
     */
    public const CHECK_POSITIVE_INTEGER = '/^[0-9]*[1-9][0-9]*$/';

    /**
     * @var string Regexp for all integers (< 0 && >= 0).
     * @since CONTENIDO 4.11.0-alpha
     */
    public const CHECK_ALL_INTEGER = '/^-?[0-9]+$/';

    /**
     * @var string Regexp for primitive strings.
     */
    public const CHECK_PRIMITIVESTRING = '/^[a-zA-Z0-9 -_]*$/';

    /**
     * @var string Regexp for strings.
     */
    public const CHECK_STRING = '/^[\w0-9 -_]*$/';

    /**
     * @var string Regexp for 32 character hash.
     */
    public const CHECK_HASH32 = '/^[a-zA-Z0-9]{32}$/';

    /**
     * @var string Regexp for valid belang values.
     */
    public const CHECK_BELANG = '/^[a-z]{2}_[A-Z]{2}$/';

    /**
     * @var string Regexp for valid area values.
     */
    public const CHECK_AREASTRING = '/^[a-zA-Z_]*$/';

    /**
     * @var string Regexp for validating file upload paths.
     */
    public const CHECK_PATHSTRING = '!([*]*\/)|(dbfs:\/[*]*)|(dbfs:)|(^)$!';

    private static ?cRequestValidator $_instance = null;

    /**
     * Path and filename of logfile.
     */
    protected string $logFile;

    /**
     * Flag whether to write log or not.
     */
    protected bool $isLogEnabled = true;

    /**
     * Path to config file.
     */
    protected string $configFile;

    /**
     * Array with all possible parameters and parameter formats.
     * Structure has to be:
     * <code>
     * $check['GET']['param1'] = VALIDATE_FORMAT;
     * $check['POST']['param2'] = VALIDATE_FORMAT;
     * </code>
     * Possible formats are defined as constants in top of these class file.
     */
    protected array $check = [];

    /**
     * Array with forbidden parameters.
     * If any of these is set the request will be invalid.
     */
    protected array $blackList = [];

    /**
     * @var string[] List of invalid parameter names.
     */
    protected array $invalidParameters = [];

    /**
     * Current mode, the supported modes are 'stop' and 'continue'.
     */
    protected string $mode = '';

    /**
     * Custom function to handle a detected invalid parameter.
     *
     * @since CONTENIDO 4.11.0-alpha
     */
    protected ?Closure $invalidParameterCallback = null;

    /**
     * Constructor to create an instance of this class.
     * The constructor sets up the singleton object and reads the config from
     *     'data/config/' . CON_ENVIRONMENT . '/config.http_check.php'
     * It also reads existing local config from
     *     'data/config/' . CON_ENVIRONMENT . '/config.http_check.local.php'
     *
     * @throws cFileNotFoundException if the configuration can not be loaded
     */
    private function __construct()
    {
        // some paths...
        $installationPath = str_replace('\\', '/', realpath(__DIR__ . '/../..'));
        $configPath = $installationPath . '/data/config/' . CON_ENVIRONMENT;

        // TODO The log file name 'security.txt' is defined in 'config.misc.php',
        //      see `$cfg['log_file_names'][''security_log'']`.
        //      But the configuration is not loaded at the early state where this class is used!
        $this->logFile = $installationPath . '/data/logs/security.txt';

        // check config and logging path
        if (cFileHandler::exists($configPath . '/config.http_check.php')) {
            $this->configFile = $configPath;
        } else {
            throw new cFileNotFoundException(sprintf(
                'Could not load cRequestValidator configuration! (invalid path) %s/config.http_check.php',
                $configPath
            ));
        }

        /**
         * Variables from config.http_check.php file included below
         * @var ?bool $bLog
         * @var ?string $sMode
         * @var ?array $aCheck
         * @var ?string[] $aBlacklist
         * @var ?Closure $invalidParameterCallback
         */

        // include configuration
        require $this->configFile . '/config.http_check.php';

        // if custom config exists, include it also here
        if (cFileHandler::exists($this->configFile . '/config.http_check.local.php')) {
            require $this->configFile . '/config.http_check.local.php';
        }

        $this->isLogEnabled = $bLog ?? false;
        $this->mode = $sMode ?? 'stop';

        if ($this->isLogEnabled === true) {
            if (empty($this->logFile) || !is_writeable(dirname($this->logFile))) {
                $this->isLogEnabled = false;
            }
        }

        $this->check = $aCheck ?? [];
        foreach ($aBlacklist ?? [] as $elem) {
            $this->blackList[] = cString::toLowerCase($elem);
        }

        if (isset($invalidParameterCallback) && $invalidParameterCallback instanceof Closure) {
            $this->invalidParameterCallback = $invalidParameterCallback;
        }
    }

    /**
     * Returns the instance of this class.
     */
    public static function getInstance(): self
    {
        if (self::$_instance === null) {
            self::$_instance = new self();
        }

        return self::$_instance;
    }

    /**
     * @since CONTENIDO 4.11.0-alpha
     */
    public function isLogEnabled(): bool
    {
        return $this->isLogEnabled;
    }

    /**
     * @since CONTENIDO 4.11.0-alpha
     */
    public function getMode(): string
    {
        return $this->mode;
    }

    /**
     * @since CONTENIDO 4.11.0-alpha
     */
    public function getLogFile(): string
    {
        return $this->logFile;
    }

    /**
     * Checks every given parameter.
     * Parameters which aren't defined in config.http_check.php
     * are considered to be fine.
     *
     * @return bool True if every parameter is fine
     * @throws cInvalidArgumentException
     */
    public function checkParams(): bool
    {
        if (!$this->checkGetParams() || !$this->checkPostParams() || !$this->checkCookieParams()) {
            if ($this->invalidParameterCallback instanceof Closure) {
                ($this->invalidParameterCallback)($this);
            } else {
                $this->logHackTrial();
            }

            if ($this->mode === 'stop') {
                die();
            }

            return false;
        }

        return true;
    }

    /**
     * Checks GET parameters only.
     *
     * @return bool True if every parameter is fine
     * @see cRequestValidator::checkParams()
     */
    public function checkGetParams(): bool
    {
        return $this->checkArray($_GET, 'GET');
    }

    /**
     * Checks POST parameters only.
     *
     * @return bool True if every parameter is fine
     * @see cRequestValidator::checkParams()
     */
    public function checkPostParams(): bool
    {
        return $this->checkArray($_POST, 'POST');
    }

    /**
     * Checks COOKIE parameters only.
     *
     * @return bool True if every parameter is fine
     * @see cRequestValidator::checkParams()
     */
    public function checkCookieParams(): bool
    {
        return $this->checkArray($_COOKIE, 'COOKIE');
    }

    /**
     * @deprecated [2026-12-13] Since CONTENIDO 4.11.0-alpha, use {@see cRequestValidator::getInvalidParameters()} instead!
     */
    public function getBadParameter(): string
    {
        cDeprecated("The method getBadParameter() is deprecated since CONTENIDO 4.11.0-alpha, use cRequestValidator::getInvalidParameters() instead.");
        return count($this->getInvalidParameters()) ? $this->getInvalidParameters()[0] : '';
    }

    /**
     * Returns list of invalid parameters.
     *
     * @return string[]
     */
    public function getInvalidParameters(): array
    {
        return $this->invalidParameters;
    }

    /**
     * Checks a single parameter.
     *
     * @param string $type GET, POST, or COOKIE
     * @param string $key The key of the parameter
     * @param mixed $value The value of the parameter
     * @return bool True if the parameter is fine
     * @see cRequestValidator::checkParams()
     */
    public function checkParameter(string $type, string $key, mixed $value): bool
    {
        if (in_array(cString::toLowerCase($key), $this->blackList)) {
            return false;
        }

        if (in_array(cString::toUpperCase($type), self::SUPPORTED_TYPES)) {
            $regexp = $this->check[$type][$key] ?? null;
            if (!isset($regexp) && empty($value)) {
                // if unknown but empty the value is unaesthetic but ok
                return true;
            } elseif (isset($regexp)) {
                // parameter is known, check it...
                return $this->checkValueByRegexp($value, $regexp);
            } else {
                // unknown parameter. Will return true
                return true;
            }
        }

        return false;
    }

    /**
     * Checks the value with a regular expression.
     */
    public function checkValueByRegexp(mixed $value, string $regexp): bool
    {
        if ((!is_string($value) && !is_numeric($value))) {
            $value = '';
        }

        return (bool) preg_match($regexp, (string) $value);
    }

    /**
     * Writes a log entry containing information about the request which
     * led to the halt of the execution.
     * @throws cInvalidArgumentException
     */
    protected function logHackTrial(): void
    {
        $queryString = $_SERVER['QUERY_STRING'] ?? '';
        if ($this->mode === 'stop' && $this->isLogEnabled === true && !empty($this->logFile)) {
            $remoteAddr = $_SERVER['REMOTE_ADDR'] ?? '';
            $content = date('Y-m-d H:i:s') . '    ';
            $content .= $remoteAddr . str_repeat(' ', 17 - cString::getStringLength($remoteAddr)) . "\n";
            $content .= '    Query String: ' . $queryString . "\n";
            $content .= '    Invalid parameters: ' . implode(', ', $this->getInvalidParameters()) . "\n";
            $content .= '    POST array: ' . print_r($_POST, true) . "\n";
            $content .= '    GET array: ' . print_r($_GET, true) . "\n";
            $content .= '    COOKIE array: ' . print_r($_COOKIE, true) . "\n";
            cFileHandler::write($this->logFile, $content, true);
        } elseif ($this->mode === 'continue') {
            echo "\n<br>VIOLATION: URL contains invalid or undefined paramaters! URL: '" . htmlentities($queryString) . "' <br>\n";
        }
    }

    /**
     * This function removes unwanted characters from given string.
     */
    public static function cleanParameter(string $param): string
    {
        $charsToReplace = [
            '<', '>', '?', '&', '$', '{', '}', '(', ')'
        ];

        foreach ($charsToReplace as $char) {
            $param = str_replace($char, '', $param);
        }

        return $param;
    }

    /**
     * Checks an array for validity.
     *
     * @param array $arr The array which has to be checked
     * @param string $type GET, POST, or COOKIE
     * @return bool True if everything is fine.
     */
    protected function checkArray(array $arr, string $type): bool
    {
        $result = true;

        foreach ($arr as $key => $value) {
            if (!$this->checkParameter(cString::toUpperCase($type), $key, $value)) {
                $this->invalidParameters[] = $key;
                $result = false;
                break;
            }
        }

        return $result;
    }

}
